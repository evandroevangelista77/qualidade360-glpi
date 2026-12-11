import { FilterX, Search } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

type Props = { onSubmit: (e: FormEvent) => void; onClear: () => void; children: ReactNode; actions?: ReactNode };

/** Cartão de filtros do layout padrão: campos, "Filtrar" e "Limpar filtros". */
export function Filters({ onSubmit, onClear, children, actions }: Props) {
    return (
        <form className="q36-card q36-filters" onSubmit={onSubmit}>
            {children}
            <button type="submit" className="btn btn-primary"><Search size={16} className="me-1" />Filtrar</button>
            <button type="button" className="btn btn-outline-secondary" onClick={onClear}><FilterX size={16} className="me-1" />Limpar filtros</button>
            {actions}
        </form>
    );
}

/** O Select do Radix não aceita valor vazio: "_" representa "todos". */
export const NONE = '_';
export const pick = (value: string): string => (value === '' ? NONE : value);
export const unpick = (value: string): string => (value === NONE ? '' : value);
export const withAll = (label: string, options: { value: string; label: string }[]) => [{ value: NONE, label }, ...options];

export function SearchField({ value, placeholder, onChange }: { value: string; placeholder: string; onChange: (v: string) => void }) {
    return (
        <label className="q36-field q36-grow"><span className="q36-field-label">Buscar</span>
            <input type="search" className="form-control" value={value} placeholder={placeholder} onChange={(e) => onChange(e.target.value)} />
        </label>
    );
}
