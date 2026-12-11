<?php

/** Exporta a ciência (CSV ou PDF) como evidência de auditoria. Só para quem vê a ciência de todos. */

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Export;
use GlpiPlugin\Qualidade360\Log;

Session::checkLoginUser();
if (!Access::canAll()) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}
if (($_GET['formato'] ?? '') === 'pdf') {
    Log::add(0, 'exportacao', 'Ciência exportada em PDF');
    $pdf = GlpiPlugin\Qualidade360\ExecutiveReport::pdf($_GET, (string) getUserName(Access::me()));
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="ciencia-qualidade360-' . date('Y-m-d') . '.pdf"');
    echo $pdf;
    return;
}
Log::add(0, 'exportacao', 'Ciência exportada em CSV');
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="ciencia-qualidade360-' . date('Y-m-d') . '.csv"');
echo Export::csv($_GET);
