"""Núcleo do gerador do manual do OAK Travel: seções, figuras, sumário e HTML final (arquivo único)."""
import base64
import html
import os
import re

ROOT = os.path.dirname(os.path.abspath(__file__))
IMG = os.path.join(ROOT, 'img')
BRAND = os.path.join(ROOT, 'brand')
SECTIONS = []
USED = set()
MISSING = []


def section(sid, title, body):
    SECTIONS.append((sid, title, body))


def _b64(path, mime):
    with open(path, 'rb') as f:
        return 'data:%s;base64,%s' % (mime, base64.b64encode(f.read()).decode())


def fig(name, caption):
    for ext, mime in (('jpg', 'image/jpeg'), ('png', 'image/png')):
        p = os.path.join(IMG, name + '.' + ext)
        if os.path.exists(p):
            USED.add(name)
            return '<figure><img src="%s" alt="%s" loading="lazy"><figcaption>%s</figcaption></figure>' % (_b64(p, mime), html.escape(caption, True), caption)
    MISSING.append(name)
    return '<figure><div class="warn">[imagem %s não encontrada]</div><figcaption>%s</figcaption></figure>' % (name, caption)


def render_body(body, fluxo_svg=''):
    body = re.sub(r'\[\[img:([^|\]]+)\|([^\]]*)\]\]', lambda m: fig(m.group(1).strip(), m.group(2).strip()), body)
    body = re.sub(r'\[\[sec:([^\]|]+)(?:\|([^\]]*))?\]\]', lambda m: '<a href="#%s">%s</a>' % (m.group(1), m.group(2) or 'seção'), body)
    body = body.replace('[[fluxo]]', fluxo_svg)
    return body


def build(css, title, subtitle, kicker, version_line, fluxo_svg, footer):
    toc = []
    out = []
    for sid, stitle, body in SECTIONS:
        toc.append('<a href="#%s">%s</a>' % (sid, html.escape(stitle)))
        for m in re.finditer(r'<h3 id="([^"]+)">(.*?)</h3>', body):
            toc.append('<a class="sub" href="#%s">%s</a>' % (m.group(1), re.sub(r'<[^>]+>', '', m.group(2))))
        out.append('<section id="%s"><h2>%s</h2>\n%s\n</section>' % (sid, html.escape(stitle), render_body(body, fluxo_svg)))
    logo = _b64(os.path.join(BRAND, 'oak-logo-branco.png'), 'image/png')
    logo2 = _b64(os.path.join(BRAND, 'oak-logo-preto.png'), 'image/png')
    return ('<!doctype html>\n<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">\n'
            '<title>%s</title><style>%s</style></head><body>\n'
            '<header class="top"><div class="in"><img class="logo" src="%s" alt="Oakmont Group"><div class="txt"><small>%s</small><h1>%s</h1>\n<p>%s %s</p></div></div></header>\n'
            '<div class="wrap"><nav class="toc"><b>Conteúdo</b>%s</nav><main>\n%s\n</main></div>\n'
            '<footer><img class="flogo" src="%s" alt="Oakmont Group">%s</footer></body></html>') % (
        html.escape(title), css, logo, html.escape(kicker), html.escape(subtitle.split('|')[0]), subtitle.split('|')[1] if '|' in subtitle else '', version_line,
        ''.join(toc), '\n'.join(out), logo2, footer)
