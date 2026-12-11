<?php

namespace GlpiPlugin\Qualidade360;

use Plugin;

/**
 * Um artigo na base da Central de Ajuda para CADA documento vigente do Qualidade 360 (categorias "Documentos da qualidade › Políticas,
 * Procedimentos..."), para o assistente saber exatamente do que trata cada um. O artigo é montado do que o plugin sabe: tipo, área,
 * processo, dono, aprovador, revisão e vigência, quem deve ler e o TEXTO do PDF (objetivo/escopo e os títulos das seções).
 *
 *  - Idempotente: o artigo é achado por source = 'q360' + source_id = id do documento; só é regravado quando algo mudou (impressão digital).
 *  - Sincroniza: pelo botão da Central de Ajuda (Configuração → Base de conhecimento dos assuntos), ao ligar o assunto sem artigos,
 *    na rotina diária, ao publicar uma revisão e por tools/artigos_base.php.
 *  - Documento que deixa de ser vigente (obsoleto, volta a rascunho) tem o artigo arquivado.
 * Sem a Central de Ajuda nada acontece (e nada quebra).
 */
class KbSync
{
    public const ROOT = 'Documentos da qualidade';
    public const HOWTO = 'Usando o Qualidade 360';
    public const SOURCE = 'q360';

    private const TYPE_CATS = [
        'politica' => ['Políticas', 'ti-shield-check', '#7048e8'], 'procedimento' => ['Procedimentos', 'ti-list-check', '#1c7ed6'], 'instrucao' => ['Instruções de trabalho', 'ti-tool', '#0ca678'],
        'formulario' => ['Formulários', 'ti-forms', '#f08c00'], 'plano' => ['Planos', 'ti-calendar-event', '#d6336c'], 'outro' => ['Outros documentos', 'ti-file', '#868e96'],
    ];

    public static function available(): bool
    {
        return Plugin::isPluginActive('ajuda') && class_exists(\GlpiPlugin\Ajuda\Article::class) && class_exists(\GlpiPlugin\Ajuda\Category::class);
    }

    /** Categorias que o assunto consome (a dos documentos e a dos guias de uso). */
    public static function categories(): array
    {
        return [self::ROOT, self::HOWTO];
    }

    // ------------------------------------------------------------------ categorias

    /** @return array<string,int> tipo => id da categoria; cria a raiz e as filhas se faltarem */
    private static function categoryIds(): array
    {
        $A = '\\GlpiPlugin\\Ajuda\\';
        $db = $A . 'Db';
        $find = fn (string $name, int $parent): int => (int) ($db::rows('categories', ['name' => $name, 'parent_id' => $parent], ['id ASC'], 1)[0]['id'] ?? 0);
        $root = ($A . 'Category')::save($find(self::ROOT, 0), ['name' => self::ROOT, 'parent_id' => 0, 'icon' => 'ti-certificate', 'color' => '#2f9e44', 'rank' => 7, 'is_active' => 1,
            'description' => 'Um artigo para cada documento vigente do sistema de gestão: do que trata, quem deve ler, revisão e vigência.',
            'keywords' => 'documentos da qualidade, politica, procedimento, instrucao de trabalho, formulario, sistema de gestao, lista mestra, qualidade 360']);
        $out = [];
        foreach (self::TYPE_CATS as $type => [$name, $icon, $color]) {
            $out[$type] = ($A . 'Category')::save($find($name, $root), ['name' => $name, 'parent_id' => $root, 'icon' => $icon, 'color' => $color, 'rank' => 10, 'is_active' => 1,
                'description' => $name . ' do sistema de gestão da qualidade.', 'keywords' => mb_strtolower($name) . ', ' . 'qualidade 360']);
        }
        return $out;
    }

    // ------------------------------------------------------------------ texto do documento

    /** Objetivo / finalidade / escopo do texto do PDF; sem seção assim, o começo útil. */
    public static function objective(string $text): string
    {
        $text = str_replace("\r", '', $text);
        if (preg_match('/^[ \t]*(?:\d+(?:\.\d+)*[.)]?[ \t]+)?(?:objetivo|finalidade|prop[óo]sito|escopo)[^\n]{0,60}\n+(.{40,900}?)(?=\n[ \t]*(?:\d+(?:\.\d+)*[.)]?[ \t]+)?[A-ZÁÉÍÓÚÂÊÔÃÕÇ][A-Za-zÀ-ÿ ]{3,50}\n|\z)/imsu', $text, $m)) {
            return self::tidy($m[1], 700);
        }
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), fn ($l) => mb_strlen($l) >= 45 && !preg_match('/^(c[óo]digo|revis[ãa]o|p[áa]gina|data|elaborad|aprovad|vers[ãa]o)\b/iu', $l)));
        return self::tidy(implode(' ', array_slice($lines, 0, 5)), 700);
    }

    /** Títulos das seções (linhas numeradas como "5.2 Responsabilidades"). @return string[] */
    public static function headings(string $text, int $max = 14): array
    {
        $out = [];
        foreach (explode("\n", str_replace("\r", '', $text)) as $line) {
            $line = trim($line);
            if (preg_match('/^(\d+(?:\.\d+){0,2})[.)]?\s+([A-ZÁÉÍÓÚÂÊÔÃÕÇ][^\n]{2,80})$/u', $line, $m) && mb_strlen($m[2]) <= 80 && !preg_match('/[.;:]\s*$/u', $m[2]) && !preg_match('/\s\d{2,}$/', $m[2])) {
                $title = trim($m[2]);
                // título de seção é curto e completo: descarta frases cortadas ("...conforme", "...logado na") e itens de lista
                if (str_word_count($title, 0, 'ÀÁÂÃÉÊÍÓÔÕÚÇàáâãéêíóôõúç') > 8 || str_contains($title, ',') || preg_match('/\s(a|o|as|os|e|de|do|da|dos|das|em|no|na|nos|nas|ao|para|por|com|que|se|ou|conforme|ser|via)$/iu', $title)) {
                    continue;
                }
                $h = $m[1] . ' ' . $title;
                if (!in_array($h, $out, true)) {
                    $out[] = $h;
                }
            }
            if (count($out) >= $max) {
                break;
            }
        }
        return $out;
    }

    private static function tidy(string $s, int $max): string
    {
        $s = trim((string) preg_replace('/\s+/u', ' ', $s));
        return mb_strlen($s) > $max ? rtrim(mb_substr($s, 0, $max - 1)) . '…' : $s;
    }

    // ------------------------------------------------------------------ artigo de um documento

    private static function user(int $id): string
    {
        return $id > 0 ? (string) (Ui::userName($id) ?: '') : '';
    }

    /**
     * Conteúdo do artigo de um documento: título, resumo, palavras-chave, introdução e passos.
     * @return array{in:array,steps:array,fp:string}
     */
    public static function build(array $d): array
    {
        $areas = Catalog::areas();
        $procs = Catalog::processes();
        $type = Doc::TYPES[$d['doc_type']][0] ?? 'Documento';
        $area = (string) ($areas[(int) $d['areas_id']]['name'] ?? '');
        $proc = (string) ($procs[(int) $d['processes_id']]['name'] ?? '');
        $rev = $d['revisions_id'] ? Doc::revision((int) $d['revisions_id']) : null;
        $content = $rev ? Content::of((int) $rev['id']) : null;
        $text = $content && $content['status'] === 'ok' ? $content['text'] : '';
        $objective = $text !== '' ? self::objective($text) : '';
        $heads = $text !== '' ? self::headings($text) : [];
        $owner = self::user((int) $d['users_id_owner']);
        $approver = self::user((int) $d['users_id_approver']);
        $rules = Ack::targets([(int) $d['id']])[(int) $d['id']] ?? [];
        $ruleTxt = $rules ? implode('; ', array_map([Ack::class, 'targetLabel'], $rules)) : '';
        $stats = Ack::stats([(int) $d['id'] => $d])[(int) $d['id']] ?? null;
        $date = fn (?string $x) => $x && !str_starts_with($x, '0000') ? date('d/m/Y', strtotime($x)) : '—';

        $steps = [];
        $steps[] = ['title' => 'Do que trata', 'body' => $objective !== '' ? $objective
            : "Este {$type} faz parte do sistema de gestão" . ($proc !== '' ? ", no processo {$proc}" : '') . ($area !== '' ? ", da área {$area}" : '')
                . ". O texto do documento ainda não foi lido pelo sistema (anexe o PDF na revisão para o assistente conhecer o conteúdo); abra o documento para ler."];
        if ($heads) {
            $steps[] = ['title' => 'Principais pontos (seções do documento)', 'body' => implode("\n", array_map(fn ($h) => '• ' . $h, $heads))];
        }
        $who = $d['requires_ack']
            ? ($ruleTxt !== '' ? 'Deve dar ciência: ' . $ruleTxt . '.' : 'Exige ciência, mas ainda não há regra de obrigados definida.')
                . ($stats && $stats['obligated'] ? ' Hoje ' . $stats['read'] . ' de ' . $stats['obligated'] . ' obrigados já leram.' : '')
                . "\nPara dar ciência: Qualidade 360 → Minhas leituras → abra o documento → \"Li e compreendi\". A ciência vale para esta revisão; uma nova revisão exige nova leitura."
            : 'Este documento é de consulta: não exige ciência de leitura.';
        $steps[] = ['title' => 'Quem deve ler e como dar ciência', 'body' => $who];
        $steps[] = ['title' => 'Revisão e vigência', 'body' => 'Revisão vigente: ' . ($d['revision_label'] ?: '—') . ' (desde ' . $date($d['effective_date']) . ').'
            . "\nPróxima revisão: " . $date($d['next_review']) . ($d['review_months'] ? ' (revisado a cada ' . (int) $d['review_months'] . ' meses)' : '') . '.'
            . ($rev && trim((string) $rev['summary']) !== '' ? "\nO que mudou: " . self::tidy((string) $rev['summary'], 300) : '')
            . ($owner !== '' ? "\nDono: {$owner}." : '') . ($approver !== '' ? ' Aprovador: ' . $approver . '.' : '')];
        $steps[] = ['title' => 'Onde está o documento', 'body' => 'No Qualidade 360: Documentos → busque por "' . $d['code'] . '" (ou pelo título) e abra a ficha; o PDF da revisão vigente fica na aba Revisões e o texto na aba Conteúdo.'];

        $kw = array_filter([$d['code'], $type, $area, $proc, $d['title'], 'qualidade 360', 'documento', ...array_map(fn ($h) => preg_replace('/^[\d.]+\s+/', '', $h), $heads)]);
        $in = [
            'title' => mb_substr($d['title'] . ' (' . $d['code'] . ')', 0, 250),
            'summary' => self::tidy($type . ($area !== '' ? ' · ' . $area : '') . ' · ' . ($d['revision_label'] ?: 'sem revisão') . '. ' . ($objective !== '' ? $objective : 'Documento do sistema de gestão.'), 480),
            'keywords' => mb_substr(mb_strtolower(implode(', ', $kw)), 0, 3900),
            'intro' => "{$type} {$d['code']}: {$d['title']}." . ($proc !== '' || $area !== '' ? ' ' . trim(($area !== '' ? "Área: {$area}." : '') . ($proc !== '' ? " Processo: {$proc}." : '')) : '')
                . ' Revisão vigente ' . ($d['revision_label'] ?: '—') . '.' . ($objective !== '' ? ' ' . self::tidy($objective, 300) : ''),
            'audience' => 'user', 'source' => self::SOURCE, 'source_id' => (int) $d['id'], 'owner_users_id' => (int) $d['users_id_owner'],
        ];
        return ['in' => $in, 'steps' => $steps, 'fp' => md5(json_encode([$in, $steps]))];
    }

    /** Artigo (linha) do documento, publicado ou não; null se não existe. */
    public static function article(int $docId): ?array
    {
        if (!self::available()) {
            return null;
        }
        return \GlpiPlugin\Ajuda\Db::rows('articles', ['source' => self::SOURCE, 'source_id' => $docId], ['id ASC'], 1)[0] ?? null;
    }

    /** Artigo publicado do documento com os passos, ou null. */
    public static function articleFull(int $docId): ?array
    {
        $a = self::article($docId);
        if (!$a || $a['status'] !== 'published') {
            return null;
        }
        return \GlpiPlugin\Ajuda\Article::get((int) $a['id']);
    }

    // ------------------------------------------------------------------ sincronização

    /**
     * Cria/atualiza o artigo de um documento (ou de todos, com 0). Documentos que não são vigentes têm o artigo arquivado.
     * @return array{criados:int,atualizados:int,iguais:int,arquivados:int,total:int}
     */
    public static function sync(int $docId = 0, int $maxSeconds = 0): array
    {
        global $DB;
        $r = ['criados' => 0, 'atualizados' => 0, 'iguais' => 0, 'arquivados' => 0, 'total' => 0];
        if (!self::available()) {
            return $r;
        }
        if (!defined('AJUDA_CLI')) {
            define('AJUDA_CLI', true); // o artigo é publicado pelo plugin (rotina/ação do administrador), sem depender do direito de publicar da Central
        }
        $A = '\\GlpiPlugin\\Ajuda\\';
        $cats = self::categoryIds();
        $fps = json_decode(Settings::get('kb_fp', '{}'), true) ?: [];
        $started = time();
        $where = $docId ? ['id' => $docId] : [];
        foreach ($DB->request(['FROM' => Doc::getTable(), 'WHERE' => $where, 'ORDER' => 'code ASC']) as $d) {
            if ($maxSeconds && time() - $started > $maxSeconds) {
                break;
            }
            $r['total']++;
            $existing = self::article((int) $d['id']);
            if ($d['status'] !== 'vigente') {
                if ($existing && $existing['status'] !== 'archived') {
                    ($A . 'Article')::setStatus((int) $existing['id'], 'archived');
                    $r['arquivados']++;
                    unset($fps[$d['id']]);
                }
                continue;
            }
            $b = self::build($d);
            // artigo de documento [Demo] também é demo (não entra nos pacotes), mesmo quando o conteúdo não mudou
            if ($existing && (int) $d['is_demo'] !== (int) ($existing['is_demo'] ?? 0)) {
                ($A . 'Db')::update('articles', (int) $existing['id'], ['is_demo' => (int) $d['is_demo']]);
            }
            if ($existing && $existing['status'] === 'published' && ($fps[$d['id']] ?? '') === $b['fp']) {
                $r['iguais']++;
                continue;
            }
            $in = $b['in'] + ['categories_id' => $cats[$d['doc_type']] ?? $cats['outro']];
            try {
                $aid = ($A . 'Article')::save($existing ? (int) $existing['id'] : 0, $in, $b['steps'], 'publish');
                if ((int) $d['is_demo'] !== (int) ($existing['is_demo'] ?? 0)) {
                    ($A . 'Db')::update('articles', $aid, ['is_demo' => (int) $d['is_demo']]);   // artigo de documento [Demo] também é demo (não entra nos pacotes)
                }
                $fps[$d['id']] = $b['fp'];
                $r[$existing ? 'atualizados' : 'criados']++;
            } catch (\Throwable $e) {
                \Toolbox::logInFile('qualidade360', 'KbSync doc ' . $d['id'] . ': ' . $e->getMessage() . "\n");
            }
        }
        Settings::set(['kb_fp' => json_encode($fps)]);
        // um artigo de ensino por grupo e a trilha de aprendizado (Central de Ajuda: Training)
        if (!$docId && class_exists($A . 'Training')) {
            try {
                ($A . 'Training')::build(['qualidade360']);
            } catch (\Throwable $e) {
                \Toolbox::logInFile('qualidade360', 'KbSync ensino: ' . $e->getMessage() . "\n");
            }
        }
        return $r;
    }

    /** Mensagem para a tela da Central de Ajuda (botão "Sincronizar agora"). */
    public static function syncMessage(): string
    {
        if (!self::available()) {
            return 'A Central de Ajuda não está disponível.';
        }
        $r = self::sync(0, 240);
        return 'Qualidade 360: ' . $r['criados'] . ' artigo(s) criado(s), ' . $r['atualizados'] . ' atualizado(s), ' . $r['iguais'] . ' já em dia'
            . ($r['arquivados'] ? ', ' . $r['arquivados'] . ' arquivado(s)' : '') . ' (de ' . $r['total'] . ' documento(s)).'
            . ($r['criados'] + $r['atualizados'] + $r['iguais'] < $r['total'] - $r['arquivados'] ? ' Ainda restam documentos: clique de novo para continuar.' : '');
    }
}
