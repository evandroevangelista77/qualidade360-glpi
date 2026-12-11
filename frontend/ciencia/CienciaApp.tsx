import { Download, FileText } from 'lucide-react';
import { useState } from 'react';
import { PctBar } from '../shared/DocParts';
import { Filters, SearchField, pick, unpick, withAll } from '../shared/Filters';
import { MainTable } from '../shared/MainTable';
import { Drawer } from '../shared/Drawer';
import { Item, Stats } from '../shared/Parts';
import { Select } from '../shared/Select';
import { Status } from '../shared/Status';
import { Titulo } from '../shared/Titulo';
import { groupRows, hueColor, pageUrl } from '../shared/logic';
import { VERSION, type CienciaData, type DocRow, type PersonPending } from '../shared/types';
import { useData } from '../shared/useData';
import { useFilters } from '../shared/useFilters';

const FIELDS = ['area', 'process', 'type', 'only', 'who'] as const;
type F = Record<(typeof FIELDS)[number], string>;

export function CienciaApp({ endpoint }: { endpoint: string }) {
    const f = useFilters<F>([...FIELDS]);
    const { data, error } = useData<CienciaData>(`${endpoint}?op=ciencia&${f.query}`, VERSION);
    const [view, setView] = useState<'doc' | 'person'>('doc');
    const [person, setPerson] = useState<PersonPending | null>(null);
    if (!data) return <Status error={error} />;
    const total = data.rows.reduce((n, r) => n + r.obligated, 0);
    const read = data.rows.reduce((n, r) => n + r.read, 0);
    const who = f.draft.who.toLowerCase();
    const people = data.people.filter((p) => !who || p.name.toLowerCase().includes(who));
    return (
        <div className="q36">
            <Titulo title="Controle de ciência" subtitle="Quem leu e quem ainda não leu cada documento vigente. Serve de evidência em auditorias."
                actions={<>
                    <a className="btn btn-outline-primary" href={pageUrl(endpoint, 'exportar', f.query)}><Download size={16} className="me-1" />Exportar Excel (CSV)</a>
                    <a className="btn btn-outline-primary" href={pageUrl(endpoint, 'exportar', [f.query, 'formato=pdf'].filter(Boolean).join('&'))}><FileText size={16} className="me-1" />Relatório PDF</a></>} />
            <Filters onSubmit={f.submit} onClear={() => f.apply({ area: '', process: '', type: '', only: '', who: '' })}>
                <SearchField value={f.draft.who} placeholder="Nome da pessoa (visão por pessoa)" onChange={(v) => f.set('who', v)} />
                <Select label="Área" value={pick(f.draft.area)} options={withAll('Todas', data.options.areas)} onChange={(v) => f.set('area', unpick(v))} />
                <Select label="Processo" value={pick(f.draft.process)} options={withAll('Todos', data.options.processes)} onChange={(v) => f.set('process', unpick(v))} />
                <Select label="Tipo" value={pick(f.draft.type)} options={withAll('Todos', data.options.types)} onChange={(v) => f.set('type', unpick(v))} />
                <label className="q36-field"><span className="q36-field-label">Mostrar</span><span className="form-check"><input type="checkbox" className="form-check-input" checked={f.draft.only === 'pending'} onChange={(e) => f.set('only', e.target.checked ? 'pending' : '')} /> <span>Só com pendência</span></span></label>
            </Filters>
            <div className="q36-grid q36-grid-3">
                <div className="q36-card"><small className="q36-muted">Documentos que exigem ciência</small><b className="d-block fs-3">{data.rows.length}</b></div>
                <div className="q36-card"><small className="q36-muted">Leituras feitas / obrigatórias</small><b className="d-block fs-3">{read} / {total}</b></div>
                <div className="q36-card"><small className="q36-muted">Ciência geral</small><PctBar pct={total ? (100 * read) / total : null} /></div>
            </div>
            <div className="q36-tabs" role="tablist">
                <button type="button" role="tab" aria-selected={view === 'doc'} onClick={() => setView('doc')}>Por documento</button>
                <button type="button" role="tab" aria-selected={view === 'person'} onClick={() => setView('person')}>Por pessoa ({people.length})</button>
            </div>
            {view === 'doc' ? (
                <MainTable<DocRow> nameLabel="Documento" empty="Nenhum documento com ciência obrigatória neste filtro."
                    groups={groupRows(data.rows, (r) => r.area, hueColor)} rowKey={(r) => r.id} onOpen={(r) => { window.location.href = pageUrl(endpoint, 'documento', `id=${r.id}`); }}
                    name={(r) => <><b>{r.code}</b> · {r.title}<small>{r.process} · {r.revision}</small></>}
                    columns={[
                        { label: 'Obrigados', align: 'center', render: (r) => r.obligated },
                        { label: 'Leram', align: 'center', render: (r) => r.read },
                        { label: 'Pendentes', align: 'center', render: (r) => (r.pending ? <span className="q36-late">{r.pending}</span> : 0) },
                        { label: 'Ciência', width: '18%', render: (r) => <PctBar pct={r.pct} /> },
                    ]} />
            ) : (
                <section className="q36-card q36-scroll">
                    <table className="q36-tablelike"><thead><tr><th>Pessoa</th><th>Pendentes</th><th>Obrigada em</th><th>Cumprimento</th></tr></thead>
                        <tbody>{people.map((p) => (
                            <tr key={p.id} tabIndex={0} style={{ cursor: 'pointer' }} onClick={() => setPerson(p)} onKeyDown={(e) => e.key === 'Enter' && setPerson(p)}>
                                <td><b>{p.name}</b></td><td>{p.pending ? <span className="q36-late">{p.pending}</span> : 0}</td><td>{p.total} documentos</td><td><PctBar pct={p.total ? (100 * (p.total - p.pending)) / p.total : null} /></td></tr>
                        ))}{!people.length ? <tr><td colSpan={4} className="q36-muted">Ninguém neste filtro.</td></tr> : null}</tbody></table>
                </section>
            )}
            <Drawer open={!!person} title={person?.name ?? ''} color="#7048e8" onClose={() => setPerson(null)}>
                {person ? (
                    <>
                        <Stats items={[['Obrigada em', person.total], ['Pendentes', person.pending], ['Em dia', person.total - person.pending]]} />
                        {person.docs.map((d) => <Item key={d.id} href={pageUrl(endpoint, 'documento', `id=${d.id}`)} title={`${d.code} · ${d.title}`} sub={`${d.revision}${d.since ? ` · desde ${d.since.split('-').reverse().join('/')}` : ''}`} color="#f08c00" />)}
                        {!person.docs.length ? <div className="q36-muted">Sem pendências.</div> : null}
                    </>
                ) : null}
            </Drawer>
        </div>
    );
}
