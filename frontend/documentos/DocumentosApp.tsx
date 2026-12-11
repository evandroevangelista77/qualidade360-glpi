import { Plus } from 'lucide-react';
import { useState } from 'react';
import { PctBar, ReviewTag } from '../shared/DocParts';
import { Drawer } from '../shared/Drawer';
import { Filters, NONE, SearchField, pick, unpick, withAll } from '../shared/Filters';
import { MainTable } from '../shared/MainTable';
import { Avatar, Notice, Stats, Tag } from '../shared/Parts';
import { Select } from '../shared/Select';
import { Status } from '../shared/Status';
import { Titulo } from '../shared/Titulo';
import { day } from '../shared/format';
import { groupRows, hueColor, pageUrl } from '../shared/logic';
import { VERSION, type DocRow, type DocumentosData } from '../shared/types';
import { postJson } from '../shared/api';
import { useData } from '../shared/useData';
import { useFilters } from '../shared/useFilters';

const FIELDS = ['q', 'type', 'status', 'area', 'process', 'review', 'pending', 'group'] as const;
type F = Record<(typeof FIELDS)[number], string>;

export function DocumentosApp({ endpoint }: { endpoint: string }) {
    const f = useFilters<F>([...FIELDS]);
    const { data, error, reload } = useData<DocumentosData>(`${endpoint}?op=documentos&${f.query}`, VERSION);
    const [open, setOpen] = useState<DocRow | null>(null);
    const [msg, setMsg] = useState('');
    if (!data) return <Status error={error} />;
    const group = f.draft.group || 'area';
    const keyOf = (r: DocRow) => (group === 'type' ? r.typeLabel : group === 'status' ? r.statusLabel : group === 'process' ? r.process : r.area);
    const colorOf = (k: string) => (group === 'type' ? data.rows.find((r) => r.typeLabel === k)?.typeColor ?? '#868e96' : group === 'status' ? data.rows.find((r) => r.statusLabel === k)?.statusColor ?? '#868e96' : hueColor(k));
    const ack = async (r: DocRow) => {
        try { await postJson(endpoint, { op: 'ack', id: r.id }); setMsg(`Ciência registrada em ${r.code}.`); setOpen(null); reload(); }
        catch (e) { setMsg((e as Error).message); }
    };
    return (
        <div className="q36">
            <Titulo title="Documentos" subtitle="Lista mestra: políticas, procedimentos, instruções, formulários e planos."
                actions={data.canCreate ? <a className="btn btn-primary" href={pageUrl(endpoint, 'documento')}><Plus size={16} className="me-1" />Novo documento</a> : undefined} />
            <Filters onSubmit={f.submit} onClear={() => f.apply({ q: '', type: '', status: '', area: '', process: '', review: '', pending: '', group: '' })}>
                <SearchField value={f.draft.q} placeholder="Código, título, processo ou texto do documento" onChange={(v) => f.set('q', v)} />
                <Select label="Tipo" value={pick(f.draft.type)} options={withAll('Todos', data.options.types)} onChange={(v) => f.set('type', unpick(v))} />
                <Select label="Área" value={pick(f.draft.area)} options={withAll('Todas', data.options.areas)} onChange={(v) => f.set('area', unpick(v))} />
                <Select label="Processo" value={pick(f.draft.process)} options={withAll('Todos', data.options.processes)} onChange={(v) => f.set('process', unpick(v))} />
                <Select label="Situação" value={pick(f.draft.status)} options={withAll('Todas', data.options.statuses)} onChange={(v) => f.set('status', unpick(v))} />
                <Select label="Revisão" value={pick(f.draft.review)} options={withAll('Todas', data.options.reviews)} onChange={(v) => f.set('review', unpick(v))} />
                <Select label="Agrupar por" value={f.draft.group || 'area'} options={[{ value: 'area', label: 'Área' }, { value: 'process', label: 'Processo' }, { value: 'type', label: 'Tipo' }, { value: 'status', label: 'Situação' }]}
                    onChange={(v) => f.set('group', v === NONE ? '' : v)} />
                <label className="q36-field"><span className="q36-field-label">Ciência</span>
                    <span className="form-check"><input type="checkbox" className="form-check-input" checked={f.draft.pending === '1'} onChange={(e) => f.set('pending', e.target.checked ? '1' : '')} /> <span>Só com pendência</span></span>
                </label>
            </Filters>
            <Notice text={msg} />
            <MainTable<DocRow>
                nameLabel="Documento" empty="Nenhum documento encontrado com esses filtros."
                groups={groupRows(data.rows, keyOf, colorOf)} rowKey={(r) => r.id} onOpen={setOpen}
                name={(r) => <><b>{r.code}</b> · {r.title}<small>{r.process} · {r.typeLabel}</small>{r.snippet ? <small className="q36-snippet">No texto: {r.snippet}</small> : null}</>}
                columns={[
                    { label: 'Revisão', align: 'center', render: (r) => r.revision || '—' },
                    { label: 'Dono', align: 'center', render: (r) => <Avatar person={r.owner} /> },
                    { label: 'Próxima revisão', align: 'center', render: (r) => <span className={r.review === 'vencido' ? 'q36-late' : undefined}>{r.nextReview ? day(r.nextReview) : '—'}</span> },
                    { label: 'Ciência', width: '14%', render: (r) => (r.status === 'vigente' && r.requiresAck ? <PctBar pct={r.pct} label={`${r.read} de ${r.obligated}`} /> : <span className="q36-muted">—</span>) },
                    { label: 'Situação', width: '10%', render: (r) => <Tag label={r.statusLabel} color={r.statusColor} /> },
                ]}
            />
            <Drawer open={!!open} title={open ? `${open.code} · ${open.title}` : ''} color={open?.statusColor ?? '#2f9e44'} onClose={() => setOpen(null)}>
                {open ? (
                    <>
                        <Stats items={[['Revisão', open.revision || '—'], ['Obrigados', open.obligated], ['Pendentes', open.pending]]} />
                        <div className="q36-tags"><Tag label={open.statusLabel} color={open.statusColor} /><Tag label={open.typeLabel} color={open.typeColor} /><ReviewTag row={open} /></div>
                        <div className="q36-muted">{open.area} · {open.process}</div>
                        {open.mePending ? <div className="q36-todo">Você ainda não deu ciência desta revisão.</div> : null}
                        <a className="btn btn-primary" href={pageUrl(endpoint, 'documento', `id=${open.id}`)}>Abrir ficha</a>
                        {open.mePending ? <button type="button" className="btn btn-outline-primary" onClick={() => ack(open)}>Li e compreendi</button> : null}
                    </>
                ) : null}
            </Drawer>
        </div>
    );
}
