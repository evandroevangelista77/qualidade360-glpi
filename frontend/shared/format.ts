const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

export const money = (v: number): string => brl.format(v);
export const percent = (v: number | null): string => (v === null ? '—' : `${Math.round(v)}%`);
/** AAAA-MM-DD → DD/MM/AAAA sem passar por Date (evita o fuso trocar o dia). */
export const day = (iso: string): string => iso.split('-').reverse().join('/');

export function versus(now: number, before: number): string {
    if (before <= 0) return 'sem base no período anterior';
    const p = Math.round((100 * (now - before)) / before);
    return `${p >= 0 ? '+' : ''}${p}% sobre o período anterior`;
}

const MONTHS = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
/** "AAAA-MM..." → "Dezembro 2026". */
export const monthTitle = (iso: string): string => {
    const name = MONTHS[Number(iso.slice(5, 7)) - 1];
    return name ? `${name} ${iso.slice(0, 4)}` : 'Sem data';
};
/** "AAAA-MM-DD HH:MM:SS" → "DD/MM HH:MM". */
export const shortDateTime = (iso: string): string => `${iso.slice(8, 10)}/${iso.slice(5, 7)} ${iso.slice(11, 16)}`;
