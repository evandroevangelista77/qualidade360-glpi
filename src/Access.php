<?php

namespace GlpiPlugin\Qualidade360;

use Session;

/**
 * Direito "plugin_qualidade360" e o que cada bit libera.
 * Ler = consultar os documentos vigentes e dar ciência; Criar/Atualizar = cadastrar e editar documentos (rascunho);
 * Excluir = apagar rascunhos e registros sem histórico; bits extras: publicar revisões, ver a ciência de todos e configurar.
 */
class Access
{
    public const RIGHT   = 'plugin_qualidade360';
    public const PUBLISH = 1024;
    public const ALL     = 2048;
    public const CONFIG  = 4096;
    public const SGS     = 8192; // gerir auditorias, não conformidades/CAPA, riscos e indicadores

    public static function has(int $bit): bool
    {
        return (bool) Session::haveRight(self::RIGHT, $bit);
    }

    public static function canView(): bool { return self::has(READ); }
    public static function canEdit(): bool { return self::has(UPDATE) || self::has(CREATE); }
    public static function canDelete(): bool { return self::has(PURGE); }
    public static function canPublish(): bool { return self::has(self::PUBLISH); }
    public static function canAll(): bool { return self::has(self::ALL); }
    public static function canConfig(): bool { return self::has(self::CONFIG); }

    public static function canSgs(): bool { return self::has(self::SGS) || self::canConfig(); }

    public static function me(): int
    {
        return (int) Session::getLoginUserID();
    }

    /**
     * Documentos que o usuário enxerga, como cláusula SQL sobre o alias d:
     * os vigentes (e os obsoletos, para consulta) por quem lê; rascunhos e em revisão só por quem edita, publica ou vê tudo.
     */
    public static function scope(string $d = 'd'): string
    {
        if (self::canEdit() || self::canPublish() || self::canAll()) {
            return '1=1';
        }
        $me = self::me();
        return "($d.status IN ('vigente','obsoleto') OR $d.users_id_owner = $me OR $d.users_id_approver = $me)";
    }
}
