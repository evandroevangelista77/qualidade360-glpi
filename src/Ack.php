<?php

namespace GlpiPlugin\Qualidade360;

/**
 * Ciência (leitura): cada registro guarda quem, qual documento e revisão, quando e de onde (IP).
 * Os obrigados vêm de regras por documento (todos, perfil, grupo/área, cargo ou pessoa); nova revisão zera a ciência.
 */
class Ack
{
    public const TABLE   = 'glpi_plugin_qualidade360_acks';
    public const TARGETS = 'glpi_plugin_qualidade360_targets';

    public const KINDS = ['all' => 'Todos os usuários', 'profile' => 'Perfil', 'group' => 'Grupo / área', 'title' => 'Cargo', 'user' => 'Pessoa', 'entity' => 'Entidade', 'area' => 'Área (membros do grupo da área)'];

    private static array $users = [];
    private static ?array $everyone = null;

    public static function reset(): void
    {
        self::$users = [];
        self::$everyone = null;
    }

    /** Usuários ativos com algum perfil. */
    public static function everyone(): array
    {
        global $DB;
        if (self::$everyone === null) {
            self::$everyone = [];
            foreach ($DB->request(['SELECT' => ['u.id'], 'DISTINCT' => true, 'FROM' => 'glpi_users AS u',
                'INNER JOIN' => ['glpi_profiles_users AS pu' => ['ON' => ['pu' => 'users_id', 'u' => 'id']]],
                'WHERE' => ['u.is_active' => 1, 'u.is_deleted' => 0]]) as $r) {
                self::$everyone[(int) $r['id']] = true;
            }
        }
        return self::$everyone;
    }

    /** Usuários de uma regra (apenas ativos). @return int[] */
    public static function usersOf(string $kind, int $ref): array
    {
        global $DB;
        $key = $kind . ':' . $ref;
        if (isset(self::$users[$key])) {
            return self::$users[$key];
        }
        $ids = [];
        $active = self::everyone();
        switch ($kind) {
            case 'all':
                $ids = array_keys($active);
                break;
            case 'profile':
                foreach ($DB->request(['SELECT' => ['users_id'], 'DISTINCT' => true, 'FROM' => 'glpi_profiles_users', 'WHERE' => ['profiles_id' => $ref]]) as $r) {
                    $ids[] = (int) $r['users_id'];
                }
                break;
            case 'group':
                foreach ($DB->request(['SELECT' => ['users_id'], 'DISTINCT' => true, 'FROM' => 'glpi_groups_users', 'WHERE' => ['groups_id' => $ref]]) as $r) {
                    $ids[] = (int) $r['users_id'];
                }
                break;
            case 'title':
                foreach ($DB->request(['SELECT' => ['id'], 'FROM' => 'glpi_users', 'WHERE' => ['usertitles_id' => $ref]]) as $r) {
                    $ids[] = (int) $r['id'];
                }
                break;
            case 'user':
                $ids = [$ref];
                break;
            case 'entity': // quem tem perfil na entidade (ou em uma entidade filha)
                $in = array_keys(getSonsOf('glpi_entities', $ref));
                foreach ($DB->request(['SELECT' => ['users_id'], 'DISTINCT' => true, 'FROM' => 'glpi_profiles_users', 'WHERE' => ['entities_id' => $in ?: [$ref]]]) as $r) {
                    $ids[] = (int) $r['users_id'];
                }
                break;
            case 'area': // membros do grupo do GLPI ligado à área
                $gid = (int) ($DB->request(['SELECT' => ['groups_id'], 'FROM' => 'glpi_plugin_qualidade360_areas', 'WHERE' => ['id' => $ref]])->current()['groups_id'] ?? 0);
                if ($gid) {
                    foreach ($DB->request(['SELECT' => ['users_id'], 'DISTINCT' => true, 'FROM' => 'glpi_groups_users', 'WHERE' => ['groups_id' => $gid]]) as $r) {
                        $ids[] = (int) $r['users_id'];
                    }
                }
                break;
        }
        return self::$users[$key] = array_values(array_filter(array_unique($ids), fn ($id) => isset($active[$id])));
    }

    /** Regras de obrigados, agrupadas por documento. @return array<int,array> */
    public static function targets(?array $docIds = null): array
    {
        global $DB;
        $where = $docIds === null ? [] : ['documents_id' => $docIds ?: [0]];
        $out = [];
        foreach ($DB->request(['FROM' => self::TARGETS, 'WHERE' => $where, 'ORDER' => 'id ASC']) as $r) {
            $out[(int) $r['documents_id']][] = $r;
        }
        return $out;
    }

    public static function targetLabel(array $t): string
    {
        global $DB;
        $ref = (int) $t['ref_id'];
        $name = match ($t['kind']) {
            'profile' => (string) ($DB->request(['SELECT' => ['name'], 'FROM' => 'glpi_profiles', 'WHERE' => ['id' => $ref]])->current()['name'] ?? '#' . $ref),
            'group'   => (string) ($DB->request(['SELECT' => ['completename'], 'FROM' => 'glpi_groups', 'WHERE' => ['id' => $ref]])->current()['completename'] ?? '#' . $ref),
            'title'   => (string) ($DB->request(['SELECT' => ['name'], 'FROM' => 'glpi_usertitles', 'WHERE' => ['id' => $ref]])->current()['name'] ?? '#' . $ref),
            'user'    => Ui::userName($ref) ?: '#' . $ref,
            'entity'  => (string) ($DB->request(['SELECT' => ['completename'], 'FROM' => 'glpi_entities', 'WHERE' => ['id' => $ref]])->current()['completename'] ?? '#' . $ref),
            'area'    => (string) ($DB->request(['SELECT' => ['name'], 'FROM' => 'glpi_plugin_qualidade360_areas', 'WHERE' => ['id' => $ref]])->current()['name'] ?? '#' . $ref),
            default   => '',
        };
        return self::KINDS[$t['kind']] . ($name !== '' ? ': ' . $name : '');
    }

    /** @return int[] obrigados de um documento, a partir das regras já carregadas */
    public static function obligated(array $rules): array
    {
        $ids = [];
        foreach ($rules as $t) {
            foreach (self::usersOf((string) $t['kind'], (int) $t['ref_id']) as $u) {
                $ids[$u] = true;
            }
        }
        return array_keys($ids);
    }

    /** Ciências da revisão vigente: [documents_id => [users_id => linha]]. */
    public static function reads(?array $docs = null): array
    {
        global $DB;
        $out = [];
        $revs = [];
        foreach ($docs ?? [] as $d) {
            if ($d['revisions_id']) {
                $revs[] = (int) $d['revisions_id'];
            }
        }
        if ($docs !== null && !$revs) {
            return [];
        }
        foreach ($DB->request(['FROM' => self::TABLE, 'WHERE' => $docs === null ? [] : ['revisions_id' => $revs]]) as $r) {
            $out[(int) $r['documents_id']][(int) $r['users_id']] = $r;
        }
        return $out;
    }

    /**
     * Resumo de ciência por documento vigente com ciência obrigatória.
     * @param array $docs documentos (linhas)
     * @return array<int,array{obligated:int,read:int,pending:int[],extra:int,rules:int,ids:int[]}>
     */
    public static function stats(array $docs): array
    {
        $targets = self::targets(array_keys($docs));
        $reads = self::reads($docs);
        $out = [];
        foreach ($docs as $id => $d) {
            $mine = array_keys(array_filter($reads[$id] ?? [], fn ($r) => (int) $r['revisions_id'] === (int) $d['revisions_id']));
            if ($d['status'] !== 'vigente' || !$d['requires_ack']) {
                $out[$id] = ['obligated' => 0, 'read' => count($mine), 'pending' => [], 'extra' => 0, 'rules' => count($targets[$id] ?? []), 'ids' => []];
                continue;
            }
            $ob = self::obligated($targets[$id] ?? []);
            $pending = array_values(array_diff($ob, $mine));
            $out[$id] = ['obligated' => count($ob), 'read' => count($ob) - count($pending), 'pending' => $pending, 'extra' => count(array_diff($mine, $ob)), 'rules' => count($targets[$id] ?? []), 'ids' => $ob];
        }
        return $out;
    }

    public static function pct(array $s): ?float
    {
        return $s['obligated'] > 0 ? round(100 * $s['read'] / $s['obligated'], 1) : null;
    }

    /** Dá a ciência do usuário na revisão vigente. @return array{ok:bool,error?:string,already?:bool} */
    public static function confirm(int $docId, int $userId, string $method = 'manual'): array
    {
        global $DB;
        $d = Doc::get($docId);
        if (!$d || $d['status'] !== 'vigente' || !$d['revisions_id']) {
            return ['ok' => false, 'error' => 'Só se dá ciência em documento vigente.'];
        }
        if (!$userId) {
            return ['ok' => false, 'error' => 'Usuário não identificado.'];
        }
        $rev = (int) $d['revisions_id'];
        if (countElementsInTable(self::TABLE, ['revisions_id' => $rev, 'users_id' => $userId])) {
            return ['ok' => true, 'already' => true];
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $DB->insert(self::TABLE, ['documents_id' => $docId, 'revisions_id' => $rev, 'users_id' => $userId, 'read_at' => date('Y-m-d H:i:s'),
            'ip' => substr($ip, 0, 45), 'method' => $method]);
        Log::add($docId, 'ciencia', $d['revision_label'] . ' · ' . Ui::userName($userId), $userId);
        Escalate::sync($docId);
        return ['ok' => true];
    }

    /** Substitui as regras de obrigados do documento. @param array<int,array{kind:string,ref_id:int}> $rules */
    /** Junta regras às que o documento já tem (não remove nenhuma). */
    public static function addTargets(int $docId, array $rules): array
    {
        $have = array_map(fn ($t) => ['kind' => $t['kind'], 'ref_id' => (int) $t['ref_id']], self::targets([$docId])[$docId] ?? []);
        return self::setTargets($docId, array_merge($have, $rules));
    }

    public static function setTargets(int $docId, array $rules): array
    {
        global $DB;
        $clean = [];
        foreach ($rules as $r) {
            $kind = (string) ($r['kind'] ?? '');
            $ref = (int) ($r['ref_id'] ?? 0);
            if (!isset(self::KINDS[$kind]) || ($kind !== 'all' && !$ref)) {
                continue;
            }
            $clean[$kind . ':' . $ref] = ['kind' => $kind, 'ref_id' => $kind === 'all' ? 0 : $ref];
        }
        $DB->delete(self::TARGETS, ['documents_id' => $docId]);
        foreach ($clean as $r) {
            $DB->insert(self::TARGETS, ['documents_id' => $docId] + $r);
        }
        self::reset();
        Log::add($docId, 'obrigados', count($clean) . ' regra(s)');
        Escalate::sync($docId);
        return ['ok' => true, 'rules' => count($clean)];
    }

    /** O que o usuário deve ler: vigentes com ciência obrigatória, em que ele é obrigado e ainda não deu ciência. @return array<int,array> */
    public static function pendingFor(int $userId, array $docs): array
    {
        $vigentes = array_filter($docs, fn ($d) => $d['status'] === 'vigente' && $d['requires_ack']);
        $stats = self::stats($vigentes);
        $out = [];
        foreach ($stats as $id => $s) {
            if (in_array($userId, $s['pending'], true)) {
                $out[$id] = $vigentes[$id];
            }
        }
        return $out;
    }

    /** Ciências do usuário (últimas), com o documento. */
    public static function doneBy(int $userId, int $limit = 200): array
    {
        global $DB;
        $out = [];
        foreach ($DB->request(['FROM' => self::TABLE, 'WHERE' => ['users_id' => $userId], 'ORDER' => 'read_at DESC', 'LIMIT' => $limit]) as $r) {
            $out[] = $r;
        }
        return $out;
    }
}
