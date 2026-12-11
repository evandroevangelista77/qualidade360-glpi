<?php

namespace GlpiPlugin\Qualidade360;

/**
 * Leitura do ambiente (na instalação e na rotina diária): monta rascunhos que o administrador revisa e nunca sobrescreve o que foi editado à mão.
 *  - áreas: as pastas do SharePoint da Qualidade; se existir um grupo do GLPI com o mesmo nome, a área aponta para ele;
 *  - obrigados padrão: nada é inventado aqui, o administrador escolhe (perfil, grupo, cargo ou pessoa) por documento ou em lote.
 */
class Environment
{
    /** @return array{areas_new:int,areas_linked:int} */
    public static function read(): array
    {
        global $DB;
        $new = $linked = 0;
        $groups = [];
        foreach ($DB->request(['SELECT' => ['id', 'name'], 'FROM' => 'glpi_groups']) as $g) {
            $groups[mb_strtolower(trim($g['name']))] = (int) $g['id'];
        }
        foreach (Catalog::DEFAULT_AREAS as $name) {
            if (!Catalog::areaByName($name, false)) {
                Catalog::areaByName($name, true);
                $new++;
            }
        }
        foreach (Catalog::areas() as $id => $a) {
            $gid = $groups[mb_strtolower(trim($a['name']))] ?? 0;
            if ($gid && !(int) $a['groups_id'] && $a['source'] === 'auto') {
                $DB->update(Catalog::AREAS, ['groups_id' => $gid], ['id' => $id]);
                $linked++;
            }
        }
        return ['areas_new' => $new, 'areas_linked' => $linked];
    }

    /** Usuários ativos (central) cujo perfil tem o bit do direito. @return int[] */
    public static function withRight(int $bit): array
    {
        global $DB;
        $ids = [];
        foreach ($DB->request(['SELECT' => ['pu.users_id', 'pr.rights'], 'FROM' => 'glpi_profiles_users AS pu',
            'INNER JOIN' => ['glpi_profilerights AS pr' => ['ON' => ['pr' => 'profiles_id', 'pu' => 'profiles_id']],
                'glpi_users AS u' => ['ON' => ['u' => 'id', 'pu' => 'users_id']]],
            'WHERE' => ['pr.name' => Access::RIGHT, 'u.is_active' => 1, 'u.is_deleted' => 0]]) as $r) {
            if ((int) $r['rights'] & $bit) {
                $ids[(int) $r['users_id']] = true;
            }
        }
        return array_keys($ids);
    }
}
