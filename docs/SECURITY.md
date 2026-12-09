# Segurança

Este documento descreve o modelo de ameaças e as mitigações aplicadas pelo plugin **GLPI Private Mail**.

## Princípios

1. O envio privado não deve criar rastros de conteúdo.
2. Toda decisão de permissão é tomada no backend.
3. O ticket é a fronteira de acesso: nenhuma operação é feita sem revalidar o ticket e a entidade.
4. Dados de SMTP e o conteúdo das mensagens nunca são registrados pelo plugin.

## CSRF

O GLPI 12 protege requisições `POST` globalmente por meio do `CheckCsrfListener`, que valida `Sec-Fetch-Site`/`Origin` no kernel. O plugin não usa tokens CSRF manuais, pois `Session::checkCSRF()` está depreciado e não é necessário no GLPI 12.

O controlador `front/send.php` aceita somente `POST`. Requisições de outros métodos retornam ao ticket sem enviar nada.

## XSS

- Os templates Twig usam escape automático.
- O HTML do corpo é sanitizado com `RichText::getSafeHtml()` antes de ser enviado.
- Imagens e arquivos embutidos são removidos do HTML, evitando pixels de rastreamento e conteúdo externo.
- A versão texto é gerada a partir do HTML já sanitizado.
- O assunto é tratado como texto puro e tem caracteres de controle removidos.
- O corpo não é exibido na aba nem armazenado no banco.

## IDOR e controle de acesso

O formulário envia apenas o `tickets_id`. O backend:

1. carrega o ticket novamente pelo ID;
2. chama `Rights::canSend($ticket)`;
3. verifica o direito `plugin_privatemail_send`;
4. verifica `canViewItem()`;
5. verifica `canUpdateItem()`;
6. verifica o acesso à entidade via APIs nativas do GLPI.

O `entities_id` nunca é aceito do formulário. A auditoria usa a entidade carregada do próprio ticket.

## Injeção de cabeçalhos SMTP

- Cada endereço é validado com `GLPIMailer::validateAddress()`.
- Endereços com `\r`, `\n`, caracteres de controle, `<`, `>`, aspas ou nomes são rejeitados.
- O assunto tem caracteres de controle removidos e é limitado a 200 caracteres no complemento.
- O prefixo `[GLPI #<id>]` é gerado exclusivamente pelo backend.
- Os endereços são convertidos em objetos `Symfony\Component\Mime\Address`.

## Limites de uso

- Máximo de 50 destinatários por campo (Para, Cc, Cco).
- Duplicatas são removidas dentro de cada campo.
- Corpo vazio é rejeitado, inclusive quando o editor envia apenas marcação vazia.

## Conteúdo confidencial

A tabela `glpi_plugin_privatemail_audits` contém somente:

- `tickets_id`
- `entities_id`
- `users_id`
- `date_sent`
- `recipients` (JSON com os endereços)
- `result`
- `error_category`

Não existem colunas para assunto, corpo, anexos ou credenciais.

Falhas de SMTP gravam apenas uma categoria fixa:

- `validation`
- `invalid_sender`
- `mailer_init`
- `smtp`
- `audit_unavailable`

A mensagem bruta do servidor não é persistida pelo plugin.

## Credenciais

O plugin nunca lê, exibe ou registra a senha de SMTP, tokens OAuth ou qualquer segredo de configuração. A página de diagnóstico mostra apenas:

- modo de envio;
- host e porta;
- remetente efetivo;
- versão do plugin, GLPI e PHP;
- direitos do usuário atual.

## Logs do núcleo

O método `GLPIMailer::send()` do GLPI registra erros de transporte em `files/_log/mail-error`. Esse é um comportamento do núcleo, fora do controle do plugin. O log pode conter o endereço do servidor e detalhes do erro, mas **não** recebe o assunto nem o corpo da mensagem enviada pelo plugin.

Recomenda-se restringir o acesso ao diretório `files/_log` aos administradores do servidor.

## Auditoria de tentativas

Antes do envio, o plugin cria uma linha com resultado `pending`. Se a linha não puder ser criada, o envio é abortado. Essa escolha garante que nenhuma mensagem seja enviada sem registro de auditoria.

Depois do envio, a linha é atualizada para `success` ou `failure`. Linhas `pending` remanescentes indicam interrupção inesperada do processo.

## Boas práticas operacionais

- Conceda o direito de envio apenas a perfis que realmente precisam.
- Revise periodicamente o direito de auditoria.
- Mantenha o GLPI e o plugin atualizados.
- Proteja o acesso ao banco de dados e aos logs do servidor.
- Use HTTPS para impedir interceptação de sessão e de formulários.
