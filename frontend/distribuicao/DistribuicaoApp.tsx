import { Save, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { TargetAdder } from '../documento/DocumentoApp';
import { postJson } from '../shared/api';
import { Notice, Tag } from '../shared/Parts';
import { Status } from '../shared/Status';
import { Titulo } from '../shared/Titulo';
import { day } from '../shared/format';
import { pageUrl } from '../shared/logic';
import { VERSION, type Opt, type TargetRule } from '../shared/types';
import { useData } from '../shared/useData';

type Rule = { id: number; name: string; areaId: number; area: string; docType: string; type: string; entityId: number; entity: string; kind: string; refId: number; audience: string; active: boolean; people: number };
type Recent = { id: number; code: string; title: string; revision: string; area: string; effective: string | null; obligated: number; read: number; pending: number; pct: number | null; rules: number };
type Data = {
    version: 1; rules: Rule[]; recent: Recent[]; settings: { ackDays: number; notifyNew: boolean; escalate: boolean; escalationsActive: boolean };
    options: { areas: Opt[]; types: Opt[]; entities: Opt[]; kinds: Opt[] };
};

export function DistribuicaoApp({ endpoint }: { endpoint: string }) {
    const { data, error, reload } = useData<Data>(`${endpoint}?op=distribuicao`, VERSION);
    const [msg, setMsg] = useState<{ text: string; error?: boolean }>({ text: '' });
    const [set, setSet] = useState<{ ack_days: string; notify_new: boolean; escalate: boolean } | null>(null);
    const [f, setF] = useState({ name: '', areas_id: '', doc_type: '', entities_id: '', target: null as TargetRule | null });
    if (!data) return <Status error={error} />;
    const s = set ?? { ack_days: String(data.settings.ackDays), notify_new: data.settings.notifyNew, escalate: data.settings.escalate };
    const run = async (payload: Record<string, unknown>, ok: string, after?: () => void) => {
        try { await postJson(endpoint, payload); setMsg({ text: ok }); after?.(); reload(); } catch (e) { setMsg({ text: (e as Error).message, error: true }); }
    };
    return (
        <div className="q36">
            <Titulo title="Distribuição de documentos" subtitle="Quando um documento novo entra na base: quem deve ler, o aviso à área pelo Escalations e a medição da leitura." />
            <Notice text={msg.text} error={msg.error} />
            <section className="q36-card"><h3 className="q36-card-title">Prazo e aviso</h3>
                <form className="q36-filters" onSubmit={(e) => { e.preventDefault(); run({ op: 'dist_settings', ...s }, 'Configuração salva.', () => setSet(null)); }}>
                    <label className="q36-field"><span className="q36-field-label">Prazo para ler (dias após publicar)</span><input type="number" min={1} max={365} className="form-control" value={s.ack_days} onChange={(e) => setSet({ ...s, ack_days: e.target.value })} /></label>
                    <label className="q36-field"><span className="q36-field-label">Avisar a área quando entrar documento novo</span>
                        <select className="form-select" value={s.notify_new ? '1' : '0'} onChange={(e) => setSet({ ...s, notify_new: e.target.value === '1' })}><option value="1">Sim (pop-up pelo Escalations)</option><option value="0">Não</option></select></label>
                    <label className="q36-field"><span className="q36-field-label">Enviar ao Escalations (acompanha a leitura até o prazo)</span>
                        <select className="form-select" value={s.escalate ? '1' : '0'} onChange={(e) => setSet({ ...s, escalate: e.target.value === '1' })}><option value="1">Sim</option><option value="0">Não</option></select></label>
                    <button type="submit" className="btn btn-primary"><Save size={16} className="me-1" />Salvar</button>
                </form>
                {!data.settings.escalationsActive ? <p className="q36-muted mt-2 mb-0">O plugin Escalations não está ativo ou o envio está desligado: sem ele, os obrigados são definidos mas ninguém é avisado nem cobrado.</p> : null}
            </section>

            <section className="q36-card q36-scroll"><h3 className="q36-card-title">Regras: quem deve ler o documento novo</h3>
                <p className="q36-muted">Ao publicar um documento (ou nova revisão), as regras que combinam com a área, o tipo e a entidade dele passam a ser os obrigados. O público pode ser pessoa, grupo, perfil, cargo, entidade ou os membros da área.</p>
                <table className="q36-tablelike"><thead><tr><th>Regra</th><th>Área</th><th>Tipo</th><th>Entidade</th><th>Quem deve ler</th><th>Pessoas</th><th>Situação</th><th></th></tr></thead>
                    <tbody>{data.rules.map((r) => <tr key={r.id}><td><b>{r.name}</b></td><td>{r.area}</td><td>{r.type}</td><td>{r.entity}</td><td>{r.audience}</td><td>{r.people}</td>
                        <td><button type="button" className="btn btn-sm btn-link p-0" onClick={() => run({ op: 'dist_save', id: r.id, name: r.name, areas_id: r.areaId, doc_type: r.docType, entities_id: r.entityId, kind: r.kind, ref_id: r.refId, is_active: r.active ? 0 : 1 }, 'Regra atualizada.')}><Tag label={r.active ? 'Ativa' : 'Desligada'} color={r.active ? '#2f9e44' : '#868e96'} /></button></td>
                        <td><button type="button" className="btn btn-sm btn-outline-danger" aria-label="Excluir regra" onClick={() => window.confirm(`Excluir a regra ${r.name}?`) && run({ op: 'dist_delete', id: r.id }, 'Regra excluída.')}><Trash2 size={14} /></button></td></tr>)}
                        {!data.rules.length ? <tr><td colSpan={8} className="q36-muted">Nenhuma regra. Sem regra, o documento novo só tem os obrigados definidos à mão.</td></tr> : null}</tbody></table>

                <h4 className="mt-3">Nova regra</h4>
                <form onSubmit={(e) => { e.preventDefault(); if (!f.target) { setMsg({ text: 'Adicione quem deve ler.', error: true }); return; } run({ op: 'dist_save', name: f.name, areas_id: f.areas_id, doc_type: f.doc_type, entities_id: f.entities_id, kind: f.target.kind, ref_id: f.target.refId }, 'Regra criada.', () => setF({ name: '', areas_id: '', doc_type: '', entities_id: '', target: null })); }}>
                    <div className="q36-filters">
                        <label className="q36-field"><span className="q36-field-label">Nome</span><input className="form-control" value={f.name} onChange={(e) => setF({ ...f, name: e.target.value })} placeholder="Ex.: Procedimentos de TI" /></label>
                        <label className="q36-field"><span className="q36-field-label">Área do documento</span><select className="form-select" value={f.areas_id} onChange={(e) => setF({ ...f, areas_id: e.target.value })}><option value="">Qualquer área</option>{data.options.areas.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}</select></label>
                        <label className="q36-field"><span className="q36-field-label">Tipo</span><select className="form-select" value={f.doc_type} onChange={(e) => setF({ ...f, doc_type: e.target.value })}><option value="">Qualquer tipo</option>{data.options.types.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}</select></label>
                        <label className="q36-field"><span className="q36-field-label">Entidade</span><select className="form-select" value={f.entities_id} onChange={(e) => setF({ ...f, entities_id: e.target.value })}><option value="">Qualquer entidade</option>{data.options.entities.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}</select></label>
                    </div>
                    <TargetAdder endpoint={endpoint} kinds={data.options.kinds} onAdd={(t) => setF({ ...f, target: t })} />
                    <div className="q36-actions mt-2">{f.target ? <span className="q36-chip">{f.target.label}</span> : <span className="q36-muted">Escolha o público acima e clique em "Adicionar regra" para defini-lo.</span>}
                        <button type="submit" className="btn btn-primary" disabled={!f.target}><Save size={16} className="me-1" />Criar regra</button></div>
                </form>
            </section>

            <section className="q36-card q36-scroll"><h3 className="q36-card-title">Documentos novos (últimos 60 dias) e a leitura</h3>
                <table className="q36-tablelike"><thead><tr><th>Documento</th><th>Área</th><th>Vigência</th><th>Obrigados</th><th>Leram</th><th>Pendentes</th><th>Leitura</th></tr></thead>
                    <tbody>{data.recent.map((d) => <tr key={d.id}><td><a href={pageUrl(endpoint, 'documento', `id=${d.id}`)}><b>{d.code}</b></a> · {d.title} <span className="q36-muted">{d.revision}</span></td><td>{d.area}</td><td>{d.effective ? day(d.effective) : '—'}</td>
                        <td>{d.obligated || <span className="q36-muted">sem obrigados</span>}</td><td>{d.read}</td><td>{d.pending}</td><td>{d.pct === null ? '—' : `${d.pct}%`}</td></tr>)}
                        {!data.recent.length ? <tr><td colSpan={7} className="q36-muted">Nenhum documento publicado nos últimos 60 dias.</td></tr> : null}</tbody></table>
            </section>
        </div>
    );
}
