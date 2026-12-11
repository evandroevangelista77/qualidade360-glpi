<?php
/**
 * Assistente do Qualidade 360 (precisa dos dados [Demo] e da Central de Ajuda ativa):
 * telas e campos ensinados, um artigo por documento na base, respostas sobre cada documento, consumo da base e liga/desliga.
 *   sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tests/assistente.php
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
$right = 'plugin_qualidade360';
$_SESSION['glpiactiveprofile'][$right] = (int) (ProfileRight::getProfileRights($_SESSION['glpiactiveprofile']['id'], [$right])[$right] ?? 0);

use GlpiPlugin\Qualidade360\{Assistente as A, Conhecimento, Doc, KbSync};

$ok = 0;
$fail = [];
$check = function (string $label, bool $v) use (&$ok, &$fail) { $v ? $ok++ : $fail[] = $label; };
$expect = function (string $q, bool $answers, ?string $contains = null, bool $strict = true) use (&$ok, &$fail) {
    $r = A::answer($q, $strict);
    $text = $r[0] ?? '';
    if (($r !== null) !== $answers || ($contains !== null && !str_contains(mb_strtolower($text), mb_strtolower($contains)))) {
        $fail[] = "«{$q}» → " . ($r === null ? 'null' : mb_substr($text, 0, 90));
        return;
    }
    $ok++;
};
$ajuda = Plugin::isPluginActive('ajuda') && class_exists(GlpiPlugin\Ajuda\Knowledge::class);

// ---------------------------------------------------------------- conhecimento escrito: telas, campos, dicas
$T = Conhecimento::topics();
$check('base: pelo menos 45 perguntas em 13 grupos', count($T) >= 45 && count(Conhecimento::GROUPS) === 13 && !array_diff(array_unique(array_column($T, 0)), array_keys(Conhecimento::GROUPS)) && !array_diff(array_keys(Conhecimento::GROUPS), array_unique(array_column($T, 0))));
$bad = array_keys(array_filter($T, fn ($t) => $t[1] === '' || !$t[2] || mb_strlen($t[3]) < 60));
$check('base: toda pergunta tem título, palavras-chave e texto (' . implode(',', $bad) . ')', !$bad);
$tips = count(array_filter($T, fn ($t) => str_contains($t[3], 'Dica')));
$check("base: a maioria das respostas traz uma dica ($tips)", $tips >= 30);
$paths = [];
foreach ($T as $t) {
    foreach ($t[4] as $b) {
        $paths[$b[2]] = true;
    }
}
foreach (['painel', 'documentos', 'leituras', 'ciencia', 'distribuicao', 'processos', 'importacao', 'normas', 'auditorias', 'naoconformidades', 'riscos', 'indicadores'] as $screen) {
    $check("telas: há resposta com botão para $screen", (bool) array_filter(array_keys($paths), fn ($p) => str_contains($p, "/front/$screen.php")));
}
if ($ajuda) {
    $wrong = [];
    foreach ($T as $k => [, $title]) {
        $r = GlpiPlugin\Ajuda\Knowledge::answer($T, Conhecimento::GROUPS, $title, true, [A::class, 'path'], false);
        if (!$r || !str_starts_with($r[0], $title)) {
            $wrong[] = $k;
        }
    }
    $check('base: o título de cada pergunta leva à própria resposta (' . implode(',', array_slice($wrong, 0, 5)) . ')', !$wrong);
}
// cada campo das telas tem resposta
$fields = [
    'código' => 'identificador único', 'título' => 'sem o código', 'tipo' => 'procedimento', 'área' => 'grupo do glpi', 'processo' => 'cada processo', 'dono' => 'elabora e mantém', 'aprovador' => 'aprova as revisões',
    'revisar a cada' => 'periodicidade', 'exige ciência' => 'confirmar a leitura', 'observações' => 'texto livre', 'arquivo' => 'hash', 'revisão nº' => 'menor que a atual', 'vigente desde' => 'início da vigência',
    'o que mudou' => 'resumo da alteração',
];
foreach ($fields as $field => $needle) {
    $expect("O que coloco no campo $field do documento?", true, $needle, true);
}
foreach (['gravidade da não conformidade' => 'maior', 'causa raiz' => 'por que aconteceu', 'verificação de eficácia' => 'não volta', 'probabilidade e impacto do risco' => 'produto', 'meta do indicador' => 'melhor quando',
    'frequência do indicador' => 'mensal', 'auditor líder' => 'escalations', 'prazo para ler' => '15 dias', 'tipo de regra de obrigados' => 'cargo'] as $q => $needle) {
    $expect("O que preencho em $q?", true, $needle, true);
}
// do assunto (frases do usuário)
$expect('Como dou ciência em um documento?', true, 'Li e compreendi');
$expect('o que acontece quando publico uma nova revisão do procedimento?', true, 'obsoleta');
$expect('quem precisa dar ciência na política?', true, 'obrigados');
$expect('o que tenho para ler?', true);
$expect('como aprendo a usar o Qualidade 360?', true, 'caminho', true);
$expect('Como registro uma auditoria interna?', true, 'auditor líder');
$expect('Como trato uma não conformidade?', true, 'causa raiz');
$expect('Como funciona a matriz de riscos?', true, '15 ou mais');
$expect('Como lanço a medição de um indicador?', true, 'lançar medição');
$expect('não vejo a aba controle de ciência', true, 'ver a ciência de todos');
$expect('publiquei e todo mundo ficou pendente', true, 'esperado');
$expect('quais documentos estão com a revisão vencida?', true, 'vencid');
$expect('quem ainda não deu ciência?', true);
// conversa geral do Portal: só o que é claramente do assunto
$expect('Como dou ciência em um documento?', true, 'Li e compreendi', false);
$expect('como aprendo a usar o Qualidade 360?', true, 'caminho', false);
$expect('como trocar de área no GLPI', false, null, false);
$expect('quais clientes fecharam este mês?', false, null, false);
$expect('ajuda', true, 'cada tela e cada campo', true);
// separação: chamados e outros assuntos ficam de fora
foreach (['quero abrir um chamado de impressora', 'status do chamado 1097', 'meus chamados abertos', 'qual o preço do dólar?', 'minha vpn não conecta, abrir chamado', 'quais clientes fecharam este mês?', 'quanto tenho em aberto no funil?'] as $q) {
    $expect($q, false, null, true);
}

// ---------------------------------------------------------------- um artigo na base por documento
if (!$ajuda || !KbSync::available()) {
    echo "     (Central de Ajuda indisponível: testes da base pulados)\n";
} else {
    $vig = array_filter(iterator_to_array($DB->request(['FROM' => Doc::getTable()]), false), fn ($d) => $d['status'] === 'vigente');
    $r = KbSync::sync();
    $check('sincronização: ' . json_encode($r), $r['total'] >= count($vig));
    $missing = array_filter($vig, fn ($d) => !(($a = KbSync::article((int) $d['id'])) && $a['status'] === 'published'));
    $check('base: TODO documento vigente tem um artigo publicado (' . count($missing) . ' sem artigo de ' . count($vig) . ')', !$missing);
    $again = KbSync::sync();
    $check('base: sincronizar de novo não duplica nem regrava (iguais = vigentes)', $again['criados'] === 0 && $again['atualizados'] === 0 && $again['iguais'] === count($vig));
    $cats = GlpiPlugin\Ajuda\Knowledge::categoryIds([KbSync::ROOT]);
    $nArt = (int) countElementsInTable('glpi_plugin_ajuda_articles', ['source' => 'q360', 'status' => 'published']);
    $check("base: os artigos ficam nas categorias de tipo sob \"Documentos da qualidade\" ($nArt artigos)", count($cats) >= 7 && $nArt === count($vig));
    // um documento com texto lido do PDF (ou o primeiro vigente)
    $doc = null;
    foreach ($vig as $d) {
        $c = $d['revisions_id'] ? GlpiPlugin\Qualidade360\Content::of((int) $d['revisions_id']) : null;
        if ($c && $c['status'] === 'ok' && mb_strlen($c['text']) > 800) {
            $doc = $d;
            break;
        }
    }
    $doc ??= array_values($vig)[0];
    $art = KbSync::articleFull((int) $doc['id']);
    $titles = array_column($art['steps'], 'title');
    $check('artigo: tem "Do que trata", "Quem deve ler", "Revisão e vigência" e "Onde está o documento"', in_array('Do que trata', $titles, true) && in_array('Quem deve ler e como dar ciência', $titles, true) && in_array('Revisão e vigência', $titles, true) && in_array('Onde está o documento', $titles, true));
    $check('artigo: o título traz o código e o resumo traz tipo, área e revisão', str_contains($art['title'], '(' . $doc['code'] . ')') && str_contains($art['summary'], $doc['revision_label'] ?: 'sem revisão'));
    // perguntas sobre o documento
    $expectDoc = function (string $q, string $contains) use ($check) {
        $r = A::answer($q, true);
        $check("documento: «$q»", $r !== null && str_contains(mb_strtolower($r[0]), mb_strtolower($contains)));
    };
    $expectDoc('Do que trata o ' . $doc['title'] . '?', $doc['code']);
    $expectDoc('Qual o assunto do documento ' . $doc['code'] . '?', $doc['title']);
    $expectDoc('Quem é o dono do ' . $doc['code'] . '?', 'Dono:');
    $expectDoc('Quem aprova o ' . $doc['code'] . '?', 'Aprovador:');
    $expectDoc('Qual a próxima revisão do ' . $doc['code'] . '?', 'Próxima revisão');
    $expectDoc('Qual a revisão vigente do ' . $doc['code'] . '?', 'Revisão vigente');
    $expectDoc('Quem precisa dar ciência no ' . $doc['code'] . '?', 'ciência');
    $expectDoc('Preciso ler o ' . $doc['code'] . '?', 'Você:');
    $ans = A::answer('Do que trata o ' . $doc['title'] . '?', true);
    $check('documento: a resposta usa o artigo (resumo do documento e botão do artigo)', $ans && str_contains($ans[0], mb_substr((string) $art['steps'][0]['body'], 0, 40)) && (bool) array_filter($ans[1], fn ($a) => str_contains($a['url'], 'artigo.php')) && (bool) array_filter($ans[1], fn ($a) => str_contains($a['url'], 'documento.php')));
    $c = GlpiPlugin\Qualidade360\Content::of((int) $doc['revisions_id']);
    if ($c && $c['status'] === 'ok' && preg_match('/\b([A-Za-zÀ-ÿ]{6,})\b/u', mb_substr($c['text'], 1200, 800), $m)) {
        $word = $m[1];
        $r = A::answer('O que diz o ' . $doc['code'] . ' sobre ' . $word . '?', true);
        $check("documento: «o que diz sobre $word» devolve um trecho do texto", $r !== null && str_contains($r[0], 'Trecho do documento'));
        $r = A::answer('Quais documentos tratam de ' . $word . '?', true);
        $check("assunto: «quais documentos tratam de $word» lista documentos", $r !== null && str_contains($r[0], 'documento(s) tratam de'));
    }
    $r = A::answer('Quantos procedimentos vigentes existem?', true);
    $check('contagem por tipo', $r !== null && str_contains($r[0], 'vigente'));
    // fora de vigência o artigo é arquivado e volta quando o documento volta a ser vigente
    $DB->update(Doc::getTable(), ['status' => 'obsoleto'], ['id' => $doc['id']]);
    $arch = KbSync::sync((int) $doc['id']);
    $check('artigo: documento obsoleto tem o artigo arquivado', $arch['arquivados'] === 1 && KbSync::article((int) $doc['id'])['status'] === 'archived');
    $DB->update(Doc::getTable(), ['status' => 'vigente'], ['id' => $doc['id']]);
    $back = KbSync::sync((int) $doc['id']);
    $check('artigo: volta a publicado quando o documento volta a ser vigente', KbSync::article((int) $doc['id'])['status'] === 'published');

    // -------------------------------------------------------------- Central de Ajuda: ligar/desligar, consumir e aprender
    {
        $I = GlpiPlugin\Ajuda\Integrations::class;
        $S = GlpiPlugin\Ajuda\Settings::class;
        $keep = $S::get('assist_plugins');
        $keys = array_values(array_diff(array_filter(explode(',', $keep)), ['qualidade360']));
        $S::set(['assist_plugins' => implode(',', $keys)]);
        $check('config: desligado, o assunto não existe e o botão não aparece', $I::subjectInfo('qualidade360') === null && GlpiPlugin\Ajuda\Embed::assistant(['context' => ['subject' => 'qualidade360']]) === '');
        $opt = $I::options();
        $check('config: aparece em "O assistente conversa com" com a base consumida', isset($opt['qualidade360']) && empty($opt['qualidade360']['on']) && ($opt['qualidade360']['knowledge'] ?? 0) >= count($vig) && $opt['qualidade360']['subject'] === 'Qualidade 360');
        $ki = $I::knowledgeInfo('qualidade360');
        $check('config: informa as categorias e permite sincronizar', $ki && $ki['sync'] && $ki['articles'] >= count($vig) && in_array(KbSync::ROOT, $ki['categories'], true));
        $S::set(['assist_plugins' => implode(',', array_merge($keys, ['qualidade360']))]);
        $check('config: ligado, vira assunto próprio', $I::subjectInfo('qualidade360') !== null && str_contains(GlpiPlugin\Ajuda\Embed::assistant(['context' => ['subject' => 'qualidade360']]), 'Dúvida sobre Qualidade 360?'));
        $I::setContext(['subject' => 'qualidade360', 'screen' => 'teste']);
        $r = GlpiPlugin\Ajuda\Assistant::ask(0, 'Do que trata o ' . $doc['title'] . '?', 'widget');
        $check('chat: pergunta de documento é respondida dentro do assunto', str_contains($r['text'], $doc['code']) && !str_starts_with($r['text'], 'Não'));
        $r = GlpiPlugin\Ajuda\Assistant::ask(0, 'como eu faço para aprender sobre o Qualidade 360?', 'widget');
        $check('chat: "como aprendo" mostra a trilha com artigos de ensino', str_contains($r['text'], 'este é o caminho') && (bool) array_filter($r['actions'], fn ($a) => str_contains($a['url'], 'artigo.php')));
        $r = GlpiPlugin\Ajuda\Assistant::ask(0, 'status do chamado 1097', 'widget');
        $check('chat: pergunta de chamado só recebe o aviso', str_starts_with($r['text'], 'Aqui eu respondo só sobre Qualidade 360.'));
        // aprender: artigo criado à mão numa categoria do assunto passa a ser consumido sem configurar nada
        $catId = GlpiPlugin\Ajuda\Db::rows('categories', ['name' => 'Procedimentos', 'id' => $cats], ['id ASC'], 1)[0]['id'] ?? 0;
        $aid = GlpiPlugin\Ajuda\Article::save(0, ['title' => 'Regra zorbaqualx da sala de reunião', 'categories_id' => (int) $catId, 'summary' => 'Como usar a sala zorbaqualx.', 'intro' => 'A sala zorbaqualx exige reserva antecipada.', 'keywords' => 'zorbaqualx'],
            [['title' => 'Reserva', 'body' => 'Reserve a sala zorbaqualx com um dia de antecedência.']], 'publish');
        $r = GlpiPlugin\Ajuda\Assistant::ask(0, 'qual a regra da sala zorbaqualx?', 'widget');
        $check('chat: artigo novo criado à mão na base do assunto é consumido (aprende sozinho)', str_contains($r['text'], 'zorbaqualx') && (bool) array_filter($r['actions'], fn ($a) => str_contains($a['url'], 'artigo.php?id=' . $aid)));
        GlpiPlugin\Ajuda\Db::delete('steps', ['articles_id' => $aid]);
        GlpiPlugin\Ajuda\Db::delete('terms', ['articles_id' => $aid]);
        GlpiPlugin\Ajuda\Db::delete('articles', ['id' => $aid]);
        $I::setContext([]);
        $S::set(['assist_plugins' => $keep]);
    }
}

// ---------------------------------------------------------------- registro
$reg = A::registration();
$check('registro: assunto próprio, base e sincronização', $reg['subject'] === 'qualidade360' && count(A::examples()) === 2 && is_callable($reg['claims']) && !empty($reg['knowledge']['categories']) && is_callable($reg['knowledge']['sync']));
echo "OK $ok\n" . ($fail ? "FALHAS:\n - " . implode("\n - ", $fail) . "\n" : "sem falhas\n");
exit($fail ? 1 : 0);
