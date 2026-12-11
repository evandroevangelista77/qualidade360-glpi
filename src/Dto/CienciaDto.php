<?php

namespace GlpiPlugin\Qualidade360\Dto;

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Ack;
use GlpiPlugin\Qualidade360\Catalog;
use GlpiPlugin\Qualidade360\Doc;
use GlpiPlugin\Qualidade360\Ui;

/** Controle de ciência: por documento e por pessoa (quem ainda não leu). Só para quem tem "Ver a ciência de todos". */
class CienciaDto
{
    /** Documentos vigentes com ciência obrigatória, já filtrados. @return array{0:array,1:array,2:array,3:array} [docs, stats, areas, procs] */
    public static function scope(array $q): array
    {
        $areas = Catalog::areas();
        $procs = Catalog::processes();
        $docs = array_filter(Doc::all(), function ($d) use ($q) {
            if ($d['status'] !== 'vigente' || !$d['requires_ack']) {
                return false;
            }
            foreach (['area' => 'areas_id', 'process' => 'processes_id', 'type' => 'doc_type'] as $param => $col) {
                $want = (string) ($q[$param] ?? '');
                if ($want !== '' && (string) $d[$col] !== $want) {
                    return false;
                }
            }
            return true;
        });
        return [$docs, Ack::stats($docs), $areas, $procs];
    }

    public static function build(array $q): array
    {
        [$docs, $stats, $areas, $procs] = self::scope($q);
        $me = Access::me();
        $rows = [];
        $people = [];
        foreach ($docs as $id => $d) {
            $s = $stats[$id];
            $r = Parts::doc($d, $s, $areas, $procs, $me);
            if (($q['only'] ?? '') === 'pending' && !$r['pending']) {
                continue;
            }
            $rows[] = $r;
            foreach ($s['ids'] as $uid) {
                $people[$uid] ??= ['id' => $uid, 'name' => Ui::userName($uid), 'total' => 0, 'pending' => 0, 'docs' => []];
                $people[$uid]['total']++;
            }
            foreach ($s['pending'] as $uid) {
                $people[$uid]['pending']++;
                if (count($people[$uid]['docs']) < 100) {
                    $people[$uid]['docs'][] = ['id' => (int) $id, 'code' => $d['code'], 'title' => $d['title'], 'revision' => $d['revision_label'], 'since' => $d['effective_date']];
                }
            }
        }
        $people = array_values($people);
        usort($people, fn ($a, $b) => [$b['pending'], $a['name']] <=> [$a['pending'], $b['name']]);
        if (($q['only'] ?? '') === 'pending') {
            $people = array_values(array_filter($people, fn ($p) => $p['pending'] > 0));
        }
        return ['version' => Parts::VERSION, 'rows' => $rows, 'people' => $people,
            'options' => ['areas' => Parts::named($areas), 'processes' => Parts::named($procs), 'types' => Parts::options(Doc::TYPES)]];
    }
}
