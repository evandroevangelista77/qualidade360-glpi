import { Plus, Save, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { postJson } from '../shared/api';
import { Avatar, Notice, Tag } from '../shared/Parts';
import { Status } from '../shared/Status';
import { Titulo } from '../shared/Titulo';
import { VERSION, type AreaRow, type CadastrosData, type Opt, type ProcessRow } from '../shared/types';
import { useData } from '../shared/useData';

function Pick({ label, value, options, blank, onChange }: { label: string; value: string; options: Opt[]; blank: string; onChange: (v: string) => void }) {
    return <label className="q36-field"><span className="q36-field-label">{label}</span>
        <select className="form-select" value={value} onChange={(e) => onChange(e.target.value)}><option value="">{blank}</option>{options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}</select></label>;
}

export function ProcessosApp({ endpoint }: { endpoint: string }) {
    const { data, error, reload } = useData<CadastrosData>(`${endpoint}?op=cadastros`, VERSION);
    const [area, setArea] = useState<Partial<AreaRow> | null>(null);
    const [proc, setProc] = useState<Partial<ProcessRow> | null>(null);
    const [msg, setMsg] = useState<{ text: string; error?: boolean }>({ text: '' });
    if (!data) return <Status error={error} />;
    const run = async (payload: Record<string, unknown>, ok: string, done: () => void) => {
        try { await postJson(endpoint, payload); setMsg({ text: ok }); done(); reload(); } catch (e) { setMsg({ text: (e as Error).message, error: true }); }
    };
    const saveArea = (e: FormEvent) => { e.preventDefault(); area && run({ op: 'area_save', id: area.id ?? 0, name: area.name, groups_id: area.groupId ?? 0, users_id_owner: area.ownerId ?? 0, is_active: area.active === false ? 0 : 1 }, 'Área salva.', () => setArea(null)); };
    const saveProc = (e: FormEvent) => { e.preventDefault(); proc && run({ op: 'process_save', id: proc.id ?? 0, name: proc.name, code: proc.code ?? '', areas_id: proc.areaId ?? 0, users_id_owner: proc.ownerId ?? 0, description: proc.description ?? '', is_active: proc.active === false ? 0 : 1 }, 'Processo salvo.', () => setProc(null)); };
    const auto = data.areas.filter((a) => a.source === 'auto').length + data.processes.filter((p) => p.source === 'auto').length;
    return (
        <div className="q36">
            <Titulo title="Processos e áreas" subtitle="Como a empresa organiza o sistema de gestão: cada documento pertence a um processo, e cada processo a uma área." />
            <Notice text={msg.text} error={msg.error} />
            {auto ? <div className="q36-todo">{auto} cadastro(s) foram criados automaticamente (pastas do SharePoint) e aguardam a sua revisão: ajuste nomes, defina donos e vincule cada área a um grupo do GLPI para cobrar ciência por área.</div> : null}
            <section className="q36-card q36-scroll">
                <div className="q36-line"><h3 className="q36-card-title q36-grow">Áreas</h3>{data.canConfig ? <button type="button" className="btn btn-sm btn-primary" onClick={() => setArea({ active: true })}><Plus size={14} className="me-1" />Nova área</button> : null}</div>
                <table className="q36-tablelike"><thead><tr><th>Área</th><th>Grupo do GLPI</th><th>Dono</th><th>Processos</th><th>Documentos</th><th>Origem</th><th></th></tr></thead>
                    <tbody>{data.areas.map((a) => (
                        <tr key={a.id}><td><b>{a.name}</b>{a.active ? null : <small className="d-block q36-muted">inativa</small>}</td><td>{a.group || <span className="q36-muted">sem vínculo</span>}</td><td><Avatar person={a.owner} /></td><td>{a.processes}</td><td>{a.docs}</td>
                            <td><Tag label={a.source === 'auto' ? 'Automática' : 'Manual'} color={a.source === 'auto' ? '#f08c00' : '#2f9e44'} /></td>
                            <td className="q36-row-actions">{data.canConfig ? <><button type="button" className="btn btn-sm btn-outline-secondary" onClick={() => setArea(a)}>Editar</button>
                                <button type="button" className="btn btn-sm btn-outline-danger" aria-label={`Excluir ${a.name}`} onClick={() => window.confirm(`Excluir a área ${a.name}?`) && run({ op: 'area_delete', id: a.id }, 'Área excluída.', () => undefined)}><Trash2 size={14} /></button></> : null}</td></tr>
                    ))}</tbody></table>
                {area ? (
                    <form className="q36-form mt-3" onSubmit={saveArea}>
                        <label className="q36-field q36-span-2"><span className="q36-field-label">Nome da área</span><input className="form-control" required value={area.name ?? ''} onChange={(e) => setArea({ ...area, name: e.target.value })} /></label>
                        <Pick label="Grupo do GLPI" value={String(area.groupId || '')} options={data.options.groups} blank="Sem vínculo" onChange={(v) => setArea({ ...area, groupId: Number(v) })} />
                        <Pick label="Dono da área" value={String(area.ownerId || '')} options={data.options.users} blank="Sem dono" onChange={(v) => setArea({ ...area, ownerId: Number(v) })} />
                        <label className="q36-field"><span className="q36-field-label">Situação</span><span className="form-check"><input type="checkbox" className="form-check-input" checked={area.active !== false} onChange={(e) => setArea({ ...area, active: e.target.checked })} /> <span>Ativa</span></span></label>
                        <div className="q36-actions"><button className="btn btn-primary" type="submit"><Save size={16} className="me-1" />Salvar</button><button type="button" className="btn btn-outline-secondary" onClick={() => setArea(null)}>Cancelar</button></div>
                    </form>
                ) : null}
            </section>
            <section className="q36-card q36-scroll">
                <div className="q36-line"><h3 className="q36-card-title q36-grow">Processos</h3>{data.canConfig ? <button type="button" className="btn btn-sm btn-primary" onClick={() => setProc({ active: true })}><Plus size={14} className="me-1" />Novo processo</button> : null}</div>
                <table className="q36-tablelike"><thead><tr><th>Processo</th><th>Área</th><th>Dono</th><th>Documentos</th><th>Origem</th><th></th></tr></thead>
                    <tbody>{data.processes.map((p) => (
                        <tr key={p.id}><td><b>{p.code ? `${p.code} · ` : ''}{p.name}</b>{p.description ? <small className="d-block q36-muted">{p.description}</small> : null}</td><td>{p.area}</td><td><Avatar person={p.owner} /></td><td>{p.docs}</td>
                            <td><Tag label={p.source === 'auto' ? 'Automático' : 'Manual'} color={p.source === 'auto' ? '#f08c00' : '#2f9e44'} /></td>
                            <td className="q36-row-actions">{data.canConfig ? <><button type="button" className="btn btn-sm btn-outline-secondary" onClick={() => setProc(p)}>Editar</button>
                                <button type="button" className="btn btn-sm btn-outline-danger" aria-label={`Excluir ${p.name}`} onClick={() => window.confirm(`Excluir o processo ${p.name}?`) && run({ op: 'process_delete', id: p.id }, 'Processo excluído.', () => undefined)}><Trash2 size={14} /></button></> : null}</td></tr>
                    ))}{!data.processes.length ? <tr><td colSpan={6} className="q36-muted">Nenhum processo ainda. Eles são criados na importação ou aqui.</td></tr> : null}</tbody></table>
                {proc ? (
                    <form className="q36-form mt-3" onSubmit={saveProc}>
                        <label className="q36-field"><span className="q36-field-label">Código</span><input className="form-control" value={proc.code ?? ''} onChange={(e) => setProc({ ...proc, code: e.target.value })} /></label>
                        <label className="q36-field q36-span-2"><span className="q36-field-label">Nome do processo</span><input className="form-control" required value={proc.name ?? ''} onChange={(e) => setProc({ ...proc, name: e.target.value })} /></label>
                        <Pick label="Área" value={String(proc.areaId || '')} options={data.options.areas} blank="Sem área" onChange={(v) => setProc({ ...proc, areaId: Number(v) })} />
                        <Pick label="Dono do processo" value={String(proc.ownerId || '')} options={data.options.users} blank="Sem dono" onChange={(v) => setProc({ ...proc, ownerId: Number(v) })} />
                        <label className="q36-field q36-span-2"><span className="q36-field-label">Descrição</span><input className="form-control" value={proc.description ?? ''} onChange={(e) => setProc({ ...proc, description: e.target.value })} /></label>
                        <label className="q36-field"><span className="q36-field-label">Situação</span><span className="form-check"><input type="checkbox" className="form-check-input" checked={proc.active !== false} onChange={(e) => setProc({ ...proc, active: e.target.checked })} /> <span>Ativo</span></span></label>
                        <div className="q36-actions"><button className="btn btn-primary" type="submit"><Save size={16} className="me-1" />Salvar</button><button type="button" className="btn btn-outline-secondary" onClick={() => setProc(null)}>Cancelar</button></div>
                    </form>
                ) : null}
            </section>
        </div>
    );
}
