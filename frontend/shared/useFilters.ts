import { useState, type FormEvent } from 'react';

export type Fields = Record<string, string>;

/** Lê os filtros do endereço; o que não vier fica vazio e o servidor aplica o padrão. */
export const readFields = <T extends Fields>(search: string, names: (keyof T & string)[]): T => {
    const q = new URLSearchParams(search);
    return Object.fromEntries(names.map((n) => [n, q.get(n) ?? ''])) as T;
};

export const toQuery = (fields: Fields, extra: Fields = {}): string =>
    new URLSearchParams(Object.entries({ ...fields, ...extra }).filter(([, v]) => v !== '')).toString();

/** Filtros com botão "Filtrar": `draft` é o que está nos campos, `query` é o que foi aplicado (e fica no endereço). */
export function useFilters<T extends Fields>(names: (keyof T & string)[], extra: Fields = {}) {
    const [applied, setApplied] = useState<T>(() => readFields<T>(window.location.search, names));
    const [draft, setDraft] = useState<T>(applied);
    const apply = (next: T) => {
        setDraft(next);
        setApplied(next);
        const qs = toQuery(next, extra);
        window.history.replaceState(null, '', qs ? `?${qs}` : window.location.pathname);
    };
    return {
        draft,
        query: toQuery(applied, extra),
        set: (name: keyof T & string, value: string) => setDraft((d) => ({ ...d, [name]: value })),
        submit: (e: FormEvent) => {
            e.preventDefault();
            apply(draft);
        },
        apply,
        /** Preenche os campos com o que o servidor resolveu (padrões), sem refazer a busca. */
        sync: (values: Partial<T>) => setDraft((d) => ({ ...d, ...values })),
    };
}
