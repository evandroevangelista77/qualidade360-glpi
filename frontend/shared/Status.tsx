export function Status({ error }: { error: string }) {
    return error
        ? <div className="q36 q36-card q36-error" role="alert">{error}</div>
        : <div className="q36 q36-card q36-empty" role="status">Carregando…</div>;
}
