<?php

namespace GlpiPlugin\Qualidade360;

/**
 * Normas como base do sistema de gestão. O catálogo traz a estrutura de cláusulas da ISO/IEC 20000-1:2018 (gestão de serviços), organizada no ciclo PDCA,
 * só com número e título resumido em palavras próprias (o texto da norma é licenciado: o administrador confere e ajusta com a cópia da empresa).
 * Documentos, não conformidades, auditorias e riscos se ligam às cláusulas que atendem ou que foram descumpridas; a tela Normas mostra a cobertura.
 */
class Standards
{
    public const STANDARDS = 'glpi_plugin_qualidade360_standards';
    public const CLAUSES = 'glpi_plugin_qualidade360_clauses';
    public const LINKS = 'glpi_plugin_qualidade360_clause_links';
    public const KINDS = ['doc' => 'Documento', 'nc' => 'Não conformidade', 'audit' => 'Auditoria', 'risk' => 'Risco'];
    public const PHASES = ['planejar' => ['Planejar (cláusulas 4 a 7)', '#1c7ed6'], 'fazer' => ['Fazer (cláusula 8)', '#2f9e44'], 'verificar' => ['Verificar (cláusula 9)', '#f08c00'], 'agir' => ['Agir (cláusula 10)', '#7048e8']];

    /** código => título resumido (ISO/IEC 20000-1:2018) */
    private const ISO20000 = [
        '4.1' => 'Contexto da organização', '4.2' => 'Partes interessadas e suas necessidades', '4.3' => 'Escopo do sistema de gestão de serviços', '4.4' => 'Sistema de gestão de serviços',
        '5.1' => 'Liderança e comprometimento', '5.2' => 'Política de gestão de serviços', '5.3' => 'Papéis, responsabilidades e autoridades',
        '6.1' => 'Riscos e oportunidades', '6.2' => 'Objetivos de serviço e planejamento para alcançá-los', '6.3' => 'Planejamento do sistema de gestão de serviços',
        '7.1' => 'Recursos', '7.2' => 'Competência', '7.3' => 'Conscientização', '7.4' => 'Comunicação', '7.5' => 'Informação documentada (criar, atualizar e controlar)', '7.6' => 'Conhecimento',
        '8.1' => 'Planejamento e controle operacional', '8.2' => 'Portfólio de serviços (catálogo, ativos e configuração)', '8.3' => 'Relacionamento e acordo (negócio, níveis de serviço, fornecedores)',
        '8.4' => 'Oferta e demanda (orçamento, demanda, capacidade)', '8.5' => 'Projeto, construção e transição de serviços (mudança e liberação)',
        '8.6' => 'Resolução e atendimento (incidentes, requisições e problemas)', '8.7' => 'Garantia do serviço (disponibilidade, continuidade e segurança da informação)',
        '9.1' => 'Monitoramento, medição, análise e avaliação', '9.2' => 'Auditoria interna', '9.3' => 'Análise crítica pela direção', '9.4' => 'Relato de serviço',
        '10.1' => 'Não conformidade e ação corretiva', '10.2' => 'Melhoria contínua',
    ];

    public static function phaseOf(string $code): string
    {
        $n = (int) $code;
        return $n >= 10 ? 'agir' : ($n === 9 ? 'verificar' : ($n === 8 ? 'fazer' : 'planejar'));
    }

    /** Cria a norma ISO 20000-1 e suas cláusulas se ainda não existirem (não mexe no que o administrador editou). */
    public static function seed(): void
    {
        global $DB;
        $std = $DB->request(['FROM' => self::STANDARDS, 'WHERE' => ['code' => 'iso20000-1']])->current();
        if (!$std) {
            $DB->insert(self::STANDARDS, ['code' => 'iso20000-1', 'name' => 'ISO/IEC 20000-1:2018 · Gestão de serviços', 'is_active' => 1, 'date_creation' => date('Y-m-d H:i:s')]);
            $sid = (int) $DB->insertId();
        } else {
            $sid = (int) $std['id'];
        }
        $have = array_column(iterator_to_array($DB->request(['SELECT' => ['code'], 'FROM' => self::CLAUSES, 'WHERE' => ['standards_id' => $sid]]), false), 'code');
        $i = 0;
        foreach (self::ISO20000 as $code => $title) {
            $i++;
            if (!in_array($code, $have, true)) {
                $DB->insert(self::CLAUSES, ['standards_id' => $sid, 'code' => $code, 'title' => $title, 'phase' => self::phaseOf($code), 'sort_order' => $i]);
            }
        }
    }

    /** @return array<int,array> id => cláusula (com 'standard') */
    public static function clauses(): array
    {
        global $DB;
        $names = [];
        foreach ($DB->request(['FROM' => self::STANDARDS, 'WHERE' => ['is_active' => 1]]) as $s) {
            $names[(int) $s['id']] = $s['name'];
        }
        $out = [];
        foreach ($DB->request(['FROM' => self::CLAUSES, 'ORDER' => ['standards_id', 'sort_order', 'id']]) as $c) {
            if (isset($names[(int) $c['standards_id']])) {
                $out[(int) $c['id']] = $c + ['standard' => $names[(int) $c['standards_id']]];
            }
        }
        return $out;
    }

    public static function label(array $c): string
    {
        return $c['code'] . ' · ' . $c['title'];
    }

    /** Opções para os formulários. */
    public static function options(): array
    {
        return array_values(array_map(fn ($c) => ['value' => (string) $c['id'], 'label' => self::label($c)], self::clauses()));
    }

    /** @return array<int,int[]> id do item => ids das cláusulas */
    public static function linksOf(string $kind, ?array $ids = null): array
    {
        global $DB;
        $out = [];
        $where = ['kind' => $kind];
        if ($ids !== null) {
            if (!$ids) {
                return [];
            }
            $where['ref_id'] = array_map('intval', $ids);
        }
        foreach ($DB->request(['FROM' => self::LINKS, 'WHERE' => $where]) as $l) {
            $out[(int) $l['ref_id']][] = (int) $l['clauses_id'];
        }
        return $out;
    }

    public static function setLinks(string $kind, int $refId, array $clauseIds): void
    {
        global $DB;
        if (!isset(self::KINDS[$kind]) || !$refId) {
            return;
        }
        $valid = array_keys(self::clauses());
        $want = array_values(array_unique(array_filter(array_map('intval', $clauseIds), fn ($c) => in_array($c, $valid, true))));
        $DB->delete(self::LINKS, ['kind' => $kind, 'ref_id' => $refId]);
        foreach ($want as $c) {
            $DB->insert(self::LINKS, ['clauses_id' => $c, 'kind' => $kind, 'ref_id' => $refId]);
        }
    }

    public static function purgeLinks(string $kind, int $refId): void
    {
        global $DB;
        $DB->delete(self::LINKS, ['kind' => $kind, 'ref_id' => $refId]);
    }
}
