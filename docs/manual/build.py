#!/usr/bin/env python3
"""Monta o manual HTML do Qualidade 360 (arquivo único, imagens embutidas).

  python3 docs/manual/build.py

Lê as capturas de docs/manual/img/ e grava docs/Manual-Qualidade-360.html, uma cópia na pasta Plugins
(~/Desktop/GLPI/Plugins/Manual-Qualidade-360.html) e outra na Mesa (~/Desktop/Manual-Qualidade-360.html).
Marcadores: [[img:arquivo|Legenda]] figura; [[fluxo]] mapa do fluxo; [[sec:id|texto]] link.
"""
import os
import re
import shutil
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)
import core  # noqa: E402
import content  # noqa: E402,F401
from fluxo import SVG  # noqa: E402

PLUGIN = os.path.dirname(os.path.dirname(HERE))
version = re.search(r"PLUGIN_QUALIDADE360_VERSION', '([^']+)'", open(os.path.join(PLUGIN, 'setup.php'), encoding='utf-8').read()).group(1)


def _key(sec):
    m = re.match(r'(\d+)([A-Z]?)', sec[1])
    return (int(m.group(1)), m.group(2)) if m else (99, '')


core.SECTIONS.sort(key=_key)
css = open(os.path.join(HERE, 'model.css'), encoding='utf-8').read()
doc = core.build(
    css,
    'Manual — Qualidade 360 (GLPI)',
    'Manual do Qualidade 360|Documentos controlados e registro de ciência: quem leu qual revisão, quando e de onde. Cada tela, cada campo, cada regra, o fluxo completo, as integrações e a solução de problemas.',
    'Oakmont Group · Sistema de gestão da qualidade · GLPI 11 e 12',
    'Versão: Qualidade 360 %s.' % version,
    SVG,
    'Manual gerado por docs/manual/build.py · telas capturadas no GLPI 12 do lab com dados de demonstração [Demo].',
)
out = os.path.join(PLUGIN, 'docs', 'Manual-Qualidade-360.html')
open(out, 'w', encoding='utf-8').write(doc)
print('gravado', out, round(len(doc) / 1e6, 1), 'MB;', len(core.USED), 'imagens usadas')
for dest in (os.path.join(os.path.dirname(PLUGIN), 'Manual-Qualidade-360.html'), os.path.expanduser('~/Desktop/Manual-Qualidade-360.html')):
    shutil.copyfile(out, dest)
    print('cópia', dest)
if core.MISSING:
    print('IMAGENS FALTANDO:', sorted(set(core.MISSING)))
