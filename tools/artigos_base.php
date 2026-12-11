<?php
/**
 * Cria/atualiza na base da Central de Ajuda um artigo para CADA documento vigente do Qualidade 360 (e os guias de uso do plugin).
 * Idempotente: só regrava o que mudou. Rode depois de importar documentos ou anexar PDFs.
 *   sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tools/artigos_base.php
 */
$root = getenv('GLPI_ROOT') ?: '/var/www/glpi';
chdir($root);
require $root . '/vendor/autoload.php';
$kernel = new Glpi\Kernel\Kernel('production');
$kernel->boot();
global $DB;
$user = new User();
$user->getFromDBbyName('glpi');
$auth = new Auth();
$auth->auth_succeded = true;
$auth->user = $user;
Session::init($auth);
$_SESSION['glpi_currenttime'] = date('Y-m-d H:i:s');

use GlpiPlugin\Qualidade360\KbSync;

if (!KbSync::available()) {
    echo "A Central de Ajuda não está ativa neste GLPI.\n";
    exit(2);
}
$t = microtime(true);
$r = KbSync::sync();
echo json_encode($r, JSON_UNESCAPED_UNICODE) . ' em ' . round(microtime(true) - $t, 1) . "s\n";
