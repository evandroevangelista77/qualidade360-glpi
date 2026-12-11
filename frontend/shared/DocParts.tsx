import { pageUrl, pctColor } from './logic';
import { Avatar, Item, Tag } from './Parts';
import type { DocRow } from './types';

export function PctBar({ pct, label }: { pct: number | null; label?: string }) {
    const color = pctColor(pct);
    return (
        <div className="q36-pct" title={label}>
            <span className="q36-meter" style={{ ['--c' as string]: color }}><span style={{ width: `${pct ?? 0}%` }} /></span>
            <b>{pct === null ? '—' : `${Math.round(pct)}%`}</b>
        </div>
    );
}

export const ReviewTag = ({ row }: { row: DocRow }) =>
    row.review === 'vencido' ? <Tag label="Revisão vencida" color="#e03131" /> : row.review === 'a_vencer' ? <Tag label="Revisão a vencer" color="#f08c00" /> : null;

/** Lista de documentos dentro da gaveta: cada linha leva à ficha. */
export function DocList({ endpoint, docs, empty = 'Nenhum documento.' }: { endpoint: string; docs: DocRow[]; empty?: string }) {
    if (!docs.length) return <div className="q36-muted">{empty}</div>;
    return (
        <>
            {docs.map((d) => (
                <Item key={d.id} color={d.statusColor} href={pageUrl(endpoint, 'documento', `id=${d.id}`)} title={`${d.code} · ${d.title}`}
                    sub={`${d.area} · ${d.process}${d.revision ? ` · ${d.revision}` : ''}`}
                    right={d.status === 'vigente' && d.obligated ? <span>{d.read}/{d.obligated}</span> : <span>{d.statusLabel}</span>} />
            ))}
        </>
    );
}

export const Owner = ({ row }: { row: DocRow }) => <Avatar person={row.owner} />;
