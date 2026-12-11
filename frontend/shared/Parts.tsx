import type { ReactNode } from 'react';

export type Person = { name: string; initials: string; hue: number } | null;
export type Option = { value: string; label: string };

export function Avatar({ person }: { person: Person }) {
    return person
        ? <span className="q36-avatar" style={{ background: `hsl(${person.hue} 55% 42%)` }} title={person.name}>{person.initials}</span>
        : <span className="q36-avatar q36-avatar-none" title="Sem responsável">?</span>;
}

export function Tag({ label, color }: { label: string; color: string }) {
    return <span className="q36-status" style={{ background: color }}>{label}</span>;
}

export function Stats({ items }: { items: [string, ReactNode][] }) {
    return <div className="q36-stats">{items.map(([label, value]) => <div key={label}><small>{label}</small><b>{value}</b></div>)}</div>;
}

/** Linha de lista dentro da gaveta: link quando há endereço, botão quando abre outra visão. */
export function Item({ title, sub, right, color, href, onClick }: { title: ReactNode; sub?: ReactNode; right?: ReactNode; color?: string; href?: string; onClick?: () => void }) {
    const body = <><span className="q36-grow"><b>{title}</b>{sub ? <small>{sub}</small> : null}</span>{right ? <span className="q36-right">{right}</span> : null}</>;
    const style = color ? { ['--c' as string]: color } : undefined;
    return href
        ? <a className="q36-item" style={style} href={href}>{body}</a>
        : <button type="button" className="q36-item" style={style} onClick={onClick}>{body}</button>;
}

export function Notice({ text, error }: { text: string; error?: boolean }) {
    return text ? <div className={`q36-card ${error ? 'q36-error' : 'q36-ok'}`} role={error ? 'alert' : 'status'}>{text}</div> : null;
}
