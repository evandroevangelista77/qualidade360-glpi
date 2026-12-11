<?php

/** Indicadores do SGS: moldura do GLPI + ilha React (frontend/). */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
Menu::island('Indicadores do SGS', 'indicadores', 'q36-gestao', ['entities' => 'indicator']);
