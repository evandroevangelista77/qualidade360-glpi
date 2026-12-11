<?php

namespace GlpiPlugin\Qualidade360;

/**
 * Assistente do Qualidade 360 para a Central de Ajuda (gancho ajuda_assist), como assunto próprio.
 *
 * Três fontes, nesta ordem:
 *  1. Os documentos de verdade, no escopo de quem pergunta (Access::scope): "do que trata o procedimento de férias?", "quem é o dono do 2.304?",
 *     "o que diz a política X sobre senha?", "quais documentos tratam de segurança?", "o que tenho para ler?", "quais revisões estão vencidas?".
 *     O que cada documento trata vem do ARTIGO dele na base (KbSync: um artigo por documento vigente, com objetivo, seções, quem deve ler e revisão).
 *  2. O conhecimento escrito (Conhecimento): cada tela e cada campo, com dicas e o que fazer quando algo não funciona.
 *  3. A base da Central: o assunto consome os artigos publicados nas categorias dele (Knowledge::fromBase, feito pelo núcleo), inclusive os criados à mão.
 * Em Configuração → "O assistente conversa com" o administrador liga ou desliga o assunto e sincroniza a base.
 */
class Assistente
{
    public const KEY = 'qualidade360';
    public const GROUPS = Conhecimento::GROUPS;

    public static function registration(): array
    {
        return [
            'key' => self::KEY, 'subject' => self::KEY, 'subject_name' => 'Qualidade 360',
            'name' => 'Qualidade 360: documentos, revisões e ciência de leitura', 'icon' => 'ti-certificate', 'color' => '#2f9e44', 'first' => true,
            'desc' => 'Ensina a usar cada tela e cada campo, encontra políticas, procedimentos e instruções, explica do que trata cada documento (um artigo por documento na base), '
                . 'mostra o que falta você ler e orienta a dar ciência. Quem vê tudo também consulta vencimentos e pendências.',
            'answer' => fn (string $q, bool $strict = false): ?array => self::answer($q, $strict),
            'claims' => fn (string $q): bool => self::claims($q),
            'examples' => fn (): array => self::examples(),
            'snapshot' => fn (): ?array => self::snapshot(),
            'pulse' => fn (): string => self::pulse(),
            'knowledge' => ['categories' => KbSync::categories(), 'sync' => fn (): string => KbSync::syncMessage(), 'label' => KbSync::ROOT . ' (um artigo por documento) e ' . KbSync::HOWTO],
        ];
    }

    public static function fold(string $s): string
    {
        return strtr(mb_strtolower(trim($s)), ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c']);
    }

    private const TICKET_RE = '/\b(chamad\w*|tickets?|incidentes?)\b/';
    private const ANCHOR_RE = '/\b(qualidade 360|lista mestra|ciencia|dar ciencia|li e compreendi|confirmar leitura|confirmacao de leitura|documentos? (da )?qualidade|sistema de gestao|politicas?|procedimentos?|instrucoes? de trabalho|'
        . 'revisao de (documento|procedimento|politica)|revis(ao|oes) (esta |estao )?vencid\w*|documentos?.*(vencid|a vencer)|obsolet\w*|quem (leu|ja leu)|iso ?9001|iso ?20000|iso ?27001|norma interna|'
        . 'o que (tenho|falta|preciso) (para|pra) ler|leituras? pendentes?|minhas leituras|ainda nao (dei|deu) ciencia|auditorias? internas?|nao conformidades?|acao (corretiva|preventiva)|capa|riscos? (critico|alto|de si)|matriz de riscos?|'
        . 'indicadores? do sgs|obrigados|sinalizador de leitura|distribuicao de documentos)\b/';

    /** Nas telas do plugin só entra pergunta de chamado se não for do assunto; no Portal só o que é claramente daqui. */
    public static function anchored(string $q): bool
    {
        $f = self::fold($q);
        return !preg_match(self::TICKET_RE, $f) && (bool) preg_match(self::ANCHOR_RE, $f);
    }

    /** Pergunta do assunto (para avisar nas telas de outros assuntos): termos do plugin, um documento citado ou uma resposta escrita exata. */
    public static function claims(string $q): bool
    {
        $f = self::fold($q);
        if (preg_match(self::TICKET_RE, $f)) {
            return false;
        }
        if (self::anchored($q)) {
            return true;
        }
        try {
            return Access::canView() && ((self::docish($f) && self::strongDoc($f) !== null) || \GlpiPlugin\Ajuda\Knowledge::answer(Conhecimento::topics(), Conhecimento::GROUPS, $q, false, [self::class, 'path'], false) !== null);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function path(string $path): string
    {
        return Menu::url($path);
    }

    public static function topics(): array
    {
        return Conhecimento::topics();
    }

    private static function act(string $label, string $icon, string $path): array
    {
        return ['kind' => 'app', 'label' => $label, 'icon' => $icon, 'url' => Menu::url($path)];
    }

    private static function docLink(array $d, string $label = ''): array
    {
        return ['kind' => 'app', 'label' => $label !== '' ? $label : $d['code'] . ' · ' . mb_substr($d['title'], 0, 24), 'icon' => 'ti-file-text', 'url' => Menu::url('/front/documento.php?id=' . (int) $d['id'])];
    }

    /** Pendências de leitura de quem pergunta. @return array<int,array> */
    private static function mine(): array
    {
        return array_values(Ack::pendingFor(Access::me(), Doc::all()));
    }

    public static function snapshot(): ?array
    {
        if (!Access::canView()) {
            return null;
        }
        $mine = self::mine();
        $text = $mine ? 'Você tem ' . count($mine) . ' documento(s) para dar ciência: ' . implode(', ', array_map(fn ($d) => $d['code'], array_slice($mine, 0, 5))) . '.' : 'Você está em dia com as leituras obrigatórias.';
        $docs = Doc::all();
        $vig = count(array_filter($docs, fn ($d) => $d['status'] === 'vigente'));
        $text .= "\nA base tem {$vig} documento(s) vigente(s)";
        if (Access::canAll() || Access::canEdit()) {
            $venc = count(array_filter($docs, fn ($d) => Doc::review($d) === 'vencido'));
            $semDono = count(array_filter($docs, fn ($d) => $d['status'] === 'vigente' && !(int) $d['users_id_owner']));
            $text .= ': ' . $venc . ' com revisão vencida e ' . $semDono . ' sem dono';
        }
        return [$text . '.', [self::act('Minhas leituras', 'ti-eye-check', '/front/leituras.php'), self::act('Painel da qualidade', 'ti-layout-dashboard', '/front/painel.php')], []];
    }

    public static function pulse(): string
    {
        if (!Access::canView()) {
            return '';
        }
        $n = count(self::mine());
        $vig = count(array_filter(Doc::all(), fn ($d) => $d['status'] === 'vigente'));
        return ($n ? "$n leitura(s) pendente(s) para você" : 'leituras em dia') . ' · ' . $vig . ' documento(s) vigente(s)';
    }

    public static function examples(): array
    {
        $chips = [
            ['label' => 'O que tenho para ler', 'icon' => 'ti-eye-check', 'ask' => 'O que tenho para ler?'],
            ['label' => 'Do que trata um documento', 'icon' => 'ti-file-search', 'ask' => 'Do que trata o procedimento de férias?'],
            ['label' => 'Achar por assunto', 'icon' => 'ti-search', 'ask' => 'Quais documentos tratam de segurança da informação?'],
        ];
        if (Access::canAll()) {
            $chips[] = ['label' => 'Revisões vencidas', 'icon' => 'ti-alert-triangle', 'ask' => 'Quais documentos estão com a revisão vencida?'];
            $chips[] = ['label' => 'Quem não leu', 'icon' => 'ti-users', 'ask' => 'Quem ainda não deu ciência?'];
        }
        $T = Conhecimento::topics();
        return [
            ['title' => 'Consultar agora', 'icon' => 'ti-search', 'chips' => $chips],
            ['title' => 'Como usar o Qualidade 360', 'icon' => 'ti-help-circle', 'chips' => \GlpiPlugin\Ajuda\Knowledge::chips($T, Conhecimento::GROUPS, ['fluxo', 'ciencia_dar', 'rev_publicar', 'campo_periodicidade', 'ciencia_obrigados', 'nc_campos'], 6)],
        ];
    }

    // ------------------------------------------------------------------ resposta

    /** @return array{0:string,1:array,2?:array}|null texto, ações e atalhos; null = não é com o Qualidade 360 */
    public static function answer(string $q, bool $strict = false): ?array
    {
        if (!Access::canView()) {
            return $strict ? ['Seu perfil não tem o direito Qualidade 360. Peça ao administrador para liberar em Administração → Perfis → aba Qualidade 360.', []] : null;
        }
        $f = self::fold($q);
        if (preg_match(self::TICKET_RE, $f) || (!$strict && !self::anchored($q) && !(self::docish($f) && self::strongDoc($f) !== null))) {
            return null;
        }
        // "como aprendo a usar o Qualidade 360?": a trilha de aprendizado (artigos de ensino da base)
        if (class_exists(\GlpiPlugin\Ajuda\Training::class) && \GlpiPlugin\Ajuda\Training::isLearn($q) && ($strict || preg_match('/qualidade 360/', $f))) {
            return \GlpiPlugin\Ajuda\Training::learn('qualidade360');
        }
        if (preg_match('/^(oi|ola|bom dia|boa tarde|boa noite|ajuda|help|menu|o que voce (sabe|faz|responde)|o que posso perguntar)\W*$/', $f)) {
            $text = "Eu respondo sobre o Qualidade 360: ensino cada tela e cada campo, digo do que trata cada documento (há um artigo para cada um), onde está cada política, procedimento ou instrução, qual a revisão vigente, o que falta você ler e como dar ciência.\n\n"
                . "Exemplos:\n• \"Do que trata o procedimento de férias?\"\n• \"Quais documentos falam de senha?\"\n• \"O que tenho para ler?\"\n• \"O que coloco no campo Revisar a cada?\"\n• \"Como publico uma nova revisão?\"";
            return [$text, [self::act('Documentos', 'ti-files', '/front/documentos.php')], \GlpiPlugin\Ajuda\Knowledge::chips(Conhecimento::topics(), Conhecimento::GROUPS, array_keys(Conhecimento::topics()), 6)];
        }
        try {
            // 1) documento citado: fatos, do que trata, o que diz sobre um termo
            $doc = self::strongDoc($f, $by);
            if ($doc && ($by === 'code' || self::docIntent($f) || \GlpiPlugin\Ajuda\Knowledge::answer(Conhecimento::topics(), Conhecimento::GROUPS, $q, false, [self::class, 'path'], false) === null)) {
                return self::aboutDoc($doc, $q, $f);
            }
            // pendências e listas
            if (preg_match('/\b(o que|oque|quais?)\b.*\b(tenho|falta|faltam|preciso|devo)\b.*\b(ler|leitura|leituras|ciencia)\b|\b(leituras?|ciencias?) pendentes?\b|\bminhas pendencias\b/', $f) && !preg_match('/\bquem\b|\bcampo\b|\bcomo\b/', $f)) {
                $mine = self::mine();
                if (!$mine) {
                    return ['Você não tem nenhuma leitura pendente. Está em dia.', [self::act('Minhas leituras', 'ti-eye-check', '/front/leituras.php')], []];
                }
                return [count($mine) . ' documento(s) esperam a sua ciência:' . "\n" . implode("\n", array_map(fn ($d) => '• ' . $d['code'] . ' · ' . $d['title'] . ' (' . $d['revision_label'] . ')', array_slice($mine, 0, 8))),
                    array_merge([self::act('Minhas leituras', 'ti-eye-check', '/front/leituras.php')], array_map([self::class, 'docLink'], array_slice($mine, 0, 3))), []];
            }
            if (($r = self::lists($f))) {
                return $r;
            }
            // 2) assunto de um documento ("quais documentos tratam de X")
            if (($r = self::bySubject($q, $f))) {
                return $r;
            }
            // 3) conhecimento escrito: telas, campos, dicas e erros (acerto exato)
            if (($r = \GlpiPlugin\Ajuda\Knowledge::answer(Conhecimento::topics(), Conhecimento::GROUPS, $q, $strict, [self::class, 'path'], false))) {
                return $r;
            }
            // 4) documento achado por palavras do título
            if (($found = self::find($f))) {
                return $found;
            }
            // 5) o parecido (só nas telas do assunto)
            if ($strict) {
                return \GlpiPlugin\Ajuda\Knowledge::answer(Conhecimento::topics(), Conhecimento::GROUPS, $q, true, [self::class, 'path'], true);
            }
        } catch (\Throwable $e) {
            \Toolbox::logInFile('qualidade360', 'Assistente falhou: ' . $e->getMessage() . "\n");
        }
        return null;
    }

    // ------------------------------------------------------------------ listas (quem vê tudo)

    private static function lists(string $f): ?array
    {
        if (Access::canAll() && preg_match('/quem (ainda )?(nao )?(leu|deu ciencia|falta)|pendencias? de leitura|sem ciencia/', $f)) {
            $data = \GlpiPlugin\Qualidade360\Dto\CienciaDto::build(['only' => 'pending']);
            $top = array_slice($data['people'], 0, 6);
            return $top
                ? ['Pessoas com mais leituras pendentes:' . "\n" . implode("\n", array_map(fn ($p) => '• ' . $p['name'] . ': ' . $p['pending'] . ' de ' . $p['total'], $top)), [self::act('Controle de ciência', 'ti-checklist', '/front/ciencia.php')], []]
                : ['Não há leituras pendentes.', [self::act('Controle de ciência', 'ti-checklist', '/front/ciencia.php')], []];
        }
        if ((Access::canAll() || Access::canEdit()) && preg_match('/\b(quais|quantos|lista\w*|mostr\w*)\b/', $f) && preg_match('/vencid|a vencer|atrasad|sem dono|sem obrigados?|em (elaboracao|revisao)|rascunhos?/', $f) && preg_match('/revis|document|procedim|polit|instruc|dono|obrigad|elabor|rascunh/', $f)) {
            $docs = Doc::all();
            [$label, $rows] = match (true) {
                (bool) preg_match('/sem dono/', $f) => ['sem dono', array_filter($docs, fn ($d) => $d['status'] === 'vigente' && !(int) $d['users_id_owner'])],
                (bool) preg_match('/sem obrigad/', $f) => ['sem obrigados definidos', array_filter($docs, fn ($d) => $d['status'] === 'vigente' && $d['requires_ack'] && !(Ack::targets([(int) $d['id']])[(int) $d['id']] ?? []))],
                (bool) preg_match('/a vencer/', $f) => ['com a revisão a vencer', array_filter($docs, fn ($d) => Doc::review($d) === 'a_vencer')],
                (bool) preg_match('/elaboracao|rascunh|em revisao/', $f) => ['em elaboração ou revisão', array_filter($docs, fn ($d) => in_array($d['status'], ['rascunho', 'revisao'], true))],
                default => ['com a revisão vencida', array_filter($docs, fn ($d) => Doc::review($d) === 'vencido')],
            };
            $rows = array_values($rows);
            if (!$rows) {
                return ['Nenhum documento ' . $label . '.', [self::act('Painel da qualidade', 'ti-layout-dashboard', '/front/painel.php')], []];
            }
            return [count($rows) . ' documento(s) ' . $label . ":\n" . implode("\n", array_map(fn ($d) => '• ' . $d['code'] . ' · ' . $d['title'] . ($d['next_review'] ? ' (próxima revisão ' . Ui::date($d['next_review']) . ')' : ''), array_slice($rows, 0, 8)))
                . (count($rows) > 8 ? "\n… e mais " . (count($rows) - 8) . '.' : ''),
                array_merge([self::act('Painel da qualidade', 'ti-layout-dashboard', '/front/painel.php')], array_map([self::class, 'docLink'], array_slice($rows, 0, 3))), []];
        }
        // contagens simples ("quantos procedimentos vigentes existem?")
        if (preg_match('/\bquantos?\b/', $f) && preg_match('/politicas?|procedimentos?|instrucoes?|formularios?|planos?|documentos?/', $f) && !preg_match('/\bquantos?\b.*\b(leram|leu|pendente)/', $f)) {
            $docs = array_filter(Doc::all(), fn ($d) => $d['status'] === 'vigente');
            $types = ['politica' => '/politicas?/', 'procedimento' => '/procedimentos?/', 'instrucao' => '/instrucoes?/', 'formulario' => '/formularios?/', 'plano' => '/planos?/'];
            foreach ($types as $t => $re) {
                if (preg_match($re, $f)) {
                    $n = count(array_filter($docs, fn ($d) => $d['doc_type'] === $t));
                    return ['Há ' . $n . ' ' . mb_strtolower(Doc::TYPES[$t][0]) . '(s) vigente(s) na base.', [self::act('Abrir os documentos', 'ti-files', '/front/documentos.php?type=' . $t)], []];
                }
            }
            $by = [];
            foreach ($docs as $d) {
                $by[$d['doc_type']] = ($by[$d['doc_type']] ?? 0) + 1;
            }
            return ['A base tem ' . count($docs) . ' documento(s) vigente(s): ' . implode(', ', array_map(fn ($t, $n) => $n . ' ' . mb_strtolower(Doc::TYPES[$t][0] ?? $t) . '(s)', array_keys($by), $by)) . '.',
                [self::act('Abrir os documentos', 'ti-files', '/front/documentos.php')], []];
        }
        return null;
    }

    // ------------------------------------------------------------------ documentos

    /** Palavras do texto (sem acento) que servem para reconhecer um documento. */
    private static function words(string $s): array
    {
        $stop = ['onde', 'esta', 'estao', 'qual', 'quais', 'tem', 'documento', 'documentos', 'procedimento', 'procedimentos', 'politica', 'politicas', 'instrucao', 'instrucoes', 'trabalho', 'formulario', 'plano',
            'revisao', 'versao', 'vigente', 'atual', 'para', 'sobre', 'como', 'que', 'uma', 'dos', 'das', 'nos', 'nas', 'por', 'com', 'ler', 'leitura', 'dono', 'aprovador', 'trata', 'diz', 'fala', 'quem', 'quando', 'vence',
            'ciencia', 'dar', 'dou', 'preciso', 'devo', 'eu', 'ele', 'ela', 'mais', 'muito', 'qualidade', 'empresa', 'gestao', 'sistema', 'resumo', 'explique', 'objetivo', 'assunto', 'tratam', 'falam'];
        return array_values(array_unique(array_filter(preg_split('/[^a-z0-9.]+/', self::fold($s)) ?: [], fn ($w) => strlen($w) > 2 && !in_array($w, $stop, true))));
    }

    /**
     * Documento que a pergunta cita com segurança: pelo código (ex.: 2.304) ou por quase todas as palavras do título.
     * @return array<string,mixed>|null linha do documento (já no escopo de quem pergunta)
     */
    public static function strongDoc(string $f, ?string &$by = null): ?array
    {
        $by = null;
        $docs = Doc::all();
        if (!$docs) {
            return null;
        }
        if (preg_match_all('/\b\d+(?:\.\d+)+\b/', $f, $m)) {
            foreach ($m[0] as $code) {
                foreach ($docs as $d) {
                    if (self::fold($d['code']) === $code || self::fold($d['code']) === 'demo-' . $code || str_ends_with(self::fold($d['code']), '-' . $code)) {
                        $by = 'code';
                        return $d;
                    }
                }
            }
        }
        $qw = self::words($f);
        if (count($qw) < 1) {
            return null;
        }
        $best = null;
        $bestScore = 0.0;
        foreach ($docs as $d) {
            $tw = self::words($d['title']);
            if (!$tw) {
                continue;
            }
            $hit = count(array_intersect($tw, $qw));
            // todas as palavras úteis do título (ou todas menos uma, em título longo) e ao menos uma palavra "forte"
            $ratio = $hit / count($tw);
            if ($hit >= 1 && ($ratio >= 0.99 || ($ratio >= 0.66 && count($tw) >= 4 && $hit >= 2))) {
                $score = $ratio + $hit / 10 + ($d['status'] === 'vigente' ? 0.05 : 0);
                if ($score > $bestScore) {
                    [$best, $bestScore] = [$d, $score];
                }
            }
        }
        $by = $best ? 'title' : null;
        return $best;
    }

    /** A pergunta fala de documento (tipo de documento, código ou lista mestra)? Evita sequestrar "como peço férias" só porque há um documento de férias. */
    private static function docish(string $f): bool
    {
        return (bool) preg_match('/document|politic|procediment|instruc|formulari|\bplano\b|norma interna|lista mestra|\b\d+\.\d+\b/', $f);
    }

    /** A pergunta quer algo DO documento (resumo, dono, revisão, trecho...) e não de uma tela do plugin? */
    private static function docIntent(string $f): bool
    {
        return (bool) preg_match('/\b(trata|assunto|resum\w*|explic\w*|objetivo|finalidade|escopo|dono|aprovador|vigencia|proxima revisao|vence\w*|vencid\w*|diz|fala|menciona|cita|trecho|obrigados?|conteudo|preciso ler|ja li|onde esta|onde fica|qual a (revisao|versao)|quem (precisa|deve|aprova|mantem|elabora))\b/', $f);
    }

    private static function facts(array $d): string
    {
        $areas = Catalog::areas();
        $procs = Catalog::processes();
        $date = fn (?string $x) => $x && !str_starts_with($x, '0000') ? Ui::date($x) : '—';
        $review = Doc::review($d);
        $stats = Ack::stats([(int) $d['id'] => $d])[(int) $d['id']] ?? null;
        $mineStatus = '';
        if ($d['status'] === 'vigente' && $d['requires_ack']) {
            $pending = Ack::pendingFor(Access::me(), [(int) $d['id'] => $d]);
            $mineStatus = isset($pending[(int) $d['id']]) ? 'Você: falta a sua ciência.' : (in_array(Access::me(), Ack::obligated(Ack::targets([(int) $d['id']])[(int) $d['id']] ?? []), true) ? 'Você: já deu ciência.' : 'Você: não é obrigado a dar ciência.');
        }
        $lines = [
            $d['code'] . ' · ' . $d['title'],
            (Doc::TYPES[$d['doc_type']][0] ?? 'Documento') . ' · ' . (Doc::STATUSES[$d['status']][0] ?? $d['status']) . ($d['revision_label'] ? ' (' . $d['revision_label'] . ', desde ' . $date($d['effective_date']) . ')' : ''),
            'Área: ' . ($areas[(int) $d['areas_id']]['name'] ?? '—') . ' · Processo: ' . ($procs[(int) $d['processes_id']]['name'] ?? '—'),
            'Dono: ' . (Ui::userName((int) $d['users_id_owner']) ?: 'sem dono') . ' · Aprovador: ' . (Ui::userName((int) $d['users_id_approver']) ?: '—'),
            'Próxima revisão: ' . $date($d['next_review']) . ($review === 'vencido' ? ' (VENCIDA)' : ($review === 'a_vencer' ? ' (a vencer)' : '')),
        ];
        if ($stats && $stats['obligated']) {
            $lines[] = 'Ciência: ' . $stats['read'] . ' de ' . $stats['obligated'] . ' obrigados já leram (' . (int) round((float) Ack::pct($stats)) . '%).';
        } elseif ($d['requires_ack'] && $d['status'] === 'vigente') {
            $lines[] = 'Ciência: exigida, mas sem regra de obrigados definida.';
        }
        if ($mineStatus !== '') {
            $lines[] = $mineStatus;
        }
        return implode("\n", $lines);
    }

    private static function docActions(array $d, bool $withReads = true): array
    {
        $actions = [self::docLink($d, 'Abrir a ficha')];
        if ($withReads && $d['status'] === 'vigente' && $d['requires_ack'] && isset(Ack::pendingFor(Access::me(), [(int) $d['id'] => $d])[(int) $d['id']])) {
            $actions[] = self::act('Dar ciência (Minhas leituras)', 'ti-eye-check', '/front/leituras.php');
        }
        if (($a = KbSync::article((int) $d['id'])) && $a['status'] === 'published') {
            $actions[] = ['kind' => 'app', 'label' => 'Abrir o artigo da base', 'icon' => 'ti-book', 'url' => \GlpiPlugin\Ajuda\Article::url((int) $a['id'])];
        }
        return $actions;
    }

    /** Responde sobre UM documento: do que trata, dono, revisão, vencimento, obrigados, o que diz sobre um termo. */
    private static function aboutDoc(array $d, string $q, string $f): array
    {
        $art = KbSync::articleFull((int) $d['id']);
        $step = fn (string $title) => $art ? (array_values(array_filter($art['steps'], fn ($s) => str_starts_with((string) $s['title'], $title)))[0]['body'] ?? '') : '';
        $head = $d['code'] . ' · ' . $d['title'];
        // "o que diz o documento sobre X?" (só com "sobre": "do que trata o documento" é o resumo, mais abaixo)
        if (preg_match('/\b(diz|fala|menciona|cita|define|determina|estabelece|exige|preve|orienta|regra|trecho)\b.*?\bsobre\b\s+(.{3,60})$/u', $f, $m) || preg_match('/\bsobre\b\s+(.{3,60})$/u', $f, $m2) && preg_match('/\b(diz|fala|menciona|cita|trecho|procure|busque|ache)\b/', $f)) {
            $term = trim((string) ($m[2] ?? $m2[1] ?? ''));
            $term = trim((string) preg_replace('/\b(o|a|os|as|um|uma|esse|essa|este|esta|documento|procedimento|politica|instrucao)\b/', ' ', $term));
            $term = trim((string) preg_replace('/\s+/', ' ', $term), " ?.!");
            if (mb_strlen($term) >= 3) {
                $snip = self::snippet($d, $term);
                if ($snip !== '') {
                    return [$head . "\nTrecho do documento sobre \"" . $term . '":' . "\n\"" . $snip . "\"\n\nAbra a ficha, aba Conteúdo, para ler o documento completo e procurar por \"" . $term . '".', self::docActions($d), []];
                }
                return [$head . "\nNão achei \"" . $term . '" no texto da revisão vigente (' . ($d['revision_label'] ?: 'sem revisão') . '). Pode estar escrito de outro jeito: abra a aba Conteúdo da ficha e procure.', self::docActions($d), []];
            }
        }
        if (preg_match('/\b(dono|responsavel|elabora|quem mantem)\b/', $f) && !preg_match('/aprovador/', $f)) {
            return [$head . "\nDono: " . (Ui::userName((int) $d['users_id_owner']) ?: 'sem dono definido') . '.' . ((int) $d['users_id_owner'] ? '' : "\nDica: defina o dono na aba Visão geral da ficha (documento vigente sem dono aparece como pendência no painel)."), self::docActions($d, false), []];
        }
        if (preg_match('/\baprovador|quem aprova\b/', $f)) {
            return [$head . "\nAprovador: " . (Ui::userName((int) $d['users_id_approver']) ?: 'não definido') . '.', self::docActions($d, false), []];
        }
        if (preg_match('/proxima revisao|quando (vence|revisar|e a revisao)|vence|vencid|venceu|prazo de revisao/', $f)) {
            $rv = Doc::review($d);
            return [$head . "\nPróxima revisão: " . ($d['next_review'] ? Ui::date($d['next_review']) : 'não programada') . ($rv === 'vencido' ? ' — a revisão está VENCIDA.' : ($rv === 'a_vencer' ? ' — vence em breve.' : ' (em dia).')) . ($d['review_months'] ? "\nRevisado a cada " . (int) $d['review_months'] . ' meses.' : ''), self::docActions($d, false), []];
        }
        if (preg_match('/revisao|versao|rev\b|vigencia|vigente|desde quando|ultima/', $f)) {
            return [$head . "\n" . ($d['revision_label'] ? 'Revisão vigente: ' . $d['revision_label'] . ' (desde ' . Ui::date($d['effective_date']) . ').' : 'Ainda sem revisão publicada.') . ' Situação: ' . (Doc::STATUSES[$d['status']][0] ?? $d['status']) . '.'
                . ($step('Revisão e vigência') !== '' ? "\n" . $step('Revisão e vigência') : ''), self::docActions($d, false), []];
        }
        if (preg_match('/quem (precisa|deve|tem que|e obrigado)|obrigados?|quem le\b|quem leu|quem ja leu|ja li|eu preciso ler|preciso dar ciencia|ciencia/', $f)) {
            return [$head . "\n" . ($step('Quem deve ler') !== '' ? $step('Quem deve ler') . "\n\n" : '') . self::facts($d), self::docActions($d), []];
        }
        // do que trata / resumo / objetivo
        if (preg_match('/do que trata|o que e\b|qual o assunto|sobre o que|resum|explic|para que serve|objetivo|finalidade|escopo|conteudo|o que diz|fala sobre|trata\b/', $f) || !preg_match('/\b(onde|qual|quais)\b/', $f)) {
            if ($art) {
                $text = $head . "\n" . ($step('Do que trata') !== '' ? $step('Do que trata') : trim((string) $art['summary']));
                $pontos = $step('Principais pontos');
                if ($pontos !== '') {
                    $text .= "\n\nPrincipais pontos:\n" . $pontos;
                }
                return [$text . "\n\n" . self::facts($d), self::docActions($d), []];
            }
        }
        return [self::facts($d) . ($art ? '' : "\n\n(O artigo deste documento ainda não foi gerado na base: peça ao administrador para sincronizar em Central de Ajuda → Configuração → Base de conhecimento dos assuntos.)"), self::docActions($d), []];
    }

    /** Texto sem acento e em minúsculas, com o MESMO número de caracteres (posições servem ao texto original). */
    private static function flat(string $s): string
    {
        return strtr(mb_strtolower($s), ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'í' => 'i', 'ì' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'ç' => 'c']);
    }

    /** Trecho do texto da revisão vigente com o termo, preferindo o corpo do documento ao cabeçalho. */
    private static function snippet(array $d, string $term): string
    {
        $rev = (int) ($d['revisions_id'] ?? 0);
        $c = $rev ? Content::of($rev) : null;
        if (!$c || $c['status'] !== 'ok') {
            return '';
        }
        $text = (string) $c['text'];
        $flat = self::flat($text);
        $t = self::flat($term);
        $pos = mb_strpos($flat, $t);
        if ($pos === false) {
            return '';
        }
        $body = mb_strpos($flat, $t, min(600, mb_strlen($flat)));
        $at = $body !== false ? $body : $pos;
        $from = max(0, $at - 140);
        return trim((string) preg_replace('/\s+/u', ' ', ($from ? '…' : '') . mb_substr($text, $from, 360 + mb_strlen($t)) . '…'));
    }

    /** Documentos cujo assunto combina com a pergunta (artigos da base + texto dos PDFs). */
    private static function bySubject(string $q, string $f): ?array
    {
        // só as formas explícitas: "quais documentos tratam de X", "qual documento fala de X", "existe procedimento sobre X", "onde está o documento que cita X"
        if (!preg_match('/\b(quais?|qual|existe|existem|tem|ha|onde)\b.*\b(document\w*|politic\w*|procediment\w*|instruc\w*|formulari\w*)\b.*\b(trat\w+|fal\w+|cit\w+|mencion\w+|sobre|abord\w+|de)\b\s+\S/', $f)
            || preg_match('/\b(campo|aba|tela|botao|como|publico|preencho|coloco)\b/', $f)) {
            return null;
        }
        $term = trim((string) preg_replace('/\b(quais?|qual|que|onde|esta|estao|acho|fica|ficam|existe|existem|tem|ha|documentos?|politicas?|procedimentos?|instrucoes?|instrucao|formularios?|planos?|norma|tratam|trata|falam|fala|citam|cita|mencionam|menciona|sobre|de|do|da|dos|das|em|nos|nas|no|na|um|uma|os|as|o|a|e|ou|para|por|com)\b/', ' ', $f));
        $term = trim((string) preg_replace('/\s+/', ' ', $term), " ?.!");
        if (mb_strlen($term) < 3) {
            return null;
        }
        $docs = Doc::all();
        $hits = [];
        $ids = KbSync::available() ? \GlpiPlugin\Ajuda\Knowledge::categoryIds([KbSync::ROOT]) : [];
        if ($ids) {
            foreach (\GlpiPlugin\Ajuda\Search::query($term, 8, $ids) as $r) {
                if ((float) $r['coverage'] >= 0.5 && ($docId = (int) \GlpiPlugin\Ajuda\Db::row('articles', (int) $r['id'])['source_id']) && isset($docs[$docId])) {
                    $hits[$docId] = ['d' => $docs[$docId], 'why' => \GlpiPlugin\Ajuda\Text::excerpt((string) $r['summary'], 140)];
                }
            }
        }
        foreach (Content::search($term, array_keys($docs)) as $docId => $snip) {
            $hits[$docId] ??= ['d' => $docs[$docId], 'why' => 'No texto: ' . $snip];
        }
        // por título/código (já vindo do find) entra também
        if (!$hits) {
            return null;
        }
        $hits = array_slice($hits, 0, 6, true);
        $lines = array_map(fn ($h) => '• ' . $h['d']['code'] . ' · ' . $h['d']['title'] . ' — ' . (Doc::TYPES[$h['d']['doc_type']][0] ?? '') . ($h['d']['revision_label'] ? ', ' . $h['d']['revision_label'] : '') . ($h['why'] !== '' ? "\n    " . $h['why'] : ''), $hits);
        return [count($hits) . ' documento(s) tratam de "' . $term . '":' . "\n" . implode("\n", $lines) . "\n\nPergunte \"do que trata o <documento>\" para ver o resumo e os pontos principais.",
            array_map(fn ($h) => self::docLink($h['d']), array_slice(array_values($hits), 0, 4)), []];
    }

    /** Procura documentos pelo código ou por palavras do título entre os que o usuário enxerga. */
    private static function find(string $f): ?array
    {
        $words = self::words($f);
        if (!$words) {
            return null;
        }
        $docish = (bool) preg_match('/document|politic|procediment|instruc|formulari|plano|norma|onde (esta|fica|ficam|encontro|acho)|lista mestra/', $f);
        $hits = [];
        foreach (Doc::all() as $d) {
            $hay = self::fold($d['code'] . ' ' . $d['title']);
            $score = 0;
            foreach ($words as $w) {
                if (str_contains($hay, $w)) {
                    $score += strlen($w) >= 5 ? 2 : 1;
                }
            }
            if ($score >= ($docish ? 1 : 4)) {
                $hits[] = [$score + ($d['status'] === 'vigente' ? 1 : 0), $d];
            }
        }
        usort($hits, fn ($a, $b) => $b[0] <=> $a[0]);
        $hits = array_slice($hits, 0, 5);
        if (!$hits) {
            return null;
        }
        $docs = array_column($hits, 1);
        $lines = array_map(fn ($d) => '• ' . $d['code'] . ' · ' . $d['title'] . ' — ' . (Doc::STATUSES[$d['status']][0] ?? $d['status']) . ($d['revision_label'] ? ', ' . $d['revision_label'] : '') . ($d['next_review'] ? ', próxima revisão ' . Ui::date($d['next_review']) : ''), $docs);
        return ['Encontrei ' . count($docs) . ' documento(s):' . "\n" . implode("\n", $lines) . "\n\nPergunte \"do que trata o <documento>\" para ver o resumo.", array_map([self::class, 'docLink'], array_slice($docs, 0, 4)), []];
    }
}
