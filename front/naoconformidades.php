<?php

/** Não conformidades e ações (CAPA): moldura do GLPI + ilha React (frontend/). */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
Menu::island('Não conformidades e ações (CAPA)', 'naoconformidades', 'q36-gestao', ['entities' => 'nc,capa']);
