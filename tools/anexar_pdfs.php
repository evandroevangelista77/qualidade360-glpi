<?php
/**
 * Anexa os PDFs de uma pasta às revisões vigentes (pelo código no nome do arquivo), extrai o texto e atualiza o que faltar.
 *   sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tools/anexar_pdfs.php /caminho/da/pasta
 * Sem pasta, só lê o texto das revisões que já têm arquivo e ainda não foram lidas.
 */
$root = getenv('GLPI_ROOT') ?: '/var/www/glpi';
chdir($root);
require $root . '/vendor/autoload.php';
$kernel = new Glpi\Kernel\Kernel('production');
$kernel->boot();
global $DB;
use GlpiPlugin\Qualidade360\{Content, Import};

echo 'pdftotext: ' . (Content::available() ? 'disponível' : 'AUSENTE (instale poppler-utils)') . "\n";
if (!empty($argv[1])) {
    echo Import::attachFolder($argv[1]) . " arquivo(s) anexado(s)\n";
}
$n = 0;
do { $k = Content::reindexPending(100); $n += $k; } while ($k > 0);
echo "$n revisão(ões) lida(s) agora\n";
foreach ($DB->request(['SELECT' => ['status', 'COUNT' => '* AS n'], 'FROM' => Content::TABLE, 'GROUPBY' => 'status']) as $r) {
    echo "  {$r['status']}: {$r['n']}\n";
}
