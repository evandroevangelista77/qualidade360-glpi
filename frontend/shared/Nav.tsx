import { AlertOctagon, CheckSquare, ClipboardCheck, Eye, FileInput, Files, LayoutDashboard, LineChart, Network, ShieldAlert, type LucideIcon } from 'lucide-react';

export type NavItem = { key: string; label: string; icon: string; url: string };

const ICONS: Record<string, LucideIcon> = {
    painel: LayoutDashboard, documentos: Files, leituras: Eye, ciencia: CheckSquare, processos: Network, importacao: FileInput,
    auditorias: ClipboardCheck, naoconformidades: AlertOctagon, riscos: ShieldAlert, indicadores: LineChart,
};

/** Abas de navegação do plugin, dentro da tela (a coluna lateral do GLPI só leva ao painel). */
export function Nav({ items, active }: { items: NavItem[]; active: string }) {
    if (items.length < 2) return null;
    return (
        <nav className="q36-nav" aria-label="Telas do Qualidade 360">
            {items.map((i) => {
                const Icon = ICONS[i.key];
                return (
                    <a key={i.key} href={i.url} className="q36-nav-tab" aria-current={i.key === active ? 'page' : undefined}>
                        {Icon ? <Icon size={15} aria-hidden="true" /> : null}{i.label}
                    </a>
                );
            })}
        </nav>
    );
}

export const readNav = (raw: string | undefined): NavItem[] => {
    try {
        const parsed = JSON.parse(raw ?? '[]') as NavItem[];
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
};
