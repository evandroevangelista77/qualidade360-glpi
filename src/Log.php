<?php

namespace GlpiPlugin\Qualidade360;

/**
 * Trilha de auditoria encadeada: hash = sha256(hash anterior + registro).
 * Registra criação, publicação, ciência e mudanças de status; serve de evidência em auditorias.
 */
class Log
{
    public const TABLE = 'glpi_plugin_qualidade360_logs';

    public static function add(int $docId, string $action, string $detail = '', int $userId = -1): void
    {
        global $DB;
        $userId = $userId < 0 ? Access::me() : $userId;
        $prev = (string) ($DB->request(['SELECT' => ['hash'], 'FROM' => self::TABLE, 'ORDER' => 'id DESC', 'LIMIT' => 1])->current()['hash'] ?? '');
        $now = date('Y-m-d H:i:s');
        $hash = hash('sha256', $prev . '|' . $docId . '|' . $userId . '|' . $action . '|' . $detail . '|' . $now);
        $DB->insert(self::TABLE, ['documents_id' => $docId, 'users_id' => $userId, 'action' => $action, 'detail' => $detail,
            'prev_hash' => $prev, 'hash' => $hash, 'date_creation' => $now]);
    }

    public static function of(int $docId, int $limit = 100): array
    {
        global $DB;
        $out = [];
        foreach ($DB->request(['FROM' => self::TABLE, 'WHERE' => ['documents_id' => $docId], 'ORDER' => 'id DESC', 'LIMIT' => $limit]) as $r) {
            $out[] = ['when' => $r['date_creation'], 'who' => Ui::userName((int) $r['users_id']), 'action' => $r['action'], 'detail' => $r['detail']];
        }
        return $out;
    }

    /** Recalcula a cadeia inteira (depois de remover registros, como no --reset dos dados de demonstração). */
    public static function rehash(): void
    {
        global $DB;
        $prev = '';
        foreach ($DB->request(['FROM' => self::TABLE, 'ORDER' => 'id ASC']) as $r) {
            $hash = hash('sha256', $prev . '|' . $r['documents_id'] . '|' . $r['users_id'] . '|' . $r['action'] . '|' . $r['detail'] . '|' . $r['date_creation']);
            $DB->update(self::TABLE, ['prev_hash' => $prev, 'hash' => $hash], ['id' => $r['id']]);
            $prev = $hash;
        }
    }

    /** A cadeia está íntegra? (refaz o hash de cada registro e confere os elos) */
    public static function intact(): bool
    {
        global $DB;
        $prev = '';
        foreach ($DB->request(['FROM' => self::TABLE, 'ORDER' => 'id ASC']) as $r) {
            $expect = hash('sha256', $prev . '|' . $r['documents_id'] . '|' . $r['users_id'] . '|' . $r['action'] . '|' . $r['detail'] . '|' . $r['date_creation']);
            if ($r['prev_hash'] !== $prev || $r['hash'] !== $expect) {
                return false;
            }
            $prev = $r['hash'];
        }
        return true;
    }
}
