# PWA Modo Pedidos

Plugin WordPress que transforma a tela administrativa do WooCommerce "Modo Garçom" em um Progressive Web App rico em recursos, pronto para instalação em dispositivos móveis e desktop.

## Recursos
- Manifesto completo com ícones otimizados para Android, iOS e Windows.
- Service worker com precache da interface, fallback offline e estratégias diferenciadas de cache.
- Proteção de acesso: manifesto e service worker só são entregues a usuários autorizados.
- Banner de conectividade: bloqueia requisições AJAX quando offline e orienta o usuário a recarregar.

## Requisitos
- WordPress 5.8+.
- WooCommerce com a página `modo-garcom-wc` ativa.
- Usuário com função `administrator`, `shop_manager`, `editor` ou `gerente` para acessar o PWA.

## Instalação
1. Copie a pasta `pwa-modo-pedidos` para `wp-content/plugins/`.
2. Ative o plugin via painel WordPress (`Plugins > Instalados`).
3. Acesse `https://seusite.com/wp-admin/admin.php?page=modo-garcom-wc` com um usuário autorizado.
4. Na primeira visita, permita a instalação do PWA (em Android/Chrome: menu "Adicionar à tela inicial"; em iOS: Compartilhar > "Adicionar à Tela de Início").

## Testes e diagnóstico
- Abra DevTools (Chrome/Edge) e confirme a presença de `pwa-sw.js` em Application > Service Workers.
- Em Application > Manifest, verifique carregamento de ícones sem 404.
- Use o modo offline das DevTools para validar o fallback (`offline.html`) e o banner de conectividade.

## Personalizações rápidas
- Ajuste ícones ou textos no arquivo `AppImages/ios|android|windows11` e em `manifest.json`.
- Altere mensagens/estilos do banner no trecho "offline guard" dentro de `pwa-modo-pedidos.php`.
- Atualize o versionamento do cache em `sw.js` (`CACHE_VERSION`) sempre que modificar recursos cacheados.

## Licença
Distribuído sem garantia. Ajuste conforme as necessidades do seu projeto.
