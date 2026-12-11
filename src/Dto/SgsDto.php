<?php

namespace GlpiPlugin\Qualidade360\Dto;

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Catalog;
use GlpiPlugin\Qualidade360\AreaFlag;
use GlpiPlugin\Qualidade360\Environment;
use GlpiPlugin\Qualidade360\Standards;
use GlpiPlugin\Qualidade360\Sgs;
use GlpiPlugin\Qualidade360\Ui;

/** Contrato JSON (versão 1) das telas da entrega 2: uma ou mais entidades por tela (ex.: não conformidades + ações). */
class SgsDto
{
    private const COLS = [
        'audit' => [['planned', 'Prevista'], ['done', 'Realizada'], ['ncs', 'NCs geradas']],
        'nc' => [['severity', 'Gravidade'], ['origin', 'Origem'], ['actions', 'Ações']],
        'capa' => [['nc', 'Não conformidade'], ['kind', 'Tipo']],
        'risk' => [['pxi', 'P × I'], ['score', 'Pontos'], ['category', 'Categoria']],
        'indicator' => [['target', 'Meta'], ['last', 'Último valor'], ['period', 'Período']],
    ];

    /** @param string[] $entities */
    public static function build(array $entities): array
    {
        $areas = Catalog::areas();
        $procs = Catalog::processes();
        $users = [];
        foreach (Environment::withRight(READ) as $uid) {
            $users[] = ['value' => (string) $uid, 'label' => Ui::userName($uid)];
        }
        usort($users, fn ($a, $b) => strcmp($a['label'], $b['label']));
        $audits = Sgs::all('audit');
        $ncs = Sgs::all('nc');
        $out = [];
        foreach ($entities as $e) {
            if (in_array($e, Sgs::ENTITIES, true)) {
                $out[] = self::entity($e, $areas, $procs, $ncs);
            }
        }
        $opt = fn (array $rows) => array_values(array_map(fn ($r) => ['value' => (string) $r['id'], 'label' => $r['code'] . ' · ' . $r['title']], $rows));
        return [
            'version' => Parts::VERSION, 'entities' => $out, 'canEdit' => Access::canSgs(), 'canDelete' => Access::canSgs() && Access::canDelete(),
            'areaFlags' => in_array('nc', $entities, true) ? AreaFlag::byArea() : [],
            'options' => ['clause' => Standards::options(), 'user' => $users, 'area' => Parts::named($areas), 'process' => Parts::named($procs), 'audit' => $opt($audits), 'nc' => $opt($ncs)],
        ];
    }

    private static function entity(string $e, array $areas, array $procs, array $ncs): array
    {
        $d = Sgs::def($e);
        $capaBy = [];
        if ($e === 'nc') {
            foreach (Sgs::all('capa') as $c) {
                $capaBy[(int) $c['ncs_id']][] = $c;
            }
        }
        $ncBy = [];
        if ($e === 'audit') {
            foreach ($ncs as $n) {
                $ncBy[(int) $n['audits_id']] = ($ncBy[(int) $n['audits_id']] ?? 0) + 1;
            }
        }
        $fieldOpts = [];
        foreach ($d['fields'] as $f) {
            if ($f[2] === 'select') {
                $fieldOpts[$f[0]] = array_column($f[5], 'label', 'value');
            }
        }
        $links = in_array($e, ['nc', 'audit', 'risk'], true) ? Standards::linksOf($e) : [];
        $rows = [];
        foreach (Sgs::all($e) as $r) {
            $cells = [];
            $extra = [];
            $group = (string) ($r['status'] ?? '');
            $color = $d['status'][$group][1] ?? '#868e96';
            $statusLabel = $d['status'][$group][0] ?? '';
            switch ($e) {
                case 'audit':
                    $cells = ['planned' => Ui::date($r['planned_date']), 'done' => Ui::date($r['done_date']), 'ncs' => (string) ($ncBy[(int) $r['id']] ?? 0)];
                    break;
                case 'nc':
                    $list = $capaBy[(int) $r['id']] ?? [];
                    $open = count(array_filter($list, fn ($c) => $c['status'] === 'aberta'));
                    $cells = ['severity' => $fieldOpts['severity'][$r['severity']] ?? $r['severity'], 'origin' => $fieldOpts['origin'][$r['origin']] ?? $r['origin'],
                        'actions' => $list ? ($open . ' aberta(s) de ' . count($list)) : 'nenhuma'];
                    $flag = $r['status'] !== 'fechada' ? AreaFlag::forNc($r) : null;
                    $extra = ['flag' => $flag, 'capas' => array_map(fn ($c) => ['id' => (int) $c['id'], 'code' => $c['code'], 'text' => (string) $c['description'], 'status' => Sgs::def('capa')['status'][$c['status']][0] ?? $c['status'], 'due' => $c['due_date']], $list)];
                    break;
                case 'capa':
                    $cells = ['nc' => isset($ncs[(int) $r['ncs_id']]) ? $ncs[(int) $r['ncs_id']]['code'] : '—', 'kind' => $fieldOpts['kind'][$r['kind']] ?? $r['kind']];
                    break;
                case 'risk':
                    $group = $r['level'];
                    $color = Sgs::LEVELS[$group][1];
                    $statusLabel = $d['status'][$r['status']][0] ?? $r['status'];
                    $cells = ['pxi' => $r['probability'] . ' × ' . $r['impact'], 'score' => (string) $r['score'], 'category' => $fieldOpts['category'][$r['category']] ?? $r['category']];
                    break;
                case 'indicator':
                    $vals = Sgs::values((int) $r['id'], 12);
                    $last = $vals[0] ?? null;
                    $group = Sgs::indicatorState($r, $last);
                    [$statusLabel, $color] = ['ok' => ['Na meta', '#2f9e44'], 'fora' => ['Fora da meta', '#c92a2a'], 'sem' => ['Sem medição', '#868e96']][$group];
                    $unit = $r['unit'] ? ' ' . $r['unit'] : '';
                    $cells = ['target' => ($r['direction'] === 'menor' ? '≤ ' : '≥ ') . (float) $r['target'] . $unit, 'last' => $last ? (float) $last['value'] . $unit : '—', 'period' => $last['period'] ?? '—'];
                    $extra = ['series' => array_map(fn ($v) => ['period' => $v['period'], 'value' => (float) $v['value'], 'note' => $v['note']], $vals)];
                    break;
            }
            $values = [];
            foreach ($d['fields'] as $f) {
                $values[$f[0]] = (string) ($r[$f[0]] ?? '');
            }
            $rows[] = [
                'id' => (int) $r['id'], 'code' => $r['code'], 'title' => (string) $r[$d['title']], 'group' => $group, 'color' => $color, 'statusLabel' => $statusLabel,
                'overdue' => Sgs::overdue($e, $r), 'due' => $d['due'] ? ($r[$d['due']] ?? null) : null, 'owner' => Ui::person((int) ($r['users_id_owner'] ?? 0)),
                'area' => $areas[(int) ($r['areas_id'] ?? 0)]['name'] ?? '', 'process' => $procs[(int) ($r['processes_id'] ?? 0)]['name'] ?? '',
                'cells' => $cells, 'values' => $values, 'extra' => $extra, 'clauses' => array_map('strval', $links[(int) $r['id']] ?? []),
            ];
        }
        return [
            'key' => $e, 'label' => $d['label'], 'plural' => $d['plural'], 'dueLabel' => ['audit' => 'Prevista', 'nc' => 'Prazo', 'capa' => 'Prazo', 'risk' => 'Próxima análise', 'indicator' => ''][$e],
            'columns' => array_map(fn ($c) => ['key' => $c[0], 'label' => $c[1]], self::COLS[$e]),
            'fields' => array_map(fn ($f) => ['key' => $f[0], 'label' => $f[1], 'type' => $f[2], 'span' => $f[3] ?? null, 'required' => !empty($f[4]), 'options' => $f[5] ?? null], $d['fields']),
            'groups' => self::groups($e, $d), 'kpis' => self::kpis($e, $rows), 'rows' => $rows,
        ];
    }

    /** Ordem e cor dos grupos da tabela. */
    private static function groups(string $e, array $d): array
    {
        if ($e === 'risk') {
            return array_values(array_map(fn ($k) => ['key' => $k, 'label' => Sgs::LEVELS[$k][0], 'color' => Sgs::LEVELS[$k][1]], ['critico', 'alto', 'medio', 'baixo']));
        }
        if ($e === 'indicator') {
            return [['key' => 'fora', 'label' => 'Fora da meta', 'color' => '#c92a2a'], ['key' => 'ok', 'label' => 'Na meta', 'color' => '#2f9e44'], ['key' => 'sem', 'label' => 'Sem medição', 'color' => '#868e96']];
        }
        return array_values(array_map(fn ($k, $v) => ['key' => $k, 'label' => $v[0], 'color' => $v[1]], array_keys($d['status']), array_values($d['status'])));
    }

    /** Indicadores de topo; cada um filtra a tabela (filter = grupo, "overdue", "open" ou "major"). */
    private static function kpis(string $e, array $rows): array
    {
        $n = fn (callable $f) => (string) count(array_filter($rows, $f));
        $g = fn (string ...$keys) => fn ($r) => in_array($r['group'], $keys, true);
        $k = fn ($label, $value, $color, $filter, $sub) => compact('label', 'value', 'color', 'filter', 'sub');
        $late = fn ($sub) => $k('Atrasadas', $n(fn ($r) => $r['overdue']), '#c92a2a', 'overdue', $sub);
        return match ($e) {
            'audit' => [$k('Planejadas', $n($g('planejada')), '#1c7ed6', 'planejada', 'ainda não começaram'), $k('Em andamento', $n($g('em_andamento')), '#f08c00', 'em_andamento', 'em execução'),
                $late('passaram da data prevista'), $k('Concluídas', $n($g('concluida')), '#2f9e44', 'concluida', 'com resultado registrado')],
            'nc' => [$k('Abertas', $n(fn ($r) => $r['group'] !== 'fechada'), '#e03131', 'open', 'ainda sem fechamento'), $late('passaram do prazo'),
                $k('Leitura pendente', $n(fn ($r) => $r['group'] !== 'fechada' && ($r['extra']['flag']['state'] ?? '') === 'pendente'), '#c92a2a', 'flag', 'a área ainda não leu os documentos'), $k('Fechadas', $n($g('fechada')), '#2f9e44', 'fechada', 'com eficácia verificada')],
            'capa' => [$k('Abertas', $n($g('aberta')), '#f08c00', 'aberta', 'em andamento'), $late('passaram do prazo'), $k('Concluídas', $n($g('concluida')), '#2f9e44', 'concluida', 'executadas')],
            'risk' => [$k('Críticos', $n($g('critico')), '#c92a2a', 'critico', 'pontuação 15 ou mais'), $k('Altos', $n($g('alto')), '#e8590c', 'alto', 'pontuação 10 a 14'),
                $k('Em tratamento', $n(fn ($r) => $r['values']['status'] === 'em_tratamento'), '#f08c00', 'treating', 'com plano em andamento'), $k('Análise vencida', $n(fn ($r) => $r['overdue']), '#7048e8', 'overdue', 'passou da data de análise')],
            'indicator' => [$k('Na meta', $n($g('ok')), '#2f9e44', 'ok', 'última medição dentro da meta'), $k('Fora da meta', $n($g('fora')), '#c92a2a', 'fora', 'precisam de ação'), $k('Sem medição', $n($g('sem')), '#868e96', 'sem', 'nunca medidos')],
            default => [],
        };
    }
}
