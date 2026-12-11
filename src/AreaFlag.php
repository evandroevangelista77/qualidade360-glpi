<?php

namespace GlpiPlugin\Qualidade360;

/**
 * Sinalizador de leitura por área. No primeiro sinal de erro numa área (uma não conformidade aberta nela), o plugin consulta o registro de ciência
 * dos documentos vigentes da área (e do processo da NC): se alguém que devia ter lido ainda não leu, a NC fica sinalizada ("leitura pendente").
 * Quem deve ler: as regras do próprio documento (todos, perfil, grupo, cargo, pessoa); o documento sem regra usa os membros do grupo do GLPI da área.
 * A primeira fotografia (quem tinha lido e quem não, no momento do registro) é guardada como evidência e não muda.
 */
class AreaFlag
{
    public const TABLE = 'glpi_plugin_qualidade360_nc_flags';
    public const STATES = ['pendente' => ['Leitura pendente na área', '#c92a2a'], 'ok' => ['Área em dia com a leitura', '#2f9e44'],
        'sem_publico' => ['Documentos da área sem obrigados', '#f08c00'], 'sem_base' => ['Sem documento da área', '#868e96']];

    private static ?array $ctx = null;

    public static function reset(): void
    {
        self::$ctx = null;
    }

    /** Documentos vigentes com ciência, estatísticas e leituras (uma vez por requisição). */
    private static function ctx(): array
    {
        if (self::$ctx === null) {
            $docs = array_filter(Doc::all(), fn ($d) => $d['status'] === 'vigente' && $d['requires_ack']);
            $areas = Catalog::areas();
            $groupUsers = [];
            foreach ($areas as $id => $a) {
                $groupUsers[$id] = (int) $a['groups_id'] ? Ack::usersOf('group', (int) $a['groups_id']) : [];
            }
            self::$ctx = ['docs' => $docs, 'stats' => Ack::stats($docs), 'reads' => Ack::reads($docs), 'areas' => $areas, 'groupUsers' => $groupUsers];
        }
        return self::$ctx;
    }

    /** Situação de leitura de uma área (e processo opcional). */
    public static function forArea(int $areaId, int $processId = 0): array
    {
        $c = self::ctx();
        $docsOut = [];
        $people = [];
        $withAudience = 0;
        foreach ($c['docs'] as $id => $d) {
            if (!(($areaId && (int) $d['areas_id'] === $areaId) || ($processId && (int) $d['processes_id'] === $processId))) {
                continue;
            }
            $s = $c['stats'][$id];
            $audience = $s['ids'];
            if (!$s['rules']) {
                $audience = $c['groupUsers'][(int) $d['areas_id']] ?? [];
            }
            if (!$audience) {
                $docsOut[] = ['id' => $id, 'code' => $d['code'], 'title' => $d['title'], 'revision' => $d['revision_label'], 'total' => 0, 'read' => 0, 'pending' => []];
                continue;
            }
            $withAudience++;
            $readers = array_keys(array_filter($c['reads'][$id] ?? [], fn ($r) => (int) $r['revisions_id'] === (int) $d['revisions_id']));
            $pending = array_values(array_diff($audience, $readers));
            foreach ($pending as $u) {
                $people[$u] = true;
            }
            $docsOut[] = ['id' => $id, 'code' => $d['code'], 'title' => $d['title'], 'revision' => $d['revision_label'], 'total' => count($audience), 'read' => count($audience) - count($pending),
                'pending' => array_map(fn ($u) => Ui::userName($u), array_slice($pending, 0, 40)), 'pendingCount' => count($pending)];
        }
        usort($docsOut, fn ($a, $b) => ($b['pendingCount'] ?? 0) <=> ($a['pendingCount'] ?? 0));
        $state = !$docsOut ? 'sem_base' : (!$withAudience ? 'sem_publico' : ($people ? 'pendente' : 'ok'));
        return ['state' => $state, 'label' => self::STATES[$state][0], 'color' => self::STATES[$state][1], 'docs' => $docsOut,
            'pendingPeople' => count($people), 'docsPending' => count(array_filter($docsOut, fn ($d) => ($d['pendingCount'] ?? 0) > 0)), 'docsTotal' => count($docsOut)];
    }

    /** Sinalizador de uma NC (ao vivo) + a primeira fotografia guardada. */
    public static function forNc(array $nc): array
    {
        $f = self::forArea((int) $nc['areas_id'], (int) $nc['processes_id']);
        $first = null;
        global $DB;
        $r = $DB->request(['FROM' => self::TABLE, 'WHERE' => ['ncs_id' => (int) $nc['id']]])->current();
        if ($r) {
            $first = ['at' => $r['date_creation'], 'state' => $r['state'], 'stateLabel' => self::STATES[$r['state']][0] ?? $r['state'], 'pendingPeople' => (int) $r['pending_people'], 'docsPending' => (int) $r['docs_pending']];
        }
        return $f + ['first' => $first];
    }

    /** Guarda a fotografia do primeiro sinal (só uma vez por NC). */
    public static function snapshot(int $ncId): void
    {
        global $DB;
        $nc = Sgs::get('nc', $ncId);
        if (!$nc || $DB->request(['FROM' => self::TABLE, 'WHERE' => ['ncs_id' => $ncId]])->current()) {
            return;
        }
        self::reset();
        $f = self::forArea((int) $nc['areas_id'], (int) $nc['processes_id']);
        $DB->insert(self::TABLE, ['ncs_id' => $ncId, 'state' => $f['state'], 'pending_people' => $f['pendingPeople'], 'docs_pending' => $f['docsPending'],
            'snapshot' => json_encode($f['docs'], JSON_UNESCAPED_UNICODE), 'date_creation' => date('Y-m-d H:i:s')]);
        Log::add(0, 'nc_sinal', ($nc['code'] ?? '') . ' · ' . $f['label'] . ' · ' . $f['pendingPeople'] . ' pessoa(s) sem ler');
    }

    /** Resumo por área: NCs abertas × leitura pendente. */
    public static function byArea(): array
    {
        $c = self::ctx();
        $open = [];
        foreach (Sgs::all('nc') as $n) {
            if ($n['status'] !== 'fechada' && (int) $n['areas_id']) {
                $open[(int) $n['areas_id']][] = $n;
            }
        }
        $rows = [];
        foreach ($c['areas'] as $id => $a) {
            $f = self::forArea($id);
            $ncs = $open[$id] ?? [];
            if (!$ncs && $f['state'] === 'sem_base') {
                continue;
            }
            $signal = $ncs && $f['state'] === 'pendente' ? 'alerta' : ($f['state'] === 'pendente' ? 'atencao' : ($f['state'] === 'ok' ? 'ok' : 'sem'));
            $rows[] = ['areaId' => $id, 'area' => $a['name'], 'openNcs' => count($ncs), 'ncCodes' => array_map(fn ($n) => $n['code'], array_slice($ncs, 0, 5)), 'docs' => $f['docsTotal'], 'docsPending' => $f['docsPending'],
                'pendingPeople' => $f['pendingPeople'], 'signal' => $signal, 'signalLabel' => ['alerta' => 'Alerta: NC aberta e leitura pendente', 'atencao' => 'Atenção: leitura pendente', 'ok' => 'Em dia', 'sem' => 'Sem obrigados'][$signal],
                'color' => ['alerta' => '#c92a2a', 'atencao' => '#f08c00', 'ok' => '#2f9e44', 'sem' => '#868e96'][$signal]];
        }
        usort($rows, fn ($a, $b) => [['alerta' => 0, 'atencao' => 1, 'sem' => 2, 'ok' => 3][$a['signal']], -$a['pendingPeople']] <=> [['alerta' => 0, 'atencao' => 1, 'sem' => 2, 'ok' => 3][$b['signal']], -$b['pendingPeople']]);
        return $rows;
    }
}
