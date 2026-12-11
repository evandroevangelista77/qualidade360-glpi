<?php

namespace GlpiPlugin\Qualidade360;

use GlpiPlugin\Qualidade360\Dto\CienciaDto;

/** Exportação da ciência como evidência de auditoria: uma linha por documento, revisão e pessoa. CSV com ";" e BOM (o Excel abre direto). */
class Export
{
    public const HEAD = ['Código', 'Documento', 'Tipo', 'Área', 'Processo', 'Revisão', 'Vigência', 'Pessoa', 'Situação', 'Data da ciência', 'IP', 'Como'];

    /** @return array<int,array<int,string>> */
    public static function rows(array $q): array
    {
        [$docs, $stats, $areas, $procs] = CienciaDto::scope($q);
        $reads = Ack::reads($docs);
        $out = [];
        foreach ($docs as $id => $d) {
            $base = [$d['code'], $d['title'], Doc::TYPES[$d['doc_type']][0] ?? '', $areas[(int) $d['areas_id']]['name'] ?? '', $procs[(int) $d['processes_id']]['name'] ?? '', $d['revision_label'], Ui::date($d['effective_date'])];
            $mine = array_filter($reads[$id] ?? [], fn ($r) => (int) $r['revisions_id'] === (int) $d['revisions_id']);
            foreach ($stats[$id]['ids'] as $uid) {
                $r = $mine[$uid] ?? null;
                $out[] = array_merge($base, [Ui::userName($uid), $r ? 'Leu' : 'Pendente', $r ? Ui::dateTime($r['read_at']) : '', $r['ip'] ?? '', $r['method'] ?? '']);
            }
            foreach ($mine as $uid => $r) {
                if (!in_array($uid, $stats[$id]['ids'], true)) {
                    $out[] = array_merge($base, [Ui::userName($uid), 'Leu (não obrigado)', Ui::dateTime($r['read_at']), $r['ip'], $r['method']]);
                }
            }
        }
        return $out;
    }

    public static function csv(array $q): string
    {
        $cell = fn (string $v) => '"' . str_replace('"', '""', preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v) . '"';
        $lines = [implode(';', array_map($cell, self::HEAD))];
        foreach (self::rows($q) as $r) {
            $lines[] = implode(';', array_map($cell, $r));
        }
        return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
    }
}
