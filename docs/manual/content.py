"""Conteúdo do manual do Qualidade 360."""
from core import section

section('visao', '1. O que é o Qualidade 360', """
<p>O <b>Qualidade 360</b> é o plugin do GLPI que organiza os <b>documentos do sistema de gestão da qualidade</b> (políticas, procedimentos, instruções de trabalho, formulários e planos) e guarda a <b>evidência de quem leu cada um</b>. Cada documento tem dono, aprovador, processo, área, revisões e data da próxima revisão. Quando uma nova revisão é publicada, a ciência dos obrigados <b>recomeça</b>: o sistema sabe quem leu qual revisão, quando e de qual IP, e isso serve de prova em auditorias.</p>
<p>A versão 0.2.0 inclui também <b>auditorias internas, não conformidades e ações (CAPA), riscos e indicadores</b>. Ele funciona no <b>GLPI 11</b> e no <b>GLPI 12</b>. No menu lateral aparece só a entrada <b>Qualidade 360</b>; as demais telas são <b>abas dentro da própria tela</b>.</p>
<h3>Mapa do fluxo</h3>
<div class="fluxo-svg">[[fluxo]]</div>
<div class="cols">
  <div class="card"><h4>Para quem lê</h4><p>Em <b>Minhas leituras</b> vê só o que precisa ler, abre o documento e confirma "Li e compreendi", um a um ou em lote.</p></div>
  <div class="card"><h4>Para o dono do documento</h4><p>Cadastra, publica revisões com o PDF, define quem é obrigado e acompanha quem ainda não leu.</p></div>
  <div class="card"><h4>Para a qualidade</h4><p>Painel por área e processo, revisões vencidas, documentos sem dono, e o Controle de ciência com exportação para auditoria.</p></div>
  <div class="card"><h4>Para o administrador</h4><p>Cadastra processos e áreas (ligadas a grupos do GLPI), importa a lista do SharePoint e define os prazos.</p></div>
</div>
<h3>O que a versão 0.1.0 entrega</h3>
<table><thead><tr><th>Recurso</th><th>O que faz</th></tr></thead><tbody>
<tr><td><b>Documentos controlados</b></td><td>Código, título, tipo, processo, área, dono, aprovador, periodicidade de revisão, vigência e próxima revisão.</td></tr>
<tr><td><b>Revisões</b></td><td>Publicação com arquivo (PDF), número da revisão e resumo da mudança. A anterior vira obsoleta.</td></tr>
<tr><td><b>Conteúdo</b></td><td>Texto do PDF lido na publicação: aba Conteúdo na ficha e busca na lista mestra.</td></tr>
<tr><td><b>Registro de ciência</b></td><td>Por revisão: pessoa, data e hora, IP e como foi dada. Trilha encadeada por hash.</td></tr>
<tr><td><b>Obrigados</b></td><td>Regras por documento: todos, perfil, grupo/área, cargo ou pessoa.</td></tr>
<tr><td><b>Painel</b></td><td>Oito indicadores que abrem uma gaveta com a lista, mais documentos e processos por área.</td></tr>
<tr><td><b>Controle de ciência</b></td><td>Por documento e por pessoa; exportação em Excel (CSV) e relatório executivo em PDF.</td></tr>
<tr><td><b>Auditorias, NC/CAPA, riscos e indicadores</b></td><td>Registros do sistema de gestão com responsável, prazo, situação e escalonamento.</td></tr>
<tr><td><b>Importação</b></td><td>CSV com a lista de arquivos do SharePoint, com pré-visualização antes de gravar.</td></tr>
<tr><td><b>Integrações</b></td><td>Escalations, Portal OAK, assistente da Central de Ajuda e VMO.</td></tr>
</tbody></table>
<div class="tip"><b>Entrega 2 (v0.2.0).</b> Auditorias internas, não conformidades e CAPA, riscos e indicadores do SGS estão na <a href="#sgs">seção 11</a>.</div>
""")

section('acesso', '2. Perfis e direitos de acesso', """
<p>O plugin tem um direito próprio, que aparece na aba <b>Qualidade 360</b> de cada perfil, em <b>Administração → Perfis</b>. Essa aba pede o login de administrador e por isso não tem print aqui: abra um perfil da interface central e procure a aba com o nome do plugin, com uma linha de caixas de seleção.</p>
<table><thead><tr><th>Permissão</th><th>O que libera</th></tr></thead><tbody>
<tr><td><b>Ler</b></td><td>Ver o painel, os documentos vigentes e dar ciência em Minhas leituras.</td></tr>
<tr><td><b>Criar / Atualizar</b></td><td>Cadastrar e editar documentos, revisões em rascunho e regras de obrigados. Rascunhos ficam visíveis só para quem edita.</td></tr>
<tr><td><b>Excluir</b></td><td>Excluir documentos que ainda são rascunho e não têm ciência registrada.</td></tr>
<tr><td><b>Publicar</b></td><td>Publicar uma revisão (torna a anterior obsoleta e zera a ciência).</td></tr>
<tr><td><b>Ver a ciência de todos</b></td><td>Abre a aba Controle de ciência e as listas nominais.</td></tr>
<tr><td><b>Configurar</b></td><td>Processos e áreas, importação e prazos.</td></tr>
<tr><td><b>Gerir auditorias, NC/CAPA, riscos e indicadores</b></td><td>Cadastrar e atualizar esses registros. Quem só tem Ler consulta, mas não grava.</td></tr>
</tbody></table>
<div class="note"><b>Padrão da instalação.</b> Quem configura o GLPI recebe tudo; os demais perfis da interface central recebem só <b>Ler</b>. O administrador ajusta na aba do perfil. As abas da tela só aparecem para quem tem o direito correspondente.</div>
""")

section('fluxo', '3. O fluxo completo', """
<p>O ciclo de um documento segue cinco situações, mostradas no mapa da <a href="#visao">seção 1</a>: <b>Rascunho → Em revisão → Vigente → Revisão vencida</b>, e uma nova publicação leva de volta a Vigente. A ciência acompanha cada revisão.</p>
<h3 id="passo">Passo a passo</h3>
<ol>
<li><b>Cadastrar.</b> Em <a href="#documentos">Documentos</a> clique em <b>Novo documento</b>, preencha código, título, tipo, área, processo, dono e aprovador. O código pode ser sugerido pelo sistema.</li>
<li><b>Definir os obrigados.</b> Na ficha, aba <b>Obrigados e ciência</b>, adicione as regras (todos, perfil, grupo, cargo ou pessoa).</li>
<li><b>Publicar a revisão.</b> Aba <b>Revisões</b>: escolha o arquivo, informe a vigência e o que mudou, e clique em <b>Publicar revisão</b>. A revisão anterior vira obsoleta.</li>
<li><b>Dar ciência.</b> Cada obrigado vê o documento em <a href="#leituras">Minhas leituras</a> e confirma. O sistema grava pessoa, data, hora e IP.</li>
<li><b>Acompanhar.</b> O <a href="#painel">Painel</a> e o <a href="#ciencia">Controle de ciência</a> mostram quem falta. Passado o prazo, o Escalations avisa a cadeia definida.</li>
<li><b>Revisar.</b> Na data da próxima revisão o documento aparece como vencido; publicar nova revisão recomeça o ciclo.</li>
</ol>
<div class="tip"><b>Regra central:</b> a ciência vale para <b>uma revisão</b>. Quem leu a Rev04 precisa ler de novo a Rev05.</div>
""")

section('painel', '4. Painel da qualidade', """
<p>É a tela de entrada. Mostra a saúde do sistema documental em oito indicadores; <b>clicar em um indicador abre uma gaveta lateral</b> com a lista de documentos por trás do número.</p>
[[img:painel|Painel da qualidade com os indicadores e o gráfico de documentos por área]]
<table><thead><tr><th>Indicador</th><th>O que conta</th></tr></thead><tbody>
<tr><td>Documentos vigentes</td><td>Documentos com revisão vigente; o subtítulo informa quantos estão fora de vigência.</td></tr>
<tr><td>Revisão vencida</td><td>Vigentes cuja data da próxima revisão já passou.</td></tr>
<tr><td>Revisão a vencer</td><td>Vigentes dentro do prazo de aviso (padrão 30 dias).</td></tr>
<tr><td>Ciência registrada</td><td>Percentual de leituras obrigatórias já feitas (ex.: 112 de 173).</td></tr>
<tr><td>Leituras pendentes</td><td>Total de leituras que faltam e em quantos documentos.</td></tr>
<tr><td>Sem obrigados definidos</td><td>Documentos que exigem ciência, mas sem nenhuma regra de obrigados.</td></tr>
<tr><td>Sem dono</td><td>Vigentes sem responsável.</td></tr>
<tr><td>Em elaboração / revisão</td><td>Documentos que ainda não foram publicados.</td></tr>
</tbody></table>
<p>Abaixo dos indicadores há o gráfico <b>Documentos por área</b> (em dia, revisão vencida, em elaboração) e a tabela <b>Processos por área</b>.</p>
""")

section('documentos', '5. Documentos', """
<p>A lista mestra, em "Tabela principal": grupos que se recolhem, linha com borda colorida, avatar do dono, barra de ciência e data da próxima revisão. Clicar em uma linha abre a gaveta com o resumo e o botão <b>Abrir ficha</b>. A paginação é de 50 em 50.</p>
[[img:documentos|Lista mestra agrupada por área, com filtros]]
<h3>Filtros</h3>
<table><thead><tr><th>Campo</th><th>Para quê</th></tr></thead><tbody>
<tr><td>Buscar</td><td>Código, título, processo <b>e o texto do documento</b> (a partir de 3 letras). Quando o termo está só no texto, a linha mostra o trecho em "No texto: ...".</td></tr>
<tr><td>Tipo</td><td>Política, Procedimento, Instrução de trabalho, Formulário, Plano ou Outro.</td></tr>
<tr><td>Área / Processo</td><td>Restringe a uma área ou processo.</td></tr>
<tr><td>Situação</td><td>Rascunho, Vigente, Em revisão ou Obsoleto.</td></tr>
<tr><td>Revisão</td><td>Em dia, a vencer ou vencida.</td></tr>
<tr><td>Agrupar por</td><td>Área, processo, tipo ou situação.</td></tr>
<tr><td>Ciência</td><td>"Só com pendência" mostra apenas documentos com leitura faltando.</td></tr>
</tbody></table>
""")

section('ficha', '6. Ficha do documento', """
<p>Abre com um aviso do estado da ciência e quatro abas.</p>
<h3 id="ficha-geral">Visão geral</h3>
<p>Quatro cartões (situação, revisão vigente, próxima revisão e ciência) e o formulário <b>Dados do documento</b>.</p>
[[img:documento|Ficha do documento, aba Visão geral]]
<table><thead><tr><th>Campo</th><th>Explicação</th></tr></thead><tbody>
<tr><td>Código</td><td>Identificador único (ex.: 2.304). Pode ser deixado em branco para o sistema sugerir.</td></tr>
<tr><td>Título</td><td>Nome do documento, sem o código e sem "Rev".</td></tr>
<tr><td>Tipo</td><td>Política, Procedimento, Instrução de trabalho, Formulário, Plano ou Outro.</td></tr>
<tr><td>Área / Processo</td><td>Onde o documento vive no sistema de gestão.</td></tr>
<tr><td>Dono</td><td>Quem elabora e mantém.</td></tr>
<tr><td>Aprovador</td><td>Quem aprova as revisões.</td></tr>
<tr><td>Revisar a cada (meses)</td><td>Periodicidade; padrão 12 meses. Define a próxima revisão.</td></tr>
<tr><td>Exige ciência</td><td>Quando ligado (padrão), os obrigados precisam confirmar a leitura.</td></tr>
<tr><td>Observações</td><td>Texto livre.</td></tr>
</tbody></table>
<h3 id="ficha-revisoes">Revisões</h3>
<p>Formulário <b>Publicar nova revisão</b> e a lista das revisões, com vigência, resumo, arquivo, quem publicou, leituras e situação.</p>
[[img:documento_revisoes|Aba Revisões: publicar nova revisão e histórico]]
<table><thead><tr><th>Campo</th><th>Explicação</th></tr></thead><tbody>
<tr><td>Arquivo (PDF)</td><td>O arquivo da revisão. Fica guardado pelo hash do conteúdo e só é aberto por quem pode ver o documento.</td></tr>
<tr><td>Revisão nº</td><td>Vazio = a próxima. Não pode ser menor que a atual, a não ser com a opção de forçar.</td></tr>
<tr><td>Vigente desde</td><td>Data de início da vigência; a próxima revisão é calculada a partir dela.</td></tr>
<tr><td>O que mudou</td><td>Resumo da alteração, mostrado a quem vai ler.</td></tr>
</tbody></table>
<div class="warn"><b>Atenção:</b> ao publicar, a revisão anterior vira obsoleta e <b>a ciência de todos os obrigados recomeça</b>.</div>
<h3 id="ficha-conteudo">Conteúdo</h3>
<p>Mostra o <b>texto do PDF da revisão vigente</b>, lido no momento em que o arquivo é anexado. O campo <b>Procurar no texto</b> destaca e conta as ocorrências. A formatação original (tabelas, imagens) continua no PDF, aberto pela aba Revisões.</p>
<table><thead><tr><th>Aviso na aba</th><th>O que significa</th></tr></thead><tbody>
<tr><td>Ainda não tem arquivo anexado</td><td>Publique a revisão com o PDF.</td></tr>
<tr><td>PDF sem texto selecionável</td><td>O PDF é uma imagem escaneada; não há texto para ler (seria preciso OCR).</td></tr>
<tr><td>Só lê PDF</td><td>Arquivos Word e Excel ficam sem texto.</td></tr>
<tr><td>Leitor de PDF não instalado</td><td>O servidor precisa do pacote <code>poppler-utils</code> (comando <code>pdftotext</code>).</td></tr></tbody></table>
<h3 id="ficha-ciencia">Obrigados e ciência</h3>
<p>No alto, as <b>regras de quem deve dar ciência</b> (cada regra é uma etiqueta com um X para remover). Abaixo, o <b>registro de ciência</b> da revisão vigente, com o filtro Todos / Leram / Pendentes.</p>
[[img:documento_obrigados|Regras de obrigados e registro nominal de ciência]]
<table><thead><tr><th>Item</th><th>Explicação</th></tr></thead><tbody>
<tr><td>Tipo de regra</td><td>Todos, Perfil, Grupo/área, Cargo ou Pessoa.</td></tr>
<tr><td>Obrigados / Leram / Pendentes</td><td>Contagens da revisão vigente.</td></tr>
<tr><td>Data e hora, IP, Como</td><td>Evidência da ciência: quando, de qual endereço e por qual caminho (a própria pessoa, em lote, importação).</td></tr>
</tbody></table>
<p>O prazo para dar ciência depois da publicação (padrão 15 dias) aparece abaixo das regras; depois dele o Escalations avisa.</p>
<h3 id="ficha-historico">Histórico</h3>
<p>Trilha de tudo que aconteceu com o documento (cadastro, publicação, ciência, exportação). Cada linha guarda o hash da anterior; a tela confere se a corrente está <b>íntegra</b>.</p>
""")

section('leituras', '7. Minhas leituras', """
<p>A tela de quem precisa dar ciência. Lista só os documentos <b>vigentes que exigem a sua ciência</b>, agrupados por área.</p>
[[img:leituras|Minhas leituras: pendentes e já lidos]]
<ul>
<li><b>Li e compreendi</b> grava a ciência na hora, com data, hora e IP.</li>
<li>Marque várias linhas e use <b>Dar ciência nos selecionados</b> para confirmar em lote.</li>
<li>A etiqueta laranja <b>Falta a sua ciência</b> indica a pendência; <b>Revisão vencida</b> avisa que o documento passou da data de revisão.</li>
<li>Abaixo, <b>Já dei ciência</b> lista o que você já leu, com a revisão lida e a data.</li>
</ul>
<div class="tip">Só quem é obrigado por alguma regra vê pendência. Para os demais a lista aparece vazia.</div>
""")

section('ciencia', '8. Controle de ciência', """
<p>Para quem tem o direito <b>Ver a ciência de todos</b>: quem leu e quem ainda não leu cada documento vigente. Serve de evidência em auditorias.</p>
[[img:ciencia|Controle de ciência com filtros, totais e exportações]]
<table><thead><tr><th>Elemento</th><th>Explicação</th></tr></thead><tbody>
<tr><td>Buscar</td><td>Nome da pessoa (na visão por pessoa) ou documento.</td></tr>
<tr><td>Área, Processo, Tipo</td><td>Filtros do que entra no controle.</td></tr>
<tr><td>Só com pendência</td><td>Mostra apenas quem ou o que ainda tem leitura faltando.</td></tr>
<tr><td>Por documento</td><td>Obrigados, leram, pendentes e uma barra de progresso, por área.</td></tr>
<tr><td>Por pessoa</td><td>O que cada pessoa leu e o que lhe falta.</td></tr>
<tr><td>Exportar Excel (CSV)</td><td>Planilha com ponto e vírgula e acentos corretos; abre direto no Excel.</td></tr>
<tr><td>Relatório PDF</td><td>A4 com capa, resumo, quadro por área, por documento e por pessoa, logo da OAK em todas as páginas e rodapé com data, usuário e confidencial.</td></tr>
</tbody></table>
<p>As exportações respeitam os filtros da tela e <b>ficam registradas no histórico</b>.</p>
""")

section('processos', '9. Processos e áreas', """
<p>Mostra como a empresa organiza o sistema de gestão: cada documento pertence a um processo e cada processo a uma área. Na instalação, o plugin cria as áreas a partir das pastas do SharePoint (Engenharia, Marketing, Recursos Humanos, Sistemas Internos e outras) e liga a grupos do GLPI de mesmo nome quando existem. Esses cadastros nascem como <b>Automática</b> e aguardam a sua revisão.</p>
[[img:processos|Cadastro de áreas, ligadas a grupos do GLPI]]
<table><thead><tr><th>Campo</th><th>Explicação</th></tr></thead><tbody>
<tr><td>Área</td><td>Nome da área.</td></tr>
<tr><td>Grupo do GLPI</td><td>Vínculo usado nas regras de obrigados por área.</td></tr>
<tr><td>Dono</td><td>Responsável pela área.</td></tr>
<tr><td>Processos / Documentos</td><td>Quantos processos e documentos há na área.</td></tr>
<tr><td>Origem</td><td>Automática (lida do ambiente) ou Manual. O que for editado à mão não é sobrescrito.</td></tr>
</tbody></table>
<p>Abaixo das áreas fica o cadastro de <b>processos</b>, cada um ligado a uma área e com um dono.</p>
""")

section('importacao', '10. Importação do SharePoint', """
<p>Traz a lista de documentos do site da Qualidade. A tela <b>mostra o que faria</b> e só grava quando você confirma.</p>
[[img:importacao|Importação por CSV com pré-visualização]]
<table><thead><tr><th>Coluna do CSV</th><th>O que vira</th></tr></thead><tbody>
<tr><td>arquivo</td><td>Código, título e revisão saem do nome (ex.: <code>2.304 - Procedimento de Férias Rev04.pdf</code>).</td></tr>
<tr><td>biblioteca</td><td>Tipo do documento (Políticas, Procedimentos, Instruções de Trabalho, Formulários, Plano).</td></tr>
<tr><td>pasta</td><td>Área.</td></tr>
<tr><td>processo</td><td>Processo, criado se não existir.</td></tr>
<tr><td>modificado</td><td>Data de vigência.</td></tr>
<tr><td>link</td><td>Endereço original no SharePoint.</td></tr>
</tbody></table>
<p>O que faltar fica em branco para ser completado depois. <b>Rodar de novo não duplica:</b> o mesmo código só sobe de revisão.</p>
<div class="note">A importação real do SharePoint ainda não foi feita: ela depende do arquivo com a lista e de autorização para baixar os PDFs.</div>
""")

section('sgs', '11. Auditorias, não conformidades, riscos e indicadores', """
<p>As quatro abas seguem o mesmo padrão: <b>indicadores no topo</b> (clicar neles filtra a lista), lista em grupos recolhíveis por situação, <b>gaveta lateral</b> com o resumo ao clicar numa linha e formulário na própria gaveta. Quem tem só <b>Ler</b> consulta; quem tem <b>Gerir auditorias, NC/CAPA, riscos e indicadores</b> cadastra, edita e exclui.</p>
<div class="tip"><b>Exportações.</b> No alto de cada aba há <b>Exportar Excel (CSV)</b>, com todos os registros daquele tipo (um arquivo por aba; em Indicadores, uma linha por medição), e <b>Relatório PDF</b>, o relatório executivo do SGS: capa com o logo da OAK, resumo, auditorias, não conformidades, ações CAPA em aberto, matriz de riscos e indicadores, com rodapé de data, usuário, confidencial e "Página x de y". Quem pode ler pode exportar, e cada exportação fica registrada no histórico.</div>
<h3 id="sgs-aud">11.1 Auditorias</h3>
<table><thead><tr><th>Campo</th><th>Explicação</th></tr></thead><tbody>
<tr><td>Título, Área e Processo auditados</td><td>O que será auditado.</td></tr>
<tr><td>Auditor líder</td><td>Responsável; recebe o aviso do Escalations.</td></tr>
<tr><td>Data prevista / realizada</td><td>Atrasada quando passa da prevista e a auditoria não foi concluída. Ao concluir sem data, o sistema preenche a de hoje.</td></tr>
<tr><td>Situação</td><td>Planejada, Em andamento, Concluída ou Cancelada.</td></tr>
<tr><td>Escopo e critérios / Resultado</td><td>Texto livre. A coluna "NCs geradas" conta as não conformidades ligadas.</td></tr>
</tbody></table>
<p class="muted">Uma auditoria com não conformidades ligadas não pode ser excluída.</p>
<h3 id="sgs-nc">11.2 Não conformidades e ações (CAPA)</h3>
[[img:ncs|Não conformidades agrupadas por situação, com indicadores que filtram]]
[[img:nc_gaveta|Gaveta da não conformidade com ações e botões]]
<table><thead><tr><th>Campo</th><th>Explicação</th></tr></thead><tbody>
<tr><td>Origem</td><td>Auditoria interna, reclamação de cliente, processo, risco, indicador ou outra. Para auditoria, escolha a auditoria de origem.</td></tr>
<tr><td>Gravidade</td><td>Maior, Menor ou Observação. Maior abre o escalonamento com severidade maior.</td></tr>
<tr><td>Responsável / Prazo para tratar</td><td>Quem responde e até quando. Passado o prazo, aparece "atrasada" e o Escalations age.</td></tr>
<tr><td>Situação</td><td>Aberta, Em análise, Em ação, Verificação de eficácia ou Fechada.</td></tr>
<tr><td>Descrição, Causa raiz, Verificação de eficácia</td><td>O fato, por que aconteceu e como se confirmou que não volta.</td></tr>
</tbody></table>
<p>Na segunda aba, <b>Ações (CAPA)</b>, cada ação tem tipo (contenção, corretiva ou preventiva), responsável, prazo, data de conclusão e situação (Aberta, Concluída, Cancelada). O botão <b>Nova ação</b> da gaveta da não conformidade já vem com ela escolhida.</p>
<h4>Sinalizador de leitura por área</h4>
<p>No primeiro sinal de erro numa área (uma não conformidade aberta nela), o plugin consulta o <b>registro de ciência</b> dos documentos vigentes da <b>área</b> (e do <b>processo</b>) da NC. Quem devia ler e ainda não leu deixa a NC <b>sinalizada</b>:</p>
<ul>
<li><b>Quem deve ler:</b> as regras do próprio documento (todos, perfil, grupo, cargo ou pessoa). Documento sem regra usa os <b>membros do grupo do GLPI da área</b> (definido em Processos e áreas).</li>
<li><b>Na lista:</b> etiqueta vermelha "N sem ler na área" e o indicador <b>Leitura pendente</b>.</li>
<li><b>Na gaveta:</b> quadro "Leitura na área" com cada documento, quantos leram e os nomes de quem não leu.</li>
<li><b>Primeiro sinal:</b> ao registrar a NC, a situação de leitura da área é guardada como evidência e não muda depois.</li>
<li><b>Painel "Sinalizador por área":</b> uma linha por área com NCs abertas, documentos pendentes e pessoas sem ler (Alerta = NC aberta + leitura pendente; Atenção = só leitura pendente).</li>
<li><b>Escalations:</b> NC aberta com leitura pendente gera o alerta "Leitura pendente na área da NC" e o encerra quando a área lê tudo.</li>
</ul>
<div class="warn"><b>Regra de fechamento:</b> a não conformidade só fecha se <b>todas as ações estiverem concluídas ou canceladas</b> e a <b>verificação de eficácia</b> estiver preenchida. A data de fechamento é gravada automaticamente.</div>
<h3 id="sgs-risk">11.3 Riscos</h3>
<p>Cada risco tem probabilidade e impacto de 1 a 5; a pontuação é o produto dos dois e define o nível:</p>
<table><thead><tr><th>Pontos</th><th>Nível</th></tr></thead><tbody><tr><td>1 a 4</td><td>Baixo</td></tr><tr><td>5 a 9</td><td>Médio</td></tr><tr><td>10 a 14</td><td>Alto</td></tr><tr><td>15 ou mais</td><td>Crítico</td></tr></tbody></table>
<p>Outros campos: categoria (segurança da informação, operacional, conformidade, continuidade, fornecedor), área, processo, dono, tratamento (mitigar, aceitar, transferir, evitar), situação (Identificado, Em tratamento, Mitigado, Aceito), próxima análise e plano de tratamento. Riscos <b>críticos</b> ainda não mitigados nem aceitos vão ao Escalations.</p>
<h3 id="sgs-ind">11.4 Indicadores</h3>
[[img:indicadores|Indicadores agrupados por situação: fora da meta, na meta e sem medição]]
<table><thead><tr><th>Campo</th><th>Explicação</th></tr></thead><tbody>
<tr><td>Meta e "Melhor quando"</td><td>Maior que a meta (ex.: chamados no prazo ≥ 95%) ou menor (ex.: tempo de resolução ≤ 8 h).</td></tr>
<tr><td>Frequência</td><td>Mensal, trimestral ou anual (orienta quem mede).</td></tr>
<tr><td>Lançar medição</td><td>Na gaveta: período (mês) e valor. A mesma competência é substituída. A situação sai da <b>última medição</b>.</td></tr>
</tbody></table>
<p>Indicador <b>fora da meta</b> é enviado ao Escalations e volta ao normal quando uma medição dentro da meta é lançada.</p>
""")

section('distribuicao', '11B. Distribuição de documentos novos', """
<p>A tela <b>Distribuição</b> (para quem configura ou vê tudo) define <b>quem deve ler</b> cada documento novo e como a área é avisada e medida.</p>
<table><thead><tr><th>Campo</th><th>Explicação</th></tr></thead><tbody>
<tr><td>Prazo para ler</td><td>Dias após a vigência para a ciência. Vale para o acompanhamento no Escalations.</td></tr>
<tr><td>Avisar a área</td><td>Quando um documento novo (ou nova revisão) é publicado, quem deve ler recebe um <b>aviso em pop-up</b> pelo Escalations.</td></tr>
<tr><td>Enviar ao Escalations</td><td>Liga o acompanhamento da ciência pendente: o Escalations cobra até o prazo e escala conforme a hierarquia.</td></tr>
<tr><td>Regra: Área, Tipo, Entidade</td><td>Combinam com o documento. "Qualquer" vale para todos.</td></tr>
<tr><td>Regra: Quem deve ler</td><td>Pessoa, grupo do GLPI, perfil, cargo, <b>entidade</b> ou <b>área</b> (membros do grupo do GLPI da área).</td></tr>
</tbody></table>
<p>Ao publicar, as regras que combinam viram os <b>obrigados</b> do documento (somam-se aos definidos à mão). A tabela "Documentos novos" mostra, por documento dos últimos 60 dias, quantos devem ler, quantos leram e o percentual; a leitura da área também aparece no sinalizador por área.</p>
""")

section('normas', '11A. Normas (ISO/IEC 20000-1)', """
<p>A tela <b>Normas</b> usa a <b>ISO/IEC 20000-1:2018</b> (gestão de serviços) como base, no ciclo <b>PDCA</b>: Planejar (cláusulas 4 a 7), Fazer (8), Verificar (9) e Agir (10). Cada requisito mostra quantos documentos vigentes o atendem, NCs abertas, auditorias e riscos ligados, e se é uma <b>lacuna</b> (sem documento).</p>
<table><thead><tr><th>Onde ligar</th><th>Como</th></tr></thead><tbody>
<tr><td>Documento</td><td>No formulário do documento, "Requisitos da norma que este documento atende".</td></tr>
<tr><td>Não conformidade</td><td>"Requisito da norma descumprido".</td></tr>
<tr><td>Auditoria e risco</td><td>"Requisitos da norma".</td></tr>
</tbody></table>
<p>As cláusulas vêm com títulos resumidos em palavras próprias; o texto da norma é licenciado, então confira os títulos com a cópia da empresa. A mesma estrutura aceita outras normas (por exemplo ISO/IEC 27001).</p>
""")

section('regras', '12. Regras que o sistema aplica', """
<ul>
<li>A ciência é <b>por revisão</b>: publicar nova revisão torna a anterior obsoleta e zera a ciência.</li>
<li>Cada pessoa tem <b>uma ciência por revisão</b>; confirmar duas vezes não duplica.</li>
<li>Só entram como obrigados usuários <b>ativos e com perfil</b>.</li>
<li>Documento sem nenhuma ciência e em rascunho pode ser excluído; os demais ficam, para preservar a evidência.</li>
<li>Rascunhos só aparecem para quem edita, publica ou vê tudo.</li>
<li>Os arquivos são guardados pelo hash do conteúdo e abertos só por quem tem direito de ver o documento.</li>
<li>A trilha de auditoria é encadeada por hash; qualquer alteração fora do sistema quebra a corrente e é apontada.</li>
</ul>
<h3>Prazos (padrões)</h3>
<table><thead><tr><th>Ajuste</th><th>Padrão</th><th>Efeito</th></tr></thead><tbody>
<tr><td>Prazo da ciência</td><td>15 dias</td><td>Depois da publicação, o Escalations passa a cobrar.</td></tr>
<tr><td>Revisar a cada</td><td>12 meses</td><td>Define a próxima revisão.</td></tr>
<tr><td>Aviso de revisão</td><td>30 dias</td><td>Quando o documento entra em "a vencer".</td></tr>
<tr><td>Escalonar</td><td>Ligado</td><td>Liga ou desliga o envio ao Escalations.</td></tr>
</tbody></table>
""")

section('integracoes', '13. Integrações e assistente', """
<table><thead><tr><th>Integração</th><th>O que faz</th></tr></thead><tbody>
<tr><td><b>Escalations</b></td><td>Documentos: <code>revisao_vencida</code> e <code>ciencia_pendente</code>. Entrega 2: <code>auditoria_prazo</code>, <code>nc_prazo</code> e <code>capa_atrasada</code> (acompanham o prazo), <code>risco_critico</code> e <code>indicador_fora</code> (escalam na hora). Resolve sozinho quando a revisão é feita ou a leitura concluída. Uma hierarquia padrão é criada na instalação (gestão da qualidade → gestão superior). Só age se o Escalations estiver ativo.</td></tr>
<tr><td><b>Portal OAK</b></td><td>Cartão do plugin na página inicial para quem tem o direito, com atalhos para Documentos, Minhas leituras e Controle de ciência.</td></tr>
<tr><td><b>Assistente da Central de Ajuda</b></td><td>Ensina cada tela e cada campo, explica do que trata cada documento (há um artigo na base para cada um) e orienta sobre auditoria, NC/CAPA, riscos e indicadores. Responde "do que trata o procedimento de férias?", "o que coloco no campo Revisar a cada?", "o que tenho para ler?", "quem não leu a política X?" e "quais revisões estão vencidas?". Veja a <a href="#assistente">seção 13A</a>.</td></tr>
<tr><td><b>Leitura do ambiente</b></td><td>Na instalação e todo dia, lê áreas e grupos e cria rascunhos para revisão, sem sobrescrever o que foi editado à mão.</td></tr>
<tr><td><b>VMO</b></td><td>O plugin é uma iniciativa do roadmap de integração (<code>tools/vmo_roadmap.php</code>).</td></tr>
</tbody></table>
""")

section('assistente', '13A. O assistente: ensina e conhece cada documento', """
<p>O assistente da Central de Ajuda é um <b>assunto próprio</b> do Qualidade 360: dentro das telas do plugin ele responde só sobre qualidade (chamados e outros assuntos recebem um aviso). Ele faz quatro coisas.</p>
<table><thead><tr><th>O que faz</th><th>Exemplos de pergunta</th></tr></thead><tbody>
<tr><td><b>Ensina cada tela e cada campo</b>, com dicas</td><td>"O que coloco no campo <i>Revisar a cada</i>?", "Como publico uma nova revisão?", "Para que serve a aba Conteúdo?", "O que preencho em uma não conformidade?"</td></tr>
<tr><td><b>Explica cada documento</b> (um artigo na base por documento vigente)</td><td>"Do que trata o procedimento de férias?", "Quem é o dono do 2.304?", "Qual a próxima revisão da política de senhas?", "O que diz a instrução 3.400 sobre acesso físico?"</td></tr>
<tr><td><b>Acha documentos por assunto</b></td><td>"Quais documentos tratam de segurança da informação?", "Onde está o procedimento de login no RM?"</td></tr>
<tr><td><b>Orienta e consulta</b></td><td>"O que tenho para ler?", "Quem ainda não deu ciência?", "Quais revisões estão vencidas?", "Como aprendo a usar o Qualidade 360?"</td></tr>
</tbody></table>
<h3>Um artigo na base para cada documento</h3>
<p>Para cada documento <b>vigente</b> o plugin cria na base da Central de Ajuda um artigo nas categorias <b>Documentos da qualidade › Políticas, Procedimentos, Instruções de trabalho, Formulários, Planos</b>, com: <b>Do que trata</b> (objetivo lido do PDF), <b>Principais pontos</b> (seções do documento), <b>Quem deve ler e como dar ciência</b>, <b>Revisão e vigência</b> e <b>Onde está o documento</b>. O artigo é atualizado ao publicar uma revisão e na rotina diária; documento que deixa de ser vigente tem o artigo arquivado.</p>
<div class="tip"><b>Dica.</b> Anexe sempre o PDF na revisão: é dele que vêm o objetivo, as seções e os trechos que o assistente cita.</div>
<h3>Ativar e desativar na Central de Ajuda</h3>
<ol>
<li>Em <b>Central de Ajuda → Configuração → O assistente conversa com</b>, marque <b>Qualidade 360</b> (a etiqueta "consome a base: N artigos" mostra quantos artigos ele usa) e salve. Se ainda não há artigos, eles são gerados na hora.</li>
<li>Em <b>Base de conhecimento dos assuntos</b>, o botão <b>Sincronizar agora</b> atualiza os artigos quando quiser.</li>
<li>Para desligar, desmarque a caixa: o botão "Dúvida sobre Qualidade 360?" some das telas.</li>
</ol>
<p>O assistente também <b>aprende sozinho</b>: qualquer artigo publicado nas categorias <i>Documentos da qualidade</i> ou <i>Usando o Qualidade 360</i> (inclusive os criados à mão) passa a ser consumido, sem configurar nada. Os guias e a trilha de aprendizado (<i>Usando o Qualidade 360</i>) podem ser levados para a produção em <b>Levar para outro ambiente → Baixar só os artigos de ensino</b>.</p>
""")

section('faq', '14. Perguntas frequentes e solução de problemas', """
<h4>Não vejo o menu Qualidade 360.</h4>
<p>O perfil precisa do direito <b>Ler</b> na aba Qualidade 360, em Administração → Perfis. Depois de mudar o direito, saia e entre de novo no GLPI.</p>
<h4>Não aparece a aba Controle de ciência.</h4>
<p>Falta o direito <b>Ver a ciência de todos</b>. As abas Processos e áreas e Importação pedem <b>Configurar</b>.</p>
<h4>Publiquei uma revisão e todo mundo voltou a ficar pendente.</h4>
<p>É o comportamento esperado: a ciência vale por revisão. Para corrigir apenas um erro de digitação, edite os dados do documento sem publicar nova revisão.</p>
<h4>Nenhuma pessoa aparece como obrigada.</h4>
<p>O documento não tem regras. Na aba <b>Obrigados e ciência</b> adicione uma regra. O painel mostra esses casos em "Sem obrigados definidos".</p>
<h4>A pessoa não aparece na regra por grupo ou cargo.</h4>
<p>Só entram usuários ativos e com perfil. Confira se o usuário está no grupo do GLPI ligado à área, ou com o mesmo título (cargo).</p>
<h4>A importação não criou o que eu esperava.</h4>
<p>Use primeiro <b>Pré-visualizar</b>. As colunas aceitas são arquivo, biblioteca, pasta, processo, modificado e link; sem a coluna arquivo nada é importado.</p>
<h4>A tela demora para abrir.</h4>
<p>O dado vem de uma chamada ao servidor (<code>front/api.php</code>). Em servidor muito carregado, aguarde alguns segundos.</p>
<h4>Aparecem documentos [Demo].</h4>
<p>São dados de demonstração do laboratório; em produção não existem.</p>
""")
