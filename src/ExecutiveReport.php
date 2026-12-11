<?php

namespace GlpiPlugin\Qualidade360;

use GlpiPlugin\Qualidade360\Dto\CienciaDto;

/**
 * Relatório de ciência e vigência em PDF (A4): capa, resumo, ciência por área, por documento e pendências por pessoa.
 * Logo da OAK na faixa do topo de todas as páginas; rodapé com data, usuário, confidencialidade e "Página x de y" (ReportPdf).
 * Serve de evidência em auditoria: o PDF traz a hora da emissão e quem o emitiu.
 */
class ExecutiveReport
{
    private ReportPdf $p;

    public static function pdf(array $q, string $author): string
    {
        return (new self())->build($q, $author);
    }

    private function __construct()
    {
        $this->p = new ReportPdf('P', 'mm', 'A4', true, 'UTF-8');
        $f = dirname(__DIR__) . '/public/img/oak-tree.png';
        $bytes = is_file($f) ? @file_get_contents($f) : false;
        if ($bytes && ($info = @getimagesizefromstring($bytes))) {
            $this->p->logoData = $bytes;
            $this->p->logoRatio = $info[0] / max(1, $info[1]);
        }
    }

    public static function t($v): string
    {
        $s = str_replace(['→', '≥', '≤', '−', '×', '·'], ['>', '>=', '<=', '-', 'x', '-'], (string) $v);
        return htmlspecialchars((string) preg_replace('/[^\x{0009}\x{000A}\x{0020}-\x{00FF}\x{2013}\x{2014}\x{2022}\x{2026}]/u', '', $s), ENT_QUOTES);
    }

    public static function pct(?float $v): string
    {
        return $v === null ? '-' : round($v) . '%';
    }

    private function build(array $q, string $author): string
    {
        $p = $this->p;
        $gen = date('d/m/Y H:i');
        $data = CienciaDto::build($q);
        $rows = $data['rows'];
        $obligated = array_sum(array_column($rows, 'obligated'));
        $read = array_sum(array_column($rows, 'read'));
        $p->SetCreator('Qualidade 360');
        $p->SetAuthor($author);
        $p->SetTitle('Relatório de ciência de documentos');
        $p->SetMargins(14, 28, 14);
        $p->SetAutoPageBreak(true, 18);
        $p->footerText = 'Oakmont Group · Qualidade 360 · ' . $gen . ' · ' . $author . ' · Confidencial';
        $p->headerRight = 'Ciência de documentos · ' . date('d/m/Y');

        // capa
        $p->AddPage();
        $p->SetAutoPageBreak(false);
        $p->SetFillColor(...ReportPdf::NAVY);
        $p->Rect(0, 0, 210, 297, 'F');
        $p->SetFillColor(47, 158, 68);
        $p->Rect(0, 0, 210, 3, 'F');
        if ($p->logoData !== null) {
            $h = 60;
            $p->Image('@' . $p->logoData, 105 - $h * $p->logoRatio / 2, 44, $h * $p->logoRatio, $h, 'PNG', '', '', false, 300);
        }
        $cover = [[124, 'OAKMONT GROUP', 13, 'B', [148, 163, 184]], [146, 'Relatório de Ciência', 30, 'B', [255, 255, 255]], [163, 'Documentos do Sistema de Gestão', 20, '', [255, 255, 255]],
            [182, 'Quem leu, quem falta e onde estão as pendências', 10.5, '', [148, 163, 184]], [244, count($rows) . ' documentos vigentes com ciência obrigatória', 10, 'B', [203, 213, 225]],
            [251, 'Preparado por ' . $author . ' em ' . $gen, 9, '', [148, 163, 184]], [280, 'Documento confidencial · uso interno · Qualidade 360', 8, '', [100, 116, 139]]];
        foreach ($cover as [$y, $txt, $size, $style, $color]) {
            $p->SetFont('helvetica', $style, $size);
            $p->SetTextColor(...$color);
            $p->SetXY(14, $y);
            $p->Cell(182, 8, html_entity_decode(self::t($txt), ENT_QUOTES), 0, 0, 'C');
        }
        $p->SetAutoPageBreak(true, 18);

        $css = '<style>h1{color:#0f172a;font-size:16pt;} h2{color:#2f9e44;font-size:12pt;} td,th{font-size:8.5pt;} th{background-color:#0f172a;color:#ffffff;font-weight:bold;}
            .k{font-size:8pt;color:#64748b;} .v{font-size:15pt;font-weight:bold;color:#0f172a;} .n{color:#64748b;font-size:8.5pt;}</style>';
        $kpi = fn ($l, $v, $h) => '<td style="border:1px solid #cbd5e1;border-left:3px solid #2f9e44;"><span class="k">' . self::t($l) . '</span><br><span class="v">' . self::t($v) . '</span><br><span class="n">' . self::t($h) . '</span></td>';
        $table = function (array $head, array $body, array $w) {
            $h = '<table cellpadding="4" cellspacing="0" border="0"><tr>';
            foreach ($head as $i => $c) {
                $h .= '<th width="' . $w[$i] . '%">' . self::t($c) . '</th>';
            }
            $h .= '</tr>';
            foreach ($body as $j => $r) {
                $h .= '<tr' . ($j % 2 ? ' style="background-color:#f1f5f9;"' : '') . '>';
                foreach ($r as $i => $c) {
                    $h .= '<td width="' . $w[$i] . '%">' . self::t($c) . '</td>';
                }
                $h .= '</tr>';
            }
            return $h . (!$body ? '<tr><td colspan="' . count($head) . '">Sem dados.</td></tr>' : '') . '</table>';
        };

        $p->AddPage();
        $p->SetTextColor(15, 23, 42);
        $pendingDocs = count(array_filter($rows, fn ($r) => $r['pending'] > 0));
        $html = $css . '<h1>Resumo</h1><p class="n">Situação em ' . $gen . '. Só entram documentos vigentes que exigem ciência.</p>'
            . '<table cellpadding="6" cellspacing="4"><tr>'
            . $kpi('Documentos', (string) count($rows), $pendingDocs . ' com pendência') . $kpi('Leituras feitas', $read . ' de ' . $obligated, 'revisão vigente de cada documento')
            . $kpi('Ciência geral', self::pct($obligated ? 100 * $read / $obligated : null), 'meta: 100%') . '</tr></table>';

        // por área
        $byArea = [];
        foreach ($rows as $r) {
            $a = &$byArea[$r['area']];
            $a ??= ['n' => 0, 'ob' => 0, 'rd' => 0];
            $a['n']++;
            $a['ob'] += $r['obligated'];
            $a['rd'] += $r['read'];
            unset($a);
        }
        ksort($byArea);
        $html .= '<h2>1. Ciência por área</h2>' . $table(['Área', 'Documentos', 'Obrigados', 'Leram', 'Ciência'],
            array_map(fn ($k, $a) => [$k, $a['n'], $a['ob'], $a['rd'], self::pct($a['ob'] ? 100 * $a['rd'] / $a['ob'] : null)], array_keys($byArea), array_values($byArea)), [36, 16, 16, 16, 16]);
        $p->writeHTML($html, true, false, true, false, '');

        $sorted = $rows;
        usort($sorted, fn ($a, $b) => [$a['area'], $a['code']] <=> [$b['area'], $b['code']]);
        $html = $css . '<h2>2. Por documento</h2>' . $table(['Código', 'Documento', 'Rev.', 'Obrig.', 'Leram', 'Pend.', 'Ciência'],
            array_map(fn ($r) => [$r['code'], $r['title'], $r['revision'], $r['obligated'], $r['read'], $r['pending'], self::pct($r['pct'])], $sorted), [12, 42, 8, 9, 9, 9, 11]);
        $people = array_slice(array_values(array_filter($data['people'], fn ($x) => $x['pending'] > 0)), 0, 60);
        $html .= '<h2>3. Pessoas com mais pendências</h2>' . $table(['Pessoa', 'Pendentes', 'Obrigada em', 'Cumprimento'],
            array_map(fn ($x) => [$x['name'], $x['pending'], $x['total'], self::pct($x['total'] ? 100 * ($x['total'] - $x['pending']) / $x['total'] : null)], $people), [46, 16, 16, 16]);
        $p->writeHTML($html, true, false, true, false, '');

        $html = $css . '<h2>Metodologia</h2><ul>'
            . '<li>A ciência é por revisão: ao publicar uma nova revisão, a ciência dos obrigados recomeça.</li>'
            . '<li>Obrigados vêm das regras de cada documento (todos, perfil, grupo/área, cargo ou pessoa); só entram usuários ativos.</li>'
            . '<li>Cada ciência guarda quem, qual revisão, data e hora e o IP de origem. O detalhe por pessoa está na exportação em Excel (CSV).</li>'
            . '<li>A trilha de auditoria dos documentos é encadeada por hash (SHA-256): alteração em registro antigo é detectada.</li></ul>';
        $p->writeHTML($html, true, false, true, false, '');
        return $p->Output('', 'S');
    }
}
