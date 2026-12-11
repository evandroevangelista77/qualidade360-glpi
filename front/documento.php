<?php

/** Documento: moldura do GLPI + ilha React (frontend/). */

use GlpiPlugin\Qualidade360\Menu;

Menu::guard(READ);
Menu::island('Documento', 'documentos', 'q36-documento', ['id' => (int) ($_GET['id'] ?? 0)]);
