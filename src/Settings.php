<?php

namespace GlpiPlugin\Qualidade360;

use Config;

/** Configuração do plugin (tabela glpi_configs, contexto próprio). */
class Settings
{
    public const CONTEXT = 'plugin:qualidade360';

    public const DEFAULTS = [
        'escalate'       => '1',   // expõe revisão vencida e ciência pendente ao Escalations
        'notify_new'     => '1',   // avisa a área quando um documento novo (ou nova revisão) entra na base
        'ack_days'       => '15',  // prazo para dar ciência depois da publicação
        'review_months'  => '12',  // periodicidade padrão de revisão
        'warn_days'      => '30',  // "a vencer": dias antes da revisão
        'assist_on'      => '0',
        'kb_auto'        => '1',   // mantém um artigo por documento vigente na base da Central de Ajuda
    ];

    private static ?array $cache = null;

    public static function get(string $key, string $default = ''): string
    {
        self::$cache ??= Config::getConfigurationValues(self::CONTEXT); // uma leitura por requisição
        return (string) (self::$cache[$key] ?? self::DEFAULTS[$key] ?? $default);
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    public static function set(array $values): void
    {
        self::$cache = null;
        Config::setConfigurationValues(self::CONTEXT, $values);
    }
}
