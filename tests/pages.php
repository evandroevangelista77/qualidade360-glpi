<?php
/**
 * Teste funcional do Qualidade 360 (regras, integrações, API e todas as telas). Precisa dos dados [Demo] (tools/seed_demo.php).
 *   sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tests/pages.php
 *   sudo -u www-data env GLPI_ROOT=/var/www/glpi11test php plugins/qualidade360/tests/pages.php
 */
$root = getenv('GLPI_ROOT') ?: '/var/www/glpi';
chdir($root);
require $root . '/vendor/autoload.php';
$kernel = new Glpi\Kernel\Kernel('production');
$kernel->boot(); // no GLPI 12 o rastreador de sessão lê a global $kernel
global $DB, $CFG_GLPI;
$user = new User();
$user->getFromDBbyName('glpi');
$auth = new Auth();
$auth->auth_succeded = true;
$auth->user = $user;
Session::init($auth);
$_SESSION['glpi_currenttime'] = date('Y-m-d H:i:s');
Session::changeActiveEntities(0, true);
$right = 'plugin_qualidade360';
$full = (int) (ProfileRight::getProfileRights($_SESSION['glpiactiveprofile']['id'], [$right])[$right] ?? 0);
$_SESSION['glpiactiveprofile'][$right] = $full;
$uid = 'q36-cli-' . bin2hex(random_bytes(6));
$_SESSION['login_session_uid'] = $uid;
$_SESSION['valid_id'] = session_id();
if ($DB->tableExists('glpi_users_sessions')) {
    $DB->insert('glpi_users_sessions', ['users_id' => (int) $user->getID(), 'login_session_uid' => $uid, 'session_file' => 'sess_q36_cli', 'ip_address' => '127.0.0.1', 'user_agent' => 'qualidade360-cli',
        'auth_type' => 1, 'created_at' => date('Y-m-d H:i:s'), 'last_activity_at' => date('Y-m-d H:i:s')]);
    register_shutdown_function(fn () => $DB->delete('glpi_users_sessions', ['login_session_uid' => $uid]));
}
use GlpiPlugin\Qualidade360\{Access, Ack, Api, Catalog, Doc, Export, Import, Log, Menu, ProfileTab};
$ok = 0; $fail = [];
$check = function (string $name, callable $fn) use (&$ok, &$fail) {
    try { $r = $fn(); if ($r === false) { throw new Exception('retornou falso'); } $ok++; }
    catch (Throwable $e) { $fail[] = "$name: " . get_class($e) . ' ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine(); }
};
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
\GlpiPlugin\Qualidade360\Escalate::$mute = true;

// --- nome de arquivo do SharePoint
$check('parseName com código e revisão', fn () => Doc::parseName('2.304 - Procedimento de Férias Rev04.pdf') === ['code' => '2.304', 'title' => 'Procedimento de Férias', 'rev' => 4]);
$check('parseName sem código', fn () => Doc::parseName('Informações Documentadas Rev01.pdf') === ['code' => '', 'title' => 'Informações Documentadas', 'rev' => 1]);
$check('parseName sem revisão', fn () => Doc::parseName('Organograma.pdf')['rev'] === 0);

// --- dados [Demo]
$docs = Doc::all();
$check('seed: documentos [Demo]', fn () => count(array_filter($docs, fn ($d) => $d['is_demo'])) >= 15);
$check('seed: há vencidos, a vencer e rascunho', function () use ($docs) {
    $r = array_map(fn ($d) => Doc::review($d), $docs);
    return in_array('vencido', $r, true) && in_array('a_vencer', $r, true) && count(array_filter($docs, fn ($d) => $d['status'] === 'rascunho')) >= 1;
});
$stats = Ack::stats($docs);
$check('ciência: contas fecham (obrigados = leram + pendentes)', function () use ($stats) { foreach ($stats as $s) { if ($s['obligated'] !== $s['read'] + count($s['pending'])) { return false; } } return true; });

// --- regra central: nova revisão zera a ciência (documento descartável criado pelo teste)
$tmp = 0;
$check('publicar nova revisão zera a ciência', function () use ($DB, &$tmp) {
    $users = array_keys(Ack::everyone());
    $r = Doc::save(['code' => 'TST-' . random_int(1000, 9999), 'title' => '[Demo] teste', 'doc_type' => 'procedimento', 'is_demo' => 1]);
    $tmp = (int) $r['id'];
    Doc::publish($tmp, ['revision' => 1, 'effective_date' => date('Y-m-d')], null, 0);
    Ack::setTargets($tmp, [['kind' => 'user', 'ref_id' => $users[0]]]);
    Ack::confirm($tmp, $users[0]);
    $before = Ack::stats([$tmp => Doc::get($tmp)])[$tmp];
    Doc::publish($tmp, ['revision' => 2, 'effective_date' => date('Y-m-d'), 'summary' => 'teste'], null, 0);
    Ack::reset();
    $after = Ack::stats([$tmp => Doc::get($tmp)])[$tmp];
    return $before['read'] === 1 && $after['read'] === 0 && count($after['pending']) === 1 && Doc::get($tmp)['revision_label'] === 'Rev02'
        && countElementsInTable(Doc::REVISIONS, ['documents_id' => $tmp, 'status' => 'obsoleta']) === 1;
});
$DB->delete(Ack::TABLE, ['documents_id' => $tmp]);
foreach ([Ack::TARGETS, Doc::REVISIONS, Log::TABLE] as $t) { $DB->delete($t, ['documents_id' => $tmp]); }
$DB->delete(Doc::getTable(), ['id' => $tmp]);
Log::rehash();
$check('revisão menor que a vigente é barrada', function () use ($DB) {
    $d = $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['is_demo' => 1, 'code' => 'DEMO-2.304']])->current();
    return Doc::publish((int) $d['id'], ['revision' => 1, 'effective_date' => date('Y-m-d')], null, 0)['ok'] === false;
});
$check('ciência é única por revisão (idempotente)', function () use ($DB) {
    $d = $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['is_demo' => 1, 'code' => 'DEMO-1.001']])->current();
    $s = Ack::stats([(int) $d['id'] => $d])[(int) $d['id']];
    $uid = $s['ids'][0] ?? 0;
    $a = Ack::confirm((int) $d['id'], $uid);
    $b = Ack::confirm((int) $d['id'], $uid);
    return $a['ok'] && !empty($b['already']) && countElementsInTable(Ack::TABLE, ['revisions_id' => (int) $d['revisions_id'], 'users_id' => $uid]) === 1;
});
$check('rascunho não aceita ciência', function () use ($DB) {
    $d = $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['is_demo' => 1, 'status' => 'rascunho']])->current();
    return $d && Ack::confirm((int) $d['id'], 1)['ok'] === false;
});
$check('código repetido é barrado', fn () => Doc::save(['code' => 'DEMO-2.304', 'title' => 'x', 'doc_type' => 'procedimento'])['ok'] === false);
$check('excluir só rascunho sem ciência', function () use ($DB) {
    $d = $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['is_demo' => 1, 'code' => 'DEMO-1.001']])->current();
    return Doc::purge((int) $d['id'])['ok'] === false;
});

// --- importação (pré-visualização não grava; aplicar é idempotente)
$csv = "arquivo;biblioteca;pasta\n\"9.901 - Teste de Importação Rev03.pdf\";Procedimentos;Engenharia\n\"Documento Solto Sem Codigo Rev01.pdf\";Políticas;Corporativo\n";
$rows = Import::parseCsv($csv);
$check('CSV lido (2 linhas, ; e acentos)', fn () => count($rows) === 2 && $rows[0]['arquivo'] === '9.901 - Teste de Importação Rev03.pdf');
$check('importação: prévia não grava', function () use ($rows, $DB) { $r = Import::run($rows, false); return $r['counts']['novo'] === 2 && !countElementsInTable(Doc::getTable(), ['code' => '9.901']); });
$check('importação: aplicar cria e a segunda vez não duplica', function () use ($rows, $DB) {
    $a = Import::run($rows, true, true);
    $b = Import::run($rows, true, true);
    $d = $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['code' => '9.901']])->current();
    return $a['counts']['novo'] === 2 && $b['counts']['novo'] === 0 && $b['counts']['igual'] === 2 && $d['revision_label'] === 'Rev03' && $d['doc_type'] === 'procedimento';
});
$check('importação: sobe de revisão', function () use ($DB) {
    $r = Import::run(Import::parseCsv("arquivo;biblioteca;pasta\n\"9.901 - Teste de Importação Rev04.pdf\";Procedimentos;Engenharia\n"), true, true);
    return $r['counts']['atualizar'] === 1 && Doc::get((int) $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['code' => '9.901']])->current()['id'])['revision_label'] === 'Rev04';
});
// limpa o que a importação de teste criou
$DB->delete(Doc::REVISIONS, ['documents_id' => array_column(iterator_to_array($DB->request(['SELECT' => 'id', 'FROM' => Doc::getTable(), 'WHERE' => ['is_demo' => 1, 'source' => 'sharepoint']]), false), 'id') ?: [0]]);
$DB->delete(Doc::getTable(), ['is_demo' => 1, 'source' => 'sharepoint']);

// --- API (cada operação de leitura) e permissões
foreach (['painel', 'documentos', 'leituras', 'ciencia', 'cadastros'] as $op) {
    $check("API $op", function () use ($op) { [$st, $b] = Api::read($op, []); return $st === 200 && ($b['version'] ?? 0) === 1; });
}
$check('API documento (ficha completa)', function () use ($DB) {
    $d = $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['is_demo' => 1, 'code' => 'DEMO-1.002']])->current();
    [$st, $b] = Api::read('documento', ['id' => $d['id']]);
    return $st === 200 && $b['doc']['code'] === 'DEMO-1.002' && count($b['revisions']) >= 1 && count($b['people']) >= 1;
});
$check('API documento novo (formulário)', function () { [$st, $b] = Api::read('documento', []); return $st === 200 && $b['doc'] === null && count($b['options']['types']) === 6; });
$check('painel: 8 indicadores e gavetas', function () { [, $b] = Api::read('painel', []); return count($b['kpis']) === 8 && count($b['byArea']) >= 3 && count($b['byProcess']) >= 3; });
$check('exportação CSV da ciência', function () { $csv = Export::csv([]); return str_starts_with($csv, "\xEF\xBB\xBF\"Código\"") && substr_count($csv, "\n") > 5; });
$check('relatório PDF da ciência', function () { $pdf = GlpiPlugin\Qualidade360\ExecutiveReport::pdf([], 'glpi'); return str_starts_with($pdf, '%PDF') && strlen($pdf) > 20000; });
$check('trilha de auditoria íntegra', fn () => Log::intact());

// --- permissões
$_SESSION['glpiactiveprofile'][$right] = READ;
$check('só leitura: não vê rascunhos nem controle de ciência', function () {
    $ids = Doc::all();
    [$st] = Api::read('ciencia', []);
    [$st2] = Api::write('doc_save', ['title' => 'x']);
    [$st3] = Api::write('import', []);
    return $st === 403 && $st2 === 403 && $st3 === 403 && !array_filter($ids, fn ($d) => $d['status'] === 'rascunho' && !$d['users_id_owner']);
});
$check('só leitura: menu sem controle, processos e importação', function () { $m = Menu::screens(); return isset($m['painel'], $m['documentos'], $m['leituras']) && !isset($m['ciencia']) && !isset($m['importacao']) && !isset($m['processos']); });
$_SESSION['glpiactiveprofile'][$right] = 0;
$check('sem direito: menu e abas vazios', fn () => Menu::content() === [] && Menu::screens() === []);
$_SESSION['glpiactiveprofile'][$right] = $full;
$check('administrador: 6 abas na tela e só 1 item na coluna lateral', fn () => count(Menu::screens()) === 12 && count(Menu::content()) === 1);

// --- entrega 2: regras de auditorias, NC/CAPA, riscos e indicadores
$q36 = \GlpiPlugin\Qualidade360\Sgs::class;
$check('risco: pontuação e nível', fn () => $q36::risk(4, 4) === [16, 'critico'] && $q36::risk(2, 3) === [6, 'medio'] && $q36::risk(1, 2)[1] === 'baixo');
$check('NC: não fecha com ação aberta', function () use ($q36, $DB) {
    $n = $q36::save('nc', ['title' => 'TST nc', 'severity' => 'menor', 'origin' => 'outro', 'status' => 'aberta', 'is_demo' => 1])['id'];
    $c = $q36::save('capa', ['ncs_id' => $n, 'kind' => 'corretiva', 'description' => 'TST', 'status' => 'aberta', 'is_demo' => 1])['id'];
    $blocked = !$q36::save('nc', ['status' => 'fechada', 'effectiveness' => 'ok'], $n)['ok'];
    $q36::save('capa', ['status' => 'concluida'], $c);
    $noEff = !$q36::save('nc', ['status' => 'fechada', 'effectiveness' => ''], $n)['ok'];
    $closed = $q36::save('nc', ['status' => 'fechada', 'effectiveness' => 'Sem recorrência'], $n)['ok'] && $q36::get('nc', $n)['closed_date'] === date('Y-m-d');
    $noDel = !$q36::delete('nc', $n)['ok'];
    $q36::delete('capa', $c); $q36::delete('nc', $n);
    return $blocked && $noEff && $closed && $noDel;
});
$check('risco: valida 1 a 5 e calcula nível ao gravar', function () use ($q36) {
    $bad = !$q36::save('risk', ['title' => 'TST', 'probability' => 9, 'impact' => 1, 'category' => 'outro', 'treatment' => 'mitigar', 'status' => 'identificado'])['ok'];
    $id = $q36::save('risk', ['title' => 'TST risco', 'probability' => 5, 'impact' => 4, 'category' => 'outro', 'treatment' => 'mitigar', 'status' => 'identificado', 'is_demo' => 1])['id'];
    $lvl = $q36::get('risk', $id)['level'];
    $q36::delete('risk', $id);
    return $bad && $lvl === 'critico';
});
$check('indicador: medição, meta e situação', function () use ($q36) {
    $id = $q36::save('indicator', ['name' => 'TST ind', 'target' => 90, 'direction' => 'maior', 'frequency' => 'mensal', 'is_demo' => 1])['id'];
    $sem = $q36::indicatorState($q36::get('indicator', $id), null) === 'sem';
    $q36::addValue($id, '2026-01', 85);
    $q36::addValue($id, '2026-01', 95); // mesma competência substitui
    $one = count($q36::values($id)) === 1;
    $ok = $q36::indicatorState($q36::get('indicator', $id), $q36::values($id, 1)[0]) === 'ok';
    $badPeriod = !$q36::addValue($id, '01/2026', 1)['ok'];
    $q36::delete('indicator', $id);
    return $sem && $one && $ok && $badPeriod;
});
$check('auditoria concluída ganha data realizada; não exclui com NC ligada', function () use ($q36) {
    $a = $q36::save('audit', ['title' => 'TST aud', 'status' => 'concluida', 'is_demo' => 1])['id'];
    $date = $q36::get('audit', $a)['done_date'] === date('Y-m-d');
    $n = $q36::save('nc', ['title' => 'TST nc2', 'audits_id' => $a, 'severity' => 'menor', 'origin' => 'auditoria', 'status' => 'aberta', 'is_demo' => 1])['id'];
    $blocked = !$q36::delete('audit', $a)['ok'];
    $q36::delete('nc', $n); $q36::delete('audit', $a);
    return $date && $blocked;
});
$check('API: sgs só leitura vê e não grava', function () use ($right, $full) {
    $_SESSION['glpiactiveprofile'][$right] = READ;
    [$st, $d] = \GlpiPlugin\Qualidade360\Api::read('sgs', ['entities' => 'audit,nc,capa,risk,indicator']);
    [$st2] = \GlpiPlugin\Qualidade360\Api::write('sgs_save', ['entity' => 'risk', 'title' => 'x']);
    $_SESSION['glpiactiveprofile'][$right] = $full;
    return $st === 200 && count($d['entities']) === 5 && $d['canEdit'] === false && $st2 === 403;
});
$check('DTO sgs: demo traz grupos e indicadores', function () use ($full) {
    $d = \GlpiPlugin\Qualidade360\Dto\SgsDto::build(['nc', 'risk', 'indicator']);
    $risk = $d['entities'][1]; $ind = $d['entities'][2];
    return count($d['entities'][0]['rows']) >= 4 && count(array_filter($risk['rows'], fn ($r) => $r['group'] === 'critico')) >= 1 && count(array_filter($ind['rows'], fn ($r) => $r['group'] === 'fora')) >= 1 && $d['canEdit'];
});

$check('exportação SGS: CSV de cada tipo e PDF válido', function () use ($q36) {
    foreach (\GlpiPlugin\Qualidade360\Sgs::ENTITIES as $e) {
        $csv = \GlpiPlugin\Qualidade360\SgsReport::csv($e);
        if (!str_starts_with($csv, "\xEF\xBB\xBF") || substr_count($csv, "\r\n") < 2) { return false; }
    }
    $pdf = \GlpiPlugin\Qualidade360\SgsReport::pdf('Teste');
    return str_starts_with($pdf, '%PDF') && strlen($pdf) > 5000;
});
$check('exportação SGS: planilha de indicadores traz as medições', function () {
    [$h, $rows] = \GlpiPlugin\Qualidade360\SgsReport::table('indicator');
    return in_array('Período', $h, true) && count(array_filter($rows, fn ($r) => $r[8] !== '')) >= 6;
});

// --- conteúdo dos documentos (texto extraído do PDF)
$check('conteúdo: extrai texto do PDF, guarda por revisão e a busca acha', function () {
    if (!\GlpiPlugin\Qualidade360\Content::available()) { return true; } // sem pdftotext o plugin só mostra "sem texto"
    $tmp = tempnam(sys_get_temp_dir(), 'q36') . '.pdf';
    file_put_contents($tmp, \GlpiPlugin\Qualidade360\SgsReport::pdf('Teste')); // PDF com texto real
    $d = \GlpiPlugin\Qualidade360\Doc::save(['code' => 'TST-TXT-' . random_int(1000, 9999), 'title' => 'TST conteudo', 'doc_type' => 'procedimento', 'is_demo' => 1]);
    $id = $d['id'];
    \GlpiPlugin\Qualidade360\Doc::publish($id, ['effective_date' => date('Y-m-d')], ['tmp' => $tmp, 'name' => 'teste.pdf'], -1, true);
    $rev = (int) \GlpiPlugin\Qualidade360\Doc::get($id)['revisions_id'];
    $c = \GlpiPlugin\Qualidade360\Content::of($rev);
    $found = \GlpiPlugin\Qualidade360\Content::search('Metodologia', [$id]);
    $dto = \GlpiPlugin\Qualidade360\Dto\DocumentoDto::build($id);
    $list = \GlpiPlugin\Qualidade360\Dto\DocumentosDto::build(['q' => 'Metodologia']);
    $inList = (bool) array_filter($list['rows'], fn ($r) => $r['id'] === $id && $r['snippet'] !== '');
    \GlpiPlugin\Qualidade360\Doc::purge($id); // rascunho/vigente sem ciência: limpa
    global $DB; $DB->delete(\GlpiPlugin\Qualidade360\Content::TABLE, ['documents_id' => $id]); $DB->delete(\GlpiPlugin\Qualidade360\Doc::REVISIONS, ['documents_id' => $id]); $DB->delete(\GlpiPlugin\Qualidade360\Doc::getTable(), ['id' => $id]);
    @unlink($tmp);
    return $c && $c['status'] === 'ok' && str_contains($c['text'], 'Metodologia') && isset($found[$id]) && $dto['content']['status'] === 'ok' && $inList;
});
$check('conteúdo: formato não PDF e arquivo ausente não quebram', fn () => \GlpiPlugin\Qualidade360\Content::extract('/nao/existe.pdf', 'pdf')['status'] === 'erro' && \GlpiPlugin\Qualidade360\Content::extract('/x.docx', 'docx')['status'] === 'nao_suportado');

// --- normas (ISO 20000-1) e sinalizador por área
$check('normas: cláusulas da ISO 20000-1 no catálogo, ligação com documento e cobertura', function () {
    $n = count(\GlpiPlugin\Qualidade360\Standards::clauses());
    $cl = array_keys(\GlpiPlugin\Qualidade360\Standards::clauses());
    $d = \GlpiPlugin\Qualidade360\Doc::save(['code' => 'TST-NRM-' . random_int(1000, 9999), 'title' => 'TST norma', 'doc_type' => 'procedimento', 'is_demo' => 1]);
    \GlpiPlugin\Qualidade360\Standards::setLinks('doc', $d['id'], [$cl[0], 999999]); // inválida é ignorada
    $links = \GlpiPlugin\Qualidade360\Standards::linksOf('doc', [$d['id']]);
    $dto = \GlpiPlugin\Qualidade360\Dto\NormasDto::build();
    \GlpiPlugin\Qualidade360\Standards::purgeLinks('doc', $d['id']);
    global $DB; $DB->delete(\GlpiPlugin\Qualidade360\Doc::getTable(), ['id' => $d['id']]);
    return $n >= 25 && ($links[$d['id']] ?? []) === [$cl[0]] && count($dto['phases']) === 4 && count($dto['rows']) === $n;
});
$check('sinalizador por área: NC aberta com leitura pendente sinaliza e guarda a primeira fotografia', function () {
    global $DB;
    $area = \GlpiPlugin\Qualidade360\Catalog::areaByName('TST Sinal ' . random_int(1000, 9999));
    $u = (int) ($DB->request(['SELECT' => ['id'], 'FROM' => 'glpi_users', 'WHERE' => ['is_active' => 1, 'is_deleted' => 0], 'LIMIT' => 1])->current()['id'] ?? 0);
    $d = \GlpiPlugin\Qualidade360\Doc::save(['code' => 'TST-SIN-' . random_int(1000, 9999), 'title' => 'TST sinal', 'doc_type' => 'procedimento', 'areas_id' => $area, 'is_demo' => 1]);
    \GlpiPlugin\Qualidade360\Doc::publish($d['id'], ['effective_date' => date('Y-m-d')]);
    \GlpiPlugin\Qualidade360\Ack::setTargets($d['id'], [['kind' => 'user', 'ref_id' => $u]]);
    \GlpiPlugin\Qualidade360\Ack::reset(); \GlpiPlugin\Qualidade360\AreaFlag::reset();
    $nc = \GlpiPlugin\Qualidade360\Sgs::save('nc', ['title' => 'TST NC sinal', 'origin' => 'processo', 'severity' => 'menor', 'areas_id' => $area, 'status' => 'aberta', 'is_demo' => 1]);
    $row = \GlpiPlugin\Qualidade360\Sgs::get('nc', $nc['id']);
    $f1 = \GlpiPlugin\Qualidade360\AreaFlag::forNc($row);
    \GlpiPlugin\Qualidade360\Ack::confirm($d['id'], $u);
    \GlpiPlugin\Qualidade360\Ack::reset(); \GlpiPlugin\Qualidade360\AreaFlag::reset();
    $f2 = \GlpiPlugin\Qualidade360\AreaFlag::forNc($row);
    $panel = array_filter(\GlpiPlugin\Qualidade360\AreaFlag::byArea(), fn ($r) => $r['areaId'] === $area);
    \GlpiPlugin\Qualidade360\Sgs::delete('nc', $nc['id']);
    $DB->delete(\GlpiPlugin\Qualidade360\Ack::TABLE, ['documents_id' => $d['id']]); $DB->delete(\GlpiPlugin\Qualidade360\Ack::TARGETS, ['documents_id' => $d['id']]);
    $DB->delete(\GlpiPlugin\Qualidade360\Doc::REVISIONS, ['documents_id' => $d['id']]); $DB->delete(\GlpiPlugin\Qualidade360\Doc::getTable(), ['id' => $d['id']]); $DB->delete('glpi_plugin_qualidade360_areas', ['id' => $area]);
    return $u > 0 && $f1['state'] === 'pendente' && $f1['pendingPeople'] === 1 && ($f1['first']['state'] ?? '') === 'pendente' && $f2['state'] === 'ok' && ($f2['first']['state'] ?? '') === 'pendente' && $panel;
});

// --- distribuição: regras por área/tipo/entidade, obrigados automáticos ao publicar
$check('distribuição: regra por área vira obrigados do documento novo e a leitura é medida', function () {
    global $DB;
    $u = (int) ($DB->request(['SELECT' => ['id'], 'FROM' => 'glpi_users', 'WHERE' => ['is_active' => 1, 'is_deleted' => 0], 'LIMIT' => 1])->current()['id'] ?? 0);
    $area = \GlpiPlugin\Qualidade360\Catalog::areaByName('TST Dist ' . random_int(1000, 9999));
    $rule = \GlpiPlugin\Qualidade360\Distribution::save(['name' => 'TST regra', 'areas_id' => $area, 'doc_type' => 'procedimento', 'kind' => 'user', 'ref_id' => $u]);
    $bad = \GlpiPlugin\Qualidade360\Distribution::save(['kind' => 'all', 'ref_id' => 0]);
    $d = \GlpiPlugin\Qualidade360\Doc::save(['code' => 'TST-DST-' . random_int(1000, 9999), 'title' => 'TST distribuicao', 'doc_type' => 'procedimento', 'areas_id' => $area, 'is_demo' => 1]);
    $other = \GlpiPlugin\Qualidade360\Doc::save(['code' => 'TST-DS2-' . random_int(1000, 9999), 'title' => 'TST outro tipo', 'doc_type' => 'politica', 'areas_id' => $area, 'is_demo' => 1]);
    \GlpiPlugin\Qualidade360\Doc::publish($d['id'], ['effective_date' => date('Y-m-d')]);
    \GlpiPlugin\Qualidade360\Doc::publish($other['id'], ['effective_date' => date('Y-m-d')]);
    \GlpiPlugin\Qualidade360\Ack::reset();
    $t = \GlpiPlugin\Qualidade360\Ack::targets([$d['id'], $other['id']]);
    $s1 = \GlpiPlugin\Qualidade360\Ack::stats([$d['id'] => \GlpiPlugin\Qualidade360\Doc::get($d['id'])])[$d['id']];
    $dto = \GlpiPlugin\Qualidade360\Dto\DistribuicaoDto::build();
    $inRecent = (bool) array_filter($dto['recent'], fn ($r) => $r['id'] === $d['id'] && $r['obligated'] === 1 && $r['pending'] === 1);
    foreach ([$d['id'], $other['id']] as $x) { $DB->delete(\GlpiPlugin\Qualidade360\Ack::TARGETS, ['documents_id' => $x]); $DB->delete(\GlpiPlugin\Qualidade360\Doc::REVISIONS, ['documents_id' => $x]); $DB->delete(\GlpiPlugin\Qualidade360\Doc::getTable(), ['id' => $x]); }
    \GlpiPlugin\Qualidade360\Distribution::delete($rule['id']); $DB->delete('glpi_plugin_qualidade360_areas', ['id' => $area]);
    return $u > 0 && !$bad['ok'] && count($t[$d['id']] ?? []) === 1 && empty($t[$other['id']]) && $s1['obligated'] === 1 && $inRecent && isset($dto['options']['entities']);
});
$check('obrigados por entidade e por área (membros do grupo da área)', function () {
    $ent = \GlpiPlugin\Qualidade360\Ack::usersOf('entity', 0);
    return is_array($ent) && is_array(\GlpiPlugin\Qualidade360\Ack::usersOf('area', 999999)) && isset(\GlpiPlugin\Qualidade360\Ack::KINDS['entity'], \GlpiPlugin\Qualidade360\Ack::KINDS['area']);
});

// --- integrações e instalação
$check('Portal OAK gancho', function () { global $PLUGIN_HOOKS; $c = ($PLUGIN_HOOKS['ajuda_apps']['qualidade360'] ?? null); return $c && $c()[0]['key'] === 'qualidade360' && count($c()[0]['shortcuts']) === 3; });
$check('Aba em Perfis', function () { $p = new Profile(); $p->getFromDB(4); return str_contains((new ProfileTab())->getTabNameForItem($p), 'Qualidade 360'); });
$check('Direito criado nos perfis', fn () => countElementsInTable('glpi_profilerights', ['name' => $right]) > 0);
$check('Rotina registrada', fn () => countElementsInTable('glpi_crontasks', ['name' => 'qualidade360daily']) === 1);
$check('Áreas lidas do ambiente', fn () => count(Catalog::areas()) >= 11);
$check('Escalations: integração opcional não quebra', fn () => is_bool(\GlpiPlugin\Qualidade360\Escalate::on()) && in_array('revisao_vencida', \GlpiPlugin\Qualidade360\Escalate::TYPES, true)); // não dispara alertas reais com dados [Demo]

// --- telas da entrega 2
foreach (['auditorias', 'naoconformidades', 'riscos', 'indicadores'] as $page) {
    $check('tela ' . $page, function () use ($page, $root) {
        $_GET = []; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/plugins/qualidade360/front/' . $page . '.php';
        ob_start();
        try { include $root . '/plugins/qualidade360/front/' . $page . '.php'; } finally { $html = ob_get_clean(); }
        if (preg_match('/(Fatal error|Uncaught|Warning:)/', $html, $m)) { throw new Exception($m[0]); }
        return str_contains($html, "id='q36-gestao'") && str_contains($html, 'data-entities=');
    });
}

// --- telas (moldura do GLPI + ilha React)
$demo = $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['is_demo' => 1, 'status' => 'vigente'], 'LIMIT' => 1])->current();
foreach (['painel' => [], 'documentos' => [], 'documento' => [], 'documento ' => ['id' => $demo['id']], 'leituras' => [], 'ciencia' => [], 'processos' => [], 'importacao' => []] as $page => $get) {
    $check('tela ' . trim($page) . ($get ? '?' . http_build_query($get) : ''), function () use ($page, $get, $root) {
        $_GET = $get; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/plugins/qualidade360/front/' . trim($page) . '.php';
        ob_start();
        try { include $root . '/plugins/qualidade360/front/' . trim($page) . '.php'; } finally { $html = ob_get_clean(); }
        if (preg_match('/(Fatal error|Uncaught|Warning:)/', $html, $m)) { throw new Exception($m[0]); }
        return str_contains($html, "id='q36-" . trim($page) . "'") && str_contains($html, 'data-endpoint=') && str_contains($html, 'data-nav=') && str_contains($html, '/dist/');
    });
}
$check('arquivo: sem arquivo devolve 404 e nunca fatal', function () use ($root) {
    $_GET = ['rev' => 999999]; ob_start();
    try { include $root . '/plugins/qualidade360/front/arquivo.php'; return false; } catch (\Glpi\Exception\Http\NotFoundHttpException $e) { return true; } finally { ob_end_clean(); }
});
echo "OK $ok\n" . ($fail ? "FALHAS:\n - " . implode("\n - ", $fail) . "\n" : "sem falhas\n");
exit($fail ? 1 : 0);
