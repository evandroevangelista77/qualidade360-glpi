<?php

/** Controle de ciência: moldura do GLPI + ilha React (frontend/). */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(GlpiPlugin\Qualidade360\Access::ALL);
Menu::island('Controle de ciência', 'ciencia', 'q36-ciencia', []);
