# Edi no site v2 · prévia isolada

Implementação sobre a PR #77. Com o servidor normal, a entrada do rodapé conserva a FAQ. O painel só é montado com o servidor de desenvolvimento do PHP e o router de testes em loopback. Nenhuma opção da URL o ativa. O manifesto, o diretório publicado, o FTP, as proteções e as automações permanecem sem alterações de configuração.

## Reproduzir

Com PHP 8.4 e o Playwright do projeto, no diretório do repositório, num ambiente de testes privado, utilizar apenas dados fictícios. Não reutilizar diretórios de sessões, configurações da produção ou chaves reais.

```sh
export EDI_PREVIEW_VAR="$(mktemp -d)"
php -n -d allow_url_fopen=0 -d disable_functions=mail,fsockopen,pfsockopen,stream_socket_client -S 127.0.0.1:4380 -t site-v2/www tests/site-v2/edi-preview.php
```

Em outro terminal, executar `node tests/site-v2/edi.cjs`. O teste utiliza o Chrome ou o executável em `ATENDIMENTO_QA_CHROMIUM`. Para guardar capturas, apontar `EDI_EVIDENCE` para uma pasta privada, existente e fora do Git. O retrato é opcional. `EDI_PREVIEW_PORTRAIT` pode apontar para o PNG aprovado com nome `edi-retrato.png`. Sem ele aparece a esfera.

Abrir [a prévia local](http://127.0.0.1:4380/pt/). Experimentar o botão flutuante, aceitar o uso da sessão, escolher o serviço e escrever. Mudar de página e abrir pelo rodapé. Usar “Rever pedido de contacto” para transferir, após confirmação, apenas um resumo editável ao formulário. É necessário preencher os campos, dar novo consentimento e enviar manualmente. Sem conta criada, envio externo, preços privados, cobrança ou atendimento humano real. O simulador é determinístico e não requer um modelo.

Parar o servidor ao terminar o ensaio. A sessão de teste expira após 30 minutos sem nova mensagem confirmada. O botão de apagar elimina a sessão atual. O coletor do PHP remove ficheiros expirados em chamadas posteriores. Não conservar o diretório temporário como evidência.

## Contrato e limites

- O navegador usa POST JSON no mesmo domínio em `/api/edi`, com origem verificada, cabeçalho `X-Branct-Chat: 1` e cookie HttpOnly SameSite Strict limitado ao caminho. A sessão de simulação nunca vai para as ferramentas de medição.
- `abrir` lê o estado. `autorizar` exige aceite e estabelece a sessão antes de qualquer mensagem. `mensagem` recebe revisão, ID único e até 600 caracteres. `ler_resposta_ia` confere o mesmo ID. `apagar` exige a revisão atual. Uma nova mensagem de uma aba desatualizada é recusada. O navegador guarda na sessão da aba apenas o ID por confirmar. O texto fica na memória da página e na sessão PHP privada durante o ensaio.
- A ponte acrescenta no servidor os campos `token` e `session_id` à ação do Chat IA. O simulador gera uma autorização fictícia por sessão. A resposta precisa de ID correspondente, recibo e resposta textual limitada. Consulta concluída exige `estado=recebida`. Nenhuma consulta reenvia a pergunta. Não há ficheiros nem comandos arbitrários. As respostas usam texto simples.
- O contexto vem de `data-page` e `data-lang`. O simulador usa os módulos do CRM em cada idioma e reconhece um conjunto limitado de intenções. Apenas a prévia privada da equipa fornece o catálogo de ensaio. O servidor público não deve carregar o router de testes.
- Contactos continuam a usar `/api/leads`, `intent=contact`, aceite próprio e atribuição já existente. O simulador testa a validação, o bloqueio e a deduplicação no PHP. O recibo local regista apenas metadados. O formulário de registo mantém um caminho independente.
- Os eventos locais `EdiOpen`, `EdiConversationStart`, `EdiServiceInterest` e `EdiLeadQualified` exigem medição autorizada. Só contêm tipo de evento, página, idioma e eventualmente serviço. Preserva-se o evento Lead já existente. A transferência do resumo não significa que uma pessoa aceitou o atendimento, que foi marcada reunião ou que houve venda.
- Na indisponibilidade da ponte, manter a FAQ e o contacto manual. O número de tentativas por sessão é limitado. O ensaio não mede proteção distribuída nem comprova isolamento entre clientes reais.

## Proposta para revisão antes da ativação

1. Validar o painel e os formulários com a equipa em ambiente isolado. Rever PT, IT, HR e EN, incluindo aparelhos reais, foco e teclado. Confirmar o conteúdo e os limites das ofertas fora do repositório público.
2. Homologar a emissão e revogação de autorizações individuais no gateway real, vinculação à empresa no servidor, recuperação de recibos, limitação por origem, prazos de conservação e proteção de dados. Exigir HTTPS com verificação de certificados, cookie Secure e gestão privada de segredos. Validar o contrato com o CRM de teste e o aceite humano antes de medir encaminhamentos.
3. Propor separadamente a ativação e, se necessário, a inclusão de recursos versionados (retrato e módulo diferido) no manifesto. Seguir o procedimento de governação aplicável aos ficheiros protegidos. Esta PR não inclui essa autorização nem altera a sentinela.
4. Apenas após revisão humana do SHA, verificações obrigatórias e autorização de publicação, usar o fluxo normal do GitHub. Não implantar o simulador. Validar rotas, formulários, empresa, isolamento e recibos após qualquer ativação aprovada.
5. Na prévia, voltar ao router normal `site-v2/www/index.php` para restaurar o comportamento anterior. Em produção, prever desligamento imediato do painel pelo servidor e recuperação da última versão validada pelo processo oficial, sem alterar DNS ou permissões.
