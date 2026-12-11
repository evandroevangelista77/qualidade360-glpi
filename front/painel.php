<?php

/** Painel da qualidade: moldura do GLPI + ilha React (frontend/). */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
Menu::island('Painel da qualidade', 'painel', 'q36-painel', []);
