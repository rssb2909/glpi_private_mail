# Testes

## Ambiente

Os testes usam o bootstrap do próprio GLPI 12 e exigem:

- uma instalação GLPI 12 com o plugin `privatemail` presente em `plugins/`;
- banco de dados de testes configurado;
- plugin ativo no banco usado pelos testes;
- dependências de desenvolvimento instaladas.

O bootstrap `tests/bootstrap.php` do plugin inclui `../../../tests/bootstrap.php` e falha se o plugin não estiver ativo.

## Instalação das dependências

Na pasta do plugin:

```bash
composer install
```

## Execução

```bash
vendor/bin/phpunit
```

Ou usando o script do `composer.json`:

```bash
composer test
```

## Suítes

### Unitários

`tests/Unit/MailServiceValidationTest.php`

- endereços válidos e inválidos;
- separadores `,` e `;`;
- duplicatas e campos vazios;
- caracteres de controle e injeção de cabeçalhos;
- limite de destinatários;
- prefixo do assunto;
- sanitização do assunto;
- corpo vazio e conversão de texto puro.

`tests/Unit/AuditMappingTest.php`

- codificação e decodificação do JSON de destinatários;
- normalização de estruturas incompletas;
- rótulos de resultado;
- categorias de erro conhecidas.

### Integração

`tests/Integration/PermissionsTest.php`

- direito de aba;
- envio exige direito + atualização do ticket;
- auditoria exige direito específico;
- configuração acessível por direito do plugin ou `config UPDATE`.

`tests/Integration/MailServiceSendTest.php`

- envio com mailer falso;
- verificação de remetente, destinatários, assunto, HTML e texto;
- ausência de registros em `glpi_queuednotifications`;
- falha de envio gera auditoria `failure` com categoria genérica.

`tests/Integration/AuditPersistenceTest.php`

- criação e atualização de linhas;
- listagem por ticket em ordem decrescente;
- ausência de colunas de assunto/corpo;
- remoção das linhas ao purgar o ticket.

## Verificação da tradução

O arquivo `.mo` é o artefato carregado em runtime. Para recompilar após alterar o `.po`:

```bash
./tools/compile-mo.py locales/pt_BR.po locales/pt_BR.mo
```

Ou, com o gettext instalado:

```bash
msgfmt -o locales/pt_BR.mo locales/pt_BR.po
```

## Teste manual com Mailpit ou Mailhog

1. Suba um servidor SMTP local, por exemplo:

   ```bash
   docker run -d --name mailpit -p 1025:1025 -p 8025:8025 axllent/mailpit
   ```

2. No GLPI, configure **Configuração > Notificações > Configuração de e-mail** para usar:
   - modo SMTP;
   - host `127.0.0.1` (ou o host do container);
   - porta `1025`;
   - sem autenticação.

3. Abra um ticket e envie um e-mail privado.
4. Confira a mensagem em `http://localhost:8025`.

Checklist:

- o destinatário recebeu a mensagem;
- o assunto começa com `[GLPI #<id>]`;
- Para, Cc e Cco estão corretos;
- o HTML e o texto alternativo estão legíveis;
- nenhum acompanhamento foi criado no ticket;
- o status e os atores do ticket não mudaram;
- nenhuma notificação foi disparada;
- o histórico mostra data, usuário, destinatários e sucesso;
- `glpi_queuednotifications` não recebeu o envio.

## Falha controlada

Para validar o caminho de erro:

1. Configure uma porta SMTP inválida.
2. Tente enviar.
3. Confirme que o histórico mostra **Falha** com a categoria **Falha de SMTP**.
4. Confirme que nenhum conteúdo foi armazenado.
