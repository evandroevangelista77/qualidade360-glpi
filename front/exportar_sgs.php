<?php

/** Exporta auditorias, NC/CAPA, riscos ou indicadores (CSV) ou o relatório do SGS (PDF). Quem pode ler pode exportar; fica no histórico. */

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Log;
use GlpiPlugin\Qualidade360\Sgs;
use GlpiPlugin\Qualidade360\SgsReport;

Session::checkLoginUser();
if (!Access::canView()) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}
if (($_GET['formato'] ?? '') === 'pdf') {
    Log::add(0, 'exportacao', 'Relatório do SGS exportado em PDF');
    $pdf = SgsReport::pdf((string) getUserName(Access::me()));
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="sgs-qualidade360-' . date('Y-m-d') . '.pdf"');
    echo $pdf;
    return;
}
$e = (string) ($_GET['entity'] ?? '');
if (!in_array($e, Sgs::ENTITIES, true)) {
    throw new \Glpi\Exception\Http\BadRequestHttpException();
}
Log::add(0, 'exportacao', Sgs::def($e)['plural'] . ' exportado em CSV');
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $e . '-qualidade360-' . date('Y-m-d') . '.csv"');
echo SgsReport::csv($e);
