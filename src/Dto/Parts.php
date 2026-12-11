<?php

namespace GlpiPlugin\Qualidade360\Dto;

use GlpiPlugin\Qualidade360\Ack;
use GlpiPlugin\Qualidade360\Doc;
use GlpiPlugin\Qualidade360\Ui;

/** Pedaços comuns dos contratos JSON (versão 1): linha de documento, pessoa e opções. */
class Parts
{
    public const VERSION = 1;

    /**
     * Linha de documento para listas e gavetas.
     * @param array $s resumo de ciência de Ack::stats para este documento
     */
    public static function doc(array $d, array $s, array $areas, array $procs, int $me): array
    {
        $type = Doc::TYPES[$d['doc_type']] ?? Doc::TYPES['outro'];
        $status = Doc::STATUSES[$d['status']] ?? Doc::STATUSES['rascunho'];
        return [
            'id' => (int) $d['id'], 'code' => $d['code'], 'title' => $d['title'],
            'type' => $d['doc_type'], 'typeLabel' => $type[0], 'typeColor' => $type[1],
            'status' => $d['status'], 'statusLabel' => $status[0], 'statusColor' => $status[1],
            'review' => Doc::review($d), 'nextReview' => $d['next_review'], 'effective' => $d['effective_date'], 'revision' => $d['revision_label'],
            'areaId' => (int) $d['areas_id'], 'area' => $areas[(int) $d['areas_id']]['name'] ?? 'Sem área',
            'processId' => (int) $d['processes_id'], 'process' => $procs[(int) $d['processes_id']]['name'] ?? 'Sem processo',
            'owner' => Ui::person((int) $d['users_id_owner']), 'approver' => Ui::person((int) $d['users_id_approver']),
            'requiresAck' => (bool) $d['requires_ack'], 'obligated' => $s['obligated'], 'read' => $s['read'], 'pending' => count($s['pending']),
            'pct' => Ack::pct($s), 'source' => $d['source'],
            'mePending' => $me && in_array($me, $s['pending'], true),
        ];
    }

    public static function options(array $map): array
    {
        return Ui::options($map);
    }

    /** [id => linha com 'name'] → opções. */
    public static function named(array $rows): array
    {
        return array_values(array_map(fn ($r) => ['value' => (string) $r['id'], 'label' => (string) $r['name']], $rows));
    }
}
