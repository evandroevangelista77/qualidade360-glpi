<?php

namespace GlpiPlugin\Qualidade360;

use GlpiPlugin\Escalations\Api as EscApi;

/**
 * Distribuição de documentos novos. O administrador define, por área, tipo de documento e entidade, QUEM deve ler (usuário, grupo, perfil, cargo,
 * entidade ou os membros da área). Ao publicar um documento (ou nova revisão), as regras que combinam viram os obrigados do documento e a área
 * é avisada pelo Escalations (aviso em pop-up); depois o Escalations acompanha a ciência pendente até o prazo, e a leitura da área é medida
 * pelo registro de ciência (tela Distribuição e sinalizador por área).
 */
class Distribution
{
    public const TABLE = 'glpi_plugin_qualidade360_dist_rules';

    public static function all(): array
    {
        global $DB;
        $out = [];
        foreach ($DB->request(['FROM' => self::TABLE, 'ORDER' => ['is_active DESC', 'name']]) as $r) {
            $out[(int) $r['id']] = $r;
        }
        return $out;
    }

    public static function save(array $in, int $id = 0): array
    {
        global $DB;
        $kind = (string) ($in['kind'] ?? '');
        $ref = (int) ($in['ref_id'] ?? 0);
        if (!isset(Ack::KINDS[$kind]) || $kind === 'all' || !$ref) {
            return ['ok' => false, 'error' => 'Escolha quem deve ler (usuário, grupo, perfil, cargo, entidade ou área).'];
        }
        $type = (string) ($in['doc_type'] ?? '');
        $row = ['name' => trim((string) ($in['name'] ?? '')) ?: 'Regra de distribuição', 'areas_id' => (int) ($in['areas_id'] ?? 0), 'doc_type' => isset(Doc::TYPES[$type]) ? $type : '',
            'entities_id' => isset($in['entities_id']) && $in['entities_id'] !== '' ? (int) $in['entities_id'] : -1, 'kind' => $kind, 'ref_id' => $ref,
            'is_active' => array_key_exists('is_active', $in) ? (int) !empty($in['is_active']) : 1, 'date_mod' => date('Y-m-d H:i:s')];
        if ($id) {
            $DB->update(self::TABLE, $row, ['id' => $id]);
        } else {
            $DB->insert(self::TABLE, $row + ['date_creation' => date('Y-m-d H:i:s')]);
            $id = (int) $DB->insertId();
        }
        return ['ok' => true, 'id' => $id];
    }

    public static function delete(int $id): array
    {
        global $DB;
        $DB->delete(self::TABLE, ['id' => $id]);
        return ['ok' => true];
    }

    /** Regras ativas que combinam com o documento. */
    public static function matching(array $d): array
    {
        return array_values(array_filter(self::all(), fn ($r) => (int) $r['is_active'] === 1
            && ((int) $r['areas_id'] === 0 || (int) $r['areas_id'] === (int) $d['areas_id'])
            && ($r['doc_type'] === '' || $r['doc_type'] === $d['doc_type'])
            && ((int) $r['entities_id'] < 0 || (int) $r['entities_id'] === (int) $d['entities_id'])));
    }

    /** Documento publicado: aplica as regras (obrigados) e avisa quem deve ler. @return int pessoas avisadas */
    public static function apply(int $docId): int
    {
        $d = Doc::get($docId);
        if (!$d || $d['status'] !== 'vigente' || !$d['requires_ack']) {
            return 0;
        }
        $rules = self::matching($d);
        if ($rules) {
            Ack::addTargets($docId, array_map(fn ($r) => ['kind' => $r['kind'], 'ref_id' => (int) $r['ref_id']], $rules));
        }
        return self::notify($d);
    }

    /** Aviso em pop-up (Escalations) para quem deve ler e ainda não leu a revisão vigente. */
    public static function notify(array $d): int
    {
        if (Settings::get('notify_new') !== '1' || !Escalate::on()) {
            return 0;
        }
        try {
            $s = Ack::stats([(int) $d['id'] => Doc::get((int) $d['id'])])[(int) $d['id']];
            if (!$s['pending']) {
                return 0;
            }
            $due = date('d/m/Y', strtotime(($d['effective_date'] ?: date('Y-m-d')) . ' +' . max(1, Settings::int('ack_days')) . ' days'));
            return (int) EscApi::notify(['plugin' => 'qualidade360', 'type' => 'documento_novo', 'key' => $d['id'] . '-' . $d['revisions_id'], 'users' => $s['pending'],
                'title' => 'Novo documento: ' . $d['code'] . ' · ' . $d['title'] . ' (' . $d['revision_label'] . ')',
                'summary' => 'Leia e dê ciência até ' . $due . '. Sua área é medida pela leitura.', 'url' => '/plugins/qualidade360/front/documento.php?id=' . $d['id'], 'tone' => 'info', 'label' => 'Documento novo']);
        } catch (\Throwable $e) {
            \Toolbox::logInFile('qualidade360', 'Distribution::notify: ' . $e->getMessage() . "\n");
            return 0;
        }
    }
}
