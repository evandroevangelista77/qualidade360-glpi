<?php

namespace GlpiPlugin\Qualidade360;

use GlpiPlugin\Qualidade360\Dto\CadastrosDto;
use GlpiPlugin\Qualidade360\Dto\CienciaDto;
use GlpiPlugin\Qualidade360\Dto\DistribuicaoDto;
use GlpiPlugin\Qualidade360\Dto\DocumentoDto;
use GlpiPlugin\Qualidade360\Dto\DocumentosDto;
use GlpiPlugin\Qualidade360\Dto\LeiturasDto;
use GlpiPlugin\Qualidade360\Dto\NormasDto;
use GlpiPlugin\Qualidade360\Dto\PainelDto;
use GlpiPlugin\Qualidade360\Dto\SgsDto;

/**
 * Operações da interface React (JSON). Leitura por GET, gravação por POST; toda operação confere o direito aqui,
 * porque esconder um botão no React não é permissão.
 */
class Api
{
    /** Operações de leitura e o direito que exigem. */
    private const READS = [
        'painel' => 'view', 'documentos' => 'view', 'documento' => 'view', 'leituras' => 'view',
        'ciencia' => 'all', 'cadastros' => 'config_or_all', 'sgs' => 'view', 'normas' => 'view', 'distribuicao' => 'config_or_all', 'usuarios' => 'edit_or_config', 'alvos' => 'edit_or_config',
    ];
    private const WRITES = [
        'doc_save' => 'edit', 'doc_publish' => 'publish', 'doc_status' => 'publish', 'doc_purge' => 'delete', 'doc_targets' => 'edit_or_config',
        'ack' => 'view', 'ack_many' => 'view',
        'area_save' => 'config', 'area_delete' => 'config', 'process_save' => 'config', 'process_delete' => 'config', 'import' => 'config',
        'dist_save' => 'config', 'dist_delete' => 'config', 'dist_settings' => 'config', 'sgs_save' => 'sgs', 'sgs_delete' => 'sgs_delete', 'ind_value' => 'sgs',
    ];

    private static function allowed(string $need): bool
    {
        return match ($need) {
            'view'           => Access::canView(),
            'edit'           => Access::canEdit(),
            'publish'        => Access::canPublish(),
            'delete'         => Access::canDelete(),
            'all'            => Access::canAll(),
            'config'         => Access::canConfig(),
            'sgs'            => Access::canSgs(),
            'sgs_delete'     => Access::canSgs() && Access::canDelete(),
            'config_or_all'  => Access::canConfig() || Access::canAll(),
            'edit_or_config' => Access::canEdit() || Access::canConfig(),
            default          => false,
        };
    }

    /** @return array{0:int,1:array} [status HTTP, corpo] */
    public static function read(string $op, array $q): array
    {
        $need = self::READS[$op] ?? null;
        if (!$need) {
            return [404, ['ok' => false, 'error' => 'Operação desconhecida.']];
        }
        if (!self::allowed($need)) {
            return [403, ['ok' => false, 'error' => 'Você não tem permissão para isso.']];
        }
        switch ($op) {
            case 'painel':
                return [200, PainelDto::build($q)];
            case 'documentos':
                return [200, DocumentosDto::build($q)];
            case 'documento':
                if (!(int) ($q['id'] ?? 0)) {
                    return [200, Access::canEdit() ? DocumentoDto::blank() : ['version' => 1, 'doc' => null, 'canEdit' => false]];
                }
                $dto = DocumentoDto::build((int) $q['id']);
                return $dto ? [200, $dto] : [404, ['ok' => false, 'error' => 'Documento não encontrado.']];
            case 'leituras':
                return [200, LeiturasDto::build()];
            case 'ciencia':
                return [200, CienciaDto::build($q)];
            case 'cadastros':
                return [200, CadastrosDto::build()];
            case 'distribuicao':
                return [200, DistribuicaoDto::build()];
            case 'normas':
                return [200, NormasDto::build()];
            case 'sgs':
                return [200, SgsDto::build(array_values(array_filter(explode(',', (string) ($q['entities'] ?? '')))))];
            case 'usuarios':
                return [200, ['version' => 1, 'items' => self::searchUsers((string) ($q['q'] ?? ''))]];
            case 'alvos':
                return [200, ['version' => 1, 'items' => self::targetOptions((string) ($q['kind'] ?? ''))]];
        }
        return [404, ['ok' => false, 'error' => 'Operação desconhecida.']];
    }

    /** @return array{0:int,1:array} */
    public static function write(string $op, array $in, array $files = []): array
    {
        $need = self::WRITES[$op] ?? null;
        if (!$need) {
            return [404, ['ok' => false, 'error' => 'Operação desconhecida.']];
        }
        if (!self::allowed($need)) {
            return [403, ['ok' => false, 'error' => 'Você não tem permissão para isso.']];
        }
        $id = (int) ($in['id'] ?? 0);
        try {
            switch ($op) {
                case 'doc_save':
                    $r = Doc::save($in, $id);
                    if (!empty($r['ok']) && array_key_exists('clauses', $in)) {
                        Standards::setLinks('doc', (int) $r['id'], (array) $in['clauses']);
                    }
                    break;
                case 'doc_publish':
                    $file = !empty($files['file']['tmp_name']) && $files['file']['error'] === UPLOAD_ERR_OK ? ['tmp' => $files['file']['tmp_name'], 'name' => $files['file']['name']] : null;
                    $r = Doc::publish($id, $in, $file);
                    break;
                case 'doc_status':
                    $r = Doc::setStatus($id, (string) ($in['status'] ?? ''));
                    break;
                case 'doc_purge':
                    $r = Doc::purge($id);
                    break;
                case 'doc_targets':
                    $rules = is_array($in['rules'] ?? null) ? $in['rules'] : (json_decode((string) ($in['rules'] ?? '[]'), true) ?: []);
                    $r = Doc::get($id) ? Ack::setTargets($id, $rules) : ['ok' => false, 'error' => 'Documento não encontrado.'];
                    break;
                case 'ack':
                    $r = self::visible($id) ? Ack::confirm($id, Access::me()) : ['ok' => false, 'error' => 'Documento não encontrado.'];
                    break;
                case 'ack_many':
                    $ids = is_array($in['ids'] ?? null) ? $in['ids'] : [];
                    $n = 0;
                    foreach ($ids as $one) {
                        if (self::visible((int) $one) && (Ack::confirm((int) $one, Access::me())['ok'] ?? false)) {
                            $n++;
                        }
                    }
                    $r = ['ok' => true, 'count' => $n];
                    break;
                case 'area_save':
                    $r = Catalog::saveArea($in, $id);
                    break;
                case 'area_delete':
                    $r = Catalog::deleteArea($id);
                    break;
                case 'process_save':
                    $r = Catalog::saveProcess($in, $id);
                    break;
                case 'process_delete':
                    $r = Catalog::deleteProcess($id);
                    break;
                case 'dist_save':
                    $r = Distribution::save($in, $id);
                    break;
                case 'dist_delete':
                    $r = Distribution::delete($id);
                    break;
                case 'dist_settings':
                    $days = max(1, min(365, (int) ($in['ack_days'] ?? 15)));
                    Settings::set(['ack_days' => (string) $days, 'notify_new' => !empty($in['notify_new']) ? '1' : '0', 'escalate' => !empty($in['escalate']) ? '1' : '0']);
                    $r = ['ok' => true];
                    break;
                case 'sgs_save':
                    $r = Sgs::save((string) ($in['entity'] ?? ''), $in, $id);
                    break;
                case 'sgs_delete':
                    $r = Sgs::delete((string) ($in['entity'] ?? ''), $id);
                    break;
                case 'ind_value':
                    $r = Sgs::addValue($id, (string) ($in['period'] ?? ''), $in['value'] ?? '', (string) ($in['note'] ?? ''));
                    break;
                case 'import':
                    $tmp = $files['file']['tmp_name'] ?? '';
                    if (!$tmp || !is_uploaded_file($tmp)) {
                        return [200, ['ok' => false, 'error' => 'Envie o arquivo CSV com a lista de documentos.']];
                    }
                    $rows = Import::parseCsv((string) file_get_contents($tmp));
                    if (!$rows) {
                        return [200, ['ok' => false, 'error' => 'O arquivo não tem linhas de dados.']];
                    }
                    $r = ['ok' => true] + Import::run($rows, !empty($in['apply']));
                    break;
                default:
                    $r = ['ok' => false, 'error' => 'Operação desconhecida.'];
            }
        } catch (\Throwable $e) {
            \Toolbox::logInFile('qualidade360', "Api::write $op: " . $e->getMessage() . "\n");
            return [500, ['ok' => false, 'error' => 'Erro ao gravar. Veja o log qualidade360 do GLPI.']];
        }
        return [200, $r];
    }

    /** O documento existe e o usuário o enxerga. */
    private static function visible(int $id): bool
    {
        return isset(Doc::all()[$id]);
    }

    private static function searchUsers(string $q): array
    {
        global $DB;
        $q = trim($q);
        if (mb_strlen($q) < 2) {
            return [];
        }
        $like = '%' . $q . '%';
        $out = [];
        foreach ($DB->request(['SELECT' => ['id', 'name', 'realname', 'firstname'], 'FROM' => 'glpi_users', 'WHERE' => ['is_active' => 1, 'is_deleted' => 0,
            'OR' => [['name' => ['LIKE', $like]], ['realname' => ['LIKE', $like]], ['firstname' => ['LIKE', $like]]]], 'ORDER' => 'realname', 'LIMIT' => 30]) as $u) {
            $out[] = ['value' => (string) $u['id'], 'label' => trim($u['firstname'] . ' ' . $u['realname']) ?: $u['name']];
        }
        return $out;
    }

    private static function targetOptions(string $kind): array
    {
        global $DB;
        $map = ['profile' => ['glpi_profiles', 'name', "interface = 'central'"], 'group' => ['glpi_groups', 'completename', ''], 'title' => ['glpi_usertitles', 'name', ''], 'entity' => ['glpi_entities', 'completename', ''], 'area' => ['glpi_plugin_qualidade360_areas', 'name', 'is_active = 1']];
        if (!isset($map[$kind])) {
            return [];
        }
        [$table, $col, $where] = $map[$kind];
        $out = [];
        foreach ($DB->request(['SELECT' => ['id', $col . ' AS label'], 'FROM' => $table, 'WHERE' => $where ? [new \Glpi\DBAL\QueryExpression($where)] : [], 'ORDER' => $col]) as $r) {
            $out[] = ['value' => (string) $r['id'], 'label' => (string) $r['label']];
        }
        return $out;
    }
}
