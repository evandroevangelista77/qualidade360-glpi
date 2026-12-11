<?php

namespace GlpiPlugin\Qualidade360\Dto;

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Ack;
use GlpiPlugin\Qualidade360\Catalog;
use GlpiPlugin\Qualidade360\Content;
use GlpiPlugin\Qualidade360\Doc;
use GlpiPlugin\Qualidade360\Standards;
use GlpiPlugin\Qualidade360\Environment;
use GlpiPlugin\Qualidade360\Log;
use GlpiPlugin\Qualidade360\Settings;
use GlpiPlugin\Qualidade360\Ui;

/** Ficha do documento: dados, revisões, obrigados, quem leu (para quem vê tudo) e histórico. */
class DocumentoDto
{
    public static function build(int $id): ?array
    {
        global $DB;
        $docs = Doc::all();
        $d = $docs[$id] ?? null;
        if (!$d) {
            return null;
        }
        $areas = Catalog::areas();
        $procs = Catalog::processes();
        $stats = Ack::stats([$id => $d]);
        $s = $stats[$id];
        $me = Access::me();
        $row = Parts::doc($d, $s, $areas, $procs, $me);
        $readByRev = [];
        foreach ($DB->request(['SELECT' => ['revisions_id', 'COUNT' => '* AS n'], 'FROM' => Ack::TABLE, 'WHERE' => ['documents_id' => $id], 'GROUPBY' => 'revisions_id']) as $r) {
            $readByRev[(int) $r['revisions_id']] = (int) $r['n'];
        }
        $revisions = array_map(fn ($r) => ['id' => (int) $r['id'], 'label' => $r['label'], 'effective' => $r['effective_date'], 'summary' => $r['summary'],
            'file' => $r['file_path'] !== '', 'fileName' => $r['file_name'], 'status' => $r['status'], 'by' => Ui::userName((int) $r['users_id']),
            'when' => $r['date_creation'], 'reads' => $readByRev[(int) $r['id']] ?? 0], Doc::revisions($id));
        $targets = array_map(fn ($t) => ['kind' => $t['kind'], 'refId' => (int) $t['ref_id'], 'label' => Ack::targetLabel($t)], Ack::targets([$id])[$id] ?? []);
        $mine = $DB->request(['FROM' => Ack::TABLE, 'WHERE' => ['revisions_id' => (int) $d['revisions_id'], 'users_id' => $me]])->current();
        $people = [];
        if (Access::canAll()) {
            $reads = Ack::reads([$id => $d])[$id] ?? [];
            foreach ($s['ids'] as $uid) {
                $r = $reads[$uid] ?? null;
                $r = $r && (int) $r['revisions_id'] === (int) $d['revisions_id'] ? $r : null;
                $people[] = ['id' => $uid, 'name' => Ui::userName($uid), 'status' => $r ? 'lido' : 'pendente', 'readAt' => $r['read_at'] ?? null, 'ip' => $r['ip'] ?? '', 'method' => $r['method'] ?? ''];
            }
            foreach ($reads as $uid => $r) {
                if ((int) $r['revisions_id'] === (int) $d['revisions_id'] && !in_array($uid, $s['ids'], true)) {
                    $people[] = ['id' => $uid, 'name' => Ui::userName($uid), 'status' => 'extra', 'readAt' => $r['read_at'], 'ip' => $r['ip'], 'method' => $r['method']];
                }
            }
            usort($people, fn ($a, $b) => [$a['status'] === 'lido', $a['name']] <=> [$b['status'] === 'lido', $b['name']]);
        }
        $users = [];
        foreach (Environment::withRight(READ) as $uid) {
            $users[] = ['value' => (string) $uid, 'label' => Ui::userName($uid)];
        }
        usort($users, fn ($a, $b) => strcmp($a['label'], $b['label']));
        return [
            'version' => Parts::VERSION,
            'doc' => $row + ['notes' => $d['notes'], 'reviewMonths' => (int) $d['review_months'], 'sourceRef' => $d['source_ref'], 'code' => $d['code'], 'ownerId' => (int) $d['users_id_owner'],
                'approverId' => (int) $d['users_id_approver'], 'revisionId' => (int) $d['revisions_id'], 'hasFile' => $revisions && $revisions[0]['file'], 'clauses' => array_map('strval', Standards::linksOf('doc', [$id])[$id] ?? [])],
            'content' => self::content($d),
            'revisions' => $revisions, 'targets' => $targets, 'people' => $people,
            'me' => ['pending' => $row['mePending'], 'doneAt' => $mine['read_at'] ?? null, 'ip' => $mine['ip'] ?? ''],
            'history' => Access::canEdit() || Access::canAll() ? Log::of($id, 60) : [],
            'canEdit' => Access::canEdit(), 'canPublish' => Access::canPublish(), 'canAll' => Access::canAll(), 'canConfig' => Access::canConfig(), 'canDelete' => Access::canDelete(),
            'options' => ['types' => Parts::options(Doc::TYPES), 'areas' => Parts::named($areas), 'processes' => Parts::named($procs), 'users' => $users,
                'kinds' => Parts::options(Ack::KINDS), 'ackDays' => Settings::int('ack_days'), 'clauses' => Standards::options()],
        ];
    }

    /** Texto da revisão vigente, para a aba Conteúdo. */
    private static function content(array $d): array
    {
        $c = (int) $d['revisions_id'] ? Content::of((int) $d['revisions_id']) : null;
        return ['revision' => $d['revision_label'], 'status' => $c['status'] ?? 'sem_arquivo', 'chars' => $c['chars'] ?? 0, 'text' => $c['text'] ?? ''];
    }

    /** Opções do formulário de documento novo. */
    public static function blank(): array
    {
        $users = [];
        foreach (Environment::withRight(READ) as $uid) {
            $users[] = ['value' => (string) $uid, 'label' => Ui::userName($uid)];
        }
        usort($users, fn ($a, $b) => strcmp($a['label'], $b['label']));
        return ['version' => Parts::VERSION, 'doc' => null, 'canEdit' => Access::canEdit(),
            'options' => ['types' => Parts::options(Doc::TYPES), 'areas' => Parts::named(Catalog::areas(true)), 'processes' => Parts::named(Catalog::processes(true)), 'users' => $users,
                'kinds' => Parts::options(Ack::KINDS), 'ackDays' => Settings::int('ack_days'), 'clauses' => Standards::options()], 'defaults' => ['reviewMonths' => Settings::int('review_months'), 'ownerId' => Access::me()]];
    }
}
