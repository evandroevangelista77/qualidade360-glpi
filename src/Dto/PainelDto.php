<?php

namespace GlpiPlugin\Qualidade360\Dto;

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Ack;
use GlpiPlugin\Qualidade360\Catalog;
use GlpiPlugin\Qualidade360\Doc;

/** Painel da qualidade: indicadores (cada um abre a gaveta com a lista), visão por área e por processo, e processos por área. */
class PainelDto
{
    public static function build(array $q): array
    {
        $docs = Doc::all();
        $areas = Catalog::areas();
        $procs = Catalog::processes();
        $stats = Ack::stats($docs);
        $me = Access::me();
        $rows = [];
        foreach ($docs as $id => $d) {
            $rows[$id] = Parts::doc($d, $stats[$id], $areas, $procs, $me);
        }
        $vig = array_filter($rows, fn ($r) => $r['status'] === 'vigente');
        $list = fn (callable $f) => array_slice(array_values(array_filter($rows, $f)), 0, 200);
        $obligated = array_sum(array_column($vig, 'obligated'));
        $read = array_sum(array_column($vig, 'read'));
        $pending = array_sum(array_column($vig, 'pending'));
        $kpis = [
            ['key' => 'vigentes', 'label' => 'Documentos vigentes', 'value' => (string) count($vig), 'sub' => count($rows) - count($vig) . ' fora de vigência (rascunho, revisão, obsoleto)', 'color' => '#2f9e44',
                'docs' => $list(fn ($r) => $r['status'] === 'vigente')],
            ['key' => 'vencidos', 'label' => 'Revisão vencida', 'value' => (string) count(array_filter($vig, fn ($r) => $r['review'] === 'vencido')), 'sub' => 'passaram da data de revisão', 'color' => '#e03131',
                'docs' => $list(fn ($r) => $r['review'] === 'vencido')],
            ['key' => 'a_vencer', 'label' => 'Revisão a vencer', 'value' => (string) count(array_filter($vig, fn ($r) => $r['review'] === 'a_vencer')), 'sub' => 'dentro do prazo de aviso', 'color' => '#f08c00',
                'docs' => $list(fn ($r) => $r['review'] === 'a_vencer')],
            ['key' => 'ciencia', 'label' => 'Ciência registrada', 'value' => $obligated ? round(100 * $read / $obligated) . '%' : '—', 'sub' => $read . ' de ' . $obligated . ' leituras obrigatórias', 'color' => '#1c7ed6',
                'docs' => $list(fn ($r) => $r['status'] === 'vigente' && $r['obligated'] > 0 && $r['pending'] === 0)],
            ['key' => 'pendentes', 'label' => 'Leituras pendentes', 'value' => (string) $pending, 'sub' => count(array_filter($vig, fn ($r) => $r['pending'] > 0)) . ' documentos com pendência', 'color' => '#7048e8',
                'docs' => $list(fn ($r) => $r['status'] === 'vigente' && $r['pending'] > 0)],
            ['key' => 'sem_obrigados', 'label' => 'Sem obrigados definidos', 'value' => (string) count(array_filter($vig, fn ($r) => $r['requiresAck'] && !$r['obligated'])), 'sub' => 'exigem ciência, mas ninguém foi indicado', 'color' => '#868e96',
                'docs' => $list(fn ($r) => $r['status'] === 'vigente' && $r['requiresAck'] && !$r['obligated'])],
            ['key' => 'sem_dono', 'label' => 'Sem dono', 'value' => (string) count(array_filter($vig, fn ($r) => !$r['owner'])), 'sub' => 'vigentes sem responsável', 'color' => '#d6336c',
                'docs' => $list(fn ($r) => $r['status'] === 'vigente' && !$r['owner'])],
            ['key' => 'rascunhos', 'label' => 'Em elaboração / revisão', 'value' => (string) count(array_filter($rows, fn ($r) => in_array($r['status'], ['rascunho', 'revisao'], true))), 'sub' => 'ainda não publicados', 'color' => '#0ca678',
                'docs' => $list(fn ($r) => in_array($r['status'], ['rascunho', 'revisao'], true))],
        ];
        return [
            'version' => Parts::VERSION,
            'kpis' => $kpis,
            'byArea' => self::group($rows, 'areaId', 'area', $areas),
            'byProcess' => self::group($rows, 'processId', 'process', $procs),
            'canAll' => Access::canAll(),
            'canEdit' => Access::canEdit(),
        ];
    }

    /** Agrupa os documentos por área ou processo, com contagens e a ciência do grupo. */
    private static function group(array $rows, string $idKey, string $nameKey, array $catalog): array
    {
        $g = [];
        foreach ($rows as $r) {
            $id = $r[$idKey];
            $g[$id] ??= ['id' => $id, 'name' => $r[$nameKey], 'areaId' => 0, 'area' => '', 'total' => 0, 'vigentes' => 0, 'vencidos' => 0, 'rascunhos' => 0, 'obligated' => 0, 'read' => 0, 'docs' => []];
            $g[$id]['total']++;
            $g[$id]['vigentes'] += $r['status'] === 'vigente' ? 1 : 0;
            $g[$id]['vencidos'] += $r['review'] === 'vencido' ? 1 : 0;
            $g[$id]['rascunhos'] += in_array($r['status'], ['rascunho', 'revisao'], true) ? 1 : 0;
            if ($r['status'] === 'vigente') {
                $g[$id]['obligated'] += $r['obligated'];
                $g[$id]['read'] += $r['read'];
            }
            if (count($g[$id]['docs']) < 200) {
                $g[$id]['docs'][] = $r;
            }
            if ($idKey === 'processId') {
                $g[$id]['areaId'] = (int) ($catalog[$id]['areas_id'] ?? $r['areaId']);
                $g[$id]['area'] = $r['area'];
            }
        }
        foreach ($g as &$x) {
            $x['pct'] = $x['obligated'] ? round(100 * $x['read'] / $x['obligated'], 1) : null;
        }
        unset($x);
        usort($g, fn ($a, $b) => strcmp($a['name'], $b['name']));
        return $g;
    }
}
