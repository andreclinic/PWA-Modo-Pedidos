<?php
/**
 * Plugin Name: PWA Modo Pedidos
 * Description: Cria um PWA exclusivo para a página de pedidos/garçom do WooCommerce, com cache otimizado.
 * Version: 1.2
 * Author: Você
 */

if (!defined('ABSPATH'))
    exit;

/**
 * Verifica se o usuário pode acessar o PWA
 */
function pwa_pedidos_user_can_access()
{
    if (
        current_user_can('administrator') ||
        current_user_can('shop_manager') ||
        current_user_can('editor') ||
        current_user_can('gerente')
    ) {
        return true;
    }
    return false;
}

/**
 * Injeta manifest.json e metatags na página modo pedidos
 */
add_action('admin_head', function () {
    if (isset($_GET['page']) && $_GET['page'] === 'modo-garcom-wc' && pwa_pedidos_user_can_access()) {
        $plugin_url = plugin_dir_url(__FILE__);
        $plugin_path = plugin_dir_path(__FILE__);

        echo '<link rel="manifest" href="' . esc_url($plugin_url . 'manifest.json') . '">';
        echo '<meta name="apple-mobile-web-app-capable" content="yes">';
        echo '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">';

        $apple_icon_sizes = [120, 152, 167, 180, 192, 512, 1024];
        foreach ($apple_icon_sizes as $size) {
            $relative_path = 'AppImages/ios/' . $size . '.png';
            if (file_exists($plugin_path . $relative_path)) {
                echo '<link rel="apple-touch-icon" sizes="' . esc_attr($size . 'x' . $size) . '" href="' . esc_url($plugin_url . $relative_path) . '">';
            }
        }

        $windows_tiles = [
            'msapplication-square70x70logo' => 'AppImages/windows11/SmallTile.scale-200.png',
            'msapplication-square150x150logo' => 'AppImages/windows11/Square150x150Logo.scale-200.png',
            'msapplication-square310x310logo' => 'AppImages/windows11/LargeTile.scale-200.png',
            'msapplication-wide310x150logo' => 'AppImages/windows11/Wide310x150Logo.scale-200.png',
            'msapplication-TileImage' => 'AppImages/windows11/Square150x150Logo.scale-200.png',
        ];

        foreach ($windows_tiles as $meta_name => $relative_path) {
            if (file_exists($plugin_path . $relative_path)) {
                echo '<meta name="' . esc_attr($meta_name) . '" content="' . esc_url($plugin_url . $relative_path) . '">';
            }
        }

        echo '<meta name="msapplication-TileColor" content="#2c3e50">';
    }
});

/**
 * Registra o service worker no footer
 */
add_action('admin_footer', function () {
    if (isset($_GET['page']) && $_GET['page'] === 'modo-garcom-wc' && pwa_pedidos_user_can_access()) {
        $sw_url = home_url('/pwa-sw.js');
        $admin_path = wp_parse_url(admin_url(), PHP_URL_PATH);
        $scope = $admin_path ? trailingslashit($admin_path) : '/wp-admin/';

        $sw_register_script = sprintf(
            <<<'JS'
(function(){
  if (!('serviceWorker' in navigator)) { return; }
  var swUrl = %s;
  var swScope = %s;
  navigator.serviceWorker.register(swUrl, { scope: swScope }).catch(function(error){
    console.error('Service worker registration failed:', error);
  });
})();
JS,
            wp_json_encode(esc_url_raw($sw_url)),
            wp_json_encode($scope)
        );

        echo '<script>' . $sw_register_script . '</script>';

        $offline_guard_script = <<<'JS'
(function(){
  var bannerId = 'pwa-pedidos-offline-banner';
  var styleId = 'pwa-pedidos-offline-style';

  function ensureStyles() {
    if (document.getElementById(styleId)) {
      return;
    }

    var css = ''.concat(
      '#', bannerId, ' { position: fixed; inset: 0; display: none; align-items: center; justify-content: center; padding: 24px; background: rgba(11, 22, 33, 0.82); z-index: 9999; }',
      '#', bannerId, '.is-visible { display: flex; }',
      '#', bannerId, ' .pwa-pedidos-offline-card { max-width: 360px; width: 100%%; background: #ffffff; color: #2c3e50; border-radius: 16px; padding: 28px 24px; box-shadow: 0 18px 48px rgba(12,18,28,0.28); text-align: center; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }',
      '#', bannerId, ' h2 { margin: 0 0 0.75rem; font-size: 1.5rem; }',
      '#', bannerId, ' p { margin: 0 0 1.5rem; line-height: 1.45; }',
      '#', bannerId, ' button { appearance: none; border: 0; border-radius: 999px; background: #2c3e50; color: #ffffff; padding: 0.75rem 1.5rem; font-size: 1rem; cursor: pointer; }',
      'body.pwa-pedidos-offline { overscroll-behavior: none; }'
    );

    var styleEl = document.createElement('style');
    styleEl.id = styleId;
    styleEl.textContent = css;
    document.head.appendChild(styleEl);
  }

  function ensureBanner() {
    var banner = document.getElementById(bannerId);
    if (!banner) {
      banner = document.createElement('div');
      banner.id = bannerId;
      banner.innerHTML = '' +
        '<div class="pwa-pedidos-offline-card">' +
        '  <h2>Sem conexão</h2>' +
        '  <p>Os pedidos precisam de internet para atualizar. Assim que a conexão voltar tente novamente.</p>' +
        '  <button type="button">Recarregar</button>' +
        '</div>';
      document.body.appendChild(banner);
      var button = banner.querySelector('button');
      if (button) {
        button.addEventListener('click', function(){ window.location.reload(); });
      }
    }
    return banner;
  }

  function showBanner() {
    ensureStyles();
    var banner = ensureBanner();
    if (banner) {
      banner.classList.add('is-visible');
    }
    document.body.classList.add('pwa-pedidos-offline');
  }

  function hideBanner() {
    var banner = document.getElementById(bannerId);
    if (banner) {
      banner.classList.remove('is-visible');
    }
    document.body.classList.remove('pwa-pedidos-offline');
  }

  function isOnline() {
    return navigator.onLine !== false;
  }

  function handleOffline() {
    showBanner();
  }

  function handleOnline() {
    hideBanner();
  }

  function enhanceAjaxGuards() {
    if (window.jQuery && jQuery.ajaxPrefilter) {
      jQuery.ajaxPrefilter(function(options, originalOptions, jqXHR){
        if (!isOnline()) {
          showBanner();
          jqXHR.abort('offline');
          if (options && typeof options.error === 'function') {
            options.error.call(options.context || this, jqXHR, 'offline', new Error('Offline'));
          }
        }
      });
    }

    if (window.fetch) {
      var originalFetch = window.fetch;
      window.fetch = function() {
        if (!isOnline()) {
          showBanner();
          return Promise.reject(new Error('Offline'));
        }
        return originalFetch.apply(this, arguments).catch(function(error){
          if (!isOnline()) {
            showBanner();
          }
          return Promise.reject(error);
        });
      };
    }

    if (window.XMLHttpRequest && XMLHttpRequest.prototype) {
      var originalSend = XMLHttpRequest.prototype.send;
      XMLHttpRequest.prototype.send = function() {
        if (!isOnline()) {
          showBanner();
          try { this.dispatchEvent(new Event('error')); } catch (dispatchError) {}
          try { this.abort(); } catch (abortError) {}
          return;
        }
        return originalSend.apply(this, arguments);
      };
    }
  }

  function bootstrap() {
    ensureStyles();
    if (!isOnline()) {
      showBanner();
    }
    window.addEventListener('online', handleOnline);
    window.addEventListener('offline', handleOffline);
    enhanceAjaxGuards();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootstrap);
  } else {
    bootstrap();
  }
})();
JS;

        echo '<script>' . $offline_guard_script . '</script>';
    }
});

/**
 * Bloqueia acesso direto aos arquivos do PWA e serve o service worker com escopo adequado
 */
add_action('init', function () {
    if (!isset($_SERVER['REQUEST_URI'])) {
        return;
    }

    $request_path = wp_parse_url(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])), PHP_URL_PATH);
    if (!$request_path) {
        return;
    }

    $service_worker_public_path = wp_parse_url(home_url('/pwa-sw.js'), PHP_URL_PATH);
    $restricted_paths = array_filter([
        wp_parse_url(plugin_dir_url(__FILE__) . 'manifest.json', PHP_URL_PATH),
        wp_parse_url(plugin_dir_url(__FILE__) . 'sw.js', PHP_URL_PATH),
        wp_parse_url(plugin_dir_url(__FILE__) . 'offline.html', PHP_URL_PATH),
        $service_worker_public_path,
    ]);

    if (!in_array($request_path, $restricted_paths, true)) {
        return;
    }

    if (!is_user_logged_in() || !pwa_pedidos_user_can_access()) {
        status_header(403);
        exit;
    }

    if ($service_worker_public_path && $request_path === $service_worker_public_path) {
        header('Content-Type: application/javascript; charset=utf-8');
        $admin_path = wp_parse_url(admin_url(), PHP_URL_PATH);
        $allowed_scope = $admin_path ? trailingslashit($admin_path) : '/wp-admin/';
        header('Service-Worker-Allowed: ' . $allowed_scope);
        readfile(__DIR__ . '/sw.js');
        exit;
    }
});
