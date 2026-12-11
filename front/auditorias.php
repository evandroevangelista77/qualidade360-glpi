<?php

/** Auditorias internas: moldura do GLPI + ilha React (frontend/). */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
Menu::island('Auditorias internas', 'auditorias', 'q36-gestao', ['entities' => 'audit']);
