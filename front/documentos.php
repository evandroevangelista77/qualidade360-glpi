<?php

/** Documentos: moldura do GLPI + ilha React (frontend/). */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
Menu::island('Documentos', 'documentos', 'q36-documentos', []);
