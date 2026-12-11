<?php

namespace GlpiPlugin\Qualidade360;

use GlpiPlugin\Escalations\Api;

/**
 * Exposição ao plugin Escalations (só se ativo; nunca quebra o Qualidade 360):
 *  - revisao_vencida: documento vigente com a próxima revisão chegando (aviso ao dono) ou vencida;
 *  - ciencia_pendente: documento publicado com obrigados que ainda não deram ciência dentro do prazo.
 */
class Escalate
{
    /** Desliga avisos/escalonamento (carga de dados de demonstração). */
    public static bool $mute = false;

    public const TYPES = ['revisao_vencida', 'ciencia_pendente'];
    public const SGS_TYPES = ['audit' => 'auditoria_prazo', 'nc' => 'nc_prazo', 'capa' => 'capa_atrasada', 'risk' => 'risco_critico', 'indicator' => 'indicador_fora'];

    public static function on(): bool
    {
        return !self::$mute && Settings::get('escalate') === '1' && class_exists(Api::class) && Api::available();
    }

    public static function sync(int $id): void
    {
        if (!self::on()) {
            return;
        }
        try {
            $d = Doc::get($id);
            if (!$d) {
                foreach (self::TYPES as $type) {
                    Api::resolve('qualidade360', $type, (string) $id, 'Documento removido');
                }
                return;
            }
            $key = (string) $id;
            $base = ['plugin' => 'qualidade360', 'key' => $key, 'entities_id' => (int) $d['entities_id'], 'url' => '/plugins/qualidade360/front/documento.php?id=' . $id,
                'facts' => array_filter(['Código' => $d['code'], 'Documento' => $d['title'], 'Revisão' => $d['revision_label'], 'Dono' => Ui::userName((int) $d['users_id_owner']),
                    'Próxima revisão' => Ui::date($d['next_review'])])];
            $active = [];
            if ($d['status'] === 'vigente' && $d['next_review']) {
                $active[] = 'revisao_vencida';
                $start = $d['effective_date'] ?: $d['date_creation'];
                Api::track($base + ['type' => 'revisao_vencida', 'label' => 'Revisão de documento', 'severity' => 2,
                    'title' => 'Revisão do documento ' . $d['code'] . ' · ' . $d['title'],
                    'summary' => 'A revisão periódica vence em ' . Ui::date($d['next_review']) . '.',
                    'start_at' => date('Y-m-d 00:00:00', strtotime((string) $start)), 'due_at' => $d['next_review'] . ' 23:59:59', 'warn_pct' => 90,
                    'warn_users' => array_values(array_filter([(int) $d['users_id_owner']]))]);
            }
            if ($d['status'] === 'vigente' && $d['requires_ack'] && $d['effective_date']) {
                $s = Ack::stats([$id => $d])[$id];
                if ($s['pending']) {
                    $active[] = 'ciencia_pendente';
                    $due = date('Y-m-d 23:59:59', strtotime($d['effective_date'] . ' +' . max(1, Settings::int('ack_days')) . ' days'));
                    Api::track($base + ['type' => 'ciencia_pendente', 'label' => 'Ciência de documento pendente', 'severity' => 2,
                        'title' => 'Ciência pendente em ' . $d['code'] . ' · ' . $d['title'],
                        'summary' => count($s['pending']) . ' de ' . $s['obligated'] . ' pessoas ainda não deram ciência da ' . $d['revision_label'] . '.',
                        'start_at' => $d['effective_date'] . ' 00:00:00', 'due_at' => $due, 'warn_pct' => 80, 'warn_users' => array_slice($s['pending'], 0, 50)]);
                }
            }
            foreach (array_diff(self::TYPES, $active) as $type) {
                Api::resolve('qualidade360', $type, $key, 'Situação do documento: ' . (Doc::STATUSES[$d['status']][0] ?? $d['status']));
            }
        } catch (\Throwable $e) {
            \Toolbox::logInFile('qualidade360', 'Escalate::sync: ' . $e->getMessage() . "\n");
        }
    }


    /** Auditoria, não conformidade, ação CAPA, risco crítico ou indicador fora da meta → Escalations (resolve quando o problema acaba). */
    public static function syncSgs(string $e, int $id, bool $gone = false): void
    {
        if (!self::on() || !isset(self::SGS_TYPES[$e])) {
            return;
        }
        $type = self::SGS_TYPES[$e];
        $key = (string) $id;
        try {
            $r = $gone ? null : Sgs::get($e, $id);
            if (!$r) {
                Api::resolve('qualidade360', $type, $key, 'Registro removido');
                return;
            }
            $d = Sgs::def($e);
            $url = '/plugins/qualidade360/front/' . $d['page'] . '.php';
            $title = $r['code'] . ' · ' . trim((string) ($r[$d['title']] ?? ''));
            $title = mb_strlen($title) > 120 ? mb_substr($title, 0, 117) . '...' : $title;
            $base = ['plugin' => 'qualidade360', 'type' => $type, 'key' => $key, 'entities_id' => (int) $r['entities_id'], 'url' => $url,
                'facts' => array_filter(['Código' => $r['code'], 'Responsável' => Ui::userName((int) ($r['users_id_owner'] ?? 0))])];
            $owner = array_values(array_filter([(int) ($r['users_id_owner'] ?? 0)]));
            $active = false;
            switch ($e) {
                case 'audit':
                    if ($r['planned_date'] && in_array($r['status'], ['planejada', 'em_andamento'], true)) {
                        $active = true;
                        Api::track($base + ['label' => 'Auditoria interna no prazo', 'severity' => 2, 'title' => 'Auditoria ' . $title, 'summary' => 'Prevista para ' . Ui::date($r['planned_date']) . '.',
                            'start_at' => substr((string) $r['date_creation'], 0, 10) . ' 00:00:00', 'due_at' => $r['planned_date'] . ' 23:59:59', 'warn_pct' => 90, 'warn_users' => $owner]);
                    }
                    break;
                case 'nc':
                    // sinalizador por área: NC aberta e quem devia ter lido os documentos da área ainda não leu
                    $flag = $r['status'] !== 'fechada' ? AreaFlag::forNc($r) : null;
                    if ($flag && $flag['state'] === 'pendente') {
                        Api::escalate(['type' => 'nc_leitura_area', 'label' => 'Leitura pendente na área da NC', 'severity' => 3, 'title' => 'NC ' . $title . ': leitura pendente na área',
                            'summary' => $flag['pendingPeople'] . ' pessoa(s) ainda não leram ' . $flag['docsPending'] . ' documento(s) da área.'] + $base);
                    } else {
                        Api::resolve('qualidade360', 'nc_leitura_area', $key, 'Leitura da área em dia ou NC fechada');
                    }
                    if ($r['due_date'] && $r['status'] !== 'fechada') {
                        $active = true;
                        Api::track($base + ['label' => 'Tratamento de não conformidade', 'severity' => $r['severity'] === 'maior' ? 3 : 2, 'title' => 'Não conformidade ' . $title,
                            'summary' => 'Prazo para tratar: ' . Ui::date($r['due_date']) . '.', 'start_at' => substr((string) $r['date_creation'], 0, 10) . ' 00:00:00',
                            'due_at' => $r['due_date'] . ' 23:59:59', 'warn_pct' => 80, 'warn_users' => $owner]);
                    }
                    break;
                case 'capa':
                    if ($r['due_date'] && $r['status'] === 'aberta') {
                        $active = true;
                        Api::track($base + ['label' => 'Ação CAPA no prazo', 'severity' => 2, 'title' => 'Ação CAPA ' . $title, 'summary' => 'Prazo: ' . Ui::date($r['due_date']) . '.',
                            'start_at' => substr((string) $r['date_creation'], 0, 10) . ' 00:00:00', 'due_at' => $r['due_date'] . ' 23:59:59', 'warn_pct' => 80, 'warn_users' => $owner]);
                    }
                    break;
                case 'risk':
                    if ($r['level'] === 'critico' && in_array($r['status'], ['identificado', 'em_tratamento'], true)) {
                        $active = true;
                        Api::escalate($base + ['label' => 'Risco crítico', 'severity' => 4, 'title' => 'Risco crítico ' . $title,
                            'summary' => 'Probabilidade ' . $r['probability'] . ' × impacto ' . $r['impact'] . ' = ' . $r['score'] . '. Situação: ' . (Sgs::def('risk')['status'][$r['status']][0] ?? $r['status']) . '.']);
                    }
                    break;
                case 'indicator':
                    $last = Sgs::values($id, 1)[0] ?? null;
                    if (Sgs::indicatorState($r, $last) === 'fora') {
                        $active = true;
                        Api::escalate($base + ['label' => 'Indicador fora da meta', 'severity' => 3, 'title' => 'Indicador fora da meta: ' . $title,
                            'summary' => 'Último valor ' . (float) $last['value'] . ' ' . $r['unit'] . ' (' . $last['period'] . ') contra meta ' . (float) $r['target'] . ' ' . $r['unit'] . '.']);
                    }
                    break;
            }
            if (!$active) {
                Api::resolve('qualidade360', $type, $key, 'Situação regularizada');
            }
        } catch (\Throwable $ex) {
            \Toolbox::logInFile('qualidade360', 'Escalate::syncSgs: ' . $ex->getMessage() . "\n");
        }
    }

    public static function syncAll(): int
    {
        global $DB;
        $n = 0;
        foreach ($DB->request(['SELECT' => ['id'], 'FROM' => Doc::getTable(), 'WHERE' => ['status' => 'vigente']]) as $r) {
            self::sync((int) $r['id']);
            $n++;
        }
        return $n;
    }

    public const POLICY_NAME = 'Qualidade 360 · Documentos';

    /**
     * Hierarquia padrão no Escalations para os alertas do Qualidade 360 (sem regra, o Escalations não aciona ninguém):
     * nível 1 donos da qualidade (direito Publicar), nível 2 quem vê tudo. Só cria se nenhuma outra regra ativa já atende o plugin.
     * @return int id da hierarquia (0 = sem Escalations ou sem pessoas)
     */
    public static function ensurePolicy(): int
    {
        if (!class_exists(\GlpiPlugin\Escalations\Policy::class) || !class_exists(Api::class) || !Api::available()) {
            return 0;
        }
        global $DB;
        $P = \GlpiPlugin\Escalations\Policy::class;
        $pid = (int) Settings::get('esc_policy', '0');
        if ($pid && !$P::get($pid)) {
            $pid = 0;
        }
        if (!$pid && $DB->request(['FROM' => $P::RULES, 'WHERE' => ['is_active' => 1, 'source' => 'plugin', 'plugin_key' => 'qualidade360']])->current()) {
            return 0; // o administrador já montou a própria hierarquia
        }
        $quality = Environment::withRight(Access::PUBLISH);
        $all = array_values(array_diff(Environment::withRight(Access::ALL), $quality));
        $levels = array_values(array_filter([['Gestão da qualidade', 60, $quality], ['Gestão superior', 240, $all]], fn ($l) => $l[2]));
        if (!$levels) {
            return 0;
        }
        $owner = (int) ($quality[0] ?? $levels[0][2][0]);
        $pid = $P::save(['name' => self::POLICY_NAME, 'area' => 'Qualidade', 'is_active' => 1, 'users_id_owner' => $owner,
            'description' => 'Criada pelo Qualidade 360: revisão de documentos vencendo e ciência pendente.',
            'ack_slo_min' => 240, 'resolve_slo_min' => 2880, 'slo_target' => 90, 'repeat_min' => 1440, 'max_repeats' => 3], $pid);
        $old = array_values($P::levels($pid));
        if (array_column($old, 'name') !== array_column($levels, 0)) {
            foreach ($old as $l) {
                $P::deleteLevel((int) $l['id']);
            }
            $old = [];
        }
        foreach ($levels as $i => [$name, $wait, $users]) {
            $P::saveLevel($pid, ['name' => $name, 'position' => $i + 1, 'wait_min' => $wait, 'channels' => ['popup', 'hub'], 'users' => $users], (int) ($old[$i]['id'] ?? 0));
        }
        $ruleId = 0;
        foreach ($P::rules($pid) as $r) {
            if ($r['plugin_key'] === 'qualidade360') {
                $ruleId = (int) $r['id'];
            }
        }
        $P::saveRule($pid, ['name' => 'Qualidade 360: revisão e ciência', 'source' => 'plugin', 'plugin_type' => 'qualidade360|', 'severity_min' => 1, 'sla_pct' => 100, 'is_active' => 1], $ruleId);
        Settings::set(['esc_policy' => (string) $pid]);
        return $pid;
    }
}
