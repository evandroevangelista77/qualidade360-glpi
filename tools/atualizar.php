<?php
/** Aplica as tabelas/colunas novas de uma versão em quem já tem o plugin instalado (idempotente; não apaga nada). */
$root = getenv('GLPI_ROOT') ?: '/var/www/glpi';
chdir($root);
require $root . '/vendor/autoload.php';
$kernel = new Glpi\Kernel\Kernel('production');
$kernel->boot();
require_once dirname(__DIR__) . '/hook.php';
echo plugin_qualidade360_install() ? "ok\n" : "falhou\n";
