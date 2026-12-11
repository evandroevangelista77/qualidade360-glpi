<?php

/** Riscos: moldura do GLPI + ilha React (frontend/). */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
Menu::island('Riscos', 'riscos', 'q36-gestao', ['entities' => 'risk']);
