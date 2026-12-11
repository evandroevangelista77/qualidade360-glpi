import type { ReactNode } from 'react';

type Props = { label: string; value: string; sub: string; color: string; icon: ReactNode; onClick: () => void };

export function Kpi({ label, value, sub, color, icon, onClick }: Props) {
    return (
        <button type="button" className="q36-kpi" style={{ ['--c' as string]: color }} onClick={onClick}>
            <span className="q36-kpi-label">{icon}{label}</span>
            <span className="q36-kpi-value">{value}</span>
            <span className="q36-kpi-sub">{sub}</span>
        </button>
    );
}
