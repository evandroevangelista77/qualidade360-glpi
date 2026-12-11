<?php

/** Minhas leituras: moldura do GLPI + ilha React (frontend/). */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
Menu::island('Minhas leituras', 'leituras', 'q36-leituras', []);
