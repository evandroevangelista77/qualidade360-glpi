import type { DocRow } from './types';

/** Endereço de outra tela do plugin, a partir do endereço da API. */
export const pageUrl = (endpoint: string, page: string, query = ''): string => endpoint.replace('front/api.php', `front/${page}.php`) + (query ? `?${query}` : '');

/** Cor da ciência: verde completo, âmbar parcial, vermelho baixo, cinza sem obrigados. */
export const pctColor = (pct: number | null): string => (pct === null ? '#868e96' : pct >= 95 ? '#2f9e44' : pct >= 60 ? '#f08c00' : '#e03131');

/** Agrupa linhas por uma chave, na ordem do rótulo; chave vazia vira "Sem …". */
export function groupRows<T>(rows: T[], key: (r: T) => string, color: (k: string) => string): { title: string; color: string; rows: T[] }[] {
    const map = new Map<string, T[]>();
    for (const r of rows) {
        const k = key(r) || 'Sem classificação';
        map.set(k, [...(map.get(k) ?? []), r]);
    }
    return [...map.entries()].sort(([a], [b]) => a.localeCompare(b, 'pt-BR')).map(([title, list]) => ({ title, color: color(title), rows: list }));
}

export const reviewLabel = (r: DocRow): string => (r.review === 'vencido' ? 'Vencida' : r.review === 'a_vencer' ? 'A vencer' : '');

/** Cor estável por nome (para grupos). */
export const hueColor = (name: string): string => {
    let h = 0;
    for (const c of name) h = (h * 31 + c.charCodeAt(0)) % 360;
    return `hsl(${h} 55% 42%)`;
};
