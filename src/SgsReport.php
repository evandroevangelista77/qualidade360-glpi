<?php

namespace GlpiPlugin\Qualidade360;

use GlpiPlugin\Qualidade360\Dto\SgsDto;

/** Exportações da entrega 2: CSV por tipo de registro (Excel) e relatório executivo do SGS em PDF (A4, logo da OAK, rodapé "Página x de y"). */
class SgsReport
{
    private static function cell(string $v): string
    {
        return '"' . str_replace('"', '""', preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v) . '"';
    }

    /** @return array{0:string[],1:array<int,string[]>} cabeçalho e linhas */
    public static function table(string $e): array
    {
        $d = Sgs::def($e);
        $dto = SgsDto::build([$e]);
        $opt = $dto['options'];
        $name = fn (string $type, int $id) => ($id ? (array_column($opt[$type] ?? [], 'label', 'value')[(string) $id] ?? '') : '');
        if ($e === 'indicator') {
            $head = ['Código', 'Indicador', 'Unidade', 'Meta', 'Melhor quando', 'Frequência', 'Área', 'Responsável', 'Período', 'Valor', 'Situação do período'];
            $rows = [];
            foreach (Sgs::all($e) as $r) {
                $vals = array_reverse(Sgs::values((int) $r['id'], 36));
                $base = [$r['code'], $r['name'], $r['unit'], (string) (float) $r['target'], $r['direction'] === 'menor' ? 'Menor que a meta' : 'Maior que a meta', $r['frequency'], $name('area', (int) $r['areas_id']), Ui::userName((int) $r['users_id_owner'])];
                foreach ($vals ?: [null] as $v) {
                    $state = $v ? ['ok' => 'Na meta', 'fora' => 'Fora da meta', 'sem' => ''][Sgs::indicatorState($r, $v)] : 'Sem medição';
                    $rows[] = array_merge($base, [$v['period'] ?? '', $v ? (string) (float) $v['value'] : '', $state]);
                }
            }
            return [$head, $rows];
        }
        $head = array_merge(['Código'], array_map(fn ($f) => $f[1], $d['fields']), ['Atrasado']);
        if ($e === 'risk') {
            array_splice($head, count($head) - 1, 0, ['Pontos', 'Nível']);
        }
        $rows = [];
        foreach (Sgs::all($e) as $r) {
            $line = [$r['code']];
            foreach ($d['fields'] as $f) {
                $v = $r[$f[0]] ?? '';
                $line[] = match ($f[2]) {
                    'user' => Ui::userName((int) $v),
                    'area', 'process', 'audit', 'nc' => $name($f[2], (int) $v),
                    'date' => Ui::date($v ?: null),
                    'select' => array_column($f[5], 'label', 'value')[$v] ?? (string) $v,
                    default => (string) $v,
                };
            }
            if ($e === 'risk') {
                $line[] = (string) $r['score'];
                $line[] = Sgs::LEVELS[$r['level']][0] ?? '';
            }
            $line[] = Sgs::overdue($e, $r) ? 'Sim' : 'Não';
            $rows[] = $line;
        }
        return [$head, $rows];
    }

    public static function csv(string $e): string
    {
        [$head, $rows] = self::table($e);
        $lines = [implode(';', array_map([self::class, 'cell'], $head))];
        foreach ($rows as $r) {
            $lines[] = implode(';', array_map([self::class, 'cell'], $r));
        }
        return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
    }

    public static function pdf(string $author): string
    {
        $t = [ExecutiveReport::class, 't'];
        $p = new ReportPdf('P', 'mm', 'A4', true, 'UTF-8');
        $f = dirname(__DIR__) . '/public/img/oak-tree.png';
        $bytes = is_file($f) ? @file_get_contents($f) : false;
        if ($bytes && ($info = @getimagesizefromstring($bytes))) {
            $p->logoData = $bytes;
            $p->logoRatio = $info[0] / max(1, $info[1]);
        }
        $gen = date('d/m/Y H:i');
        $dto = SgsDto::build(Sgs::ENTITIES);
        $E = array_column($dto['entities'], null, 'key');
        $p->SetCreator('Qualidade 360');
        $p->SetAuthor($author);
        $p->SetTitle('Relatório do Sistema de Gestão');
        $p->SetMargins(14, 28, 14);
        $p->SetAutoPageBreak(true, 18);
        $p->footerText = 'Oakmont Group · Qualidade 360 · ' . $gen . ' · ' . $author . ' · Confidencial';
        $p->headerRight = 'Sistema de gestão · ' . date('d/m/Y');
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
        $cover = [[124, 'OAKMONT GROUP', 13, 'B', [148, 163, 184]], [146, 'Relatório do SGS', 30, 'B', [255, 255, 255]], [163, 'Auditorias, Não Conformidades, Riscos e Indicadores', 15, '', [255, 255, 255]],
            [182, 'Situação, prazos e pontos de atenção do sistema de gestão', 10.5, '', [148, 163, 184]], [251, 'Preparado por ' . $author . ' em ' . $gen, 9, '', [148, 163, 184]],
            [280, 'Documento confidencial · uso interno · Qualidade 360', 8, '', [100, 116, 139]]];
        foreach ($cover as [$y, $txt, $size, $style, $color]) {
            $p->SetFont('helvetica', $style, $size);
            $p->SetTextColor(...$color);
            $p->SetXY(14, $y);
            $p->Cell(182, 8, html_entity_decode($t($txt), ENT_QUOTES), 0, 0, 'C');
        }
        $p->SetAutoPageBreak(true, 18);

        $css = '<style>h1{color:#0f172a;font-size:16pt;} h2{color:#2f9e44;font-size:12pt;} td,th{font-size:8pt;} th{background-color:#0f172a;color:#ffffff;font-weight:bold;}
            .k{font-size:8pt;color:#64748b;} .v{font-size:15pt;font-weight:bold;color:#0f172a;} .n{color:#64748b;font-size:8.5pt;}</style>';
        $table = function (array $head, array $body, array $w) use ($t) {
            $h = '<table cellpadding="4" cellspacing="0" border="0"><tr>';
            foreach ($head as $i => $c) {
                $h .= '<th width="' . $w[$i] . '%">' . $t($c) . '</th>';
            }
            $h .= '</tr>';
            foreach ($body as $j => $r) {
                $h .= '<tr' . ($j % 2 ? ' style="background-color:#f1f5f9;"' : '') . '>';
                foreach ($r as $i => $c) {
                    $h .= '<td width="' . $w[$i] . '%">' . $t($c) . '</td>';
                }
                $h .= '</tr>';
            }
            return $h . (!$body ? '<tr><td colspan="' . count($head) . '">Nenhum registro.</td></tr>' : '') . '</table>';
        };
        $kpi = fn ($l, $v, $h, $c) => '<td style="border:1px solid #cbd5e1;border-left:3px solid ' . $c . ';"><span class="k">' . $t($l) . '</span><br><span class="v">' . $t($v) . '</span><br><span class="n">' . $t($h) . '</span></td>';
        $cnt = fn (string $e, callable $fn) => count(array_filter($E[$e]['rows'], $fn));
        $openNc = $cnt('nc', fn ($r) => $r['group'] !== 'fechada');
        $lateAll = $cnt('audit', fn ($r) => $r['overdue']) + $cnt('nc', fn ($r) => $r['overdue']) + $cnt('capa', fn ($r) => $r['overdue']);
        $crit = $cnt('risk', fn ($r) => $r['group'] === 'critico');
        $off = $cnt('indicator', fn ($r) => $r['group'] === 'fora');

        $p->AddPage();
        $p->SetTextColor(15, 23, 42);
        $html = $css . '<h1>Resumo</h1><p class="n">Situação em ' . $gen . '.</p><table cellpadding="6" cellspacing="4"><tr>'
            . $kpi('Não conformidades abertas', (string) $openNc, $cnt('nc', fn ($r) => $r['group'] !== 'fechada' && $r['values']['severity'] === 'maior') . ' de gravidade maior', '#e03131')
            . $kpi('Itens atrasados', (string) $lateAll, 'auditorias, NC e ações CAPA', '#c92a2a') . '</tr><tr>'
            . $kpi('Riscos críticos', (string) $crit, $cnt('risk', fn ($r) => $r['group'] === 'alto') . ' de nível alto', '#c92a2a')
            . $kpi('Indicadores fora da meta', (string) $off, 'de ' . count($E['indicator']['rows']) . ' indicadores', '#f08c00') . '</tr></table>';
        $line = fn (array $r, array $cols) => array_merge($cols, [$r['statusLabel'], $r['due'] ? Ui::date($r['due']) . ($r['overdue'] ? ' (atrasado)' : '') : '-']);

        $html .= '<h2>1. Auditorias internas</h2>' . $table(['Código', 'Auditoria', 'Área', 'Situação', 'Prevista'],
            array_map(fn ($r) => $line($r, [$r['code'], $r['title'], $r['area']]), $E['audit']['rows']), [13, 40, 17, 15, 15]);
        $html .= '<h2>2. Não conformidades</h2>' . $table(['Código', 'Não conformidade', 'Gravidade', 'Ações', 'Situação', 'Prazo'],
            array_map(fn ($r) => [$r['code'], $r['title'], $r['cells']['severity'], $r['cells']['actions'], $r['statusLabel'], $r['due'] ? Ui::date($r['due']) . ($r['overdue'] ? ' (atrasado)' : '') : '-'], $E['nc']['rows']), [12, 33, 10, 17, 14, 14]);
        $p->writeHTML($html, true, false, true, false, '');
        $open = array_filter($E['capa']['rows'], fn ($r) => $r['group'] === 'aberta');
        $risks = $E['risk']['rows'];
        usort($risks, fn ($a, $b) => (int) $b['cells']['score'] <=> (int) $a['cells']['score']);
        $html = $css . '<h2>3. Ações CAPA em aberto</h2>' . $table(['Código', 'Ação', 'Não conformidade', 'Tipo', 'Prazo'],
            array_map(fn ($r) => [$r['code'], $r['title'], $r['cells']['nc'], $r['cells']['kind'], $r['due'] ? Ui::date($r['due']) . ($r['overdue'] ? ' (atrasada)' : '') : '-'], array_values($open)), [12, 40, 13, 12, 18])
            . '<h2>4. Riscos (matriz probabilidade x impacto)</h2>' . $table(['Código', 'Risco', 'P x I', 'Pontos', 'Nível', 'Situação'],
                array_map(fn ($r) => [$r['code'], $r['title'], $r['cells']['pxi'], $r['cells']['score'], ['critico' => 'Crítico', 'alto' => 'Alto', 'medio' => 'Médio', 'baixo' => 'Baixo'][$r['group']], $r['statusLabel']], $risks), [12, 38, 9, 9, 11, 16])
            . '<h2>5. Indicadores</h2>' . $table(['Código', 'Indicador', 'Meta', 'Último valor', 'Período', 'Situação'],
                array_map(fn ($r) => [$r['code'], $r['title'], $r['cells']['target'], $r['cells']['last'], $r['cells']['period'], $r['statusLabel']], $E['indicator']['rows']), [12, 33, 13, 13, 11, 14]);
        $p->writeHTML($html, true, false, true, false, '');
        $html = $css . '<h2>Metodologia</h2><ul>'
            . '<li>Risco = probabilidade x impacto (1 a 5): 1-4 baixo, 5-9 médio, 10-14 alto, 15 ou mais crítico.</li>'
            . '<li>Uma não conformidade só é fechada com todas as ações concluídas ou canceladas e a eficácia verificada.</li>'
            . '<li>A situação do indicador vem da última medição comparada com a meta.</li>'
            . '<li>O detalhe completo de cada tipo de registro está nas exportações em Excel (CSV).</li></ul>';
        $p->writeHTML($html, true, false, true, false, '');
        return $p->Output('', 'S');
    }
}
