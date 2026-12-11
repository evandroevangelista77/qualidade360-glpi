import { FileUp } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { postForm } from '../shared/api';
import { Notice, Tag } from '../shared/Parts';
import { Titulo } from '../shared/Titulo';
import { pageUrl } from '../shared/logic';
import type { ImportResult } from '../shared/types';

const COLORS = { novo: '#2f9e44', atualizar: '#1c7ed6', igual: '#868e96', erro: '#e03131' } as const;

export function ImportacaoApp({ endpoint }: { endpoint: string }) {
    const [result, setResult] = useState<ImportResult | null>(null);
    const [file, setFile] = useState<File | null>(null);
    const [msg, setMsg] = useState<{ text: string; error?: boolean }>({ text: '' });
    const send = async (apply: boolean) => {
        if (!file) { setMsg({ text: 'Escolha o arquivo CSV.', error: true }); return; }
        const fd = new FormData();
        fd.set('op', 'import'); fd.set('file', file); if (apply) fd.set('apply', '1');
        try {
            const r = await postForm<ImportResult>(endpoint, fd);
            setResult(r);
            setMsg({ text: apply ? 'Importação aplicada.' : 'Pré-visualização pronta: nada foi gravado ainda.' });
        } catch (e) { setMsg({ text: (e as Error).message, error: true }); }
    };
    const submit = (e: FormEvent) => { e.preventDefault(); void send(false); };
    return (
        <div className="q36">
            <Titulo title="Importação do SharePoint" subtitle="Traz a lista de documentos do site da Qualidade. Primeiro mostra o que faria; só grava quando você confirmar." />
            <section className="q36-card">
                <h3 className="q36-card-title">Como preparar o arquivo</h3>
                <p className="q36-muted">Um CSV (separado por ponto e vírgula ou vírgula) com uma linha por documento. Colunas aceitas, em qualquer ordem:
                    <b> arquivo</b> (ex.: “2.304 - Procedimento de Férias Rev04.pdf”: o código, o título e a revisão saem do nome), <b>biblioteca</b> (Políticas, Procedimentos, Instruções de Trabalho, Formulários, Plano: vira o tipo),
                    <b> pasta</b> (vira a área), <b>processo</b>, <b>modificado</b> (vira a data de vigência) e <b>link</b>. O que faltar fica em branco para você completar. Rodar de novo não duplica: o mesmo código só sobe de revisão.</p>
                <form className="q36-filters" onSubmit={submit}>
                    <label className="q36-field q36-grow"><span className="q36-field-label">Arquivo CSV</span><input type="file" accept=".csv,text/csv" className="form-control" onChange={(e) => { setFile(e.target.files?.[0] ?? null); setResult(null); }} /></label>
                    <button type="submit" className="btn btn-outline-primary"><FileUp size={16} className="me-1" />Pré-visualizar</button>
                    <button type="button" className="btn btn-primary" disabled={!result || result.applied || !(result.counts.novo + result.counts.atualizar)}
                        onClick={() => window.confirm(`Aplicar: ${result?.counts.novo} novo(s) e ${result?.counts.atualizar} atualização(ões)?`) && send(true)}>Aplicar importação</button>
                </form>
            </section>
            <Notice text={msg.text} error={msg.error} />
            {result ? (
                <section className="q36-card q36-scroll">
                    <div className="q36-tags mb-2">{(['novo', 'atualizar', 'igual', 'erro'] as const).map((k) => <Tag key={k} label={`${result.counts[k] ?? 0} ${k === 'novo' ? 'novos' : k === 'atualizar' ? 'a atualizar' : k === 'igual' ? 'sem mudança' : 'com erro'}`} color={COLORS[k]} />)}</div>
                    <table className="q36-tablelike"><thead><tr><th>Linha</th><th>Código</th><th>Título</th><th>Tipo</th><th>Área</th><th>Rev.</th><th>O que acontece</th></tr></thead>
                        <tbody>{result.rows.map((r) => (
                            <tr key={r.line}><td>{r.line}</td><td>{r.code || <span className="q36-muted">gerado</span>}</td><td>{r.title}</td><td>{r.type}</td><td>{r.area || '—'}</td><td>{r.revision}</td>
                                <td><Tag label={r.action} color={COLORS[r.action]} /><small className="d-block q36-muted">{r.note}</small></td></tr>
                        ))}</tbody></table>
                    {result.applied ? <div className="mt-2"><a className="btn btn-primary" href={pageUrl(endpoint, 'documentos')}>Ver os documentos</a> <a className="btn btn-outline-secondary" href={pageUrl(endpoint, 'processos')}>Revisar áreas e processos criados</a></div> : null}
                </section>
            ) : null}
        </div>
    );
}
