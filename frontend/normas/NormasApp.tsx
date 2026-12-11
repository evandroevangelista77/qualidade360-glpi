import { useState } from 'react';
import { Drawer } from '../shared/Drawer';
import { Kpi } from '../shared/Kpi';
import { MainTable } from '../shared/MainTable';
import { Notice, Tag } from '../shared/Parts';
import { Status } from '../shared/Status';
import { Titulo } from '../shared/Titulo';
import { pageUrl } from '../shared/logic';
import { VERSION, type NormaClause, type NormasData } from '../shared/types';
import { useData } from '../shared/useData';

const STATE: Record<string, [string, string]> = { coberta: ['Com documento vigente', '#2f9e44'], lacuna: ['Sem documento (lacuna)', '#f08c00'], nc: ['NC aberta', '#c92a2a'] };

export function NormasApp({ endpoint }: { endpoint: string }) {
    const { data, error } = useData<NormasData>(`${endpoint}?op=normas`, VERSION);
    const [phase, setPhase] = useState('');
    const [sel, setSel] = useState<NormaClause | null>(null);
    if (!data) return <Status error={error} />;
    const groups = data.phases.filter((p) => !phase || p.key === phase)
        .map((p) => ({ title: p.label, color: p.color, rows: data.rows.filter((r) => r.phase === p.key) })).filter((g) => g.rows.length);
    const gaps = data.rows.filter((r) => r.docs === 0).length;
    return (
        <div className="q36">
            <Titulo title="Normas" subtitle="ISO/IEC 20000-1 como base: cada requisito, os documentos que o atendem, as não conformidades abertas e as auditorias." />
            <Notice text="As cláusulas vêm com títulos resumidos. O texto da norma é licenciado: confira os títulos com a cópia da empresa. Para ligar um requisito, escolha-o no formulário do documento, da não conformidade, da auditoria ou do risco." />
            <div className="q36-grid q36-grid-4">
                {data.phases.map((p) => <Kpi key={p.key} label={p.label} value={`${p.covered}/${p.total}`} sub={`${p.gaps} lacuna(s)${p.ncOpen ? ` · ${p.ncOpen} NC aberta(s)` : ''}`} color={p.color} icon={null} onClick={() => setPhase(phase === p.key ? '' : p.key)} />)}
            </div>
            {gaps ? <Notice text={`${gaps} requisito(s) ainda sem documento vigente ligado.`} /> : null}
            <MainTable<NormaClause> groups={groups} rowKey={(r) => r.id} nameLabel="Requisito" empty="Nenhum requisito cadastrado." onOpen={setSel}
                name={(r) => <><b>{r.code}</b> · {r.title}<small className="d-block q36-muted">{r.standard}</small></>}
                columns={[
                    { label: 'Documentos', render: (r: NormaClause) => String(r.docs) },
                    { label: 'NCs abertas', render: (r: NormaClause) => String(r.ncOpen) },
                    { label: 'Auditorias', render: (r: NormaClause) => String(r.audits) },
                    { label: 'Riscos', render: (r: NormaClause) => String(r.risks) },
                    { label: 'Situação', render: (r: NormaClause) => <Tag label={STATE[r.state][0]} color={STATE[r.state][1]} /> },
                ]} />
            <Drawer open={!!sel} title={sel ? `${sel.code} · ${sel.title}` : ''} color={sel ? STATE[sel.state][1] : '#1c7ed6'} onClose={() => setSel(null)}>
                {sel ? (
                    <div className="q36-stack">
                        <h4>Documentos</h4>
                        {sel.docList.length ? <ul className="q36-list">{sel.docList.map((d) => <li key={d.id}><a href={pageUrl(endpoint, 'documento', `id=${d.id}`)}>{d.code}</a> · {d.title} <span className="q36-muted">({d.status} {d.revision})</span></li>)}</ul> : <p className="q36-muted">Nenhum documento ligado a este requisito.</p>}
                        <h4>Não conformidades</h4>
                        {sel.ncList.length ? <ul className="q36-list">{sel.ncList.map((n) => <li key={n.id}><b>{n.code}</b> · {n.title} <span className="q36-muted">({n.open ? 'aberta' : 'fechada'})</span></li>)}</ul> : <p className="q36-muted">Nenhuma.</p>}
                        <h4>Auditorias e riscos</h4>
                        {sel.auditList.length || sel.riskList.length ? <ul className="q36-list">{[...sel.auditList, ...sel.riskList].map((x) => <li key={x.code}><b>{x.code}</b> · {x.title}</li>)}</ul> : <p className="q36-muted">Nenhum.</p>}
                    </div>
                ) : null}
            </Drawer>
        </div>
    );
}
