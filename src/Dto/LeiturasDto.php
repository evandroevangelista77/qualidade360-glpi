<?php

namespace GlpiPlugin\Qualidade360\Dto;

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Ack;
use GlpiPlugin\Qualidade360\Catalog;
use GlpiPlugin\Qualidade360\Doc;

/** Minhas leituras: o que falta eu dar ciência e o que já dei. */
class LeiturasDto
{
    public static function build(): array
    {
        $docs = Doc::all();
        $areas = Catalog::areas();
        $procs = Catalog::processes();
        $me = Access::me();
        $pending = Ack::pendingFor($me, $docs);
        $stats = Ack::stats($pending);
        $todo = [];
        foreach ($pending as $id => $d) {
            $todo[] = Parts::doc($d, $stats[$id], $areas, $procs, $me);
        }
        $done = [];
        foreach (Ack::doneBy($me) as $r) {
            $d = $docs[(int) $r['documents_id']] ?? Doc::get((int) $r['documents_id']);
            $rev = Doc::revision((int) $r['revisions_id']);
            if ($d) {
                $done[] = ['id' => (int) $d['id'], 'code' => $d['code'], 'title' => $d['title'], 'revision' => $rev['label'] ?? '', 'readAt' => $r['read_at'], 'current' => (int) $d['revisions_id'] === (int) $r['revisions_id'],
                    'area' => $areas[(int) $d['areas_id']]['name'] ?? 'Sem área'];
            }
        }
        return ['version' => Parts::VERSION, 'todo' => $todo, 'done' => $done];
    }
}
