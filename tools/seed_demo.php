<?php
/**
 * Dados de demonstração do Qualidade 360 (títulos "[Demo] ...", códigos DEMO-*, is_demo = 1), passando pelo fluxo real:
 * cadastro, publicação de revisão, obrigados por regra e ciência registrada.
 *
 *   sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tools/seed_demo.php          # cria
 *   sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tools/seed_demo.php --reset  # remove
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

use GlpiPlugin\Qualidade360\{Ack, Catalog, Doc, Escalate, Log, Sgs};

$reset = function () use ($DB) {
    $ids = array_map('intval', array_column(iterator_to_array($DB->request(['SELECT' => 'id', 'FROM' => Doc::getTable(), 'WHERE' => ['is_demo' => 1]]), false), 'id'));
    if ($ids) {
        foreach (Escalate::TYPES as $type) {
            foreach ($ids as $id) {
                if (class_exists(\GlpiPlugin\Escalations\Api::class) && \GlpiPlugin\Escalations\Api::available()) {
                    \GlpiPlugin\Escalations\Api::resolve('qualidade360', $type, (string) $id, 'Dados de demonstração removidos');
                }
            }
        }
        foreach ([Ack::TABLE, Ack::TARGETS, Doc::REVISIONS, Log::TABLE] as $t) {
            $DB->delete($t, ['documents_id' => $ids]);
        }
        $DB->delete(Doc::getTable(), ['id' => $ids]);
    }
    $indIds = array_column(iterator_to_array($DB->request(['SELECT' => 'id', 'FROM' => Sgs::PREFIX . 'indicators', 'WHERE' => ['is_demo' => 1]]), false), 'id');
    if ($indIds) {
        $DB->delete(Sgs::PREFIX . 'indicator_values', ['indicators_id' => $indIds]);
    }
    foreach (['capas', 'ncs', 'audits', 'risks', 'indicators'] as $t) {
        $DB->delete(Sgs::PREFIX . $t, ['is_demo' => 1]);
    }
    $DB->delete(Catalog::PROCESSES, ['name' => ['LIKE', '[Demo]%']]);
    Log::rehash();
    echo count($ids) . " documentos [Demo] removidos\n";
};
if (in_array('--reset', $argv, true)) {
    $reset();
    exit(0);
}
$reset();
Escalate::$mute = true;
mt_srand(20261210);
$_SERVER['REMOTE_ADDR'] = '10.20.30.40';
Ack::reset();
$users = array_keys(Ack::everyone());
sort($users);
$me = (int) $user->getID();
$area = fn (string $name) => Catalog::areaByName($name);

// processos [Demo] por área
$procs = [];
foreach ([
    'Recursos Humanos' => ['Admissão e movimentação', 'Folha e benefícios'],
    'Engenharia' => ['Entrega de projetos', 'Gestão de mudanças'],
    'Sistemas Internos' => ['Segurança da informação', 'Suporte ao usuário'],
    'Comercial' => ['Proposta e contrato'],
    'Qualidade' => ['Controle de documentos', 'Auditoria interna'],
    'Financeiro' => ['Contas a pagar'],
    'Corporativo' => ['Governança e ética'],
] as $areaName => $list) {
    foreach ($list as $name) {
        $procs[$name] = Catalog::processByName('[Demo] ' . $name, $area($areaName));
    }
}

// [código, título, tipo, área, processo, última revisão, vigência da última revisão, revisar a cada (meses), obrigados]
$docs = [
    ['DEMO-2.300', 'Procedimento de Recrutamento e Seleção', 'procedimento', 'Recursos Humanos', 'Admissão e movimentação', 5, '2026-03-02', 12, [['profile', 0]]],
    ['DEMO-2.304', 'Procedimento de Férias', 'procedimento', 'Recursos Humanos', 'Folha e benefícios', 4, '2025-10-15', 12, [['all', 0]]],
    ['DEMO-2.305', 'Procedimento de Folha de Pagamento', 'procedimento', 'Recursos Humanos', 'Folha e benefícios', 4, '2026-01-12', 12, [['user', 1]]],
    ['DEMO-2.309', 'Movimentação de Pessoal ou Prestador de Serviços', 'procedimento', 'Recursos Humanos', 'Admissão e movimentação', 4, '2026-08-20', 12, []],
    ['DEMO-2.312', 'Procedimento de Obrigações Anuais', 'procedimento', 'Financeiro', 'Contas a pagar', 1, '2026-06-01', 12, [['user', 0]]],
    ['DEMO-3.100', 'Gestão de Mudanças em Projetos', 'procedimento', 'Engenharia', 'Gestão de mudanças', 3, '2026-02-10', 12, [['profile', 0]]],
    ['DEMO-3.101', 'Entrega e Aceite de Projetos', 'procedimento', 'Engenharia', 'Entrega de projetos', 2, '2025-11-03', 12, [['user', 1], ['user', 2]]],
    ['DEMO-3.102', 'Metodologia de Avaliação e Tratamento de Riscos', 'procedimento', 'Sistemas Internos', 'Segurança da informação', 0, '2026-04-18', 12, [['all', 0]]],
    ['DEMO-4.010', 'Atendimento de Chamados de Suporte', 'instrucao', 'Sistemas Internos', 'Suporte ao usuário', 6, '2026-09-09', 6, [['all', 0]]],
    ['DEMO-4.011', 'Redefinição de Senha de Usuário', 'instrucao', 'Sistemas Internos', 'Suporte ao usuário', 2, '2026-05-25', 12, [['profile', 0]]],
    ['DEMO-4.012', 'Backup e Restauração de Servidores', 'instrucao', 'Sistemas Internos', 'Segurança da informação', 3, '2025-12-30', 12, []],
    ['DEMO-1.001', 'Código de Ética e Conduta', 'politica', 'Corporativo', 'Governança e ética', 5, '2026-07-01', 24, [['all', 0]]],
    ['DEMO-1.002', 'Política Anticorrupção e Antissuborno', 'politica', 'Corporativo', 'Governança e ética', 6, '2026-02-02', 12, [['all', 0]]],
    ['DEMO-1.003', 'Política de Segurança da Informação', 'politica', 'Sistemas Internos', 'Segurança da informação', 4, '2026-10-05', 12, [['all', 0]]],
    ['DEMO-1.004', 'Política de Viagem e Hospedagem', 'politica', 'Financeiro', 'Contas a pagar', 5, '2025-09-12', 12, [['profile', 0]]],
    ['DEMO-1.005', 'Informações Documentadas', 'politica', 'Qualidade', 'Controle de documentos', 1, '2026-11-18', 12, [['all', 0]]],
    ['DEMO-5.020', 'Proposta Comercial Padrão', 'formulario', 'Comercial', 'Proposta e contrato', 3, '2026-06-30', 12, []],
    ['DEMO-5.021', 'Ata de Reunião', 'formulario', 'Qualidade', 'Controle de documentos', 2, '2025-08-01', 12, []],
    ['DEMO-5.022', 'Relatório de Auditoria Interna', 'formulario', 'Qualidade', 'Auditoria interna', 1, '2026-09-01', 12, []],
    ['DEMO-6.001', 'Plano Anual de Auditorias', 'plano', 'Qualidade', 'Auditoria interna', 2, '2026-01-20', 12, [['user', 0]]],
];

$n = 0;
foreach ($docs as [$code, $title, $type, $areaName, $procName, $lastRev, $effective, $months, $targets]) {
    $r = Doc::save(['code' => $code, 'title' => '[Demo] ' . $title, 'doc_type' => $type, 'areas_id' => $area($areaName), 'processes_id' => $procs[$procName],
        'users_id_owner' => $users[$n % max(1, count($users))] ?? $me, 'users_id_approver' => $me, 'review_months' => $months, 'requires_ack' => 1, 'is_demo' => 1, 'source' => 'manual']);
    $id = (int) $r['id'];
    // dois ou três documentos ficam sem dono e um fica em rascunho, para o painel mostrar problemas reais
    if (in_array($code, ['DEMO-2.309', 'DEMO-4.012'], true)) {
        $DB->update(Doc::getTable(), ['users_id_owner' => 0], ['id' => $id]);
    }
    if ($code === 'DEMO-5.020') {
        $n++;
        continue; // rascunho: nunca publicado
    }
    // histórico de revisões: as anteriores com vigência mais antiga, a última com a data pedida
    $first = max(1, $lastRev - 2);
    for ($rev = $first; $rev <= max(1, $lastRev); $rev++) {
        $eff = $rev === max(1, $lastRev) ? $effective : date('Y-m-d', strtotime($effective . ' -' . ((max(1, $lastRev) - $rev) * $months) . ' months'));
        Doc::publish($id, ['revision' => $rev, 'effective_date' => $eff, 'summary' => $rev === $first ? 'Emissão inicial' : 'Revisão periódica', 'force' => 1], null, $me);
    }
    // obrigados: perfil 0 = o perfil do primeiro usuário; user N = o N-ésimo usuário
    $rules = [];
    foreach ($targets as [$kind, $ref]) {
        if ($kind === 'all') {
            $rules[] = ['kind' => 'all', 'ref_id' => 0];
        } elseif ($kind === 'profile') {
            $p = $DB->request(['SELECT' => 'profiles_id', 'FROM' => 'glpi_profiles_users', 'LIMIT' => 1])->current();
            $rules[] = ['kind' => 'profile', 'ref_id' => (int) ($p['profiles_id'] ?? 4)];
        } elseif (isset($users[$ref])) {
            $rules[] = ['kind' => 'user', 'ref_id' => $users[$ref]];
        }
    }
    Ack::setTargets($id, $rules);
    // ciência: uma parte dos obrigados já leu (varia por documento)
    $s = Ack::stats([$id => Doc::get($id)])[$id];
    foreach ($s['ids'] as $i => $uid) {
        if (mt_rand(0, 99) < 35 + ($n * 7) % 60) {
            Ack::confirm($id, $uid, 'manual');
        }
    }
    $n++;
}
// ajusta a data da ciência para depois da vigência (datas realistas)
$DB->doQuery("UPDATE `" . Ack::TABLE . "` a JOIN `" . Doc::REVISIONS . "` r ON r.id = a.revisions_id SET a.read_at = TIMESTAMP(DATE_ADD(r.effective_date, INTERVAL FLOOR(1 + RAND() * 12) DAY), '09:30:00') WHERE a.documents_id IN (SELECT id FROM `" . Doc::getTable() . "` WHERE is_demo = 1)");
echo count($docs) . " documentos [Demo] criados\n";

// entrega 2: auditorias, não conformidades/CAPA, riscos e indicadores (pelo fluxo real)
$qa = Catalog::areaByName('Qualidade');
$ti = Catalog::areaByName('Sistemas Internos');
$rh = Catalog::areaByName('Recursos Humanos');
$u = fn (int $n) => $users[$n % max(1, count($users))] ?? $me;
$d = fn (int $days) => date('Y-m-d', strtotime(($days >= 0 ? '+' : '') . $days . ' days'));
$mk = function (string $e, array $in) { $r = Sgs::save($e, $in + ['is_demo' => 1]); if (!$r['ok']) { fwrite(STDERR, $e . ': ' . $r['error'] . "\n"); exit(1); } return $r['id']; };
$a1 = $mk('audit', ['title' => '[Demo] Auditoria interna ISO 27001 · Sistemas Internos', 'areas_id' => $ti, 'users_id_owner' => $u(0), 'planned_date' => $d(-40), 'done_date' => $d(-35), 'status' => 'concluida', 'scope' => 'Controles de acesso e gestão de mudanças.', 'summary' => '2 não conformidades e 1 observação.']);
$mk('audit', ['title' => '[Demo] Auditoria interna · Recursos Humanos', 'areas_id' => $rh, 'users_id_owner' => $u(1), 'planned_date' => $d(-5), 'status' => 'em_andamento', 'scope' => 'Admissão, férias e desligamento.']);
$mk('audit', ['title' => '[Demo] Auditoria de fornecedores críticos', 'areas_id' => $qa, 'users_id_owner' => $u(2), 'planned_date' => $d(45), 'status' => 'planejada']);
$n1 = $mk('nc', ['title' => '[Demo] Acesso de ex-colaborador não revogado', 'origin' => 'auditoria', 'audits_id' => $a1, 'severity' => 'maior', 'areas_id' => $ti, 'users_id_owner' => $u(0), 'due_date' => $d(-10), 'status' => 'acao', 'description' => 'Conta ativa 30 dias após o desligamento.', 'root_cause' => 'Sem etapa de revogação no checklist de desligamento.']);
$n2 = $mk('nc', ['title' => '[Demo] Registro de mudança sem aprovação', 'origin' => 'auditoria', 'audits_id' => $a1, 'severity' => 'menor', 'areas_id' => $ti, 'users_id_owner' => $u(3), 'due_date' => $d(20), 'status' => 'analise', 'description' => 'Duas mudanças sem aprovação do CAB.']);
$n3 = $mk('nc', ['title' => '[Demo] Procedimento desatualizado em uso', 'origin' => 'processo', 'severity' => 'menor', 'areas_id' => $rh, 'users_id_owner' => $u(1), 'due_date' => $d(-60), 'status' => 'fechada', 'description' => 'Equipe usava a Rev03.', 'root_cause' => 'Cópia impressa não recolhida.', 'effectiveness' => 'Três meses sem recorrência.']);
$mk('nc', ['title' => '[Demo] Reclamação de cliente sobre prazo', 'origin' => 'cliente', 'severity' => 'maior', 'areas_id' => $qa, 'users_id_owner' => $u(2), 'due_date' => $d(7), 'status' => 'aberta', 'description' => 'Entrega fora do prazo contratado.']);
$mk('capa', ['ncs_id' => $n1, 'kind' => 'corretiva', 'description' => '[Demo] Incluir revogação de acessos no checklist de desligamento.', 'users_id_owner' => $u(0), 'due_date' => $d(-3), 'status' => 'aberta']);
$mk('capa', ['ncs_id' => $n1, 'kind' => 'preventiva', 'description' => '[Demo] Relatório mensal de contas de quem saiu.', 'users_id_owner' => $u(4), 'due_date' => $d(25), 'status' => 'aberta']);
$mk('capa', ['ncs_id' => $n2, 'kind' => 'corretiva', 'description' => '[Demo] Treinar a equipe no fluxo de mudanças.', 'users_id_owner' => $u(3), 'due_date' => $d(15), 'status' => 'aberta']);
$mk('capa', ['ncs_id' => $n3, 'kind' => 'corretiva', 'description' => '[Demo] Recolher cópias impressas.', 'users_id_owner' => $u(1), 'due_date' => $d(-70), 'done_date' => $d(-65), 'status' => 'concluida']);
$mk('risk', ['title' => '[Demo] Vazamento de dados de clientes', 'category' => 'seguranca_informacao', 'areas_id' => $ti, 'users_id_owner' => $u(0), 'probability' => 4, 'impact' => 5, 'treatment' => 'mitigar', 'status' => 'em_tratamento', 'next_review' => $d(30), 'plan' => 'Criptografia em repouso e DLP.']);
$mk('risk', ['title' => '[Demo] Indisponibilidade do data center', 'category' => 'continuidade', 'areas_id' => $ti, 'users_id_owner' => $u(3), 'probability' => 3, 'impact' => 4, 'treatment' => 'mitigar', 'status' => 'identificado', 'next_review' => $d(-15)]);
$mk('risk', ['title' => '[Demo] Dependência de fornecedor único', 'category' => 'fornecedor', 'areas_id' => $qa, 'users_id_owner' => $u(2), 'probability' => 2, 'impact' => 3, 'treatment' => 'transferir', 'status' => 'em_tratamento', 'next_review' => $d(90)]);
$mk('risk', ['title' => '[Demo] Falha em backup de estações', 'category' => 'operacional', 'areas_id' => $ti, 'users_id_owner' => $u(4), 'probability' => 1, 'impact' => 2, 'treatment' => 'aceitar', 'status' => 'aceito', 'next_review' => $d(180)]);
$i1 = $mk('indicator', ['name' => '[Demo] Chamados atendidos no prazo', 'unit' => '%', 'target' => 95, 'direction' => 'maior', 'frequency' => 'mensal', 'areas_id' => $ti, 'users_id_owner' => $u(0)]);
$i2 = $mk('indicator', ['name' => '[Demo] Tempo médio de resolução', 'unit' => 'h', 'target' => 8, 'direction' => 'menor', 'frequency' => 'mensal', 'areas_id' => $ti, 'users_id_owner' => $u(3)]);
$mk('indicator', ['name' => '[Demo] Não conformidades fechadas no prazo', 'unit' => '%', 'target' => 90, 'direction' => 'maior', 'frequency' => 'trimestral', 'areas_id' => $qa, 'users_id_owner' => $u(2)]);
foreach ([[-3, 93], [-2, 96], [-1, 97]] as [$m, $v]) { Sgs::addValue($i1, date('Y-m', strtotime("$m month")), $v); }
foreach ([[-3, 7.2], [-2, 8.5], [-1, 9.4]] as [$m, $v]) { Sgs::addValue($i2, date('Y-m', strtotime("$m month")), $v); }
echo "auditorias, NC/CAPA, riscos e indicadores [Demo] criados\n";
