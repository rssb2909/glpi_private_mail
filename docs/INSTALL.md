# Instalação

## Pré-requisitos

- GLPI **12.0.0** ou superior.
- PHP **8.3** ou superior com as extensões exigidas pelo GLPI.
- Acesso de escrita ao diretório `plugins/` do GLPI durante a instalação.
- Configuração de e-mail do GLPI já funcional.

Verifique a configuração de e-mail em **Configuração > Notificações > Configuração de e-mail**. O plugin usa o mesmo remetente e o mesmo transporte definidos ali.

## Instalação manual

1. Baixe ou clone o repositório dentro da pasta de plugins do GLPI, usando exatamente o nome `privatemail`:

   ```bash
   cd /caminho/do/glpi/plugins
   git clone https://github.com/rennanbrito/glpi-private-mail.git privatemail
   ```

2. Garanta que o usuário do servidor web possa ler os arquivos:

   ```bash
   chown -R www-data:www-data privatemail
   find privatemail -type d -exec chmod 755 {} \;
   find privatemail -type f -exec chmod 644 {} \;
   ```

3. No GLPI, acesse **Configuração > Plugins**.
4. Localize **GLPI Private Mail**.
5. Clique em **Instalar** e depois em **Ativar**.

A instalação cria a tabela `glpi_plugin_privatemail_audits` e registra os quatro direitos do plugin com valor zero em todos os perfis existentes.

## Instalação pela linha de comando

Na raiz do GLPI:

```bash
php bin/console plugin:install privatemail
php bin/console plugin:activate privatemail
```

Se o comando `plugin:install` não existir na sua versão, use a interface web.

## Concessão de direitos

1. Acesse **Administração > Perfis**.
2. Escolha o perfil que poderá usar o recurso.
3. Abra a aba **E-mail privado**.
4. Marque os direitos desejados e salve.

| Direito | Recomendado para |
|---|---|
| Visualizar a aba | Técnicos que devem ver a aba. |
| Enviar e-mail privado | Técnicos autorizados a enviar mensagens confidenciais. |
| Visualizar a auditoria | Supervisores e auditores. |
| Administrar o plugin | Administradores do GLPI. |

O direito de envio não substitui as permissões do ticket: o usuário também precisa poder ver e atualizar o ticket.

## Atualização

1. Substitua os arquivos do plugin pela nova versão.
2. Acesse **Configuração > Plugins**.
3. Se o GLPI indicar atualização pendente, clique em **Atualizar**.

A função de instalação é idempotente e também é executada quando o GLPI aplica uma atualização de versão. Ela recria o esquema somente se necessário e adiciona direitos que ainda não existam.

## Desinstalação

1. Desative o plugin em **Configuração > Plugins**.
2. Clique em **Desinstalar**.

A desinstalação remove:

- a tabela `glpi_plugin_privatemail_audits`;
- os direitos `plugin_privatemail_*` de todos os perfis.

Os tickets e seus dados nativos não são alterados.

## Solução de problemas

### A aba não aparece

- Confirme que o plugin está ativo.
- Confira o direito **Visualizar a aba "E-mail privado"** no perfil do usuário.
- Confirme que o usuário pode ver o ticket e a entidade.
- Limpe o cache do GLPI e faça login novamente após alterar direitos.

### O envio falha

- Verifique a página de diagnóstico do plugin.
- Confirme que o remetente efetivo é um endereço válido.
- Teste o envio de e-mail nas configurações nativas do GLPI.
- Consulte `files/_log/mail-error` no servidor. O plugin não registra o conteúdo da mensagem, mas o núcleo do GLPI pode registrar o erro bruto do SMTP.

### O editor de texto não aparece

- Verifique se o navegador bloqueia scripts.
- Confirme que o TinyMCE nativo do GLPI está disponível no perfil do usuário.
- Sem o editor, o campo continua aceitando texto puro, que é convertido em HTML seguro no envio.
