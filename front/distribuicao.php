<?php

/** Distribuição de documentos novos: regras por área, usuário, grupo e entidade. Moldura do GLPI + ilha React. */

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
if (!Access::canConfig() && !Access::canAll()) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}
Menu::island('Distribuição', 'distribuicao', 'q36-distribuicao');
