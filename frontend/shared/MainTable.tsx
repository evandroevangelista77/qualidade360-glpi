import { ChevronDown, ChevronRight } from 'lucide-react';
import { useState, type ReactNode } from 'react';

export type Column<T> = { label: string; render: (row: T) => ReactNode; align?: 'center' | 'right'; width?: string };

/** Clique num botão, link ou campo da linha é da própria peça: não abre a gaveta. */
const ownControl = (target: EventTarget) => target instanceof Element && !!target.closest('a, button, select, input, label');
export type Group<T> = { title: string; color: string; rows: T[] };

export const PAGE_SIZE = 50;

/** Recorta a página mantendo os grupos; `total` conta todas as linhas. */
export function paginate<T>(groups: Group<T>[], page: number, size = PAGE_SIZE) {
    let skip = page * size;
    let room = size;
    const visible: (Group<T> & { total: number })[] = [];
    for (const g of groups) {
        const rows = g.rows.slice(skip, skip + room);
        skip = Math.max(0, skip - g.rows.length);
        room -= rows.length;
        if (rows.length) visible.push({ ...g, rows, total: g.rows.length });
    }
    return visible;
}

type Props<T> = {
    columns: Column<T>[];
    groups: Group<T>[];
    rowKey: (row: T) => string | number;
    name: (row: T) => ReactNode;
    nameLabel: string;
    onOpen: (row: T) => void;
    empty: string;
};

/** "Tabela principal": grupos recolhíveis, linha com borda colorida e clique (ou Enter) abrindo a gaveta. */
export function MainTable<T>({ columns, groups, rowKey, name, nameLabel, onOpen, empty }: Props<T>) {
    const [closed, setClosed] = useState<Record<string, boolean>>({});
    const [wanted, setPage] = useState(0);
    const total = groups.reduce((n, g) => n + g.rows.length, 0);
    const pages = Math.ceil(total / PAGE_SIZE);
    const page = Math.min(wanted, Math.max(0, pages - 1));
    if (total === 0) return <div className="q36-card q36-empty">{empty}</div>;
    return (
        <div className="q36-table-wrap">
            {paginate(groups, page).map((g) => (
                <table key={g.title} className="q36-table" style={{ ['--g' as string]: g.color }}>
                    <thead>
                        <tr>
                            <th scope="col" className="q36-table-title">
                                <button type="button" aria-expanded={!closed[g.title]} onClick={() => setClosed({ ...closed, [g.title]: !closed[g.title] })}>
                                    {closed[g.title] ? <ChevronRight size={16} /> : <ChevronDown size={16} />}
                                    {g.title} <em>{g.total}</em>
                                </button>
                                <span className="q36-sr">{nameLabel}</span>
                            </th>
                            {columns.map((c) => <th key={c.label} scope="col" style={c.width ? { width: c.width } : undefined}>{c.label}</th>)}
                        </tr>
                    </thead>
                    <tbody>
                        {!closed[g.title] && g.rows.map((row) => (
                            <tr key={rowKey(row)} tabIndex={0} onClick={(e) => !ownControl(e.target) && onOpen(row)} onKeyDown={(e) => e.target === e.currentTarget && (e.key === 'Enter' || e.key === ' ') && (e.preventDefault(), onOpen(row))}>
                                <td className="q36-name">{name(row)}</td>
                                {columns.map((c) => <td key={c.label} className={c.align ? `q36-${c.align}` : undefined}>{c.render(row)}</td>)}
                            </tr>
                        ))}
                    </tbody>
                </table>
            ))}
            {pages > 1 && (
                <nav className="q36-pager" aria-label="Páginas">
                    <button type="button" className="btn btn-sm btn-outline-secondary" disabled={page === 0} onClick={() => setPage(page - 1)}>Anterior</button>
                    <span className="q36-muted">Página {page + 1} de {pages} · {total} itens</span>
                    <button type="button" className="btn btn-sm btn-outline-secondary" disabled={page === pages - 1} onClick={() => setPage(page + 1)}>Próxima</button>
                </nav>
            )}
        </div>
    );
}
