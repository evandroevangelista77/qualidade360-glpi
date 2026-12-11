<?php

namespace GlpiPlugin\Qualidade360\Dto;

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Ack;
use GlpiPlugin\Qualidade360\Catalog;
use GlpiPlugin\Qualidade360\Content;
use GlpiPlugin\Qualidade360\Doc;

/** Lista de documentos (Tabela principal) com filtros; o React agrupa por área, tipo ou situação. */
class DocumentosDto
{
    public static function build(array $q): array
    {
        $docs = Doc::all();
        $areas = Catalog::areas();
        $procs = Catalog::processes();
        $stats = Ack::stats($docs);
        $me = Access::me();
        $text = mb_strtolower(trim((string) ($q['q'] ?? '')));
        $rows = [];
        $inText = $text !== '' ? Content::search($text, array_keys($docs)) : [];
        foreach ($docs as $id => $d) {
            $r = Parts::doc($d, $stats[$id], $areas, $procs, $me);
            if ($text !== '') {
                $meta = str_contains(mb_strtolower($r['code'] . ' ' . $r['title'] . ' ' . $r['process']), $text);
                if (!$meta && !isset($inText[$id])) {
                    continue;
                }
                $r['snippet'] = $meta ? '' : $inText[$id];
            }
            foreach (['type' => 'type', 'status' => 'status', 'area' => 'areaId', 'process' => 'processId'] as $param => $field) {
                $want = (string) ($q[$param] ?? '');
                if ($want !== '' && (string) $r[$field] !== $want) {
                    continue 2;
                }
            }
            $review = (string) ($q['review'] ?? '');
            if ($review !== '' && $r['review'] !== $review) {
                continue;
            }
            if (($q['pending'] ?? '') === '1' && !$r['pending']) {
                continue;
            }
            $rows[] = $r;
        }
        return [
            'version' => Parts::VERSION,
            'rows' => $rows,
            'options' => [
                'types' => Parts::options(Doc::TYPES), 'statuses' => Parts::options(Doc::STATUSES),
                'areas' => Parts::named($areas), 'processes' => Parts::named($procs),
                'reviews' => [['value' => 'vencido', 'label' => 'Vencida'], ['value' => 'a_vencer', 'label' => 'A vencer']],
            ],
            'canCreate' => Access::canEdit(),
        ];
    }
}
