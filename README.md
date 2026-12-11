# Qualidade 360 (GLPI 11 e 12)

Gestão documental do sistema de qualidade: documentos controlados com revisões, **registro de ciência** (quem leu qual revisão, quando e de onde),
processos e áreas, painel e relatórios. Interface em **React Island** (React 19, TypeScript, Vite, Radix, ECharts do GLPI); regras e permissões em PHP.

Versão **0.2.0** (entregas 1 e 2). Chave `qualidade360`, tabelas `glpi_plugin_qualidade360_*`, prefixo CSS `q36-`, direito `plugin_qualidade360`.

## O que a entrega 1 faz

| Tela | Para quê |
|---|---|
| Painel da qualidade | 8 indicadores (vigentes, revisão vencida/a vencer, ciência, pendentes, sem obrigados, sem dono, em elaboração) que abrem a gaveta; documentos por área; processos por área |
| Documentos | Lista mestra em "Tabela principal", agrupada por área, processo, tipo ou situação; filtros; gaveta com resumo |
| Ficha do documento | Dados, revisões (publicar com arquivo), obrigados (regras), registro nominal de ciência, histórico encadeado |
| Minhas leituras | O que falta eu dar ciência; "Li e compreendi" individual ou em lote; o que já li |
| Controle de ciência | Por documento e por pessoa; exportação Excel (CSV) e relatório PDF |
| Processos e áreas | Cadastro; áreas ligadas a grupos do GLPI; rascunhos automáticos para revisar |
| Importação | CSV da lista de arquivos do SharePoint, com pré-visualização antes de gravar |

**Regra central:** a ciência é por revisão. Publicar uma nova revisão torna a anterior obsoleta e zera a ciência dos obrigados.
Obrigados vêm de regras por documento: todos, perfil, grupo/área, cargo (título do usuário) ou pessoa.

## Direitos (Administração → Perfis → aba "Qualidade 360")

Ler (consultar vigentes e dar ciência) · Criar/Atualizar (cadastrar e editar) · Excluir (rascunhos) · **Publicar** 1024 · **Ver a ciência de todos** 2048 · **Configurar** 4096.
Na instalação: quem configura o GLPI recebe tudo; os demais perfis centrais recebem só Ler. Rascunhos só aparecem para quem edita, publica ou vê tudo.

## Integrações (todas opcionais)

- **Escalations**: `revisao_vencida` (prazo = próxima revisão) e `ciencia_pendente` (prazo = vigência + `ack_days`); `resolve` quando o problema acaba. Hierarquia padrão criada na instalação (gestão da qualidade → gestão superior).
- **Portal OAK** (`ajuda_apps`) e **assistente** (`ajuda_assist`, assunto próprio): onde está o procedimento X, o que tenho para ler, como dar ciência, revisões vencidas, quem não leu.
- **Leitura do ambiente** (`Environment::read`, na instalação e na rotina diária): áreas = pastas do SharePoint, ligadas a grupos do GLPI de mesmo nome. Nada é sobrescrito se foi editado à mão.
- **VMO**: iniciativa "Plugin Qualidade 360" (`tools/vmo_roadmap.php`, idempotente).

## Importação do SharePoint

Site: `oakmo.sharepoint.com/sites/Qualidade-Oakmont` (Políticas 37, Procedimentos 187, Instruções 8, Formulários 34, Lista Mestra Rev89).
Em Importação, envie um CSV com `arquivo` (código, título e revisão saem do nome: `2.304 - Procedimento de Férias Rev04.pdf`), `biblioteca` (vira o tipo), `pasta` (vira a área), e opcionalmente `processo`, `modificado`, `link`.
Primeiro mostra o que faria; ao aplicar, o mesmo código nunca duplica (só sobe de revisão). Para anexar PDFs em lote: `Import::attachFolder($pasta)`.

## Arquivos e dados

Arquivos das revisões ficam em `files/_plugins/qualidade360/` (nome = SHA-256 do conteúdo) e só saem por `front/arquivo.php`, que confere o direito e a visibilidade do documento.
A trilha (`glpi_plugin_qualidade360_logs`) é encadeada por hash; exportações também são registradas.

## Desenvolvimento

```bash
export PATH="$HOME/.local/node/bin:$PATH"
npm ci && npm run check        # typecheck + Vitest + build (public/dist é versionado; produção não usa Node)
sh tools/deploy_lab.sh         # GLPI 12 do lab (GLPI_DIR=/var/www/glpi11test para o GLPI 11 de teste)
ssh evandro@192.168.0.45 'cd /var/www/glpi && sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tools/configurar_lab.php'
ssh evandro@192.168.0.45 'cd /var/www/glpi && sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tools/seed_demo.php'          # dados [Demo]; --reset remove
ssh evandro@192.168.0.45 'cd /var/www/glpi && sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tests/pages.php'
ssh evandro@192.168.0.45 'cd /var/www/glpi && sudo -u www-data env GLPI_ROOT=/var/www/glpi php plugins/qualidade360/tests/assistente.php'
```

## Entrega 2 (0.2.0): auditorias, NC/CAPA, riscos e indicadores

Quatro abas dentro da tela, com o mesmo padrão (indicadores que filtram, Tabela principal por situação, gaveta lateral, formulário na gaveta). Núcleo único em `src/Sgs.php`, dirigido por definições; contrato em `src/Dto/SgsDto.php`; tela React `frontend/gestao/GestaoApp.tsx`.

| Aba | Regra principal |
|---|---|
| Auditorias | Programa por área/processo com auditor, data prevista e realizada (concluir preenche a data); não exclui se há NC ligada |
| Não conformidades e ações (CAPA) | Origem, gravidade, causa raiz, prazo; **só fecha** sem ação aberta e com verificação de eficácia; ações corretivas, preventivas e de contenção |
| Riscos | Probabilidade × impacto (1 a 5): 1–4 baixo, 5–9 médio, 10–14 alto, 15+ crítico; tratamento e próxima análise |
| Indicadores | Meta, sentido (maior/menor é melhor), medições por mês (a mesma competência substitui); situação pela última medição |

Direito novo **Gerir auditorias, NC/CAPA, riscos e indicadores** (bit 8192): quem só lê consulta. Na atualização, quem já configura recebe o bit.
Escalations: `auditoria_prazo`, `nc_prazo`, `capa_atrasada` (acompanham o prazo), `risco_critico` e `indicador_fora` (escalam na hora); todos resolvem quando o problema acaba.
Assistente: tópicos de auditoria, NC/CAPA, matriz de riscos e medição de indicadores. Dados [Demo] incluem os quatro módulos (`seed_demo.php --reset` remove).

Exportações (`front/exportar_sgs.php`, `src/SgsReport.php`): CSV por aba (`?entity=audit|nc|capa|risk|indicator`; indicadores em uma linha por medição) e relatório executivo do SGS em PDF (`?formato=pdf`). Quem pode ler exporta; fica no histórico.

## Conteúdo dos documentos

Ao anexar o PDF (publicação ou `tools/anexar_pdfs.php <pasta>`), `src/Content.php` extrai o texto com o `pdftotext` (**pacote poppler-utils no servidor**; sem ele a aba mostra o aviso e nada quebra) e guarda por revisão em `glpi_plugin_qualidade360_contents`. A ficha ganha a aba **Conteúdo** (com busca e destaque) e a busca da lista mestra também procura no texto. PDF escaneado fica "sem texto" (OCR não incluído). A rotina diária lê as revisões com arquivo ainda sem texto. Para quem já tem o plugin instalado: `tools/atualizar.php` cria a tabela nova sem apagar nada.

## Normas e sinalizador por área (0.3.0)

- **Normas**: `src/Standards.php` cria a ISO/IEC 20000-1:2018 (29 cláusulas em PDCA, títulos resumidos) e liga cláusulas a documentos, NCs, auditorias e riscos (`clause_links`). Tela `front/normas.php` mostra a cobertura e as lacunas.
- **Sinalizador por área**: `src/AreaFlag.php`. NC aberta + documentos vigentes da área/processo com ciência pendente = NC sinalizada. Quem lê: regras do documento; sem regra, membros do grupo do GLPI da área. A primeira fotografia fica em `nc_flags`. Escalations: `nc_leitura_area`.
- Atualizar quem já tem o plugin: `tools/atualizar.php`.

## Distribuição de documentos novos

`src/Distribution.php` + tela `front/distribuicao.php`: regras por área, tipo e entidade definem quem deve ler (pessoa, grupo, perfil, cargo, entidade, área). Ao publicar, viram obrigados e o Escalations avisa (`documento_novo`, pop-up) e acompanha a ciência pendente até `ack_days`. Ajustes: `notify_new`, `ack_days`, `escalate`.

## Assistente que ensina e conhece cada documento (0.4.0)
- **Ensina cada tela e cada campo** (`src/Conhecimento.php`, 50 respostas em 13 grupos, com dicas e orientação para o que dá errado): o que colocar em Código, Título, Tipo, Área, Processo, Dono, Aprovador, "Revisar a cada", "Exige ciência", Revisão nº, "Vigente desde", "O que mudou", regras de obrigados, gravidade, causa raiz, probabilidade e impacto, meta do indicador... A trilha "Como aprender a usar o Qualidade 360" e um guia por grupo ficam na base (categoria "Usando o Qualidade 360").
- **Um artigo na base da Central de Ajuda para CADA documento vigente** (`src/KbSync.php`, categorias "Documentos da qualidade › Políticas, Procedimentos…"): do que trata (objetivo lido do PDF), principais pontos (seções), quem deve ler, revisão e vigência, onde está. Atualiza ao publicar revisão, na rotina diária, pelo botão da Central e por `tools/artigos_base.php`; documento que deixa de ser vigente tem o artigo arquivado.
- **Responde sobre cada documento:** "do que trata o procedimento de férias?", "quem é o dono do 2.304?", "qual a próxima revisão?", "o que diz a política X sobre senha?" (trecho do PDF), "quais documentos tratam de segurança?", além de "o que tenho para ler?" e vencimentos (quem vê tudo).
- **Na Central de Ajuda:** o assunto aparece em *Configuração → O assistente conversa com* (ativar/desativar) com a base que consome e o botão "Sincronizar agora"; ao ativar sem artigos, a base é gerada na hora, e artigos criados à mão nas categorias do assunto passam a ser consumidos sozinhos. Documentos [Demo] geram artigos marcados como demo (não entram nos pacotes).
- Teste: `tests/assistente.php`.

## Próximos passos

Painel consolidado do SGS e importação real do SharePoint.
