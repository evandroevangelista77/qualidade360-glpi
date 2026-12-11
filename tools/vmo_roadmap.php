<?php
/**
 * Registra (ou atualiza) o Qualidade 360 como iniciativa no VMO, para aparecer no portfólio e no Roadmap de integração.
 * Idempotente: acha a iniciativa pelo nome "Plugin Qualidade 360" e atualiza versão, avanço e situação de entrega.
 * Dono executivo, gestor, patrocinador, datas e notas são estimativas para o lab: revise na ficha da iniciativa.
 *
 *   sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tools/vmo_roadmap.php
 */
$root = getenv('GLPI_ROOT') ?: '/var/www/glpi';
chdir($root);
require $root . '/vendor/autoload.php';
$kernel = new Glpi\Kernel\Kernel('production');
$kernel->boot();
global $DB;

if (!Plugin::isPluginActive('vmo') || !class_exists(GlpiPlugin\Vmo\Initiative::class)) {
    echo "VMO não está ativo neste GLPI: nada a fazer\n";
    exit(0);
}
$T = GlpiPlugin\Vmo\Initiative::getTable();
$cat = function (string $kind, string $code): int {
    global $DB;
    return (int) ($DB->request(['SELECT' => ['id'], 'FROM' => 'glpi_plugin_vmo_catalogs', 'WHERE' => ['kind' => $kind, 'code' => $code]])->current()['id'] ?? 0);
};
$user = function (string $login): int {
    $u = new User();
    return $u->getFromDBbyName($login) ? (int) $u->getID() : 2;
};
$version = defined('PLUGIN_QUALIDADE360_VERSION') ? PLUGIN_QUALIDADE360_VERSION
    : (preg_match("/PLUGIN_QUALIDADE360_VERSION', '([^']+)'/", (string) file_get_contents(dirname(__DIR__) . '/setup.php'), $m) ? $m[1] : '0');
$now = date('Y-m-d H:i:s');
$row = [
    'name' => 'Plugin Qualidade 360 v' . $version,
    'description' => 'Gestão documental do sistema de qualidade no GLPI: documentos controlados (política, procedimento, instrução, formulário, plano) com código, processo, área, dono, aprovador e revisões; '
        . 'registro de ciência (quem leu qual revisão, quando e de onde) com obrigados por perfil, grupo, cargo ou pessoa; painel por processo e por área; exportação em Excel e PDF como evidência de auditoria; '
        . 'importação a partir do SharePoint da Qualidade, escalonamento pelo Escalations e assistente próprio na Central de Ajuda. Entrega 2: auditorias internas, não conformidades e ações CAPA, riscos (matriz 5x5) e indicadores do SGS, com escalonamento.',
    'problem' => 'Documentos da qualidade em bibliotecas do SharePoint, controlados por uma planilha (Lista Mestra, Rev89) e sem registro de quem leu cada revisão; revisões vencem sem aviso.',
    'objective' => 'Todo documento com dono, revisão vigente, próxima revisão e ciência registrada dos obrigados, com evidência pronta para auditoria.',
    'justification' => 'Sem controle de leitura e de vigência não há evidência de que as pessoas conhecem as regras; auditorias dependem de montar essa prova à mão.',
    'business_case' => 'Desenvolvimento interno em GLPI; retorno em tempo de auditoria, menos documentos vencidos e leitura comprovada das políticas.',
    'catalogs_id_objective' => $cat('objective', 'PIT8'), // Desenvolver processos alinhados aos objetivos estratégicos
    'catalogs_id_perspective' => $cat('perspective', 'PIT') ?: 7,
    'catalogs_id_owner' => $cat('owner', 'DE2'),
    'priority' => 3,
    'status' => 'running',
    'prev_status' => 'draft',
    'users_id_manager' => $user('patricia.gomes'),
    'users_id_sponsor' => $user('lucia.mendes'),
    'users_id_author' => 2,
    'currency' => 'BRL',
    'planned_start' => '2026-12-10',
    'planned_end' => '2027-03-31',
    'forecast_end' => '2027-03-31',
    'actual_start' => '2026-12-10',
    'progress_method' => 'manual',
    'progress_manual' => 70,
    'progress_justification' => "v$version no lab (GLPI 12 e 11 de teste), entregas 1 e 2: documentos, revisões, ciência, painel por processo e área, importação por CSV, exportação Excel e PDF, auditorias internas, não conformidades/CAPA, riscos, indicadores, Escalations e assistente (v0.4.0: ensina cada tela e campo, um artigo na base por documento, consome a base da Central de Ajuda). "
        . 'Faltam a importação real do SharePoint (depende de liberar o download dos arquivos), relatórios em PDF/Excel da entrega 2, painel consolidado do SGS e a ida para a produção.',
    'opportunity' => 'Substituir a Lista Mestra em planilha por registro vivo, com ciência comprovada.',
    'brainstorm_notes' => 'Site Qualidade-Oakmont no SharePoint: Políticas 37, Procedimentos 187, Instruções 8, Formulários 34, Lista Mestra Rev89.',
    'indicator' => '% de ciência dos documentos obrigatórios; documentos com revisão vencida; documentos sem dono',
    'baseline_value' => 'Sem medição (controle em planilha, sem registro de leitura)',
    'target_value' => '100% dos vigentes com dono; 95% de ciência em 15 dias; zero revisão vencida',
    'benefit_type' => 'risk',
    'benefit_declared' => 'Evidência de leitura e vigência pronta para auditoria, sem montagem manual',
    'areas' => 'Qualidade, Diretoria, Recursos Humanos, Engenharia, Sistemas Internos, Comercial, Financeiro',
    'okr_cycle' => 'C2',
    'band' => 'B',
    'sc_strategic' => 4, 'sc_impact' => 4, 'sc_window' => 3, 'sc_feasibility' => 4, 'sc_risk' => 3,
    'requested_by' => 'Qualidade (site Qualidade-Oakmont)',
    'delivery_stage' => 'dev',
    'last_update_at' => $now,
    'date_mod' => $now,
];
$cur = $DB->request(['FROM' => $T, 'WHERE' => ['name' => ['LIKE', 'Plugin Qualidade 360%'], 'is_deleted' => 0], 'LIMIT' => 1])->current();
if ($cur) {
    $DB->update($T, $row + ['version' => (int) $cur['version'] + 1], ['id' => $cur['id']]);
    echo "VMO: iniciativa {$cur['code']} atualizada ({$row['name']})\n";
} else {
    $code = GlpiPlugin\Vmo\Initiative::nextCode(0);
    $DB->insert($T, $row + ['entities_id' => 0, 'is_recursive' => 0, 'code' => $code, 'confidentiality' => 0, 'baseline_revision' => 0, 'version' => 1, 'is_deleted' => 0, 'date_creation' => $now]);
    echo "VMO: iniciativa $code criada ({$row['name']})\n";
}
