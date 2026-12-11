<?php

namespace GlpiPlugin\Qualidade360;

/**
 * Importação a partir de uma lista (CSV) dos arquivos do SharePoint da Qualidade: nome do arquivo ("2.304 - Procedimento de Férias Rev04.pdf"),
 * biblioteca (vira o tipo) e pasta (vira a área). Código e revisão saem do nome; o que não vem na lista fica em branco para revisão.
 * Sem "aplicar" só mostra o que faria (pré-visualização). Idempotente: o mesmo código nunca duplica.
 */
class Import
{
    private const TYPE_HINTS = ['polit' => 'politica', 'procedim' => 'procedimento', 'instru' => 'instrucao', 'formul' => 'formulario', 'plano' => 'plano'];

    private static function norm(string $s): string
    {
        $s = mb_strtolower(trim($s));
        return preg_replace('/[^a-z0-9]+/', '', strtr($s, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']));
    }

    /** @return array<int,array<string,string>> linhas com as colunas normalizadas (sem acento, minúsculas) */
    public static function parseCsv(string $text): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        $first = strtok($text, "\n") ?: '';
        $sep = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        $lines = array_map(fn ($l) => str_getcsv($l, $sep, '"', ''), preg_split('/\r\n|\r|\n/', trim($text)) ?: []);
        $head = array_map(fn ($h) => self::norm((string) $h), array_shift($lines) ?: []);
        $rows = [];
        foreach ($lines as $i => $cells) {
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $row = ['_line' => (string) ($i + 2)];
            foreach ($head as $k => $name) {
                $row[$name] = trim((string) ($cells[$k] ?? ''));
            }
            $rows[] = $row;
        }
        return $rows;
    }

    private static function pick(array $row, array $names): string
    {
        foreach ($names as $n) {
            if (($row[$n] ?? '') !== '') {
                return $row[$n];
            }
        }
        return '';
    }

    public static function typeOf(string $hint): string
    {
        $h = self::norm($hint);
        foreach (self::TYPE_HINTS as $needle => $type) {
            if (str_contains($h, $needle)) {
                return $type;
            }
        }
        return 'procedimento';
    }

    /** @return array{rows:array,counts:array,applied:bool} */
    public static function run(array $rows, bool $apply = false, bool $demo = false): array
    {
        global $DB;
        $counts = ['novo' => 0, 'atualizar' => 0, 'igual' => 0, 'erro' => 0];
        $out = [];
        $seen = [];
        foreach ($rows as $row) {
            $file = self::pick($row, ['arquivo', 'nome', 'nomedoarquivo', 'filename', 'name']);
            $p = Doc::parseName($file !== '' ? $file : self::pick($row, ['titulo', 'title']));
            $code = self::pick($row, ['codigo', 'code']) ?: $p['code'];
            $title = self::pick($row, ['titulo', 'title']) ?: $p['title'];
            $rev = (int) preg_replace('/\D/', '', self::pick($row, ['revisao', 'rev', 'revision'])) ?: $p['rev'] ?: 1;
            $type = self::typeOf(self::pick($row, ['tipo', 'biblioteca', 'library', 'type']));
            $areaName = self::pick($row, ['area', 'pasta', 'folder']);
            $procName = self::pick($row, ['processo', 'process']);
            $link = self::pick($row, ['link', 'url', 'endereco']);
            $when = self::pick($row, ['vigencia', 'modificado', 'modified', 'data']);
            $effective = $when !== '' && ($t = strtotime(str_replace('/', '-', $when))) ? date('Y-m-d', $t) : date('Y-m-d');
            $res = ['line' => (int) $row['_line'], 'file' => $file, 'code' => $code, 'title' => $title, 'type' => $type, 'area' => $areaName, 'process' => $procName, 'revision' => $rev, 'action' => '', 'note' => ''];
            if ($title === '') {
                $res['action'] = 'erro';
                $res['note'] = 'Sem título nem nome de arquivo.';
                $counts['erro']++;
                $out[] = $res;
                continue;
            }
            $key = $code !== '' ? 'c:' . $code : 't:' . $type . ':' . mb_strtolower($title);
            if (isset($seen[$key])) {
                $res['action'] = 'igual';
                $res['note'] = 'Repetido na própria lista (linha ' . $seen[$key] . ').';
                $counts['igual']++;
                $out[] = $res;
                continue;
            }
            $seen[$key] = $res['line'];
            $existing = $code !== ''
                ? $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['code' => $code]])->current()
                : $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['title' => $title, 'doc_type' => $type, 'source' => 'sharepoint']])->current();
            $current = $existing ? Doc::revNumber((string) $existing['revision_label']) : 0;
            if ($existing && $rev <= $current) {
                $res['action'] = 'igual';
                $res['note'] = 'Já está na ' . Doc::revLabel($current) . '.';
                $counts['igual']++;
            } else {
                $res['action'] = $existing ? 'atualizar' : 'novo';
                $res['note'] = $existing ? 'Sobe da ' . Doc::revLabel($current) . ' para a ' . Doc::revLabel($rev) . '.' : ($code === '' ? 'Sem código no nome: será gerado.' : '');
                $counts[$res['action']]++;
                if ($apply) {
                    $area = Catalog::areaByName($areaName);
                    $proc = Catalog::processByName($procName !== '' ? $procName : ($areaName !== '' ? $areaName . ' · Geral' : ''), $area);
                    $id = $existing ? (int) $existing['id'] : 0;
                    if (!$id) {
                        $saved = Doc::save(['code' => $code, 'title' => $title, 'doc_type' => $type, 'areas_id' => $area, 'processes_id' => $proc, 'source' => 'sharepoint',
                            'source_ref' => $link, 'is_demo' => $demo ? 1 : 0, 'requires_ack' => 1, 'users_id_owner' => 0]);
                        if (!$saved['ok']) {
                            $res['action'] = 'erro';
                            $res['note'] = $saved['error'];
                            $counts[$existing ? 'atualizar' : 'novo']--;
                            $counts['erro']++;
                            $out[] = $res;
                            continue;
                        }
                        $id = (int) $saved['id'];
                    }
                    $pub = Doc::publish($id, ['revision' => $rev, 'effective_date' => $effective, 'summary' => 'Importado do SharePoint', 'force' => 1], null, 0);
                    if (!$pub['ok']) {
                        $res['action'] = 'erro';
                        $res['note'] = $pub['error'] ?? 'Falha ao publicar.';
                        $counts['erro']++;
                    }
                }
            }
            $out[] = $res;
        }
        return ['rows' => $out, 'counts' => $counts, 'applied' => $apply];
    }

    /** Anexa PDFs de uma pasta às revisões vigentes pelo nome do arquivo (código + revisão). @return int arquivos anexados */
    public static function attachFolder(string $dir): int
    {
        global $DB;
        $n = 0;
        foreach (glob(rtrim($dir, '/') . '/*.{pdf,PDF,docx,xlsx}', GLOB_BRACE) ?: [] as $path) {
            $p = Doc::parseName(basename($path));
            $d = $p['code'] !== '' ? $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['code' => $p['code']]])->current()
                : $DB->request(['FROM' => Doc::getTable(), 'WHERE' => ['title' => $p['title']]])->current();
            if (!$d || !$d['revisions_id']) {
                continue;
            }
            $stored = Doc::storeFile($path, basename($path));
            if ($stored['path']) {
                $DB->update(Doc::REVISIONS, ['file_name' => $stored['name'], 'file_path' => $stored['path'], 'file_size' => $stored['size'], 'file_hash' => $stored['hash']], ['id' => (int) $d['revisions_id']]);
                Content::index((int) $d['revisions_id'], (int) $d['id'], Doc::filePath(['file_path' => $stored['path']]), pathinfo($stored['path'], PATHINFO_EXTENSION));
                $n++;
            }
        }
        return $n;
    }
}
