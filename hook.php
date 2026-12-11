<?php

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Cron;
use GlpiPlugin\Qualidade360\Environment;
use GlpiPlugin\Qualidade360\Settings;

const PLUGIN_QUALIDADE360_TABLES = ['documents', 'revisions', 'targets', 'acks', 'logs', 'areas', 'processes', 'audits', 'ncs', 'capas', 'risks', 'indicators', 'indicator_values', 'contents', 'nc_flags', 'standards', 'clauses', 'clause_links', 'dist_rules'];

/** Tabelas, direitos (com aba em Perfis), leitura do ambiente e rotina diária. */
function plugin_qualidade360_install(): bool
{
    global $DB;

    $charset   = DBConnection::getDefaultCharset();
    $collation = DBConnection::getDefaultCollation();
    $sign      = DBConnection::getDefaultPrimaryKeySignOption();
    $opts      = "ENGINE=InnoDB DEFAULT CHARSET=$charset COLLATE=$collation ROW_FORMAT=DYNAMIC";
    $int       = "int $sign NOT NULL DEFAULT 0";
    $id        = "`id` int $sign NOT NULL AUTO_INCREMENT";
    $ts        = '`date_creation` timestamp NULL DEFAULT NULL, `date_mod` timestamp NULL DEFAULT NULL';
    $p         = 'glpi_plugin_qualidade360_';

    $tables = [
        // áreas (departamentos): podem apontar para um grupo do GLPI
        'areas' => "$id, `name` varchar(150) NOT NULL DEFAULT '', `groups_id` $int, `users_id_owner` $int, `source` varchar(8) NOT NULL DEFAULT 'manual',
            `is_active` tinyint NOT NULL DEFAULT 1, $ts, PRIMARY KEY (`id`), UNIQUE KEY `name` (`name`)",
        // processos do sistema de gestão, cada um numa área
        'processes' => "$id, `code` varchar(40) NOT NULL DEFAULT '', `name` varchar(255) NOT NULL DEFAULT '', `areas_id` $int, `users_id_owner` $int, `description` text,
            `source` varchar(8) NOT NULL DEFAULT 'manual', `is_active` tinyint NOT NULL DEFAULT 1, $ts, PRIMARY KEY (`id`), KEY `areas_id` (`areas_id`)",
        // documento controlado: a revisão vigente fica em revisions_id/revision_label
        'documents' => "$id, `code` varchar(60) NOT NULL DEFAULT '', `title` varchar(255) NOT NULL DEFAULT '', `doc_type` varchar(14) NOT NULL DEFAULT 'procedimento',
            `processes_id` $int, `areas_id` $int, `users_id_owner` $int, `users_id_approver` $int, `entities_id` $int,
            `status` varchar(10) NOT NULL DEFAULT 'rascunho', `revisions_id` $int, `revision_label` varchar(20) NOT NULL DEFAULT '',
            `effective_date` date DEFAULT NULL, `next_review` date DEFAULT NULL, `review_months` int NOT NULL DEFAULT 12, `requires_ack` tinyint NOT NULL DEFAULT 1,
            `source` varchar(12) NOT NULL DEFAULT 'manual', `source_ref` varchar(500) NOT NULL DEFAULT '', `notes` text, `is_demo` tinyint NOT NULL DEFAULT 0, $ts,
            PRIMARY KEY (`id`), UNIQUE KEY `code` (`code`), KEY `status` (`status`), KEY `areas_id` (`areas_id`), KEY `processes_id` (`processes_id`), KEY `next_review` (`next_review`)",
        // revisões: cada uma com o arquivo (guardado em files/_plugins/qualidade360, nome = hash do conteúdo)
        'revisions' => "$id, `documents_id` $int, `revision` int NOT NULL DEFAULT 1, `label` varchar(20) NOT NULL DEFAULT '', `summary` text, `effective_date` date DEFAULT NULL,
            `file_name` varchar(255) NOT NULL DEFAULT '', `file_path` varchar(120) NOT NULL DEFAULT '', `file_size` bigint NOT NULL DEFAULT 0, `file_hash` char(64) NOT NULL DEFAULT '',
            `users_id` $int, `status` varchar(10) NOT NULL DEFAULT 'vigente', `date_creation` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `documents_id` (`documents_id`)",
        // quem deve dar ciência: regra por documento (todos, perfil, grupo/área, cargo ou pessoa)
        'targets' => "$id, `documents_id` $int, `kind` varchar(8) NOT NULL DEFAULT 'all', `ref_id` $int, PRIMARY KEY (`id`), KEY `documents_id` (`documents_id`)",
        // registro de ciência: quem, qual revisão, quando e de onde
        'acks' => "$id, `documents_id` $int, `revisions_id` $int, `users_id` $int, `read_at` timestamp NULL DEFAULT NULL, `ip` varchar(45) NOT NULL DEFAULT '',
            `method` varchar(10) NOT NULL DEFAULT 'manual', PRIMARY KEY (`id`), UNIQUE KEY `rev_user` (`revisions_id`, `users_id`), KEY `documents_id` (`documents_id`), KEY `users_id` (`users_id`)",
        // trilha de auditoria encadeada: hash = sha256(hash anterior + registro)
        'logs' => "$id, `documents_id` $int, `users_id` $int, `action` varchar(20) NOT NULL DEFAULT '', `detail` text, `prev_hash` char(64) NOT NULL DEFAULT '', `hash` char(64) NOT NULL DEFAULT '',
            `date_creation` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), KEY `documents_id` (`documents_id`)",

        // entrega 2: auditorias internas, não conformidades, ações CAPA, riscos e indicadores
        'audits' => "$id, `code` varchar(30) NOT NULL DEFAULT '', `title` varchar(255) NOT NULL DEFAULT '', `areas_id` $int, `processes_id` $int, `users_id_owner` $int, `entities_id` $int,
            `planned_date` date DEFAULT NULL, `done_date` date DEFAULT NULL, `status` varchar(14) NOT NULL DEFAULT 'planejada', `scope` text, `summary` text,
            `is_demo` tinyint NOT NULL DEFAULT 0, $ts, PRIMARY KEY (`id`), UNIQUE KEY `code` (`code`)",
        'ncs' => "$id, `code` varchar(30) NOT NULL DEFAULT '', `title` varchar(255) NOT NULL DEFAULT '', `origin` varchar(12) NOT NULL DEFAULT 'auditoria', `audits_id` $int, `severity` varchar(12) NOT NULL DEFAULT 'menor',
            `areas_id` $int, `processes_id` $int, `users_id_owner` $int, `entities_id` $int, `due_date` date DEFAULT NULL, `closed_date` date DEFAULT NULL, `status` varchar(14) NOT NULL DEFAULT 'aberta',
            `description` text, `root_cause` text, `effectiveness` text, `is_demo` tinyint NOT NULL DEFAULT 0, $ts, PRIMARY KEY (`id`), UNIQUE KEY `code` (`code`), KEY `audits_id` (`audits_id`)",
        'capas' => "$id, `code` varchar(30) NOT NULL DEFAULT '', `ncs_id` $int, `kind` varchar(12) NOT NULL DEFAULT 'corretiva', `description` text, `users_id_owner` $int, `entities_id` $int,
            `due_date` date DEFAULT NULL, `done_date` date DEFAULT NULL, `status` varchar(12) NOT NULL DEFAULT 'aberta', `is_demo` tinyint NOT NULL DEFAULT 0, $ts,
            PRIMARY KEY (`id`), UNIQUE KEY `code` (`code`), KEY `ncs_id` (`ncs_id`)",
        'risks' => "$id, `code` varchar(30) NOT NULL DEFAULT '', `title` varchar(255) NOT NULL DEFAULT '', `category` varchar(24) NOT NULL DEFAULT 'seguranca_informacao', `areas_id` $int, `processes_id` $int,
            `users_id_owner` $int, `entities_id` $int, `probability` tinyint NOT NULL DEFAULT 1, `impact` tinyint NOT NULL DEFAULT 1, `score` int NOT NULL DEFAULT 1, `level` varchar(8) NOT NULL DEFAULT 'baixo',
            `treatment` varchar(12) NOT NULL DEFAULT 'mitigar', `status` varchar(14) NOT NULL DEFAULT 'identificado', `next_review` date DEFAULT NULL, `description` text, `plan` text,
            `is_demo` tinyint NOT NULL DEFAULT 0, $ts, PRIMARY KEY (`id`), UNIQUE KEY `code` (`code`)",
        'indicators' => "$id, `code` varchar(30) NOT NULL DEFAULT '', `name` varchar(255) NOT NULL DEFAULT '', `unit` varchar(20) NOT NULL DEFAULT '', `target` decimal(14,4) DEFAULT NULL,
            `direction` varchar(6) NOT NULL DEFAULT 'maior', `frequency` varchar(12) NOT NULL DEFAULT 'mensal', `areas_id` $int, `processes_id` $int, `users_id_owner` $int, `entities_id` $int,
            `description` text, `is_demo` tinyint NOT NULL DEFAULT 0, $ts, PRIMARY KEY (`id`), UNIQUE KEY `code` (`code`)",
        // texto extraído dos arquivos (por revisão): leitura na ficha e busca
        'contents' => "$id, `revisions_id` $int, `documents_id` $int, `status` varchar(14) NOT NULL DEFAULT 'ok', `chars` int NOT NULL DEFAULT 0, `content` mediumtext, `date_creation` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `revisions_id` (`revisions_id`), KEY `documents_id` (`documents_id`)",
        // primeiro sinal de leitura por área, guardado ao registrar a NC
        'nc_flags' => "$id, `ncs_id` $int, `state` varchar(12) NOT NULL DEFAULT 'ok', `pending_people` int NOT NULL DEFAULT 0, `docs_pending` int NOT NULL DEFAULT 0, `snapshot` mediumtext, `date_creation` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `ncs_id` (`ncs_id`)",
        // normas (ISO 20000-1 e outras), suas cláusulas e as ligações com documentos, NCs, auditorias e riscos
        'standards' => "$id, `code` varchar(40) NOT NULL DEFAULT '', `name` varchar(255) NOT NULL DEFAULT '', `is_active` tinyint NOT NULL DEFAULT 1, `date_creation` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `code` (`code`)",
        'clauses' => "$id, `standards_id` $int, `code` varchar(20) NOT NULL DEFAULT '', `title` varchar(255) NOT NULL DEFAULT '', `phase` varchar(10) NOT NULL DEFAULT 'planejar', `sort_order` int NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`), UNIQUE KEY `std_code` (`standards_id`, `code`)",
        'clause_links' => "$id, `clauses_id` $int, `kind` varchar(8) NOT NULL DEFAULT 'doc', `ref_id` $int, PRIMARY KEY (`id`), UNIQUE KEY `link` (`clauses_id`, `kind`, `ref_id`), KEY `item` (`kind`, `ref_id`)",
        // distribuição: documento novo → quem deve ler (por área, tipo e entidade; público = usuário, grupo, perfil, cargo, entidade ou área)
        'dist_rules' => "$id, `name` varchar(150) NOT NULL DEFAULT '', `areas_id` $int, `doc_type` varchar(14) NOT NULL DEFAULT '', `entities_id` int NOT NULL DEFAULT -1,
            `kind` varchar(8) NOT NULL DEFAULT 'area', `ref_id` $int, `is_active` tinyint NOT NULL DEFAULT 1, $ts, PRIMARY KEY (`id`), KEY `areas_id` (`areas_id`)",
        'indicator_values' => "$id, `indicators_id` $int, `period` char(7) NOT NULL DEFAULT '', `value` decimal(18,4) NOT NULL DEFAULT 0, `note` varchar(255) NOT NULL DEFAULT '', `users_id` $int,
            `date_creation` timestamp NULL DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `ind_period` (`indicators_id`, `period`)",
    ];
    foreach ($tables as $name => $cols) {
        if (!$DB->tableExists($p . $name)) {
            $DB->doQuery("CREATE TABLE `$p$name` ($cols) $opts");
        }
    }

    // configuração: só grava o que falta
    $current = Config::getConfigurationValues(Settings::CONTEXT);
    $missing = array_diff_key(Settings::DEFAULTS, $current);
    if ($missing) {
        Config::setConfigurationValues(Settings::CONTEXT, $missing);
    }

    // direitos: administrador (quem configura o GLPI) = tudo; demais perfis centrais = leitura (consultar e dar ciência)
    $right = Access::RIGHT;
    if (!countElementsInTable(ProfileRight::getTable(), ['name' => $right])) {
        ProfileRight::addProfileRights([$right]);
        $admin = READ | CREATE | UPDATE | PURGE | Access::PUBLISH | Access::ALL | Access::CONFIG | Access::SGS;
        foreach ($DB->request(['SELECT' => ['id'], 'FROM' => Profile::getTable(), 'WHERE' => ['interface' => 'central']]) as $row) {
            $config = ProfileRight::getProfileRights($row['id'], ['config'])['config'] ?? 0;
            $DB->update(ProfileRight::getTable(), ['rights' => ($config & UPDATE) ? $admin : READ], ['profiles_id' => $row['id'], 'name' => $right]);
        }
    }
    // atualização da 0.1.0: quem já configura passa a poder gerir as áreas da entrega 2
    $DB->doQuery('UPDATE `' . ProfileRight::getTable() . '` SET `rights` = `rights` | ' . Access::SGS . ' WHERE `name` = ' . $DB->quote($right) . ' AND (`rights` & ' . Access::CONFIG . ') > 0');
    if (isset($_SESSION['glpiactiveprofile']['id'])) {
        $now = ProfileRight::getProfileRights($_SESSION['glpiactiveprofile']['id'], [$right]);
        $_SESSION['glpiactiveprofile'][$right] = (int) ($now[$right] ?? 0);
    }
    unset($_SESSION['glpimenu']);

    try {
        \GlpiPlugin\Qualidade360\Standards::seed();
    } catch (\Throwable $e) {
        Toolbox::logInFile('qualidade360', 'Catálogo de normas: ' . $e->getMessage() . "\n");
    }

    // lê o ambiente: áreas (pastas do SharePoint da Qualidade), ligadas aos grupos do GLPI de mesmo nome
    try {
        Environment::read();
    } catch (\Throwable $e) {
        Toolbox::logInFile('qualidade360', 'Leitura do ambiente: ' . $e->getMessage() . "\n");
    }

    CronTask::register(Cron::class, 'qualidade360daily', DAY_TIMESTAMP, [
        'comment' => 'Qualidade 360: revisões a vencer, ciência pendente e leitura do ambiente',
        'mode'    => CronTask::MODE_EXTERNAL,
    ]);

    // Escalations: hierarquia padrão para os alertas de documentos (só se não houver uma do administrador)
    try {
        \GlpiPlugin\Qualidade360\Escalate::ensurePolicy();
    } catch (\Throwable $e) {
        Toolbox::logInFile('qualidade360', 'Hierarquia do Escalations: ' . $e->getMessage() . "\n");
    }

    // Central de Ajuda: liga o assunto Qualidade 360 no assistente uma vez (depois o administrador decide em Configuração → "O assistente conversa com")
    try {
        if (class_exists(\GlpiPlugin\Ajuda\Settings::class) && Settings::get('assist_on', '0') !== '1') {
            $keys = array_filter(array_map('trim', explode(',', \GlpiPlugin\Ajuda\Settings::get('assist_plugins'))));
            if (!in_array('qualidade360', $keys, true)) {
                $keys[] = 'qualidade360';
                \GlpiPlugin\Ajuda\Settings::set(['assist_plugins' => implode(',', $keys)]);
            }
            Settings::set(['assist_on' => '1']);
        }
    } catch (\Throwable $e) {
        // sem a Central de Ajuda, segue sem o assistente
    }
    return true;
}

function plugin_qualidade360_uninstall(): bool
{
    global $DB;
    foreach (PLUGIN_QUALIDADE360_TABLES as $t) {
        $DB->doQuery('DROP TABLE IF EXISTS `glpi_plugin_qualidade360_' . $t . '`');
    }
    $config = new Config();
    $config->deleteByCriteria(['context' => Settings::CONTEXT]);
    ProfileRight::deleteProfileRights([Access::RIGHT]);
    CronTask::unregister('qualidade360');
    unset($_SESSION['glpimenu']);
    return true;
}
