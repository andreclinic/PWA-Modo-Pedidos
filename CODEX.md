# PWA Modo Pedidos – Guia do Codex

## Visão geral
PWA Modo Pedidos é um plugin WordPress que transforma a tela administrativa `modo-garcom-wc` em um Progressive Web App dedicado. Ele injeta manifesto próprio, registra um service worker com escopo de `/wp-admin/`, disponibiliza ícones para múltiplas plataformas e fornece um fallback offline amigável.

As principais metas são:
- permitir instalação do modo garçom como app em Android, iOS e Windows;
- oferecer cache inteligente para carregar rapidamente a interface mesmo com rede instável;
- proteger o acesso ao manifesto/service worker com regras de permissão;
- exibir aviso visual e bloquear chamadas AJAX quando o dispositivo está offline.

## Estrutura de arquivos
- `pwa-modo-pedidos.php`: bootstrap do plugin, hooks e injeções de script/meta.
- `manifest.json`: manifesto PWA com `start_url` dentro do admin e centenas de ícones.
- `sw.js`: service worker que faz precache, cache first para assets estáticos e fallback offline.
- `offline.html`: página apresentada quando não há rede e nenhum cache disponível.
- `AppImages/`: conjunto de ícones gerados para Android, iOS e Windows (origens referenciadas pelo manifesto e metatags).

## Fluxo do plugin (`pwa-modo-pedidos.php`)
1. **Controle de acesso** – `pwa_pedidos_user_can_access()` permite apenas `administrator`, `shop_manager`, `editor` ou `gerente` (linha 15). Todos os recursos do PWA verificam essa função antes de expor arquivos.
2. **Head da página** – No gancho `admin_head`, quando a tela `modo-garcom-wc` está ativa:
   - injeta `<link rel="manifest">` apontando para `manifest.json` do plugin;
   - adiciona metatags padrão Apple PWA;
   - gera múltiplas tags `apple-touch-icon` dinamicamente com base nos arquivos em `AppImages/ios`;
   - publica metatags `msapplication-*` com variantes de tiles (`AppImages/windows11`), incluindo `TileColor` (linhas 31-63).
3. **Footer da página** – No gancho `admin_footer`, a mesma condição injeta dois blocos:
   - script que registra o service worker hospedado em `/pwa-sw.js` com escopo `/wp-admin/` (linhas 69-90);
   - script de "offline guard" que cria banner modal, monitora `navigator.onLine`, intercepta `fetch`, `XMLHttpRequest` e `jQuery.ajax`, bloqueando chamadas durante offline e exibindo mensagem com botão "Recarregar" (linhas 92-228).
4. **Entrega protegida do SW** – No `init` (linhas 235-269):
   - identifica caminhos sensíveis (manifest, sw.js original, offline.html e `/pwa-sw.js` público);
   - se o usuário não tiver permissão, retorna `403` sem revelar o arquivo;
   - quando `/pwa-sw.js` é solicitado por usuário autorizado, envia o `sw.js` real com cabeçalho `Service-Worker-Allowed` ajustado ao escopo.

## Service worker (`sw.js`)
- **Constantes:** `CACHE_PREFIX`, `CACHE_VERSION` e `OFFLINE_URL` (`/wp-content/plugins/pwa-modo-pedidos/offline.html`).
- **Precache:** Durante `install`, roda `skipWaiting()` e armazena `PRECACHE_URLS` (`/wp-admin/admin.php?page=modo-garcom-wc` + `offline.html`). Falhas são logadas para diagnóstico.
- **Activate:** Remove caches antigos (`pwa-pedidos-*` antigos) e chama `self.clients.claim()` para assumir controle imediato.
- **Fetch strategy:**
  - Ignora métodos diferentes de GET e requests cross-origin.
  - Mantém rotas dinâmicas (`/wc-ajax/`, `/wp-json/`, `admin-ajax.php`) sempre online.
  - Define estratégia _Network First_ para navegação (`mode === 'navigate'`) com fallback para cache ou `offline.html`.
  - Faz _Cache First_ para assets estáticos (`css`, `js`, imagens, fontes). Em caso de falha, retorna resposta 504 "Offline".

## Manifesto (`manifest.json`)
- Define `start_url` e `scope` em `/wp-admin/admin.php?page=modo-garcom-wc`.
- Inclui centenas de ícones vindos de `AppImages` (Android, iOS, Windows) com tipos `image/png`.
- Mantém ícones genéricos `icon-192.png`, `icon-512.png` e `icon-512-maskable.png` no diretório raiz para compatibilidade ampla.
- Usa `display: standalone`, `theme_color` `#2c3e50` e `orientation: portrait`.

## Offline.html
- Tela minimalista em português, com layout centralizado e botão "Recarregar" para tentar novamente quando a rede voltar. É servida tanto pelo service worker (fallback) quanto pelo script no footer quando o usuário fica offline antes de iniciar o app.

## Fluxo offline
1. Usuário abre o modo garçom com rede → service worker precacheia shell e ativa.
2. Se a conexão cair:
   - `navigator.onLine` muda e o banner apareçe imediatamente, impedindo novas chamadas AJAX ou fetches.
   - Caso a página seja recarregada offline, o SW devolve a versão cacheada da shell; se faltar cache, `offline.html` é exibida.
3. Ao voltar conexão, os eventos `online` removem o banner, e as chamadas AJAX voltam a funcionar.

## Considerações de instalação e testes
- O service worker só controla URLs no escopo `/wp-admin/`; qualquer mudança de rota exige atualizar `home_url('/pwa-sw.js')` e possivelmente `CACHE_VERSION`.
- A atualização do SW requer incrementos em `CACHE_VERSION` (linha 2 de `sw.js`) para limpar caches antigos.
- Permissões: se remover algum dos cargos na função `pwa_pedidos_user_can_access()`, atualize lógica correspondente.
- Para testar offline: abra DevTools → Application → Service Workers, ative "Offline" na aba Network e recarregue para validar comportamento.

## Personalização rápida
- **Texto do banner**: alterar strings na função `ensureBanner()` dentro do script offline (linhas 124-127 de `pwa-modo-pedidos.php`).
- **Estilo do banner**: editar CSS concatenado em `ensureStyles()`.
- **Lista de precache**: modifique `PRECACHE_URLS` em `sw.js` se precisar incluir outras dependências do modo garçom.
- **Fallback offline**: atualize `offline.html` para orientar melhor a equipe de garçons.

Com este documento, qualquer manutenção futura pode verificar rapidamente onde cada parte do PWA é configurada e como estender o comportamento atual.
