# Changelog

Todas as alterações relevantes deste plugin serão documentadas neste arquivo.

O formato segue [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e o versionamento segue [Semantic Versioning](https://semver.org/lang/pt-BR/).

## [1.0.0] - 2026-12-09

### Adicionado

- Aba **E-mail privado** em tickets do GLPI 12.
- Envio direto pela configuração de SMTP do GLPI, sem fila de notificações.
- Suporte a múltiplos destinatários em Para, Cc e Cco.
- Assunto com prefixo automático `[GLPI #<id>]`.
- Corpo HTML sanitizado com alternativa em texto puro.
- Auditoria por ticket com data, usuário, destinatários e situação.
- Quatro direitos independentes gerenciados na aba do perfil.
- Página de diagnóstico somente leitura.
- Tradução e documentação em português do Brasil.
- Testes unitários e de integração.
