<?php
/**
 * Prepara o lab para o Qualidade 360 (idempotente): lê o ambiente, garante a hierarquia no Escalations e liga o assunto no assistente.
 *   sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tools/configurar_lab.php
 */
$root = getenv('GLPI_ROOT') ?: '/var/www/glpi';
chdir($root);
require $root . '/vendor/autoload.php';
$kernel = new Glpi\Kernel\Kernel('production');
$kernel->boot();

use GlpiPlugin\Qualidade360\{Environment, Escalate};

$env = Environment::read();
echo 'Áreas novas: ' . $env['areas_new'] . ' · ligadas a grupos: ' . $env['areas_linked'] . "\n";
$pid = Escalate::ensurePolicy();
echo $pid ? "Hierarquia do Escalations: #$pid\n" : "Escalations ausente ou hierarquia própria já existente (nada a fazer)\n";
