<?php

/** Endpoint JSON da interface React: GET lê, POST grava. Sessão do GLPI; a conferência de direito fica em src/Api.php. */

use GlpiPlugin\Qualidade360\Api;
use GlpiPlugin\Qualidade360\Access;

Session::checkLoginUser();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if (!Access::canView()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Sem permissão.'], JSON_UNESCAPED_UNICODE);
    return;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') {
    $in = $_POST;
    if (str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        $in = json_decode((string) file_get_contents('php://input'), true) ?: [];
    }
    [$status, $body] = Api::write((string) ($in['op'] ?? $_GET['op'] ?? ''), $in, $_FILES);
} else {
    [$status, $body] = Api::read((string) ($_GET['op'] ?? ''), $_GET);
}
http_response_code($status);
echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR | JSON_PARTIAL_OUTPUT_ON_ERROR);
