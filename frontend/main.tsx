import { StrictMode, type ReactNode } from 'react';
import { createRoot } from 'react-dom/client';
import { CienciaApp } from './ciencia/CienciaApp';
import { DistribuicaoApp } from './distribuicao/DistribuicaoApp';
import { DocumentoApp } from './documento/DocumentoApp';
import { DocumentosApp } from './documentos/DocumentosApp';
import { GestaoApp } from './gestao/GestaoApp';
import { ImportacaoApp } from './importacao/ImportacaoApp';
import { LeiturasApp } from './leituras/LeiturasApp';
import { NormasApp } from './normas/NormasApp';
import { PainelApp } from './painel/PainelApp';
import { ProcessosApp } from './processos/ProcessosApp';
import { Nav, readNav } from './shared/Nav';
import './shared/ui.css';

// React Island: o cabeçalho e o rodapé são do GLPI; cada tela monta só o miolo no seu contêiner
const islands: Record<string, (data: DOMStringMap) => ReactNode> = {
    'q36-painel': (d) => <PainelApp endpoint={d.endpoint ?? ''} />,
    'q36-documentos': (d) => <DocumentosApp endpoint={d.endpoint ?? ''} />,
    'q36-documento': (d) => <DocumentoApp endpoint={d.endpoint ?? ''} id={Number(d.id ?? 0)} />,
    'q36-leituras': (d) => <LeiturasApp endpoint={d.endpoint ?? ''} />,
    'q36-ciencia': (d) => <CienciaApp endpoint={d.endpoint ?? ''} />,
    'q36-processos': (d) => <ProcessosApp endpoint={d.endpoint ?? ''} />,
    'q36-gestao': (d) => <GestaoApp endpoint={d.endpoint ?? ''} entities={d.entities ?? ''} />,
    'q36-distribuicao': (d) => <DistribuicaoApp endpoint={d.endpoint ?? ''} />,
    'q36-normas': (d) => <NormasApp endpoint={d.endpoint ?? ''} />,
    'q36-importacao': (d) => <ImportacaoApp endpoint={d.endpoint ?? ''} />,
};

for (const [id, render] of Object.entries(islands)) {
    const element = document.getElementById(id);
    if (element) {
        const nav = readNav(element.dataset.nav);
        createRoot(element).render(<StrictMode><div className="q36-shell"><Nav items={nav} active={element.dataset.active ?? ''} />{render(element.dataset)}</div></StrictMode>);
    }
}
