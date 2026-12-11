<?php

namespace GlpiPlugin\Qualidade360\Dto;

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Catalog;
use GlpiPlugin\Qualidade360\Doc;
use GlpiPlugin\Qualidade360\Environment;
use GlpiPlugin\Qualidade360\Ui;

/** Áreas e processos (cadastro), com a contagem de documentos de cada um. */
class CadastrosDto
{
    public static function build(): array
    {
        global $DB;
        $areas = Catalog::areas();
        $procs = Catalog::processes();
        $docsBy = fn (string $col) => array_column(iterator_to_array($DB->request(['SELECT' => [$col, 'COUNT' => '* AS n'], 'FROM' => Doc::getTable(), 'GROUPBY' => $col])), 'n', $col);
        $byArea = $docsBy('areas_id');
        $byProc = $docsBy('processes_id');
        $groups = [];
        foreach ($DB->request(['SELECT' => ['id', 'completename'], 'FROM' => 'glpi_groups', 'ORDER' => 'completename']) as $g) {
            $groups[(int) $g['id']] = $g['completename'];
        }
        $users = [];
        foreach (Environment::withRight(READ) as $uid) {
            $users[] = ['value' => (string) $uid, 'label' => Ui::userName($uid)];
        }
        usort($users, fn ($a, $b) => strcmp($a['label'], $b['label']));
        return [
            'version' => Parts::VERSION,
            'areas' => array_values(array_map(fn ($a) => ['id' => (int) $a['id'], 'name' => $a['name'], 'groupId' => (int) $a['groups_id'], 'group' => $groups[(int) $a['groups_id']] ?? '',
                'owner' => Ui::person((int) $a['users_id_owner']), 'ownerId' => (int) $a['users_id_owner'], 'active' => (bool) $a['is_active'], 'source' => $a['source'],
                'docs' => (int) ($byArea[$a['id']] ?? 0), 'processes' => count(array_filter($procs, fn ($p) => (int) $p['areas_id'] === (int) $a['id']))], $areas)),
            'processes' => array_values(array_map(fn ($p) => ['id' => (int) $p['id'], 'code' => $p['code'], 'name' => $p['name'], 'areaId' => (int) $p['areas_id'], 'area' => $areas[(int) $p['areas_id']]['name'] ?? 'Sem área',
                'owner' => Ui::person((int) $p['users_id_owner']), 'ownerId' => (int) $p['users_id_owner'], 'description' => $p['description'], 'active' => (bool) $p['is_active'], 'source' => $p['source'],
                'docs' => (int) ($byProc[$p['id']] ?? 0)], $procs)),
            'options' => ['groups' => array_map(fn ($id, $n) => ['value' => (string) $id, 'label' => $n], array_keys($groups), array_values($groups)), 'users' => $users, 'areas' => Parts::named($areas)],
            'canConfig' => Access::canConfig(),
        ];
    }
}
