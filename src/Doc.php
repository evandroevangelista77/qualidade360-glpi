<?php

namespace GlpiPlugin\Qualidade360;

/**
 * Documento controlado: código, tipo, processo, área, dono, aprovador, revisões e vigência.
 * A revisão publicada é a vigente; publicar uma nova torna a anterior obsoleta e zera a ciência (que é por revisão).
 */
class Doc extends Base
{
    public const REVISIONS = 'glpi_plugin_qualidade360_revisions';

    public const TYPES = [
        'politica'     => ['Política', '#7048e8'],
        'procedimento' => ['Procedimento', '#1c7ed6'],
        'instrucao'    => ['Instrução de trabalho', '#0ca678'],
        'formulario'   => ['Formulário', '#f08c00'],
        'plano'        => ['Plano', '#d6336c'],
        'outro'        => ['Outro', '#868e96'],
    ];

    public const STATUSES = [
        'rascunho' => ['Rascunho', '#868e96'],
        'vigente'  => ['Vigente', '#2f9e44'],
        'revisao'  => ['Em revisão', '#f08c00'],
        'obsoleto' => ['Obsoleto', '#495057'],
    ];

    public static function getTable($classname = null)
    {
        return 'glpi_plugin_qualidade360_documents';
    }

    public static function getTypeName($nb = 0)
    {
        return 'Documento da qualidade';
    }

    public static function get(int $id): ?array
    {
        global $DB;
        return $DB->request(['FROM' => self::getTable(), 'WHERE' => ['id' => $id]])->current() ?: null;
    }

    /** Todos os documentos que o usuário enxerga, indexados pelo id. */
    public static function all(): array
    {
        global $DB;
        $out = [];
        foreach ($DB->request(['FROM' => self::getTable() . ' AS d', 'WHERE' => [new \Glpi\DBAL\QueryExpression(Access::scope('d'))], 'ORDER' => 'd.code ASC']) as $r) {
            $out[(int) $r['id']] = $r;
        }
        return $out;
    }

    /** "vencido" (revisão passou do prazo), "a_vencer" (dentro de warn_days) ou "" (em dia / não se aplica). */
    public static function review(array $d, ?string $today = null): string
    {
        if ($d['status'] !== 'vigente' || empty($d['next_review'])) {
            return '';
        }
        $today ??= date('Y-m-d');
        if ($d['next_review'] < $today) {
            return 'vencido';
        }
        return $d['next_review'] <= date('Y-m-d', strtotime($today . ' +' . Settings::int('warn_days') . ' days')) ? 'a_vencer' : '';
    }

    /** "Rev04" → 4; sem número → 0. */
    public static function revNumber(string $label): int
    {
        return preg_match('/(\d+)\s*$/', $label, $m) ? (int) $m[1] : 0;
    }

    public static function revLabel(int $n): string
    {
        return 'Rev' . sprintf('%02d', $n);
    }

    /**
     * Lê código, título e revisão do nome do arquivo do SharePoint: "2.304 - Procedimento de Férias Rev04.pdf".
     * @return array{code:string,title:string,rev:int}
     */
    public static function parseName(string $file): array
    {
        $name = preg_replace('/\.[A-Za-z0-9]{2,5}$/', '', trim($file));
        $rev = 0;
        if (preg_match('/\s*[-_ ]*\bRev\.?\s*0*(\d+)\s*$/iu', $name, $m)) {
            $rev = (int) $m[1];
            $name = trim(preg_replace('/\s*[-_ ]*\bRev\.?\s*0*\d+\s*$/iu', '', $name));
        }
        $code = '';
        if (preg_match('/^(\d+(?:\.\d+)+)\s*[-–_]\s*(.+)$/u', $name, $m)) {
            $code = $m[1];
            $name = trim($m[2]);
        }
        return ['code' => $code, 'title' => $name, 'rev' => $rev];
    }

    /** Código sem número (documentos soltos, como "Informações Documentadas Rev01"): gera um a partir do tipo. */
    public static function nextCode(string $type): string
    {
        global $DB;
        $prefix = strtoupper(substr($type ?: 'DOC', 0, 3));
        $n = (int) countElementsInTable(self::getTable(), ['code' => ['LIKE', $prefix . '-%']]);
        do {
            $code = sprintf('%s-%03d', $prefix, ++$n);
        } while (countElementsInTable(self::getTable(), ['code' => $code]));
        return $code;
    }

    /** Cria ou atualiza o cadastro. @return array{ok:bool,id?:int,error?:string} */
    public static function save(array $in, int $id = 0): array
    {
        global $DB;
        $title = trim((string) ($in['title'] ?? ''));
        $code = trim((string) ($in['code'] ?? ''));
        $type = (string) ($in['doc_type'] ?? 'procedimento');
        if ($title === '') {
            return ['ok' => false, 'error' => 'Informe o título do documento.'];
        }
        if (!isset(self::TYPES[$type])) {
            return ['ok' => false, 'error' => 'Tipo de documento inválido.'];
        }
        if ($code === '') {
            $code = self::nextCode($type);
        }
        $same = $DB->request(['SELECT' => ['id'], 'FROM' => self::getTable(), 'WHERE' => ['code' => $code]])->current();
        if ($same && (int) $same['id'] !== $id) {
            return ['ok' => false, 'error' => "Já existe um documento com o código $code."];
        }
        $row = [
            'code' => $code, 'title' => $title, 'doc_type' => $type,
            'processes_id' => (int) ($in['processes_id'] ?? 0), 'areas_id' => (int) ($in['areas_id'] ?? 0),
            'users_id_owner' => (int) ($in['users_id_owner'] ?? 0), 'users_id_approver' => (int) ($in['users_id_approver'] ?? 0),
            'review_months' => max(0, (int) ($in['review_months'] ?? Settings::int('review_months'))),
            'notes' => (string) ($in['notes'] ?? ''), 'date_mod' => date('Y-m-d H:i:s'),
        ];
        // ciência: sem o campo, documento novo exige (padrão) e o existente fica como está
        if (array_key_exists('requires_ack', $in)) {
            $row['requires_ack'] = empty($in['requires_ack']) || $in['requires_ack'] === '0' ? 0 : 1;
        } elseif (!$id) {
            $row['requires_ack'] = 1;
        }
        if ($id) {
            $DB->update(self::getTable(), $row, ['id' => $id]);
            Log::add($id, 'editado', $code);
            if (($d = self::get($id)) && $d['status'] === 'vigente') {
                // mudou a periodicidade: recalcula a próxima revisão a partir da vigência
                if ($d['effective_date'] && $row['review_months']) {
                    $DB->update(self::getTable(), ['next_review' => date('Y-m-d', strtotime($d['effective_date'] . ' +' . $row['review_months'] . ' months'))], ['id' => $id]);
                }
            }
        } else {
            $row += ['status' => 'rascunho', 'entities_id' => (int) ($_SESSION['glpiactive_entity'] ?? 0), 'is_demo' => (int) ($in['is_demo'] ?? 0),
                'source' => (string) ($in['source'] ?? 'manual'), 'source_ref' => (string) ($in['source_ref'] ?? ''), 'date_creation' => date('Y-m-d H:i:s')];
            $DB->insert(self::getTable(), $row);
            $id = (int) $DB->insertId();
            Log::add($id, 'criado', $code . ' · ' . $title);
        }
        Escalate::sync($id);
        return ['ok' => true, 'id' => $id];
    }

    /**
     * Publica uma revisão: a anterior fica obsoleta, o documento vira vigente e a ciência recomeça (ela é por revisão).
     * @param array|null $file ['tmp' => caminho, 'name' => nome original] — PDF da revisão
     * @return array{ok:bool,rev?:int,error?:string}
     */
    public static function publish(int $id, array $in, ?array $file = null, int $by = -1): array
    {
        global $DB;
        $d = self::get($id);
        if (!$d) {
            return ['ok' => false, 'error' => 'Documento não encontrado.'];
        }
        $effective = (string) ($in['effective_date'] ?? '') ?: date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $effective)) {
            return ['ok' => false, 'error' => 'Data de vigência inválida.'];
        }
        $last = (int) ($DB->request(['SELECT' => ['MAX' => 'revision AS m'], 'FROM' => self::REVISIONS, 'WHERE' => ['documents_id' => $id]])->current()['m'] ?? 0);
        $n = (int) ($in['revision'] ?? 0) ?: $last + 1;
        if ($n <= $last && $last > 0 && empty($in['force'])) {
            return ['ok' => false, 'error' => 'A revisão precisa ser maior que a vigente (' . self::revLabel($last) . ').'];
        }
        $stored = ['name' => '', 'path' => '', 'size' => 0, 'hash' => ''];
        if ($file && !empty($file['tmp']) && is_file($file['tmp'])) {
            $stored = self::storeFile($file['tmp'], (string) $file['name']);
            if (!$stored['path']) {
                return ['ok' => false, 'error' => 'Não foi possível guardar o arquivo.'];
            }
        }
        $now = date('Y-m-d H:i:s');
        $DB->update(self::REVISIONS, ['status' => 'obsoleta'], ['documents_id' => $id, 'status' => 'vigente']);
        $DB->insert(self::REVISIONS, ['documents_id' => $id, 'revision' => $n, 'label' => self::revLabel($n), 'summary' => (string) ($in['summary'] ?? ''),
            'effective_date' => $effective, 'file_name' => $stored['name'], 'file_path' => $stored['path'], 'file_size' => $stored['size'], 'file_hash' => $stored['hash'],
            'users_id' => $by < 0 ? Access::me() : $by, 'status' => 'vigente', 'date_creation' => $now]);
        $rev = (int) $DB->insertId();
        if ($stored['path']) {
            Content::index($rev, $id, self::filePath(['file_path' => $stored['path']]), pathinfo($stored['path'], PATHINFO_EXTENSION));
        }
        $months = (int) $d['review_months'];
        $DB->update(self::getTable(), ['status' => 'vigente', 'revisions_id' => $rev, 'revision_label' => self::revLabel($n), 'effective_date' => $effective,
            'next_review' => $months ? date('Y-m-d', strtotime("$effective +$months months")) : null, 'date_mod' => $now], ['id' => $id]);
        Log::add($id, 'publicado', self::revLabel($n) . ' · vigência ' . $effective . ($stored['name'] ? ' · ' . $stored['name'] : ''), $by);
        Distribution::apply($id); // regras de distribuição: define os obrigados e avisa a área
        Escalate::sync($id);
        self::syncBase($id);
        return ['ok' => true, 'rev' => $rev];
    }

    /** Mantém o artigo do documento na base da Central de Ajuda em dia (sem a Central, não faz nada; nunca derruba a gravação). */
    private static function syncBase(int $id): void
    {
        try {
            if (KbSync::available() && Settings::get('kb_auto', '1') === '1') {
                KbSync::sync($id);
            }
        } catch (\Throwable $e) {
            \Toolbox::logInFile('qualidade360', 'Base de conhecimento: ' . $e->getMessage() . "\n");
        }
    }

    public static function setStatus(int $id, string $status): array
    {
        global $DB;
        if (!isset(self::STATUSES[$status]) || !self::get($id)) {
            return ['ok' => false, 'error' => 'Situação inválida.'];
        }
        $DB->update(self::getTable(), ['status' => $status, 'date_mod' => date('Y-m-d H:i:s')], ['id' => $id]);
        Log::add($id, 'situacao', self::STATUSES[$status][0]);
        Escalate::sync($id);
        self::syncBase($id);
        return ['ok' => true];
    }

    public static function purge(int $id): array
    {
        global $DB;
        $d = self::get($id);
        if (!$d) {
            return ['ok' => false, 'error' => 'Documento não encontrado.'];
        }
        if ($d['status'] !== 'rascunho' || countElementsInTable(Ack::TABLE, ['documents_id' => $id])) {
            return ['ok' => false, 'error' => 'Só é possível excluir rascunhos sem ciência registrada. Os demais ficam como obsoletos, para manter o histórico.'];
        }
        Escalate::sync($id);
        foreach ([self::REVISIONS, Ack::TARGETS] as $t) {
            $DB->delete($t, ['documents_id' => $id]);
        }
        $DB->delete(self::getTable(), ['id' => $id]);
        Log::add($id, 'excluido', $d['code']);
        return ['ok' => true];
    }

    public static function revisions(int $id): array
    {
        global $DB;
        $out = [];
        foreach ($DB->request(['FROM' => self::REVISIONS, 'WHERE' => ['documents_id' => $id], 'ORDER' => 'revision DESC']) as $r) {
            $out[] = $r;
        }
        return $out;
    }

    public static function revision(int $id): ?array
    {
        global $DB;
        return $DB->request(['FROM' => self::REVISIONS, 'WHERE' => ['id' => $id]])->current() ?: null;
    }

    /** Guarda o arquivo na pasta de dados do GLPI, com o hash no nome (o mesmo arquivo não duplica). */
    public static function storeFile(string $tmp, string $name): array
    {
        $hash = hash_file('sha256', $tmp);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION)) ?: 'pdf';
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'pdf';
        $dir = GLPI_PLUGIN_DOC_DIR . '/qualidade360';
        if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
            return ['name' => '', 'path' => '', 'size' => 0, 'hash' => ''];
        }
        $path = $hash . '.' . $ext;
        if (!is_file("$dir/$path") && !@copy($tmp, "$dir/$path")) {
            return ['name' => '', 'path' => '', 'size' => 0, 'hash' => ''];
        }
        return ['name' => basename($name), 'path' => $path, 'size' => (int) filesize("$dir/$path"), 'hash' => $hash];
    }

    public static function filePath(array $rev): string
    {
        return GLPI_PLUGIN_DOC_DIR . '/qualidade360/' . basename((string) $rev['file_path']);
    }
}
