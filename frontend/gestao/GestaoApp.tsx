import { Download, FileText, Plus, Save, Trash2, X } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { postJson } from '../shared/api';
import { ClausePicker } from '../shared/ClausePicker';
import { Drawer } from '../shared/Drawer';
import { Kpi } from '../shared/Kpi';
import { MainTable } from '../shared/MainTable';
import { Avatar, Notice, Stats, Tag } from '../shared/Parts';
import { Status } from '../shared/Status';
import { Titulo } from '../shared/Titulo';
import { day } from '../shared/format';
import { pageUrl } from '../shared/logic';
import { VERSION, type Opt, type SgsData, type SgsEntity, type SgsField, type SgsRow } from '../shared/types';
import { useData } from '../shared/useData';

const matches = (r: SgsRow, filter: string): boolean => {
    if (!filter) return true;
    if (filter === 'overdue') return r.overdue;
    if (filter === 'open') return r.group !== 'fechada';
    if (filter === 'major') return r.group !== 'fechada' && r.values.severity === 'maior';
    if (filter === 'flag') return r.group !== 'fechada' && r.extra.flag?.state === 'pendente';
    if (filter === 'treating') return r.values.status === 'em_tratamento';
    return r.group === filter;
};

const thisMonth = () => new Date().toISOString().slice(0, 7);

function FieldInput({ f, value, options, onChange }: { f: SgsField; value: string; options: Opt[]; onChange: (v: string) => void }) {
    const cls = `q36-field${f.span === 'all' ? ' q36-span-all' : ''}`;
    const label = <span className="q36-field-label">{f.label}{f.required ? ' *' : ''}</span>;
    if (f.type === 'textarea') return <label className={cls}>{label}<textarea className="form-control" rows={3} value={value} onChange={(e) => onChange(e.target.value)} /></label>;
    if (f.type === 'date') return <label className={cls}>{label}<input type="date" className="form-control" value={value} onChange={(e) => onChange(e.target.value)} /></label>;
    if (f.type === 'rating') return <label className={cls}>{label}<select className="form-select" value={value || '1'} onChange={(e) => onChange(e.target.value)}>{[1, 2, 3, 4, 5].map((n) => <option key={n} value={n}>{n}</option>)}</select></label>;
    if (f.type === 'text' || f.type === 'decimal') return <label className={cls}>{label}<input className="form-control" required={f.required} inputMode={f.type === 'decimal' ? 'decimal' : undefined} value={value} onChange={(e) => onChange(e.target.value)} /></label>;
    const opts = f.type === 'select' ? f.options ?? [] : options;
    return <label className={cls}>{label}<select className="form-select" required={f.required} value={value} onChange={(e) => onChange(e.target.value)}>
        {f.type !== 'select' || !value ? <option value="">{f.type === 'select' ? 'Escolha…' : 'Sem seleção'}</option> : null}{opts.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}</select></label>;
}

export function GestaoApp({ endpoint, entities }: { endpoint: string; entities: string }) {
    const { data, error, reload } = useData<SgsData>(`${endpoint}?op=sgs&entities=${entities}`, VERSION);
    const [tab, setTab] = useState(0);
    const [filter, setFilter] = useState('');
    const [q, setQ] = useState('');
    const [sel, setSel] = useState<SgsRow | null>(null);
    const [form, setForm] = useState<{ id: number; values: Record<string, string> } | null>(null);
    const [msg, setMsg] = useState<{ text: string; error?: boolean }>({ text: '' });
    const [clauses, setClauses] = useState<string[]>([]);
    const [val, setVal] = useState({ period: thisMonth(), value: '', note: '' });
    if (!data) return <Status error={error} />;
    const ent: SgsEntity = data.entities[Math.min(tab, data.entities.length - 1)];
    const run = async (payload: Record<string, unknown>, ok: string, after: () => void) => {
        try { await postJson(endpoint, payload); setMsg({ text: ok }); after(); reload(); } catch (e) { setMsg({ text: (e as Error).message, error: true }); }
    };
    const optsOf = (f: SgsField): Opt[] => (f.type === 'select' ? f.options ?? [] : data.options[f.type as keyof SgsData['options']] ?? []);
    const startForm = (row?: SgsRow, preset: Record<string, string> = {}) => {
        const base: Record<string, string> = {};
        ent.fields.forEach((f) => { base[f.key] = f.type === 'select' && !row ? f.options?.[0]?.value ?? '' : f.type === 'rating' ? '3' : ''; });
        setForm({ id: row?.id ?? 0, values: { ...base, ...(row?.values ?? {}), ...preset } });
        setClauses(row?.clauses ?? []);
        setSel(row ?? null);
    };
    const save = (e: FormEvent) => {
        e.preventDefault();
        if (form) run({ op: 'sgs_save', entity: ent.key, id: form.id, ...form.values, ...(hasClauses ? { clauses } : {}) }, `${ent.label} salva.`, () => { setForm(null); setSel(null); });
    };
    const rows = ent.rows.filter((r) => matches(r, filter) && (!q || `${r.code} ${r.title} ${r.area} ${r.process}`.toLowerCase().includes(q.toLowerCase())));
    const groups = ent.groups.map((g) => ({ title: g.label, color: g.color, rows: rows.filter((r) => r.group === g.key) })).filter((g) => g.rows.length);
    const open = !!(sel || form);
    const close = () => { setSel(null); setForm(null); };
    const hasDue = !!ent.dueLabel;
    const hasClauses = ['nc', 'audit', 'risk'].includes(ent.key);
    const clauseLabel = (id: string) => data.options.clause.find((o) => o.value === id)?.label ?? id;
    return (
        <div className="q36">
            <Titulo title={data.entities.length > 1 ? 'Não conformidades e ações (CAPA)' : ent.plural} subtitle="Registros do sistema de gestão: quem responde, qual o prazo e o que falta para fechar."
                actions={<>
                    <a className="btn btn-outline-primary" href={pageUrl(endpoint, 'exportar_sgs', `entity=${ent.key}`)}><Download size={16} className="me-1" />Exportar Excel (CSV)</a>
                    <a className="btn btn-outline-primary" href={pageUrl(endpoint, 'exportar_sgs', 'formato=pdf')}><FileText size={16} className="me-1" />Relatório PDF</a>
                    {data.canEdit ? <button type="button" className="btn btn-primary" onClick={() => startForm()}><Plus size={16} className="me-1" />Nova {ent.label.toLowerCase()}</button> : null}</>} />
            {data.entities.length > 1 ? <nav className="q36-nav" aria-label="Registros">{data.entities.map((x, i) => <button key={x.key} type="button" className="q36-nav-tab" aria-current={i === tab ? 'page' : undefined} onClick={() => { setTab(i); setFilter(''); }}>{x.plural}</button>)}</nav> : null}
            <Notice text={msg.text} error={msg.error} />
            <div className="q36-grid q36-grid-4">
                {ent.kpis.map((k) => <Kpi key={k.label} label={k.label} value={k.value} sub={k.sub} color={k.color} icon={null} onClick={() => setFilter(filter === k.filter ? '' : k.filter)} />)}
            </div>
            <div className="q36-card q36-line">
                <label className="q36-field q36-grow"><span className="q36-field-label">Buscar</span><input className="form-control" placeholder="Código, título, área ou processo" value={q} onChange={(e) => setQ(e.target.value)} /></label>
                {filter ? <button type="button" className="btn btn-sm btn-outline-secondary" onClick={() => setFilter('')}><X size={14} className="me-1" />Limpar filtro do indicador</button> : null}
            </div>
            {ent.key === 'nc' && data.areaFlags.length ? (
                <section className="q36-card q36-scroll"><h3 className="q36-card-title">Sinalizador por área</h3>
                    <p className="q36-muted mb-2">Com uma não conformidade aberta na área, o plugin confere se quem devia ler os documentos da área já leu. Quem ainda não leu fica sinalizado.</p>
                    <table className="q36-tablelike"><thead><tr><th>Área</th><th>NCs abertas</th><th>Documentos com leitura pendente</th><th>Pessoas sem ler</th><th>Sinal</th></tr></thead>
                        <tbody>{data.areaFlags.map((a) => <tr key={a.areaId}><td><b>{a.area}</b></td><td>{a.openNcs ? `${a.openNcs} (${a.ncCodes.join(', ')})` : '—'}</td><td>{a.docsPending} de {a.docs}</td><td>{a.pendingPeople}</td>
                            <td><span className="q36-flag" style={{ background: a.color }}>{a.signalLabel}</span></td></tr>)}</tbody></table>
                </section>
            ) : null}
            <MainTable<SgsRow> groups={groups} rowKey={(r) => r.id} nameLabel={ent.label} empty={`Nenhum registro em ${ent.plural.toLowerCase()}.`} onOpen={(r) => { setForm(null); setSel(r); }}
                name={(r) => <><b>{r.code}</b> · {r.title}<small className="d-block q36-muted">{[r.area, r.process].filter(Boolean).join(' · ') || 'Sem área'}</small>{r.extra.flag?.state === 'pendente' ? <span className="q36-flag" style={{ background: r.extra.flag.color }}>{r.extra.flag.pendingPeople} sem ler na área</span> : null}</>}
                columns={[
                    ...ent.columns.map((c) => ({ label: c.label, render: (r: SgsRow) => r.cells[c.key] })),
                    { label: 'Responsável', align: 'center' as const, render: (r: SgsRow) => <Avatar person={r.owner} /> },
                    { label: 'Situação', render: (r: SgsRow) => <Tag label={r.statusLabel} color={r.color} /> },
                    ...(hasDue ? [{ label: ent.dueLabel, render: (r: SgsRow) => r.due ? <span className={r.overdue ? 'q36-late' : undefined}>{day(r.due)}{r.overdue ? ' · atrasada' : ''}</span> : '—' }] : []),
                ]} />
            <Drawer open={open} title={form ? `${form.id ? 'Editar' : 'Nova'} ${ent.label.toLowerCase()}` : sel ? `${sel.code} · ${sel.title}` : ''} color={sel?.color ?? '#1c7ed6'} onClose={close}>
                {form ? (
                    <form className="q36-form" onSubmit={save}>
                        {ent.fields.map((f) => <FieldInput key={f.key} f={f} value={form.values[f.key] ?? ''} options={optsOf(f)} onChange={(v) => setForm({ ...form, values: { ...form.values, [f.key]: v } })} />)}
                        {hasClauses ? <ClausePicker label={ent.key === 'nc' ? 'Requisito da norma descumprido (ISO/IEC 20000-1)' : 'Requisitos da norma (ISO/IEC 20000-1)'} options={data.options.clause} value={clauses} onChange={setClauses} /> : null}
                        <div className="q36-actions q36-span-all"><button className="btn btn-primary" type="submit"><Save size={16} className="me-1" />Salvar</button><button type="button" className="btn btn-outline-secondary" onClick={() => (sel ? setForm(null) : close())}>Cancelar</button></div>
                    </form>
                ) : sel ? (
                    <div className="q36-stack">
                        <Stats items={[['Situação', sel.statusLabel], ...(hasDue ? [[ent.dueLabel, sel.due ? day(sel.due) : '—'] as [string, string]] : []), ...ent.columns.map((c) => [c.label, sel.cells[c.key]] as [string, string])]} />
                        {ent.fields.filter((f) => f.type === 'textarea' && sel.values[f.key]).map((f) => <div key={f.key}><small className="q36-muted">{f.label}</small><p className="mb-1">{sel.values[f.key]}</p></div>)}
                        {sel.clauses.length ? <div><small className="q36-muted">Requisitos da norma</small><ul className="q36-list">{sel.clauses.map((c) => <li key={c}>{clauseLabel(c)}</li>)}</ul></div> : null}
                        {ent.key === 'nc' && sel.extra.flag ? (
                            <div className="q36-flagbox" style={{ borderLeftColor: sel.extra.flag.color }}>
                                <div className="q36-line"><h4 className="q36-grow">Leitura na área</h4><span className="q36-flag" style={{ background: sel.extra.flag.color }}>{sel.extra.flag.label}</span></div>
                                {sel.extra.flag.docs.length ? <table className="q36-tablelike"><thead><tr><th>Documento</th><th>Leram</th><th>Ainda não leram</th></tr></thead>
                                    <tbody>{sel.extra.flag.docs.map((d) => <tr key={d.id}><td><a href={pageUrl(endpoint, 'documento', `id=${d.id}`)}>{d.code}</a> {d.revision}</td><td>{d.read} de {d.total}</td><td>{d.pending.length ? d.pending.join(', ') : '—'}</td></tr>)}</tbody></table>
                                    : <p className="q36-muted mb-0">Nenhum documento vigente da área ou do processo.</p>}
                                {sel.extra.flag.first ? <small className="q36-muted">Primeiro sinal em {sel.extra.flag.first.at}: {sel.extra.flag.first.stateLabel} ({sel.extra.flag.first.pendingPeople} pessoa(s)).</small> : null}
                            </div>
                        ) : null}
                        {sel.overdue ? <div className="q36-todo">Este registro passou do prazo.</div> : null}
                        {ent.key === 'nc' ? (
                            <div><div className="q36-line"><h4 className="q36-grow">Ações (CAPA)</h4>
                                {data.canEdit ? <button type="button" className="btn btn-sm btn-primary" onClick={() => { const i = data.entities.findIndex((x) => x.key === 'capa'); if (i >= 0) { setTab(i); setSel(null); setFilter(''); setForm({ id: 0, values: { ncs_id: String(sel.id), kind: 'corretiva', status: 'aberta', users_id_owner: '', due_date: '', done_date: '', description: '' } }); } }}><Plus size={14} className="me-1" />Nova ação</button> : null}</div>
                                {sel.extra.capas?.length ? <ul className="q36-list">{sel.extra.capas.map((c) => <li key={c.id}><b>{c.code}</b> · {c.text} <span className="q36-muted">({c.status}{c.due ? ` · prazo ${day(c.due)}` : ''})</span></li>)}</ul> : <p className="q36-muted">Nenhuma ação registrada.</p>}</div>
                        ) : null}
                        {ent.key === 'indicator' ? (
                            <div><h4>Medições</h4>
                                {sel.extra.series?.length ? <table className="q36-tablelike"><thead><tr><th>Período</th><th>Valor</th><th>Nota</th></tr></thead><tbody>{sel.extra.series.map((s) => <tr key={s.period}><td>{s.period}</td><td>{s.value}</td><td>{s.note}</td></tr>)}</tbody></table> : <p className="q36-muted">Ainda não há medições.</p>}
                                {data.canEdit ? (
                                    <form className="q36-form mt-2" onSubmit={(e) => { e.preventDefault(); run({ op: 'ind_value', id: sel.id, ...val }, 'Medição lançada.', () => { setVal({ period: thisMonth(), value: '', note: '' }); setSel(null); }); }}>
                                        <label className="q36-field"><span className="q36-field-label">Período</span><input type="month" className="form-control" required value={val.period} onChange={(e) => setVal({ ...val, period: e.target.value })} /></label>
                                        <label className="q36-field"><span className="q36-field-label">Valor medido</span><input className="form-control" required inputMode="decimal" value={val.value} onChange={(e) => setVal({ ...val, value: e.target.value })} /></label>
                                        <label className="q36-field q36-span-2"><span className="q36-field-label">Nota</span><input className="form-control" value={val.note} onChange={(e) => setVal({ ...val, note: e.target.value })} /></label>
                                        <div className="q36-actions"><button className="btn btn-primary" type="submit"><Save size={16} className="me-1" />Lançar medição</button></div>
                                    </form>
                                ) : null}</div>
                        ) : null}
                        <div className="q36-actions">
                            {data.canEdit ? <button type="button" className="btn btn-outline-primary" onClick={() => startForm(sel)}>Editar</button> : null}
                            {data.canDelete ? <button type="button" className="btn btn-outline-danger" onClick={() => window.confirm(`Excluir ${sel.code}?`) && run({ op: 'sgs_delete', entity: ent.key, id: sel.id }, 'Registro excluído.', close)}><Trash2 size={14} className="me-1" />Excluir</button> : null}
                        </div>
                    </div>
                ) : null}
            </Drawer>
        </div>
    );
}
