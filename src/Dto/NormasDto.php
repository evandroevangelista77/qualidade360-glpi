<?php

namespace GlpiPlugin\Qualidade360\Dto;

use GlpiPlugin\Qualidade360\Doc;
use GlpiPlugin\Qualidade360\Sgs;
use GlpiPlugin\Qualidade360\Standards;

/** Tela Normas: cobertura das cláusulas (ISO/IEC 20000-1) por documentos, NCs, auditorias e riscos, no ciclo PDCA. */
class NormasDto
{
    public static function build(): array
    {
        $clauses = Standards::clauses();
        $docs = Doc::all();
        $items = ['doc' => $docs, 'nc' => Sgs::all('nc'), 'audit' => Sgs::all('audit'), 'risk' => Sgs::all('risk')];
        $byClause = [];
        foreach (array_keys($items) as $kind) {
            foreach (Standards::linksOf($kind) as $ref => $cids) {
                if (!isset($items[$kind][$ref])) {
                    continue;
                }
                foreach ($cids as $cid) {
                    $byClause[$cid][$kind][] = $ref;
                }
            }
        }
        $rows = [];
        foreach ($clauses as $id => $c) {
            $mine = $byClause[$id] ?? [];
            $dl = array_values(array_map(fn ($i) => ['id' => $i, 'code' => $docs[$i]['code'], 'title' => $docs[$i]['title'], 'status' => $docs[$i]['status'], 'revision' => $docs[$i]['revision_label']], $mine['doc'] ?? []));
            $current = count(array_filter($dl, fn ($d) => $d['status'] === 'vigente'));
            $open = fn (string $k) => array_values(array_filter($mine[$k] ?? [], fn ($i) => $k === 'nc' ? $items['nc'][$i]['status'] !== 'fechada' : true));
            $ncOpen = $open('nc');
            $rows[] = [
                'id' => $id, 'code' => $c['code'], 'title' => $c['title'], 'phase' => $c['phase'], 'standard' => $c['standard'],
                'docs' => $current, 'ncOpen' => count($ncOpen), 'audits' => count($mine['audit'] ?? []), 'risks' => count($mine['risk'] ?? []),
                'state' => $ncOpen ? 'nc' : ($current ? 'coberta' : 'lacuna'),
                'docList' => $dl,
                'ncList' => array_values(array_map(fn ($i) => ['id' => $i, 'code' => $items['nc'][$i]['code'], 'title' => $items['nc'][$i]['title'], 'open' => $items['nc'][$i]['status'] !== 'fechada'], $mine['nc'] ?? [])),
                'auditList' => array_values(array_map(fn ($i) => ['id' => $i, 'code' => $items['audit'][$i]['code'], 'title' => $items['audit'][$i]['title']], $mine['audit'] ?? [])),
                'riskList' => array_values(array_map(fn ($i) => ['id' => $i, 'code' => $items['risk'][$i]['code'], 'title' => $items['risk'][$i]['title']], $mine['risk'] ?? [])),
            ];
        }
        $phases = [];
        foreach (Standards::PHASES as $k => [$label, $color]) {
            $inPhase = array_filter($rows, fn ($r) => $r['phase'] === $k);
            $phases[] = ['key' => $k, 'label' => $label, 'color' => $color, 'total' => count($inPhase), 'covered' => count(array_filter($inPhase, fn ($r) => $r['docs'] > 0)),
                'gaps' => count(array_filter($inPhase, fn ($r) => $r['docs'] === 0)), 'ncOpen' => array_sum(array_column($inPhase, 'ncOpen'))];
        }
        return ['version' => Parts::VERSION, 'phases' => $phases, 'rows' => $rows];
    }
}
