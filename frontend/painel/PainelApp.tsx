import { AlertTriangle, CalendarClock, CheckCheck, EyeOff, FilePen, Files, ShieldCheck, UserX } from 'lucide-react';
import { useMemo, useState, type ReactNode } from 'react';
import { Chart } from '../shared/Chart';
import { DocList, PctBar } from '../shared/DocParts';
import { Drawer } from '../shared/Drawer';
import { Kpi } from '../shared/Kpi';
import { MainTable } from '../shared/MainTable';
import { Notice, Stats } from '../shared/Parts';
import { Status } from '../shared/Status';
import { Titulo } from '../shared/Titulo';
import { groupRows, hueColor, pageUrl } from '../shared/logic';
import { VERSION, type DocRow, type Group, type PainelData } from '../shared/types';
import { useData } from '../shared/useData';

const icons: Record<string, ReactNode> = {
    vigentes: <Files size={14} />, vencidos: <AlertTriangle size={14} />, a_vencer: <CalendarClock size={14} />, ciencia: <ShieldCheck size={14} />,
    pendentes: <CheckCheck size={14} />, sem_obrigados: <EyeOff size={14} />, sem_dono: <UserX size={14} />, rascunhos: <FilePen size={14} />,
};

type Open = { title: string; color: string; docs: DocRow[]; group?: Group };

export function PainelApp({ endpoint }: { endpoint: string }) {
    const { data, error } = useData<PainelData>(`${endpoint}?op=painel`, VERSION);
    const [open, setOpen] = useState<Open | null>(null);
    const areaChart = useMemo(() => (text: string, grid: string) => {
        const areas = data?.byArea ?? [];
        return {
            textStyle: { color: text }, color: ['#2f9e44', '#e03131', '#f08c00'],
            tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } }, legend: { textStyle: { color: text }, top: 0 },
            grid: { left: 8, right: 16, bottom: 8, top: 34, containLabel: true },
            xAxis: { type: 'value', splitLine: { lineStyle: { color: grid } } },
            yAxis: { type: 'category', data: areas.map((a) => a.name), axisLabel: { color: text }, inverse: true },
            series: [
                { name: 'Em dia', type: 'bar', stack: 't', data: areas.map((a) => a.vigentes - a.vencidos) },
                { name: 'Revisão vencida', type: 'bar', stack: 't', data: areas.map((a) => a.vencidos) },
                { name: 'Em elaboração', type: 'bar', stack: 't', data: areas.map((a) => a.rascunhos) },
            ],
        };
    }, [data]);
    if (!data) return <Status error={error} />;
    const byName = new Map(data.byArea.map((a) => [a.name, a]));
    return (
        <div className="q36">
            <Titulo title="Painel da qualidade" subtitle="Documentos vigentes, revisões e ciência por área e por processo."
                actions={<a className="btn btn-primary" href={pageUrl(endpoint, 'documentos')}>Ver documentos</a>} />
            <div className="q36-grid q36-grid-4">
                {data.kpis.map((k) => (
                    <Kpi key={k.key} label={k.label} value={k.value} sub={k.sub} color={k.color} icon={icons[k.key]} onClick={() => setOpen({ title: k.label, color: k.color, docs: k.docs })} />
                ))}
            </div>
            <section className="q36-card">
                <h3 className="q36-card-title">Documentos por área</h3>
                {data.byArea.length ? (
                    <Chart label="Documentos por área: em dia, com revisão vencida e em elaboração" height={Math.max(200, data.byArea.length * 34 + 60)} option={areaChart}
                        onClick={(name) => { const a = byName.get(name); if (a) setOpen({ title: a.name, color: hueColor(a.name), docs: a.docs, group: a }); }} />
                ) : <div className="q36-muted">Nenhum documento cadastrado ainda. Cadastre ou importe os documentos do SharePoint.</div>}
            </section>
            <section>
                <h3 className="q36-card-title">Processos por área</h3>
                <MainTable<Group>
                    nameLabel="Processo" empty="Nenhum processo com documentos."
                    groups={groupRows(data.byProcess, (p) => p.area, hueColor)}
                    rowKey={(p) => p.id} onOpen={(p) => setOpen({ title: p.name, color: hueColor(p.area), docs: p.docs, group: p })}
                    name={(p) => <><b>{p.name}</b><small>{p.area}</small></>}
                    columns={[
                        { label: 'Documentos', align: 'center', render: (p) => p.total },
                        { label: 'Vigentes', align: 'center', render: (p) => p.vigentes },
                        { label: 'Revisão vencida', align: 'center', render: (p) => (p.vencidos ? <span className="q36-late">{p.vencidos}</span> : 0) },
                        { label: 'Em elaboração', align: 'center', render: (p) => p.rascunhos },
                        { label: 'Ciência', width: '16%', render: (p) => <PctBar pct={p.pct} label={`${p.read} de ${p.obligated} leituras`} /> },
                    ]}
                />
            </section>
            <Drawer open={!!open} title={open?.title ?? ''} color={open?.color ?? '#2f9e44'} onClose={() => setOpen(null)}>
                {open?.group ? <Stats items={[['Documentos', open.group.total], ['Vigentes', open.group.vigentes], ['Vencidos', open.group.vencidos]]} /> : null}
                {open ? <DocList endpoint={endpoint} docs={open.docs} empty="Nada nesta lista." /> : null}
                {open && open.docs.length >= 200 ? <Notice text="Mostrando os 200 primeiros. Use os filtros da lista de documentos para ver o resto." /> : null}
            </Drawer>
        </div>
    );
}
