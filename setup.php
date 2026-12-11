<?php

/**
 * Plugin "Qualidade 360" para GLPI 11 e 12.
 *
 * Gestão documental do sistema de qualidade (políticas, procedimentos, instruções, formulários, planos), com revisões,
 * processos e áreas, registro de ciência (quem leu qual revisão, quando e de onde) e painel por processo e por área.
 * Interface em React Island (frontend/), regras e permissões em PHP.
 */

use Glpi\Plugin\Hooks;
use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Doc;
use GlpiPlugin\Qualidade360\Menu;

define('PLUGIN_QUALIDADE360_VERSION', '0.4.0');
define('PLUGIN_QUALIDADE360_MIN_GLPI', '11.0.0');
define('PLUGIN_QUALIDADE360_MAX_GLPI', '12.0.99');

function plugin_init_qualidade360(): void
{
    global $PLUGIN_HOOKS;

    // aba do plugin em Administração → Perfis
    Plugin::registerClass(GlpiPlugin\Qualidade360\ProfileTab::class, ['addtabon' => [Profile::class]]);
    Plugin::registerClass(Doc::class);

    // sessões abertas antes da instalação ainda não têm o direito do plugin
    if (isset($_SESSION['glpiactiveprofile']['id']) && !isset($_SESSION['glpiactiveprofile'][Access::RIGHT])) {
        $rights = ProfileRight::getProfileRights($_SESSION['glpiactiveprofile']['id'], [Access::RIGHT]);
        $_SESSION['glpiactiveprofile'][Access::RIGHT] = (int) ($rights[Access::RIGHT] ?? 0);
    }

    $PLUGIN_HOOKS[Hooks::MENU_TOADD]['qualidade360']     = [Menu::SECTOR => [Doc::class]];
    $PLUGIN_HOOKS[Hooks::REDEFINE_MENUS]['qualidade360'] = 'plugin_qualidade360_redefine_menus';

    // Portal OAK (Central de Ajuda): cartão na vitrine e atalhos para o assistente. Só é lido se a Central estiver ativa.
    $PLUGIN_HOOKS['ajuda_apps']['qualidade360'] = fn () => [[
        'key' => 'qualidade360', 'name' => 'Qualidade 360', 'desc' => 'Políticas, procedimentos e instruções vigentes, com registro de ciência e painel por processo e área.',
        'url' => '/plugins/qualidade360/front/painel.php', 'icon' => 'ti-certificate', 'color' => '#2f9e44',
        'group' => 'gestao', 'right' => Access::RIGHT,
        'keywords' => ['política da empresa', 'procedimento vigente', 'instrução de trabalho', 'lista mestra de documentos', 'dar ciência em documento',
            'confirmar leitura de política', 'documentos do sistema de gestão', 'revisão de procedimento', 'documentos da qualidade', 'quem leu a política'],
        'shortcuts' => [
            ['label' => 'Documentos vigentes', 'url' => '/plugins/qualidade360/front/documentos.php', 'keywords' => ['procurar procedimento', 'achar política', 'lista mestra']],
            ['label' => 'Minhas leituras', 'url' => '/plugins/qualidade360/front/leituras.php', 'keywords' => ['dar ciência', 'confirmar leitura', 'documentos para ler']],
            ['label' => 'Controle de ciência', 'url' => '/plugins/qualidade360/front/ciencia.php', 'keywords' => ['quem leu', 'evidência de leitura', 'pendências de leitura']],
        ],
    ]];

    // Assistente da Central de Ajuda: assunto próprio (nas telas do Qualidade 360 o chat só fala de documentos e ciência)
    $PLUGIN_HOOKS['ajuda_assist']['qualidade360'] = fn (): array => \GlpiPlugin\Qualidade360\Assistente::registration();
}

/** Seção "Qualidade 360" no menu lateral, depois do Customer 360/CRM/PMO (ou no topo). */
function plugin_qualidade360_redefine_menus(array $menu): array
{
    $content = Menu::content();
    unset($menu[Menu::SECTOR]);
    if (!$content) {
        return $menu;
    }
    $section = [Menu::SECTOR => [
        'title'   => 'Qualidade 360',
        'icon'    => 'ti ti-certificate',
        'types'   => [Doc::class],
        'content' => $content,
        'default' => reset($content)['page'],
    ]];
    foreach (['oaktravel', 'customer360', 'crm', 'pmo', 'dashboard'] as $after) {
        if (isset($menu[$after])) {
            $out = [];
            foreach ($menu as $key => $value) {
                $out[$key] = $value;
                if ($key === $after) {
                    $out += $section;
                }
            }
            return $out;
        }
    }
    return $section + $menu;
}

function plugin_version_qualidade360(): array
{
    return [
        'name'         => 'Qualidade 360',
        'version'      => PLUGIN_QUALIDADE360_VERSION,
        'author'       => 'Evandro Evangelista',
        'license'      => 'GPLv3+',
        'homepage'     => '',
        'requirements' => [
            'glpi' => ['min' => PLUGIN_QUALIDADE360_MIN_GLPI, 'max' => PLUGIN_QUALIDADE360_MAX_GLPI],
        ],
    ];
}

function plugin_qualidade360_check_prerequisites(): bool
{
    return true;
}

function plugin_qualidade360_check_config($verbose = false): bool
{
    return true;
}
