import { useEffect, useRef } from 'react';

type Instance = { setOption: (o: unknown) => void; on: (event: 'click', handler: (p: { name: string }) => void) => void; resize: () => void; dispose: () => void };
declare global {
    interface Window { echarts?: { init: (el: HTMLElement) => Instance } }
}

/** Gráfico com o ECharts que o GLPI já carrega. Sem ele, não desenha nada (a tabela continua completa). */
type Props = { option: (text: string, grid: string) => unknown; label: string; height?: number; onClick?: (name: string) => void };

export function Chart({ option, label, height = 240, onClick }: Props) {
    const ref = useRef<HTMLDivElement>(null);
    const clicked = useRef(onClick);
    clicked.current = onClick;
    useEffect(() => {
        const el = ref.current;
        if (!el || !window.echarts) return;
        const chart = window.echarts.init(el);
        const style = getComputedStyle(el);
        chart.setOption(option(style.color, style.getPropertyValue('--tblr-border-color').trim() || '#8884'));
        chart.on('click', (p) => clicked.current?.(p.name));
        const observer = new ResizeObserver(() => chart.resize());
        observer.observe(el);
        return () => { observer.disconnect(); chart.dispose(); };
    }, [option]);
    return <div ref={ref} role="img" aria-label={label} style={{ height, width: '100%' }} />;
}
