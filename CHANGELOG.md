# Changelog — tema contabilidade-pro

Cada commit sobe a versão do `style.css` (ver "Versão" no `CLAUDE.md`).
Mais recente primeiro.

## 2026-12-14 — v2.2.1 · Envios ao cliente

- v2.2.1 · Novo `POST /cp/v1/envios`: a Work (Balancetes › mês › Enviar ao cliente) pede um email com assunto, texto e PDFs (balancete, DR provisória). O site envia um só email aos utilizadores da empresa escolhidos (nunca equipa nem outros endereços) com `wp_mail` — em produção pelo FluentSMTP ligado a geral@enumeros.pt, por isso fica nos Itens enviados do Outlook. Só PDF, até 6 anexos de 15 MB; um pedido repetido já enviado não volta a sair.
- Backoffice › Envios ao cliente (só leitura): todos os envios, por data, com filtro por empresa, texto, destinatários, anexos, quem aprovou e estado. Registo em `_cp_envios` na empresa (até 300), anexos em uploads com nome aleatório.

## 2026-12-10 — v2.1.0 · Versão do tema numerada

- v2.1.0 · A versão do tema passa a subir a cada commit, como na Work; aparece no fundo do menu do Backoffice.
- Backoffice › Resumo: recibos por emitir numa linha própria antes da matriz; os recebimentos saíram da matriz (site e Work).
