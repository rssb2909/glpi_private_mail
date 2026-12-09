# Arquitetura

## Visão geral

O plugin segue o modelo nativo de plugins do GLPI 12:

- `setup.php` registra componentes e hooks;
- `hook.php` concentra instalação, remoção e ciclo de vida;
- `src/` usa o namespace `GlpiPlugin\Privatemail\`, carregado automaticamente pelo GLPI;
- `templates/` é exposto pelo namespace Twig `@privatemail/`;
- `front/` contém controladores legados executados após o boot do kernel do GLPI.

Não há alteração em arquivos do núcleo.

## Componentes

### `TicketTab`

Implementa `CommonGLPI` e é registrada com:

```php
Plugin::registerClass(TicketTab::class, ['addtabon' => [Ticket::class]]);
```

Responsabilidades:

- decidir se a aba deve aparecer (`getTabNameForItem()`);
- renderizar o formulário e o histórico (`displayTabContentForItem()`);
- delegar as regras de permissão para `Rights`;
- nunca enviar e-mail diretamente.

### `MailService`

Orquestra o envio:

1. revalida permissões;
2. interpreta e valida destinatários;
3. monta o assunto com prefixo obrigatório;
4. sanitiza o HTML e gera o texto alternativo;
5. grava a auditoria em estado `pending`;
6. resolve o remetente pela configuração do GLPI;
7. monta e envia a mensagem com `GLPIMailer`;
8. atualiza a auditoria para `success` ou `failure`.

O envio é **direto**. Não há uso de `QueuedNotification`, portanto o conteúdo confidencial não entra na fila de notificações.

### `Audit`

Estende `CommonDBTM` e mapeia a tabela `glpi_plugin_privatemail_audits`.

Métodos principais:

- `recordAttempt()`
- `markSuccess()`
- `markFailure()`
- `getForTicket()`
- `deleteForTicket()`

A classe só aceita categorias de erro conhecidas. Qualquer valor inesperado é convertido em `smtp`.

### `Rights`

Define as quatro chaves de direito e centraliza as verificações:

- `canViewTab()`
- `canSend()`
- `canViewAudit()`
- `canConfigure()`

`canSend()` exige o direito do plugin, visibilidade do ticket e `canUpdateItem()`.

### `Profile`

Estende `Profile` do GLPI e adiciona a aba **E-mail privado** ao formulário nativo de perfil. A matriz é renderizada com `displayRightsChoiceMatrix()`, usando uma coluna “Permitido” por direito.

O formulário posta em `front/profile.form.php` do próprio GLPI, que já trata a atualização de direitos.

### `Config`

Monta os dados de diagnóstico em modo somente leitura. Não grava configuração e não lê segredos.

### `SendResult`

Objeto imutável com:

- indicador de sucesso;
- categoria de erro;
- mensagem amigável ao usuário.

## Fluxo de envio

```text
Ticket (aba E-mail privado)
        |
        v
POST /plugins/privatemail/front/send.php
        |
        v
Rights::canSend($ticket)
        |
        v
MailService::send($ticket, $_POST)
        |
        +--> valida destinatários / assunto / corpo
        |
        +--> Audit::recordAttempt()  [pending]
        |
        +--> Config::getEmailSender()
        |
        +--> GLPIMailer::send()
        |
        +--> Audit::markSuccess() ou Audit::markFailure()
        |
        v
Redireciona para o ticket, aba E-mail privado
```

## Modelo de dados

```sql
glpi_plugin_privatemail_audits
- id
- tickets_id
- entities_id
- users_id
- date_sent
- recipients (JSON)
- result (pending|success|failure)
- error_category
```

Não existem colunas de assunto ou corpo. O JSON de destinatários é o único conteúdo armazenado, pois é necessário para a própria auditoria.

## Ciclo de vida

### Instalação

1. Executa `install/schema.sql`.
2. Registra os direitos com valor zero em todos os perfis.

### Desinstalação

1. Remove a tabela de auditoria.
2. Remove os direitos do plugin.

### Purga de ticket

O hook `ITEM_PURGE` remove as linhas de auditoria associadas ao ticket permanentemente excluído.

### Atualização

No GLPI 12 a função `plugin_privatemail_install()` também é executada quando uma nova versão do plugin é aplicada. Por isso ela é idempotente: o esquema usa `CREATE TABLE IF NOT EXISTS` e os direitos são adicionados apenas quando ainda não existem.

## Decisões de projeto

### Por que envio direto?

A fila de notificações do GLPI armazena o conteúdo renderizado da mensagem. Para um e-mail confidencial, isso violaria o requisito de não persistir o conteúdo. O envio direto mantém a mensagem apenas em memória durante a requisição.

### Por que auditoria em duas fases?

Uma linha `pending` criada antes do envio garante rastreabilidade mesmo se o processo for interrompido. Se a inserção falhar, o envio é abortado.

### Por que não usar o formulário de acompanhamento?

Acompanhamentos são visíveis no ticket e podem disparar notificações. A aba separada permite controlar o acesso e manter o conteúdo fora do histórico do ticket.

### Por que direitos próprios?

As permissões nativas de ticket não distinguem “enviar e-mail privado” de “atualizar ticket”. Direitos separados permitem conceder o recurso a perfis específicos sem ampliar outras capacidades.
