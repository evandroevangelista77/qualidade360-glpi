<?php

namespace GlpiPlugin\Qualidade360;

/**
 * Entrega 2: auditorias internas, não conformidades, ações corretivas/preventivas (CAPA), riscos e indicadores do SGS.
 * Um núcleo só, dirigido por definições (ENTITIES): cada uma diz tabela, campos, situações e o que a tela mostra.
 */
class Sgs
{
    public const PREFIX = 'glpi_plugin_qualidade360_';

    /** Situações: chave => [rótulo, cor]. */
    private const ST_AUDIT = ['planejada' => ['Planejada', '#1c7ed6'], 'em_andamento' => ['Em andamento', '#f08c00'], 'concluida' => ['Concluída', '#2f9e44'], 'cancelada' => ['Cancelada', '#868e96']];
    private const ST_NC = ['aberta' => ['Aberta', '#e03131'], 'analise' => ['Em análise', '#f08c00'], 'acao' => ['Em ação', '#1c7ed6'], 'verificacao' => ['Verificação de eficácia', '#7048e8'], 'fechada' => ['Fechada', '#2f9e44']];
    private const ST_CAPA = ['aberta' => ['Aberta', '#f08c00'], 'concluida' => ['Concluída', '#2f9e44'], 'cancelada' => ['Cancelada', '#868e96']];
    private const ST_RISK = ['identificado' => ['Identificado', '#e03131'], 'em_tratamento' => ['Em tratamento', '#f08c00'], 'mitigado' => ['Mitigado', '#2f9e44'], 'aceito' => ['Aceito', '#868e96']];
    public const LEVELS = ['baixo' => ['Baixo', '#2f9e44'], 'medio' => ['Médio', '#f08c00'], 'alto' => ['Alto', '#e8590c'], 'critico' => ['Crítico', '#c92a2a']];

    public const ENTITIES = ['audit', 'nc', 'capa', 'risk', 'indicator'];

    /** Definição de cada entidade (campos na ordem do formulário). */
    public static function def(string $e): ?array
    {
        $sel = fn (array $m) => array_map(fn ($k, $v) => ['value' => $k, 'label' => $v[0]], array_keys($m), array_values($m));
        $simple = fn (array $m) => array_map(fn ($k, $v) => ['value' => $k, 'label' => $v], array_keys($m), array_values($m));
        $defs = [
            'audit' => ['table' => 'audits', 'label' => 'Auditoria interna', 'plural' => 'Auditorias internas', 'prefix' => 'AUD', 'title' => 'title', 'status' => self::ST_AUDIT, 'due' => 'planned_date',
                'page' => 'auditorias', 'fields' => [
                    ['title', 'Título', 'text', 'all', true], ['areas_id', 'Área auditada', 'area'], ['processes_id', 'Processo auditado', 'process'], ['users_id_owner', 'Auditor líder', 'user'],
                    ['planned_date', 'Data prevista', 'date'], ['done_date', 'Data realizada', 'date'], ['status', 'Situação', 'select', null, true, $sel(self::ST_AUDIT)],
                    ['scope', 'Escopo e critérios', 'textarea', 'all'], ['summary', 'Resultado / conclusão', 'textarea', 'all']]],
            'nc' => ['table' => 'ncs', 'label' => 'Não conformidade', 'plural' => 'Não conformidades', 'prefix' => 'NC', 'title' => 'title', 'status' => self::ST_NC, 'due' => 'due_date',
                'page' => 'naoconformidades', 'fields' => [
                    ['title', 'Título', 'text', 'all', true],
                    ['origin', 'Origem', 'select', null, true, $simple(['auditoria' => 'Auditoria interna', 'cliente' => 'Reclamação de cliente', 'processo' => 'Processo', 'risco' => 'Risco', 'indicador' => 'Indicador', 'outro' => 'Outra'])],
                    ['audits_id', 'Auditoria de origem', 'audit'],
                    ['severity', 'Gravidade', 'select', null, true, $simple(['maior' => 'Maior', 'menor' => 'Menor', 'observacao' => 'Observação'])],
                    ['areas_id', 'Área', 'area'], ['processes_id', 'Processo', 'process'], ['users_id_owner', 'Responsável', 'user'], ['due_date', 'Prazo para tratar', 'date'],
                    ['status', 'Situação', 'select', null, true, $sel(self::ST_NC)],
                    ['description', 'Descrição do fato', 'textarea', 'all'], ['root_cause', 'Causa raiz', 'textarea', 'all'], ['effectiveness', 'Verificação de eficácia', 'textarea', 'all']]],
            'capa' => ['table' => 'capas', 'label' => 'Ação CAPA', 'plural' => 'Ações (CAPA)', 'prefix' => 'CAPA', 'title' => 'description', 'status' => self::ST_CAPA, 'due' => 'due_date',
                'page' => 'naoconformidades', 'fields' => [
                    ['ncs_id', 'Não conformidade', 'nc', null, true],
                    ['kind', 'Tipo', 'select', null, true, $simple(['contencao' => 'Contenção', 'corretiva' => 'Corretiva', 'preventiva' => 'Preventiva'])],
                    ['users_id_owner', 'Responsável', 'user'], ['due_date', 'Prazo', 'date'], ['done_date', 'Concluída em', 'date'], ['status', 'Situação', 'select', null, true, $sel(self::ST_CAPA)],
                    ['description', 'O que será feito', 'textarea', 'all', true]]],
            'risk' => ['table' => 'risks', 'label' => 'Risco', 'plural' => 'Riscos', 'prefix' => 'RSK', 'title' => 'title', 'status' => self::ST_RISK, 'due' => 'next_review',
                'page' => 'riscos', 'fields' => [
                    ['title', 'Título', 'text', 'all', true],
                    ['category', 'Categoria', 'select', null, true, $simple(['seguranca_informacao' => 'Segurança da informação', 'operacional' => 'Operacional', 'conformidade' => 'Conformidade', 'continuidade' => 'Continuidade', 'fornecedor' => 'Fornecedor', 'outro' => 'Outro'])],
                    ['areas_id', 'Área', 'area'], ['processes_id', 'Processo', 'process'], ['users_id_owner', 'Dono do risco', 'user'],
                    ['probability', 'Probabilidade (1 a 5)', 'rating', null, true], ['impact', 'Impacto (1 a 5)', 'rating', null, true],
                    ['treatment', 'Tratamento', 'select', null, true, $simple(['mitigar' => 'Mitigar', 'aceitar' => 'Aceitar', 'transferir' => 'Transferir', 'evitar' => 'Evitar'])],
                    ['status', 'Situação', 'select', null, true, $sel(self::ST_RISK)], ['next_review', 'Próxima análise', 'date'],
                    ['description', 'Descrição e causas', 'textarea', 'all'], ['plan', 'Plano de tratamento e controles', 'textarea', 'all']]],
            'indicator' => ['table' => 'indicators', 'label' => 'Indicador', 'plural' => 'Indicadores do SGS', 'prefix' => 'IND', 'title' => 'name', 'status' => [], 'due' => '',
                'page' => 'indicadores', 'fields' => [
                    ['name', 'Nome do indicador', 'text', 'all', true], ['unit', 'Unidade (%, dias, un.)', 'text'],
                    ['target', 'Meta', 'decimal', null, true], ['direction', 'Melhor quando', 'select', null, true, $simple(['maior' => 'Maior que a meta', 'menor' => 'Menor que a meta'])],
                    ['frequency', 'Frequência', 'select', null, true, $simple(['mensal' => 'Mensal', 'trimestral' => 'Trimestral', 'anual' => 'Anual'])],
                    ['areas_id', 'Área', 'area'], ['processes_id', 'Processo', 'process'], ['users_id_owner', 'Responsável', 'user'], ['description', 'Como é calculado', 'textarea', 'all']]],
        ];
        return $defs[$e] ?? null;
    }

    public static function today(): string
    {
        return date('Y-m-d');
    }

    /** Linhas cruas da tabela, por id. */
    public static function all(string $e): array
    {
        global $DB;
        $d = self::def($e);
        $out = [];
        foreach ($DB->request(['FROM' => self::PREFIX . $d['table'], 'ORDER' => 'id DESC']) as $r) {
            $out[(int) $r['id']] = $r;
        }
        return $out;
    }

    public static function get(string $e, int $id): ?array
    {
        return self::all($e)[$id] ?? null;
    }

    public static function risk(int $p, int $i): array
    {
        $score = max(1, min(5, $p)) * max(1, min(5, $i));
        $level = $score >= 15 ? 'critico' : ($score >= 10 ? 'alto' : ($score >= 5 ? 'medio' : 'baixo'));
        return [$score, $level];
    }

    public static function overdue(string $e, array $r): bool
    {
        $d = self::def($e);
        $due = $d['due'] ? ($r[$d['due']] ?? null) : null;
        if (!$due || $due >= self::today()) {
            return false;
        }
        return match ($e) {
            'audit' => in_array($r['status'], ['planejada', 'em_andamento'], true),
            'nc' => $r['status'] !== 'fechada',
            'capa' => $r['status'] === 'aberta',
            'risk' => in_array($r['status'], ['identificado', 'em_tratamento'], true),
            default => false,
        };
    }

    private static function nextCode(string $e): string
    {
        global $DB;
        $d = self::def($e);
        $n = (int) countElementsInTable(self::PREFIX . $d['table']);
        do {
            $n++;
            $code = $d['prefix'] . '-' . date('Y') . '-' . str_pad((string) $n, 3, '0', STR_PAD_LEFT);
        } while (countElementsInTable(self::PREFIX . $d['table'], ['code' => $code]));
        return $code;
    }

    /** Valida, grava e regista na trilha. @return array{ok:bool,id?:int,error?:string} */
    public static function save(string $e, array $in, int $id = 0): array
    {
        global $DB;
        $d = self::def($e);
        if (!$d) {
            return ['ok' => false, 'error' => 'Tipo de registro desconhecido.'];
        }
        $old = $id ? self::get($e, $id) : null;
        if ($id && !$old) {
            return ['ok' => false, 'error' => 'Registro não encontrado.'];
        }
        $row = [];
        foreach ($d['fields'] as $f) {
            [$key, $label, $type] = $f;
            $required = !empty($f[4]);
            $has = array_key_exists($key, $in);
            if (!$has && $old) {
                continue; // edição parcial: o que não veio não muda
            }
            $v = $has ? $in[$key] : '';
            switch ($type) {
                case 'text':
                case 'textarea':
                    $v = trim((string) $v);
                    break;
                case 'date':
                    $v = trim((string) $v);
                    $v = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
                    break;
                case 'decimal':
                    $v = is_numeric(str_replace(',', '.', (string) $v)) ? (float) str_replace(',', '.', (string) $v) : null;
                    break;
                case 'rating':
                    $v = (int) $v;
                    if ($v < 1 || $v > 5) {
                        return ['ok' => false, 'error' => "$label: informe um valor de 1 a 5."];
                    }
                    break;
                case 'select':
                    $valid = array_column($f[5], 'value');
                    $v = (string) $v === '' ? ($valid[0] ?? '') : (string) $v;
                    if (!in_array($v, $valid, true)) {
                        return ['ok' => false, 'error' => "$label: valor inválido."];
                    }
                    break;
                default: // user, area, process, audit, nc
                    $v = (int) $v;
            }
            if ($required && ($v === '' || $v === null || $v === 0)) {
                return ['ok' => false, 'error' => "Preencha: $label."];
            }
            $row[$key] = $v;
        }
        $merged = $row + ($old ?? []);
        // regras por entidade
        if ($e === 'nc' && ($merged['status'] ?? '') === 'fechada') {
            if ($id && countElementsInTable(self::PREFIX . 'capas', ['ncs_id' => $id, 'status' => 'aberta'])) {
                return ['ok' => false, 'error' => 'Esta não conformidade ainda tem ações abertas. Conclua ou cancele as ações antes de fechar.'];
            }
            if (trim((string) ($merged['effectiveness'] ?? '')) === '') {
                return ['ok' => false, 'error' => 'Para fechar, registre a verificação de eficácia.'];
            }
            $row['closed_date'] = $old['closed_date'] ?? self::today();
            $row['closed_date'] = $row['closed_date'] ?: self::today();
        } elseif ($e === 'nc') {
            $row['closed_date'] = null;
        }
        if ($e === 'audit' && ($merged['status'] ?? '') === 'concluida' && empty($merged['done_date'])) {
            $row['done_date'] = self::today();
        }
        if ($e === 'capa') {
            if (!self::get('nc', (int) ($merged['ncs_id'] ?? 0))) {
                return ['ok' => false, 'error' => 'Escolha a não conformidade da ação.'];
            }
            if (($merged['status'] ?? '') === 'concluida' && empty($merged['done_date'])) {
                $row['done_date'] = self::today();
            }
        }
        if ($e === 'risk') {
            [$score, $level] = self::risk((int) $merged['probability'], (int) $merged['impact']);
            $row['score'] = $score;
            $row['level'] = $level;
        }
        $row['date_mod'] = date('Y-m-d H:i:s');
        $table = self::PREFIX . $d['table'];
        if ($id) {
            $DB->update($table, $row, ['id' => $id]);
        } else {
            $row += ['code' => self::nextCode($e), 'entities_id' => (int) ($_SESSION['glpiactive_entity'] ?? 0), 'is_demo' => (int) ($in['is_demo'] ?? 0), 'date_creation' => date('Y-m-d H:i:s')];
            $DB->insert($table, $row);
            $id = (int) $DB->insertId();
            if ($e === 'nc') {
                AreaFlag::snapshot($id); // primeiro sinal: quem da área já tinha lido os documentos
            }
        }
        if (array_key_exists('clauses', $in) && in_array($e, ['nc', 'audit', 'risk'], true)) {
            Standards::setLinks($e === 'nc' ? 'nc' : $e, $id, (array) $in['clauses']);
        }
        $saved = self::get($e, $id);
        Log::add(0, $e . '_save', ($saved['code'] ?? '') . ' · ' . $d['label']);
        self::afterChange($e, $id);
        return ['ok' => true, 'id' => $id, 'code' => $saved['code'] ?? ''];
    }

    public static function delete(string $e, int $id): array
    {
        global $DB;
        $d = self::def($e);
        $r = $d ? self::get($e, $id) : null;
        if (!$r) {
            return ['ok' => false, 'error' => 'Registro não encontrado.'];
        }
        if ($e === 'nc' && countElementsInTable(self::PREFIX . 'capas', ['ncs_id' => $id])) {
            return ['ok' => false, 'error' => 'Exclua antes as ações desta não conformidade.'];
        }
        if ($e === 'audit' && countElementsInTable(self::PREFIX . 'ncs', ['audits_id' => $id])) {
            return ['ok' => false, 'error' => 'Há não conformidades ligadas a esta auditoria. Exclua ou desligue-as antes.'];
        }
        if ($e === 'indicator') {
            $DB->delete(self::PREFIX . 'indicator_values', ['indicators_id' => $id]);
        }
        $DB->delete(self::PREFIX . $d['table'], ['id' => $id]);
        Standards::purgeLinks($e, $id);
        if ($e === 'nc') {
            $DB->delete(AreaFlag::TABLE, ['ncs_id' => $id]);
        }
        Log::add(0, $e . '_delete', $r['code'] . ' · ' . $d['label']);
        self::afterChange($e, $id, true);
        return ['ok' => true];
    }

    /** Lança uma medição (período AAAA-MM; a mesma competência é substituída). */
    public static function addValue(int $indId, string $period, $value, string $note = ''): array
    {
        global $DB;
        if (!self::get('indicator', $indId)) {
            return ['ok' => false, 'error' => 'Indicador não encontrado.'];
        }
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            return ['ok' => false, 'error' => 'Informe o período no formato AAAA-MM.'];
        }
        $value = str_replace(',', '.', (string) $value);
        if (!is_numeric($value)) {
            return ['ok' => false, 'error' => 'Informe o valor medido.'];
        }
        $t = self::PREFIX . 'indicator_values';
        $DB->delete($t, ['indicators_id' => $indId, 'period' => $period]);
        $DB->insert($t, ['indicators_id' => $indId, 'period' => $period, 'value' => (float) $value, 'note' => $note, 'users_id' => Access::me(), 'date_creation' => date('Y-m-d H:i:s')]);
        Log::add(0, 'indicator_value', (self::get('indicator', $indId)['code'] ?? '') . " · $period = $value");
        self::afterChange('indicator', $indId);
        return ['ok' => true];
    }

    /** Medições do indicador (mais recente primeiro). */
    public static function values(int $indId, int $limit = 12): array
    {
        global $DB;
        return iterator_to_array($DB->request(['FROM' => self::PREFIX . 'indicator_values', 'WHERE' => ['indicators_id' => $indId], 'ORDER' => 'period DESC', 'LIMIT' => $limit]), false);
    }

    /** Situação do indicador pela última medição: ok | fora | sem. */
    public static function indicatorState(array $ind, ?array $last): string
    {
        if (!$last || $ind['target'] === null) {
            return 'sem';
        }
        $ok = $ind['direction'] === 'menor' ? (float) $last['value'] <= (float) $ind['target'] : (float) $last['value'] >= (float) $ind['target'];
        return $ok ? 'ok' : 'fora';
    }

    private static function afterChange(string $e, int $id, bool $gone = false): void
    {
        Escalate::syncSgs($e, $id, $gone);
        if ($e === 'capa' && !$gone) {
            $c = self::get('capa', $id);
            $c && Escalate::syncSgs('nc', (int) $c['ncs_id']);
        }
    }

    public static function syncAll(): int
    {
        $n = 0;
        foreach (self::ENTITIES as $e) {
            foreach (array_keys(self::all($e)) as $id) {
                Escalate::syncSgs($e, (int) $id);
                $n++;
            }
        }
        return $n;
    }
}
