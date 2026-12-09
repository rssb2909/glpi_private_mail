# GLPI Private Mail

Plugin para o GLPI 12 que adiciona uma aba **E-mail privado** aos tickets, permitindo que técnicos autorizados enviem mensagens confidenciais diretamente pela configuração de SMTP do GLPI.

O plugin foi feito para comunicações que **não devem** virar acompanhamento do ticket nem notificar o solicitante. O conteúdo da mensagem não é armazenado: o GLPI guarda apenas um histórico de auditoria com metadados do envio.

## Recursos

- Aba exclusiva **E-mail privado** dentro do ticket, sem usar o formulário de acompanhamento.
- Envio direto pelo `GLPIMailer`, sem passar pela fila de notificações (`glpi_queuednotifications`).
- Destinatários em **Para**, **Cc** e **Cco** (múltiplos endereços por campo).
- Assunto com prefixo obrigatório `[GLPI #<id>]` e complemento opcional.
- Corpo em HTML sanitizado e versão texto alternativo, usando o editor nativo do GLPI.
- Histórico por ticket com data/hora, usuário remetente, destinatários e situação.
- Quatro direitos independentes, sem concessão automática.
- Página de diagnóstico somente leitura, sem expor senhas.
- Interface e documentação em português do Brasil.

## Requisitos

- GLPI 12.0.0 ou superior.
- PHP 8.3 ou superior.
- Configuração de e-mail do GLPI funcionando (`Configuração > Notificações`).
- Permissão de escrita no diretório de plugins do GLPI para instalar o plugin.

> O plugin tem como alvo de compatibilidade a imagem `glpi/glpi:12.0.0` e PHP 8.3 ou superior.

## Instalação

1. Copie a pasta do plugin para `glpi/plugins/privatemail`:

   ```bash
   git clone https://github.com/rennanbrito/glpi-private-mail.git privatemail
   ```

2. Acesse **Configuração > Plugins** no GLPI.
3. Localize **GLPI Private Mail** e clique em **Instalar**.
4. Ative o plugin.
5. Configure os direitos em **Administração > Perfis**, na aba **E-mail privado** de cada perfil.

Também é possível instalar pela linha de comando:

```bash
php bin/console plugin:install privatemail
php bin/console plugin:activate privatemail
```

Detalhes adicionais estão em [`docs/INSTALL.md`](docs/INSTALL.md).

## Configuração de e-mail

O plugin não possui configuração própria de SMTP. Ele usa exatamente o que estiver definido em:

**Configuração > Notificações > Configuração de e-mail**

O remetente efetivo é resolvido pelo próprio GLPI, considerando a configuração da entidade do ticket e os endereços `De` e `Administrador`. A página de diagnóstico mostra o remetente global resolvido e se ele é válido.

## Permissões

Nenhum perfil recebe acesso automaticamente. Os direitos são concedidos na aba **E-mail privado** do perfil:

| Direito | O que permite |
|---|---|
| Visualizar a aba "E-mail privado" | Exibe a aba em tickets que o usuário já pode ver. |
| Enviar e-mail privado | Permite enviar, desde que o usuário também possa atualizar o ticket. |
| Visualizar a auditoria de e-mails privados | Exibe o histórico do ticket. |
| Administrar o plugin E-mail privado | Acessa a página de diagnóstico. |

Além do direito do plugin, o envio exige que o usuário tenha acesso à entidade do ticket e permissão de atualização (`canUpdateItem()`). Um perfil somente leitura não consegue usar o ticket como relay de e-mail.

## Uso

1. Abra um ticket.
2. Clique na aba **E-mail privado**.
3. Preencha o complemento do assunto (opcional), os destinatários e a mensagem.
4. Clique em **Enviar e-mail privado** e confirme.
5. Acompanhe o resultado no histórico exibido abaixo do formulário.

O envio:

- não cria acompanhamento;
- não altera atores, status ou datas do ticket;
- não dispara notificações do GLPI;
- não grava o assunto nem o corpo da mensagem no banco de dados do plugin.

## Privacidade e segurança

- O HTML do e-mail é sanitizado com `RichText::getSafeHtml()`.
- Endereços são validados com `GLPIMailer::validateAddress()`.
- Quebras de linha e caracteres de controle são rejeitados em destinatários e removidos do assunto, prevenindo injeção de cabeçalhos SMTP.
- O ticket e as permissões são sempre revalidados no backend.
- A proteção CSRF do GLPI 12 é aplicada globalmente às requisições `POST`.
- A auditoria armazena apenas metadados; falhas de SMTP são registradas com uma categoria genérica.
- Senhas e credenciais de SMTP nunca são lidas, exibidas ou registradas pelo plugin.

Consulte [`docs/SECURITY.md`](docs/SECURITY.md) para o modelo completo de ameaças e mitigações.

> **Observação:** o núcleo do GLPI registra erros brutos de SMTP em `files/_log/mail-error`. Esse comportamento é do core e não inclui o corpo ou o assunto da mensagem, mas pode conter endereços e detalhes do servidor.

## Estrutura do projeto

```text
privatemail/
├── setup.php                 # registro do plugin
├── hook.php                  # instalação, remoção e hooks
├── src/                      # classes PHP
├── front/                    # controladores de envio e diagnóstico
├── templates/                # interface Twig
├── install/                  # esquema do banco
├── locales/                  # traduções
├── css/ e js/                # estilos e confirmação
├── tests/                    # PHPUnit
└── docs/                     # documentação
```

## Testes

Os testes exigem uma instalação GLPI 12 com o plugin ativo e o banco de testes configurado.

```bash
composer install
vendor/bin/phpunit
```

As suítes incluem testes unitários de validação e testes de integração com o banco do GLPI. Consulte [`docs/TESTING.md`](docs/TESTING.md).

## Licença

GPL-3.0-or-later. Consulte [`LICENSE`](LICENSE).
