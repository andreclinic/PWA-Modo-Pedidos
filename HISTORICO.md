# Histórico de Alterações – PWA Modo Pedidos

## 2024-10-02 07:30
- Reestruturado o registro do service worker para servi-lo via `/pwa-sw.js` com escopo `/wp-admin/`.
- Implementada proteção de acesso ao manifest, service worker e fallback offline, incluindo envio do cabeçalho `Service-Worker-Allowed`.
- Aprimorado `sw.js` com versionamento de cache, pré-cache do shell e página offline, limpeza de caches antigos e estratégias diferenciadas (Network First para navegação, Cache First para estáticos).

## 2024-10-02 07:59
- Gerados ícones reais a partir de `AppImages/` e atualizada a lista completa de `manifest.json` para Android, iOS e Windows.
- Inseridas dinamicamente tags `apple-touch-icon` e metatags `msapplication-*` no `admin_head` do modo garçom.
- Adicionada página `offline.html` exibida como fallback amigável quando não há conexão.

## 2024-10-02 08:40
- Injetado guardião de conectividade no `admin_footer`: banner modal informando ausência de rede, travando `fetch`, `XMLHttpRequest` e `jQuery.ajax` enquanto offline e liberando automaticamente quando a conexão retorna.

## 2024-10-02 09:05
- Criado `CODEX.md` com documentação detalhada do plugin (arquitetura, fluxo, arquivos e instruções de manutenção).
