<?php

namespace GlpiPlugin\Qualidade360;

use CommonGLPI;
use Html;
use Profile;
use Session;

/** Aba "Qualidade 360" em Administração → Perfis: direitos do plugin por perfil. */
class ProfileTab extends CommonGLPI
{
    public static function getRights($interface = 'central')
    {
        return [
            READ => __('Read'),
            UPDATE => __('Update'),
            CREATE => __('Create'),
            PURGE => __('Delete permanently'),
            Access::PUBLISH => 'Publicar revisões (aprovar documento)',
            Access::ALL => 'Ver a ciência de todos e o painel completo',
            Access::CONFIG => 'Configurar processos, áreas, obrigados e importação',
            Access::SGS => 'Gerir auditorias, não conformidades/CAPA, riscos e indicadores',
        ];
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if ($item instanceof Profile && $item->getField('interface') === 'central') {
            return self::createTabEntry('Qualidade 360', 0, null, 'ti ti-certificate');
        }
        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if (!$item instanceof Profile) {
            return false;
        }
        $canedit = Session::haveRightsOr('profile', [CREATE, UPDATE, PURGE]);
        echo "<div class='spaced'>";
        if ($canedit) {
            echo "<form method='post' action='" . htmlspecialchars(Profile::getFormURL(), ENT_QUOTES) . "'>";
        }
        $item->displayRightsChoiceMatrix(
            [['itemtype' => self::class, 'label' => 'Qualidade 360', 'field' => Access::RIGHT]],
            ['canedit' => $canedit, 'default_class' => 'tab_bg_2', 'title' => 'Qualidade 360']
        );
        echo "<div class='small text-secondary mt-2'><b>Ler</b>: consulta os documentos vigentes e dá ciência. <b>Criar/Atualizar</b>: cadastra e edita documentos em rascunho. "
            . "<b>Excluir</b>: apaga rascunhos. <b>Publicar</b>: aprova e publica revisões (a ciência é zerada para os obrigados). "
            . "<b>Ver a ciência de todos</b>: controle de leitura por pessoa, painel completo e exportação. <b>Configurar</b>: processos, áreas, obrigados em lote e importação do SharePoint. <b>Gerir auditorias, NC/CAPA, riscos e indicadores</b>: cadastra e atualiza esses registros (quem só lê apenas consulta).</div>";
        if ($canedit) {
            echo "<div class='center mt-2'><input type='hidden' name='id' value='" . (int) $item->getID() . "'>";
            echo "<button type='submit' name='update' value='1' class='btn btn-primary'>" . _x('button', 'Save') . "</button></div>";
            Html::closeForm();
        }
        echo "</div>";
        return true;
    }
}
