<?php

namespace GlpiPlugin\Qualidade360;

/**
 * Texto dos documentos: na hora de anexar o arquivo (ou depois, em lote), o texto do PDF é extraído com o pdftotext (pacote poppler-utils)
 * e guardado por revisão. Serve para ler o conteúdo na ficha e para a busca da lista mestra. Sem o pdftotext, nada quebra: fica "sem texto".
 * Situações: ok | vazio (PDF sem texto, provavelmente escaneado) | nao_suportado (outro formato) | erro | indisponivel (sem pdftotext).
 */
class Content
{
    public const TABLE = 'glpi_plugin_qualidade360_contents';
    private const MAX = 600000; // caracteres guardados por revisão

    public static function available(): bool
    {
        static $ok = null;
        if ($ok === null) {
            $ok = function_exists('proc_open') && trim((string) @shell_exec('command -v pdftotext 2>/dev/null')) !== '';
        }
        return $ok;
    }

    /** @return array{status:string,text:string} */
    public static function extract(string $path, string $ext): array
    {
        if (strtolower($ext) !== 'pdf') {
            return ['status' => 'nao_suportado', 'text' => ''];
        }
        if (!is_file($path)) {
            return ['status' => 'erro', 'text' => ''];
        }
        if (!self::available()) {
            return ['status' => 'indisponivel', 'text' => ''];
        }
        $proc = @proc_open(['pdftotext', '-enc', 'UTF-8', '-nopgbrk', $path, '-'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($proc)) {
            return ['status' => 'erro', 'text' => ''];
        }
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);
        if ($code !== 0 || !is_string($out)) {
            return ['status' => 'erro', 'text' => ''];
        }
        $out = preg_replace(['/[ \t]+/u', '/\n{3,}/'], [' ', "\n\n"], str_replace(["\r", "\f"], ['', "\n"], $out));
        $out = trim((string) mb_convert_encoding((string) $out, 'UTF-8', 'UTF-8'));
        return $out === '' ? ['status' => 'vazio', 'text' => ''] : ['status' => 'ok', 'text' => mb_substr($out, 0, self::MAX)];
    }

    /** Extrai e grava o texto de uma revisão (substitui o anterior). */
    public static function index(int $revId, int $docId, string $path, string $ext): string
    {
        global $DB;
        $r = self::extract($path, $ext);
        $DB->delete(self::TABLE, ['revisions_id' => $revId]);
        $DB->insert(self::TABLE, ['revisions_id' => $revId, 'documents_id' => $docId, 'status' => $r['status'], 'chars' => mb_strlen($r['text']), 'content' => $r['text'], 'date_creation' => date('Y-m-d H:i:s')]);
        return $r['status'];
    }

    /** Revisões com arquivo e ainda sem texto lido. @return int quantas foram lidas */
    public static function reindexPending(int $limit = 60): int
    {
        global $DB;
        $n = 0;
        $sql = 'SELECT r.id, r.documents_id, r.file_path FROM `' . Doc::REVISIONS . '` r LEFT JOIN `' . self::TABLE . '` c ON c.revisions_id = r.id WHERE r.file_path <> \'\' AND c.id IS NULL LIMIT ' . (int) $limit;
        $res = $DB->doQuery($sql);
        while ($res && ($r = $res->fetch_assoc())) {
            self::index((int) $r['id'], (int) $r['documents_id'], Doc::filePath($r), pathinfo((string) $r['file_path'], PATHINFO_EXTENSION));
            $n++;
        }
        return $n;
    }

    /** Texto da revisão: ['status','chars','text'] ou null. */
    public static function of(int $revId): ?array
    {
        global $DB;
        $r = $DB->request(['FROM' => self::TABLE, 'WHERE' => ['revisions_id' => $revId]])->current();
        return $r ? ['status' => $r['status'], 'chars' => (int) $r['chars'], 'text' => (string) $r['content']] : null;
    }

    /**
     * Documentos cuja revisão vigente contém o termo. @param int[] $docIds só procura entre estes (já filtrados pela permissão)
     * @return array<int,string> id do documento => trecho com o termo
     */
    public static function search(string $term, array $docIds): array
    {
        global $DB;
        $term = trim($term);
        if (mb_strlen($term) < 3 || !$docIds) {
            return [];
        }
        $like = '%' . addcslashes($term, '%_\\') . '%';
        $out = [];
        $sql = 'SELECT d.id, c.content FROM `' . Doc::getTable() . '` d JOIN `' . self::TABLE . '` c ON c.revisions_id = d.revisions_id WHERE d.id IN (' . implode(',', array_map('intval', $docIds)) . ') AND c.status = \'ok\' AND c.content LIKE ' . $DB->quote($like);
        $res = $DB->doQuery($sql);
        while ($res && ($r = $res->fetch_assoc())) {
            $pos = mb_stripos($r['content'], $term);
            $from = max(0, ($pos === false ? 0 : $pos) - 60);
            $out[(int) $r['id']] = trim(preg_replace('/\s+/u', ' ', ($from ? '…' : '') . mb_substr($r['content'], $from, 160 + mb_strlen($term)) . '…'));
        }
        return $out;
    }
}
