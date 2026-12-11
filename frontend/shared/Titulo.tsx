import type { ReactNode } from 'react';

/** Cabeçalho da tela: "migalha" (nome do plugin), título, subtítulo e botões. */
export function Titulo({ title, subtitle, actions }: { title: string; subtitle?: string; actions?: ReactNode }) {
    return (
        <header className="q36-title">
            <div>
                <small className="q36-crumb">Qualidade 360</small>
                <h2>{title}</h2>
                {subtitle ? <p className="q36-muted">{subtitle}</p> : null}
            </div>
            {actions ? <div className="q36-actions">{actions}</div> : null}
        </header>
    );
}
