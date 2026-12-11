import { ExternalLink, Save, Trash2, X } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { getJson, postForm, postJson } from '../shared/api';
import { PctBar, ReviewTag } from '../shared/DocParts';
import { Notice, Stats, Tag } from '../shared/Parts';
import { ClausePicker } from '../shared/ClausePicker';
import { Status } from '../shared/Status';
import { Titulo } from '../shared/Titulo';
import { day, shortDateTime } from '../shared/format';
import { pageUrl } from '../shared/logic';
import { VERSION, type DocumentoData, type Opt, type TargetRule } from '../shared/types';
import { useData } from '../shared/useData';

type Form = { code: string; title: string; doc_type: string; areas_id: string; processes_id: string; users_id_owner: string; users_id_approver: string; review_months: string; requires_ack: boolean; notes: string; clauses: string[] };
const TABS = [['geral', 'Visão geral'], ['revisoes', 'Revisões'], ['conteudo', 'Conteúdo'], ['ciencia', 'Obrigados e ciência'], ['historico', 'Histórico']] as const;

function Select({ label, value, options, onChange, blank }: { label: string; value: string; options: Opt[]; onChange: (v: string) => void; blank?: string }) {
    return (
        <label className="q36-field"><span className="q36-field-label">{label}</span>
            <select className="form-select" value={value} onChange={(e) => onChange(e.target.value)}>
                {blank !== undefined ? <option value="">{blank}</option> : null}
                {options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
            </select>
        </label>
    );
}

export function DocumentoApp({ endpoint, id }: { endpoint: string; id: number }) {
    const { data, error, reload } = useData<DocumentoData>(`${endpoint}?op=documento&id=${id}`, VERSION);
    const [tab, setTab] = useState<(typeof TABS)[number][0]>('geral');
    const [msg, setMsg] = useState<{ text: string; error?: boolean }>({ text: '' });
    const [form, setForm] = useState<Form | null>(null);
    const [rules, setRules] = useState<TargetRule[] | null>(null);
    const [filter, setFilter] = useState('');
    if (!data) return <Status error={error} />;
    if (!data.options || (!data.doc && !data.canEdit)) return <div className="q36"><Notice error text="Você não tem permissão para criar documentos." /></div>;
    const doc = data.doc;
    const opts = data.options;
    const f: Form = form ?? {
        code: doc?.code ?? '', title: doc?.title ?? '', doc_type: doc?.type ?? 'procedimento', areas_id: String(doc?.areaId || ''), processes_id: String(doc?.processId || ''),
        users_id_owner: String(doc?.ownerId || data.defaults?.ownerId || ''), users_id_approver: String(doc?.approverId || ''), review_months: String(doc?.reviewMonths ?? data.defaults?.reviewMonths ?? 12),
        requires_ack: doc?.requiresAck ?? true, notes: doc?.notes ?? '', clauses: doc?.clauses ?? [],
    };
    const set = <K extends keyof Form>(k: K, v: Form[K]) => setForm({ ...f, [k]: v });
    const run = async (work: () => Promise<unknown>, ok: string) => {
        try { await work(); setMsg({ text: ok }); reload(); } catch (e) { setMsg({ text: (e as Error).message, error: true }); }
    };
    const save = async (e: FormEvent) => {
        e.preventDefault();
        try {
            const r = await postJson<{ id: number }>(endpoint, { op: 'doc_save', id: doc?.id ?? 0, ...f, requires_ack: f.requires_ack ? 1 : 0 });
            if (!doc) { window.location.href = pageUrl(endpoint, 'documento', `id=${r.id}`); return; }
            setForm(null); setMsg({ text: 'Dados salvos.' }); reload();
        } catch (er) { setMsg({ text: (er as Error).message, error: true }); }
    };
    const readable = doc?.status === 'vigente';
    const targets = rules ?? data.targets ?? [];
    return (
        <div className="q36">
            <Titulo title={doc ? `${doc.code} · ${doc.title}` : 'Novo documento'}
                subtitle={doc ? `${doc.typeLabel} · ${doc.area} · ${doc.process}` : 'Cadastre o documento em rascunho; a publicação da revisão vem depois.'}
                actions={<><a className="btn btn-outline-secondary" href={pageUrl(endpoint, 'documentos')}>Voltar à lista</a>
                    {doc?.hasFile ? <a className="btn btn-outline-primary" target="_blank" rel="noreferrer" href={pageUrl(endpoint, 'arquivo', `rev=${doc.revisionId}`)}><ExternalLink size={16} className="me-1" />Abrir documento</a> : null}</>} />
            <Notice text={msg.text} error={msg.error} />
            {doc && readable && data.me ? (
                <section className={`q36-card q36-banner${data.me.pending ? '' : ' q36-done'}`}>
                    <div>
                        <b>{data.me.pending ? 'Você ainda não deu ciência desta revisão.' : data.me.doneAt ? `Ciência registrada em ${shortDateTime(data.me.doneAt)}.` : 'Você não está entre os obrigados deste documento.'}</b>
                        <div className="q36-muted">{doc.revision} · vigente desde {doc.effective ? day(doc.effective) : '—'}</div>
                    </div>
                    {data.me.pending || !data.me.doneAt ? <button type="button" className="btn btn-primary" onClick={() => run(() => postJson(endpoint, { op: 'ack', id: doc.id }), 'Ciência registrada.')}>Li e compreendi</button> : null}
                </section>
            ) : null}
            {doc ? <div className="q36-tabs" role="tablist">{TABS.map(([k, label]) => <button key={k} type="button" role="tab" aria-selected={tab === k} onClick={() => setTab(k)}>{label}</button>)}</div> : null}

            {(!doc || tab === 'geral') ? (
                <>
                    {doc ? (
                        <section className="q36-grid q36-grid-4">
                            <div className="q36-card"><small className="q36-muted">Situação</small><div><Tag label={doc.statusLabel} color={doc.statusColor} /></div></div>
                            <div className="q36-card"><small className="q36-muted">Revisão vigente</small><b>{doc.revision || '—'}</b><div><ReviewTag row={doc} /></div></div>
                            <div className="q36-card"><small className="q36-muted">Próxima revisão</small><b className={doc.review === 'vencido' ? 'q36-late' : undefined}>{doc.nextReview ? day(doc.nextReview) : '—'}</b></div>
                            <div className="q36-card"><small className="q36-muted">Ciência</small>{doc.requiresAck ? <PctBar pct={doc.pct} label={`${doc.read} de ${doc.obligated}`} /> : <span>Não exigida</span>}</div>
                        </section>
                    ) : null}
                    <form className="q36-card" onSubmit={save}>
                        <h3 className="q36-card-title">Dados do documento</h3>
                        <fieldset disabled={!data.canEdit} className="q36-form">
                            <label className="q36-field"><span className="q36-field-label">Código</span><input className="form-control" value={f.code} placeholder="Ex.: 2.304 (vazio = automático)" onChange={(e) => set('code', e.target.value)} /></label>
                            <label className="q36-field q36-span-2"><span className="q36-field-label">Título</span><input className="form-control" required value={f.title} onChange={(e) => set('title', e.target.value)} /></label>
                            <Select label="Tipo" value={f.doc_type} options={opts.types} onChange={(v) => set('doc_type', v)} />
                            <Select label="Área" value={f.areas_id} options={opts.areas} blank="Sem área" onChange={(v) => set('areas_id', v)} />
                            <Select label="Processo" value={f.processes_id} options={opts.processes} blank="Sem processo" onChange={(v) => set('processes_id', v)} />
                            <Select label="Dono (elabora e mantém)" value={f.users_id_owner} options={opts.users} blank="Sem dono" onChange={(v) => set('users_id_owner', v)} />
                            <Select label="Aprovador" value={f.users_id_approver} options={opts.users} blank="Sem aprovador" onChange={(v) => set('users_id_approver', v)} />
                            <label className="q36-field"><span className="q36-field-label">Revisar a cada (meses)</span><input type="number" min={0} className="form-control" value={f.review_months} onChange={(e) => set('review_months', e.target.value)} /></label>
                            <label className="q36-field"><span className="q36-field-label">Ciência</span><span className="form-check"><input type="checkbox" className="form-check-input" checked={f.requires_ack} onChange={(e) => set('requires_ack', e.target.checked)} /> <span>Exige ciência dos obrigados</span></span></label>
                            <ClausePicker label="Requisitos da norma que este documento atende (ISO/IEC 20000-1)" options={data.options?.clauses ?? []} value={f.clauses} onChange={(v) => set('clauses', v)} />
                            <label className="q36-field q36-span-all"><span className="q36-field-label">Observações</span><textarea className="form-control" rows={2} value={f.notes} onChange={(e) => set('notes', e.target.value)} /></label>
                        </fieldset>
                        {doc && !doc.owner ? <div className="q36-todo mt-2">Falta definir o dono deste documento.</div> : null}
                        {data.canEdit ? <div className="q36-actions mt-3"><button type="submit" className="btn btn-primary"><Save size={16} className="me-1" />{doc ? 'Salvar' : 'Criar documento'}</button>
                            {doc && data.canDelete && doc.status === 'rascunho' ? <button type="button" className="btn btn-outline-danger" onClick={() => window.confirm('Excluir este rascunho?') && run(async () => { await postJson(endpoint, { op: 'doc_purge', id: doc.id }); window.location.href = pageUrl(endpoint, 'documentos'); }, 'Excluído.')}><Trash2 size={16} className="me-1" />Excluir rascunho</button> : null}</div> : null}
                        {doc?.sourceRef ? <div className="q36-muted mt-2">Origem: {doc.source} · <a href={doc.sourceRef} target="_blank" rel="noreferrer">{doc.sourceRef}</a></div> : null}
                    </form>
                </>
            ) : null}

            {doc && tab === 'revisoes' ? (
                <>
                    {data.canPublish ? <PublishForm docId={doc.id} onSubmit={(fd) => run(() => postForm(endpoint, fd), 'Revisão publicada: a ciência recomeça para os obrigados.')} last={data.revisions?.[0]?.label ?? ''} /> : null}
                    <section className="q36-card q36-scroll">
                        <h3 className="q36-card-title">Revisões</h3>
                        <table className="q36-tablelike"><thead><tr><th>Revisão</th><th>Vigência</th><th>Resumo da mudança</th><th>Arquivo</th><th>Publicada por</th><th>Leituras</th><th>Situação</th></tr></thead>
                            <tbody>{(data.revisions ?? []).map((r) => (
                                <tr key={r.id}><td><b>{r.label}</b></td><td>{r.effective ? day(r.effective) : '—'}</td><td>{r.summary || '—'}</td>
                                    <td>{r.file ? <a href={pageUrl(endpoint, 'arquivo', `rev=${r.id}`)} target="_blank" rel="noreferrer">{r.fileName}</a> : <span className="q36-muted">sem arquivo</span>}</td>
                                    <td>{r.by || '—'}<small className="d-block q36-muted">{shortDateTime(r.when)}</small></td><td>{r.reads}</td>
                                    <td><Tag label={r.status === 'vigente' ? 'Vigente' : 'Obsoleta'} color={r.status === 'vigente' ? '#2f9e44' : '#495057'} /></td></tr>
                            ))}{!data.revisions?.length ? <tr><td colSpan={7} className="q36-muted">Nenhuma revisão publicada.</td></tr> : null}</tbody></table>
                    </section>
                    {data.canPublish && doc.status !== 'obsoleto' ? <div className="q36-actions">
                        {doc.status === 'vigente' ? <button type="button" className="btn btn-outline-secondary" onClick={() => run(() => postJson(endpoint, { op: 'doc_status', id: doc.id, status: 'revisao' }), 'Documento marcado em revisão.')}>Marcar em revisão</button> : null}
                        <button type="button" className="btn btn-outline-danger" onClick={() => window.confirm('Tornar este documento obsoleto? Ele deixa de exigir ciência.') && run(() => postJson(endpoint, { op: 'doc_status', id: doc.id, status: 'obsoleto' }), 'Documento obsoleto.')}>Tornar obsoleto</button>
                    </div> : null}
                </>
            ) : null}

            {doc && tab === 'ciencia' ? (
                <>
                    <section className="q36-card">
                        <h3 className="q36-card-title">Quem deve dar ciência</h3>
                        <div className="q36-chips">
                            {targets.map((t, i) => <span key={`${t.kind}${t.refId}`} className="q36-chip">{t.label}{data.canEdit || data.canConfig ? <button type="button" aria-label="Remover regra" onClick={() => setRules(targets.filter((_, j) => j !== i))}><X size={13} /></button> : null}</span>)}
                            {!targets.length ? <span className="q36-muted">Ninguém indicado. Sem obrigados, o documento não cobra leitura.</span> : null}
                        </div>
                        {data.canEdit || data.canConfig ? <TargetAdder endpoint={endpoint} kinds={opts.kinds} onAdd={(t) => setRules([...targets.filter((x) => !(x.kind === t.kind && x.refId === t.refId)), t])} /> : null}
                        {rules ? <div className="q36-actions mt-2"><button type="button" className="btn btn-primary" onClick={() => run(async () => { await postJson(endpoint, { op: 'doc_targets', id: doc.id, rules: rules.map((r) => ({ kind: r.kind, ref_id: r.refId })) }); setRules(null); }, 'Obrigados salvos.')}>Salvar obrigados</button>
                            <button type="button" className="btn btn-outline-secondary" onClick={() => setRules(null)}>Descartar</button></div> : null}
                        <div className="q36-muted mt-2">Prazo para dar ciência depois da publicação: {opts.ackDays} dias (depois disso o Escalations avisa).</div>
                    </section>
                    {data.canAll ? (
                        <section className="q36-card q36-scroll">
                            <div className="q36-line"><h3 className="q36-card-title q36-grow">Registro de ciência da {doc.revision}</h3>
                                <select className="form-select q36-auto" aria-label="Filtrar situação" value={filter} onChange={(e) => setFilter(e.target.value)}><option value="">Todos</option><option value="pendente">Pendentes</option><option value="lido">Leram</option><option value="extra">Leram sem ser obrigados</option></select></div>
                            <Stats items={[['Obrigados', doc.obligated], ['Leram', doc.read], ['Pendentes', doc.pending]]} />
                            <table className="q36-tablelike mt-2"><thead><tr><th>Pessoa</th><th>Situação</th><th>Data e hora</th><th>IP</th><th>Como</th></tr></thead>
                                <tbody>{(data.people ?? []).filter((p) => !filter || p.status === filter).map((p) => (
                                    <tr key={p.id}><td>{p.name}</td><td><Tag label={p.status === 'lido' ? 'Leu' : p.status === 'extra' ? 'Leu (não obrigado)' : 'Pendente'} color={p.status === 'pendente' ? '#f08c00' : '#2f9e44'} /></td>
                                        <td>{p.readAt ? shortDateTime(p.readAt) : '—'}</td><td>{p.ip || '—'}</td><td>{p.method || '—'}</td></tr>
                                ))}</tbody></table>
                        </section>
                    ) : <Notice text="O registro nominal de ciência é de quem tem o direito “Ver a ciência de todos”." />}
                </>
            ) : null}

            {doc && tab === 'conteudo' ? <ContentView content={data.content} /> : null}

            {doc && tab === 'historico' ? (
                <section className="q36-card q36-scroll"><h3 className="q36-card-title">Histórico (trilha encadeada)</h3>
                    <table className="q36-tablelike"><thead><tr><th>Quando</th><th>Quem</th><th>O quê</th><th>Detalhe</th></tr></thead>
                        <tbody>{(data.history ?? []).map((h, i) => <tr key={i}><td>{shortDateTime(h.when)}</td><td>{h.who || 'Sistema'}</td><td>{h.action}</td><td>{h.detail}</td></tr>)}</tbody></table>
                </section>
            ) : null}
        </div>
    );
}

const STATUS_TEXT: Record<string, string> = {
    sem_arquivo: 'Esta revisão ainda não tem arquivo anexado. Publique a revisão com o PDF para ler o conteúdo aqui.',
    vazio: 'O PDF não tem texto selecionável (provavelmente é uma imagem escaneada), então não há conteúdo para mostrar. Abra o arquivo pela aba Revisões.',
    nao_suportado: 'O texto só é lido de arquivos PDF. Abra o arquivo pela aba Revisões.',
    indisponivel: 'O servidor não tem o leitor de PDF (pdftotext) instalado. Peça ao administrador para instalar o pacote poppler-utils.',
    erro: 'Não foi possível ler o texto deste arquivo.',
};

/** Aba Conteúdo: texto da revisão vigente, com busca e destaque do termo. */
function ContentView({ content }: { content: DocumentoData['content'] }) {
    const [term, setTerm] = useState('');
    if (!content) return null;
    if (content.status !== 'ok') return <Notice text={STATUS_TEXT[content.status] ?? STATUS_TEXT.erro} />;
    const t = term.trim();
    const parts = t.length >= 2 ? content.text.split(new RegExp(`(${t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi')) : [content.text];
    const hits = t.length >= 2 ? Math.floor(parts.length / 2) : 0;
    return (
        <section className="q36-card">
            <div className="q36-line"><h3 className="q36-card-title q36-grow">Conteúdo da {content.revision}</h3>
                <label className="q36-field"><span className="q36-field-label">Procurar no texto{hits ? ` · ${hits} ocorrência(s)` : ''}</span><input className="form-control" value={term} onChange={(e) => setTerm(e.target.value)} /></label></div>
            <div className="q36-content" tabIndex={0}>{parts.map((p, i) => (i % 2 ? <mark key={i}>{p}</mark> : p))}</div>
            <small className="q36-muted">Texto extraído do arquivo ({content.chars.toLocaleString('pt-BR')} caracteres). A formatação original (tabelas, imagens) está no PDF.</small>
        </section>
    );
}

function PublishForm({ onSubmit, last, docId }: { onSubmit: (fd: FormData) => void; last: string; docId: number }) {
    return (
        <form className="q36-card" onSubmit={(e) => { e.preventDefault(); const fd = new FormData(e.currentTarget); fd.set('op', 'doc_publish'); fd.set('id', String(docId)); onSubmit(fd); e.currentTarget.reset(); }}>
            <h3 className="q36-card-title">Publicar nova revisão {last ? `(a atual é a ${last})` : ''}</h3>
            <div className="q36-form">
                <label className="q36-field"><span className="q36-field-label">Arquivo (PDF)</span><input type="file" name="file" accept=".pdf,.docx,.xlsx" className="form-control" /></label>
                <label className="q36-field"><span className="q36-field-label">Revisão nº (vazio = próxima)</span><input type="number" min={1} name="revision" className="form-control" /></label>
                <label className="q36-field"><span className="q36-field-label">Vigente desde</span><input type="date" name="effective_date" className="form-control" defaultValue={new Date().toISOString().slice(0, 10)} /></label>
                <label className="q36-field q36-span-all"><span className="q36-field-label">O que mudou</span><input name="summary" className="form-control" /></label>
            </div>
            <div className="q36-muted mt-2">Ao publicar, a revisão anterior vira obsoleta e a ciência dos obrigados recomeça.</div>
            <div className="q36-actions mt-2"><button type="submit" className="btn btn-primary">Publicar revisão</button></div>
        </form>
    );
}

export function TargetAdder({ endpoint, kinds, onAdd }: { endpoint: string; kinds: Opt[]; onAdd: (t: TargetRule) => void }) {
    const [kind, setKind] = useState('profile');
    const [items, setItems] = useState<Opt[]>([]);
    const [ref, setRef] = useState('');
    const [q, setQ] = useState('');
    useEffect(() => {
        setItems([]); setRef('');
        if (kind === 'all') return;
        const url = kind === 'user' ? (q.length >= 2 ? `${endpoint}?op=usuarios&q=${encodeURIComponent(q)}` : '') : `${endpoint}?op=alvos&kind=${kind}`;
        if (!url) return;
        let live = true;
        getJson<{ version: number; items: Opt[] }>(url, VERSION).then((r) => live && setItems(r.items)).catch(() => undefined);
        return () => { live = false; };
    }, [endpoint, kind, kind === 'user' ? q : '']);
    const label = kinds.find((k) => k.value === kind)?.label ?? kind;
    return (
        <div className="q36-filters mt-2">
            <label className="q36-field"><span className="q36-field-label">Tipo de regra</span>
                <select className="form-select" value={kind} onChange={(e) => setKind(e.target.value)}>{kinds.map((k) => <option key={k.value} value={k.value}>{k.label}</option>)}</select></label>
            {kind === 'user' ? <label className="q36-field"><span className="q36-field-label">Buscar pessoa</span><input className="form-control" value={q} onChange={(e) => setQ(e.target.value)} placeholder="Digite 2 letras ou mais" /></label> : null}
            {kind !== 'all' ? <label className="q36-field"><span className="q36-field-label">{label}</span>
                <select className="form-select" value={ref} onChange={(e) => setRef(e.target.value)}><option value="">Escolha…</option>{items.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}</select></label> : null}
            <button type="button" className="btn btn-outline-primary" disabled={kind !== 'all' && !ref}
                onClick={() => onAdd({ kind, refId: kind === 'all' ? 0 : Number(ref), label: kind === 'all' ? 'Todos os usuários' : `${label}: ${items.find((i) => i.value === ref)?.label ?? ref}` })}>Adicionar regra</button>
        </div>
    );
}
