<?php

/** Processos e áreas: moldura do GLPI + ilha React (frontend/). Quem só consulta não vê; quem configura ou vê tudo, sim. */

use GlpiPlugin\Qualidade360\Access;
use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
if (!Access::canConfig() && !Access::canAll()) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}
Menu::island('Processos e áreas', 'processos', 'q36-processos', []);
