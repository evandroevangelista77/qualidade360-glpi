<?php

namespace GlpiPlugin\Qualidade360;

/** Cadastro de áreas e processos. Áreas podem apontar para um grupo do GLPI (usado nos obrigados por área). */
class Catalog
{
    public const AREAS = 'glpi_plugin_qualidade360_areas';
    public const PROCESSES = 'glpi_plugin_qualidade360_processes';

    /** Áreas que o SharePoint da Qualidade já usa como pastas (rascunho inicial, para o administrador revisar). */
    public const DEFAULT_AREAS = ['Corporativo', 'Qualidade', 'Diretoria', 'Comercial', 'Marketing', 'Financeiro', 'Recursos Humanos', 'Engenharia', 'Sistemas Internos', 'Gestão de Contratos', 'OTC'];

    public static function areas(bool $onlyActive = false): array
    {
        global $DB;
        $out = [];
        foreach ($DB->request(['FROM' => self::AREAS, 'WHERE' => $onlyActive ? ['is_active' => 1] : [], 'ORDER' => 'name ASC']) as $r) {
            $out[(int) $r['id']] = $r;
        }
        return $out;
    }

    public static function processes(bool $onlyActive = false): array
    {
        global $DB;
        $out = [];
        foreach ($DB->request(['FROM' => self::PROCESSES, 'WHERE' => $onlyActive ? ['is_active' => 1] : [], 'ORDER' => 'name ASC']) as $r) {
            $out[(int) $r['id']] = $r;
        }
        return $out;
    }

    public static function saveArea(array $in, int $id = 0): array
    {
        global $DB;
        $name = trim((string) ($in['name'] ?? ''));
        if ($name === '') {
            return ['ok' => false, 'error' => 'Informe o nome da área.'];
        }
        $same = $DB->request(['SELECT' => ['id'], 'FROM' => self::AREAS, 'WHERE' => ['name' => $name]])->current();
        if ($same && (int) $same['id'] !== $id) {
            return ['ok' => false, 'error' => 'Já existe uma área com esse nome.'];
        }
        $row = ['name' => $name, 'groups_id' => (int) ($in['groups_id'] ?? 0), 'users_id_owner' => (int) ($in['users_id_owner'] ?? 0),
            'is_active' => empty($in['is_active']) && isset($in['is_active']) ? 0 : 1, 'source' => 'manual', 'date_mod' => date('Y-m-d H:i:s')];
        if ($id) {
            $DB->update(self::AREAS, $row, ['id' => $id]);
        } else {
            $DB->insert(self::AREAS, $row + ['date_creation' => date('Y-m-d H:i:s')]);
            $id = (int) $DB->insertId();
        }
        return ['ok' => true, 'id' => $id];
    }

    public static function saveProcess(array $in, int $id = 0): array
    {
        global $DB;
        $name = trim((string) ($in['name'] ?? ''));
        if ($name === '') {
            return ['ok' => false, 'error' => 'Informe o nome do processo.'];
        }
        $row = ['name' => $name, 'code' => trim((string) ($in['code'] ?? '')), 'areas_id' => (int) ($in['areas_id'] ?? 0),
            'users_id_owner' => (int) ($in['users_id_owner'] ?? 0), 'description' => (string) ($in['description'] ?? ''),
            'is_active' => empty($in['is_active']) && isset($in['is_active']) ? 0 : 1, 'source' => 'manual', 'date_mod' => date('Y-m-d H:i:s')];
        if ($id) {
            $DB->update(self::PROCESSES, $row, ['id' => $id]);
        } else {
            $DB->insert(self::PROCESSES, $row + ['date_creation' => date('Y-m-d H:i:s')]);
            $id = (int) $DB->insertId();
        }
        return ['ok' => true, 'id' => $id];
    }

    public static function deleteArea(int $id): array
    {
        global $DB;
        if (countElementsInTable(Doc::getTable(), ['areas_id' => $id]) || countElementsInTable(self::PROCESSES, ['areas_id' => $id])) {
            return ['ok' => false, 'error' => 'A área tem documentos ou processos. Desative em vez de excluir.'];
        }
        $DB->delete(self::AREAS, ['id' => $id]);
        return ['ok' => true];
    }

    public static function deleteProcess(int $id): array
    {
        global $DB;
        if (countElementsInTable(Doc::getTable(), ['processes_id' => $id])) {
            return ['ok' => false, 'error' => 'O processo tem documentos. Desative em vez de excluir.'];
        }
        $DB->delete(self::PROCESSES, ['id' => $id]);
        return ['ok' => true];
    }

    /** Acha ou cria (rascunho automático) uma área pelo nome, sem diferenciar maiúsculas e acentos básicos. */
    public static function areaByName(string $name, bool $create = true): int
    {
        global $DB;
        $name = trim($name);
        if ($name === '') {
            return 0;
        }
        $norm = fn (string $s) => mb_strtolower(trim(preg_replace('/\s+/', ' ', $s)));
        foreach (self::areas() as $id => $a) {
            if ($norm($a['name']) === $norm($name)) {
                return $id;
            }
        }
        if (!$create) {
            return 0;
        }
        $DB->insert(self::AREAS, ['name' => $name, 'source' => 'auto', 'is_active' => 1, 'date_creation' => date('Y-m-d H:i:s'), 'date_mod' => date('Y-m-d H:i:s')]);
        return (int) $DB->insertId();
    }

    /** Processo "Geral" da área (rascunho automático), usado quando a origem não diz o processo. */
    public static function processByName(string $name, int $areaId, bool $create = true): int
    {
        global $DB;
        $name = trim($name);
        if ($name === '') {
            return 0;
        }
        foreach (self::processes() as $id => $p) {
            if (mb_strtolower($p['name']) === mb_strtolower($name) && (int) $p['areas_id'] === $areaId) {
                return $id;
            }
        }
        if (!$create) {
            return 0;
        }
        $DB->insert(self::PROCESSES, ['name' => $name, 'areas_id' => $areaId, 'source' => 'auto', 'is_active' => 1, 'date_creation' => date('Y-m-d H:i:s'), 'date_mod' => date('Y-m-d H:i:s')]);
        return (int) $DB->insertId();
    }
}
