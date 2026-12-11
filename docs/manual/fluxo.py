"""Fluxo do documento controlado e da ciência (SVG) para o manual do Qualidade 360."""
W, H = 1120, 470
o = []
a = o.append
a(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" role="img" aria-label="Fluxo do documento e da ciência" font-family="Helvetica,Arial,sans-serif">')
a('<defs><marker id="ar" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="#475569"/></marker></defs>')
a(f'<rect width="{W}" height="{H}" rx="12" fill="#fff" stroke="#cbd5e1"/>')
a('<text x="24" y="34" font-size="18" font-weight="700" fill="#0f172a">Do rascunho à evidência de leitura</text>')
a('<text x="24" y="54" font-size="11.5" fill="#64748b">Cada caixa é uma situação do documento; a ciência é sempre por revisão.</text>')
BW, BH, y = 190, 118, 80
steps = [('#64748b', '1 Rascunho', 'Dono / qualidade', ['Cadastra código, tipo,', 'processo, área, dono,', 'aprovador e periodicidade']),
         ('#f59e0b', '2 Em revisão', 'Dono → aprovador', ['Conteúdo conferido;', 'obrigados definidos', '(todos, perfil, área...)']),
         ('#16a34a', '3 Vigente', 'Quem publica', ['Publica a revisão com o PDF;', 'a anterior vira obsoleta e a', 'ciência dos obrigados zera']),
         ('#2563eb', '4 Ciência', 'Cada obrigado', ['"Li e compreendi":', 'grava pessoa, revisão,', 'data/hora e IP']),
         ('#dc2626', '5 Revisão vencida', 'Sistema', ['Passou a data da próxima', 'revisão: aparece no painel', 'e no Escalations'])]
xs = [24 + i * 216 for i in range(5)]
for (c, t, who, ls), x in zip(steps, xs):
    a(f'<rect x="{x}" y="{y}" width="{BW}" height="{BH}" rx="10" fill="{c}" fill-opacity=".12" stroke="{c}" stroke-width="2"/>')
    a(f'<rect x="{x}" y="{y}" width="{BW}" height="26" rx="10" fill="{c}"/><rect x="{x}" y="{y+14}" width="{BW}" height="12" fill="{c}"/>')
    a(f'<text x="{x+12}" y="{y+18}" font-size="13" font-weight="700" fill="#fff">{t}</text>')
    a(f'<text x="{x+12}" y="{y+43}" font-size="11" font-weight="700" fill="#0f172a">{who}</text>')
    for i, l in enumerate(ls):
        a(f'<text x="{x+12}" y="{y+60+i*14}" font-size="10.5" fill="#334155">{l}</text>')
for i in range(4):
    x1 = xs[i] + BW
    a(f'<line x1="{x1}" y1="{y+59}" x2="{xs[i+1]}" y2="{y+59}" stroke="#475569" stroke-width="2" marker-end="url(#ar)"/>')
a(f'<path d="M{xs[4]+BW/2},{y+BH} L{xs[4]+BW/2},{y+BH+34} L{xs[2]+BW/2},{y+BH+34} L{xs[2]+BW/2},{y+BH}" fill="none" stroke="#94a3b8" stroke-width="2" stroke-dasharray="6 4" marker-end="url(#ar)"/>')
a(f'<text x="{(xs[2]+xs[4])/2+BW/2}" y="{y+BH+28}" font-size="10.5" fill="#475569" text-anchor="middle" font-style="italic">nova revisão publicada: volta a Vigente e a ciência recomeça</text>')
a('<rect x="24" y="260" width="1072" height="190" rx="10" fill="#f8fafc" stroke="#e2e8f0"/>')
a('<text x="40" y="286" font-size="13" font-weight="700" fill="#0f172a">Quem é obrigado a dar ciência (regras por documento)</text>')
items = [('#16a34a', 'Todos', 'Todos os usuários ativos com perfil no GLPI.'),
         ('#2563eb', 'Perfil', 'Quem tem o perfil escolhido (ex.: Supervisor).'),
         ('#f59e0b', 'Grupo / área', 'Membros do grupo do GLPI ligado à área.'),
         ('#a855f7', 'Cargo', 'Usuários com o mesmo título (cargo) cadastrado no GLPI.'),
         ('#0f172a', 'Pessoa', 'Um usuário específico, escolhido na lista.')]
for i, (c, t, d) in enumerate(items):
    yy = 312 + i * 26
    a(f'<rect x="40" y="{yy-11}" width="12" height="12" rx="3" fill="{c}"/>')
    a(f'<text x="62" y="{yy}" font-size="12" font-weight="700" fill="#0f172a">{t}</text>')
    a(f'<text x="170" y="{yy}" font-size="11.5" fill="#334155">{d}</text>')
a('</svg>')
SVG = '\n'.join(o)
