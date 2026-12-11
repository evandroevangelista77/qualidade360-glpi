<?php

/** Normas (ISO/IEC 20000-1): cobertura das cláusulas. Moldura do GLPI + ilha React. */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
Menu::island('Normas', 'normas', 'q36-normas');
