<?php

namespace GlpiPlugin\Qualidade360\Dto;

use GlpiPlugin\Qualidade360\Ack;
use GlpiPlugin\Qualidade360\Catalog;
use GlpiPlugin\Qualidade360\Distribution;
use GlpiPlugin\Qualidade360\Doc;
use GlpiPlugin\Qualidade360\Escalate;
use GlpiPlugin\Qualidade360\Settings;

/** Tela Distribuição: regras (quem lê o documento novo), prazo, aviso e a leitura dos documentos recentes por área. */
class DistribuicaoDto
{
    public static function build(): array
    {
        global $DB;
        $areas = Catalog::areas();
        $entities = [];
        foreach ($DB->request(['SELECT' => ['id', 'completename'], 'FROM' => 'glpi_entities', 'ORDER' => 'completename']) as $e) {
            $entities[(int) $e['id']] = $e['completename'];
        }
        $rules = [];
        foreach (Distribution::all() as $r) {
            $rules[] = ['id' => (int) $r['id'], 'name' => $r['name'], 'areaId' => (int) $r['areas_id'], 'area' => $r['areas_id'] ? ($areas[(int) $r['areas_id']]['name'] ?? '#' . $r['areas_id']) : 'Qualquer área',
                'docType' => $r['doc_type'], 'type' => $r['doc_type'] ? (Doc::TYPES[$r['doc_type']][0] ?? $r['doc_type']) : 'Qualquer tipo',
                'entityId' => (int) $r['entities_id'], 'entity' => (int) $r['entities_id'] >= 0 ? ($entities[(int) $r['entities_id']] ?? '#' . $r['entities_id']) : 'Qualquer entidade',
                'kind' => $r['kind'], 'refId' => (int) $r['ref_id'], 'audience' => Ack::targetLabel(['kind' => $r['kind'], 'ref_id' => $r['ref_id']]), 'active' => (bool) $r['is_active'],
                'people' => count(Ack::usersOf($r['kind'], (int) $r['ref_id']))];
        }
        // documentos publicados nos últimos 60 dias e a leitura de cada um
        $since = date('Y-m-d', strtotime('-60 days'));
        $docs = array_filter(Doc::all(), fn ($d) => $d['status'] === 'vigente' && $d['requires_ack'] && ($d['effective_date'] ?? '') >= $since);
        $stats = Ack::stats($docs);
        $recent = [];
        foreach ($docs as $id => $d) {
            $s = $stats[$id];
            $recent[] = ['id' => $id, 'code' => $d['code'], 'title' => $d['title'], 'revision' => $d['revision_label'], 'area' => $areas[(int) $d['areas_id']]['name'] ?? 'Sem área', 'effective' => $d['effective_date'],
                'obligated' => $s['obligated'], 'read' => $s['read'], 'pending' => count($s['pending']), 'pct' => Ack::pct($s), 'rules' => $s['rules']];
        }
        usort($recent, fn ($a, $b) => strcmp((string) $b['effective'], (string) $a['effective']));
        return ['version' => Parts::VERSION, 'rules' => $rules, 'recent' => $recent,
            'settings' => ['ackDays' => Settings::int('ack_days'), 'notifyNew' => Settings::get('notify_new') === '1', 'escalate' => Settings::get('escalate') === '1', 'escalationsActive' => Escalate::on() || (class_exists(\GlpiPlugin\Escalations\Api::class) && \GlpiPlugin\Escalations\Api::available())],
            'options' => ['areas' => Parts::named($areas), 'types' => Parts::options(Doc::TYPES), 'entities' => array_map(fn ($id, $n) => ['value' => (string) $id, 'label' => $n], array_keys($entities), array_values($entities)),
                'kinds' => array_values(array_filter(Parts::options(Ack::KINDS), fn ($k) => $k['value'] !== 'all'))]];
    }
}
