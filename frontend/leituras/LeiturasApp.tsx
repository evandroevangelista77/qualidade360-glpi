import { CheckCheck, ExternalLink } from 'lucide-react';
import { useState } from 'react';
import { postJson } from '../shared/api';
import { ReviewTag } from '../shared/DocParts';
import { MainTable } from '../shared/MainTable';
import { Notice, Tag } from '../shared/Parts';
import { Status } from '../shared/Status';
import { Titulo } from '../shared/Titulo';
import { day, shortDateTime } from '../shared/format';
import { groupRows, hueColor, pageUrl } from '../shared/logic';
import { VERSION, type DocRow, type LeiturasData } from '../shared/types';
import { useData } from '../shared/useData';

export function LeiturasApp({ endpoint }: { endpoint: string }) {
    const { data, error, reload } = useData<LeiturasData>(`${endpoint}?op=leituras`, VERSION);
    const [picked, setPicked] = useState<number[]>([]);
    const [msg, setMsg] = useState<{ text: string; error?: boolean }>({ text: '' });
    if (!data) return <Status error={error} />;
    const confirm = async (ids: number[]) => {
        try {
            const r = await postJson<{ count: number }>(endpoint, { op: 'ack_many', ids });
            setMsg({ text: `${r.count} ciência(s) registrada(s).` }); setPicked([]); reload();
        } catch (e) { setMsg({ text: (e as Error).message, error: true }); }
    };
    const toggle = (id: number) => setPicked(picked.includes(id) ? picked.filter((x) => x !== id) : [...picked, id]);
    return (
        <div className="q36">
            <Titulo title="Minhas leituras" subtitle="Documentos vigentes que exigem a sua ciência. Leia o documento e confirme."
                actions={data.todo.length ? <button type="button" className="btn btn-primary" disabled={!picked.length} onClick={() => window.confirm(`Confirmar que leu e compreendeu ${picked.length} documento(s)?`) && confirm(picked)}><CheckCheck size={16} className="me-1" />Dar ciência nos selecionados ({picked.length})</button> : undefined} />
            <Notice text={msg.text} error={msg.error} />
            {data.todo.length === 0 ? <div className="q36-card q36-ok" role="status">Nenhuma leitura pendente. Você está em dia.</div> : (
                <MainTable<DocRow>
                    nameLabel="Documento" empty="" groups={groupRows(data.todo, (r) => r.area, hueColor)} rowKey={(r) => r.id} onOpen={(r) => { window.location.href = pageUrl(endpoint, 'documento', `id=${r.id}`); }}
                    name={(r) => <><label className="form-check"><input type="checkbox" className="form-check-input" checked={picked.includes(r.id)} onChange={() => toggle(r.id)} aria-label={`Selecionar ${r.code}`} /> <b>{r.code}</b> · {r.title}</label><small>{r.process} · {r.typeLabel}</small></>}
                    columns={[
                        { label: 'Revisão', align: 'center', render: (r) => r.revision },
                        { label: 'Vigente desde', align: 'center', render: (r) => (r.effective ? day(r.effective) : '—') },
                        { label: 'Situação', align: 'center', render: (r) => <><Tag label="Falta a sua ciência" color="#f08c00" /><ReviewTag row={r} /></> },
                        { label: 'Ações', align: 'center', render: (r) => <span className="q36-row-actions"><a className="btn btn-sm btn-outline-secondary" href={pageUrl(endpoint, 'documento', `id=${r.id}`)}><ExternalLink size={14} className="me-1" />Abrir</a>
                            <button type="button" className="btn btn-sm btn-primary" onClick={() => confirm([r.id])}>Li e compreendi</button></span> },
                    ]}
                />
            )}
            <section className="q36-card q36-scroll"><h3 className="q36-card-title">Já dei ciência</h3>
                <table className="q36-tablelike"><thead><tr><th>Documento</th><th>Área</th><th>Revisão lida</th><th>Quando</th><th></th></tr></thead>
                    <tbody>{data.done.map((d, i) => (
                        <tr key={i}><td><a href={pageUrl(endpoint, 'documento', `id=${d.id}`)}>{d.code} · {d.title}</a></td><td>{d.area}</td><td>{d.revision}</td><td>{shortDateTime(d.readAt)}</td>
                            <td>{d.current ? <Tag label="Vigente" color="#2f9e44" /> : <Tag label="Nova revisão publicada" color="#f08c00" />}</td></tr>
                    ))}{!data.done.length ? <tr><td colSpan={5} className="q36-muted">Você ainda não registrou ciência.</td></tr> : null}</tbody></table>
            </section>
        </div>
    );
}
