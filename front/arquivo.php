<?php

/** Entrega o arquivo de uma revisão (PDF) a quem enxerga o documento. */

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Doc;

Session::checkLoginUser();
if (!Access::canView()) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}
$rev = Doc::revision((int) ($_GET['rev'] ?? 0));
if (!$rev || !isset(Doc::all()[(int) $rev['documents_id']]) || $rev['file_path'] === '' || !is_file(Doc::filePath($rev))) {
    throw new \Glpi\Exception\Http\NotFoundHttpException();
}
$path = Doc::filePath($rev);
$ext = strtolower(pathinfo((string) $rev['file_name'], PATHINFO_EXTENSION));
$types = ['pdf' => 'application/pdf', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($ext === 'pdf' ? 'inline' : 'attachment') . '; filename="' . rawurlencode((string) $rev['file_name']) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
