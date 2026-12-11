import type { Opt } from './types';

/** Escolha de cláusulas da norma (várias): lista rolável com caixas de seleção. */
export function ClausePicker({ label, options, value, onChange }: { label: string; options: Opt[]; value: string[]; onChange: (v: string[]) => void }) {
    if (!options.length) return null;
    const toggle = (v: string) => onChange(value.includes(v) ? value.filter((x) => x !== v) : [...value, v]);
    return (
        <fieldset className="q36-field q36-span-all q36-clauses">
            <legend className="q36-field-label">{label}{value.length ? ` · ${value.length} escolhida(s)` : ''}</legend>
            <div className="q36-clause-list">{options.map((o) => (
                <label key={o.value} className="q36-clause"><input type="checkbox" checked={value.includes(o.value)} onChange={() => toggle(o.value)} /> {o.label}</label>
            ))}</div>
        </fieldset>
    );
}
