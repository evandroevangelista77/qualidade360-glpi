<?php

/** Importação: moldura do GLPI + ilha React (frontend/). */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(GlpiPlugin\Qualidade360\Access::CONFIG);
Menu::island('Importação', 'importacao', 'q36-importacao', []);
