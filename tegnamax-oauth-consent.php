<?php
/**
 * Plugin Name: Tegnamax OAuth Consent
 * Description: Pantalla segura de consentimiento OAuth 2.1 para Gemini Spark y Tegnamax Commerce.
 * Version: 1.0.2
 * Author: Lucmatek
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * URL del endpoint de configuracion publica (Edge Function de Supabase que
 * entrega la URL del proyecto y la clave publicable). Es configurable y por
 * defecto queda VACIA: definela en wp-config.php con
 * define('TEGNAMAX_OAUTH_CONFIG_URL', 'https://TU-PROYECTO.supabase.co/functions/v1/oauth-consent?config=1');
 * o en tiempo de ejecucion con el filtro 'tegnamax_oauth_config_url'.
 * Sin configurarla, la pantalla de consentimiento muestra un error claro.
 */
if (!defined('TEGNAMAX_OAUTH_CONFIG_URL')) {
    define('TEGNAMAX_OAUTH_CONFIG_URL', '');
}

function tegnamax_oauth_config_url()
{
    return (string) apply_filters('tegnamax_oauth_config_url', TEGNAMAX_OAUTH_CONFIG_URL);
}

function tegnamax_oauth_config_origin()
{
    $host = wp_parse_url(tegnamax_oauth_config_url(), PHP_URL_HOST);
    return $host ? 'https://' . $host : '';
}

function tegnamax_oauth_add_rewrite_rule()
{
    add_rewrite_rule('^oauth/consent/?$', 'index.php?tegnamax_oauth_consent=1', 'top');
}
add_action('init', 'tegnamax_oauth_add_rewrite_rule');

function tegnamax_oauth_query_vars($vars)
{
    $vars[] = 'tegnamax_oauth_consent';
    return $vars;
}
add_filter('query_vars', 'tegnamax_oauth_query_vars');

function tegnamax_oauth_disable_canonical($redirect_url)
{
    return get_query_var('tegnamax_oauth_consent') ? false : $redirect_url;
}
add_filter('redirect_canonical', 'tegnamax_oauth_disable_canonical');

function tegnamax_oauth_activate()
{
    tegnamax_oauth_add_rewrite_rule();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'tegnamax_oauth_activate');
register_deactivation_hook(__FILE__, 'flush_rewrite_rules');

function tegnamax_oauth_render_consent()
{
    if (!get_query_var('tegnamax_oauth_consent')) {
        return;
    }

    $nonce = base64_encode(random_bytes(18));
    nocache_headers();
    header('Content-Type: text/html; charset=' . get_option('blog_charset', 'UTF-8'));
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    $csp_origin = tegnamax_oauth_config_origin();
    $connect_src = $csp_origin ? ' ' . $csp_origin : '';
    header("Content-Security-Policy: default-src 'none'; script-src 'nonce-{$nonce}' https://esm.sh; style-src 'unsafe-inline'; connect-src{$connect_src}; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Autorizar Tegnamax Commerce</title>
  <style>
    :root{color-scheme:dark;font-family:Inter,system-ui,sans-serif;background:#0b0d10;color:#f5f7fa}
    *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px}
    main{width:min(560px,100%);background:#15181d;border:1px solid #2b3038;border-radius:18px;padding:28px;box-shadow:0 18px 60px #0008}
    h1{margin:0 0 10px;font-size:24px}p{color:#b7bec8;line-height:1.55}.hidden{display:none}
    label{display:block;margin:14px 0 6px;color:#d7dce3;font-weight:600}input{width:100%;padding:12px;border-radius:10px;border:1px solid #3a414c;background:#0d1014;color:#fff}
    .actions{display:flex;gap:10px;margin-top:22px}.actions button{flex:1}button{padding:12px 16px;border:0;border-radius:10px;font-weight:700;cursor:pointer}
    button:disabled{opacity:.55;cursor:wait}.primary{background:#48d597;color:#062319}.secondary{background:#31363e;color:#fff}
    .box{padding:14px;border-radius:10px;background:#0d1014;border:1px solid #2b3038;margin-top:16px}.error{color:#ff8c8c;white-space:pre-wrap}
    ul{padding-left:20px;color:#d7dce3}small{color:#8e98a6}
  </style>
</head>
<body>
<main>
  <section id="loading"><h1>Tegnamax Commerce</h1><p>Preparando autorización segura…</p></section>
  <section id="error" class="hidden"><h1>No se pudo autorizar</h1><p id="errorText" class="error"></p></section>
  <section id="login" class="hidden">
    <h1>Iniciar sesión</h1>
    <p>Ingresa con tu usuario administrador de Tegnamax Commerce para revisar la solicitud de Gemini Spark.</p>
    <form id="loginForm">
      <label for="email">Correo</label><input id="email" type="email" autocomplete="username" required>
      <label for="password">Contraseña</label><input id="password" type="password" autocomplete="current-password" required>
      <button id="loginButton" class="primary" type="submit" style="width:100%;margin-top:18px">Continuar</button>
    </form>
    <p id="loginError" class="error"></p>
  </section>
  <section id="consent" class="hidden">
    <h1>Autorizar acceso a Tegnamax</h1>
    <p><strong id="clientName"></strong> solicita acceso a las herramientas protegidas del catálogo.</p>
    <div class="box"><strong>Permisos solicitados</strong><ul id="scopes"></ul><small>Podrás revocar esta autorización desde Supabase.</small></div>
    <div class="actions"><button id="deny" class="secondary" type="button">Denegar</button><button id="approve" class="primary" type="button">Aprobar</button></div>
    <p id="decisionError" class="error"></p>
  </section>
</main>
<script type="module" nonce="<?php echo esc_attr($nonce); ?>">
  const CONFIG_URL = <?php echo wp_json_encode(tegnamax_oauth_config_url()); ?>;
  const show = (id) => { for (const section of document.querySelectorAll('main > section')) section.classList.add('hidden'); document.getElementById(id).classList.remove('hidden'); };
  const fail = (message) => { document.getElementById('errorText').textContent = message; show('error'); };
  const authorizationId = new URLSearchParams(location.search).get('authorization_id');

  try {
    if (!authorizationId) throw new Error('Falta authorization_id. Inicia la conexión nuevamente desde Gemini Spark.');
    if (!CONFIG_URL) throw new Error('Falta configurar la URL del servicio de autorización (constante TEGNAMAX_OAUTH_CONFIG_URL en wp-config.php).');
    const configResponse = await fetch(CONFIG_URL, { cache: 'no-store', credentials: 'omit' });
    if (!configResponse.ok) throw new Error('No se pudo cargar la configuración pública de Supabase.');
    const config = await configResponse.json();
    const { createClient } = await import('https://esm.sh/@supabase/supabase-js@2');
    const supabase = createClient(config.supabaseUrl, config.publishableKey);

    async function loadAuthorization() {
      const { data: { session } } = await supabase.auth.getSession();
      if (!session) { show('login'); return; }
      const { data, error } = await supabase.auth.oauth.getAuthorizationDetails(authorizationId);
      if (error || !data) throw new Error(error?.message || 'Solicitud OAuth inválida o vencida.');
      if (!('authorization_id' in data) && data.redirect_url) { location.assign(data.redirect_url); return; }
      document.getElementById('clientName').textContent = data.client?.name || 'Gemini Spark';
      const scopes = String(data.scope || '').split(/\s+/).filter(Boolean);
      document.getElementById('scopes').replaceChildren(...(scopes.length ? scopes : ['Acceso autenticado']).map((scope) => {
        const li = document.createElement('li'); li.textContent = scope; return li;
      }));
      show('consent');
    }

    document.getElementById('loginForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const button = document.getElementById('loginButton'); button.disabled = true;
      document.getElementById('loginError').textContent = '';
      const { error } = await supabase.auth.signInWithPassword({ email: document.getElementById('email').value.trim(), password: document.getElementById('password').value });
      button.disabled = false;
      if (error) { document.getElementById('loginError').textContent = error.message; return; }
      try { await loadAuthorization(); } catch (loadError) { fail(loadError.message); }
    });

    async function decide(approved) {
      document.getElementById('approve').disabled = true; document.getElementById('deny').disabled = true;

      // Native Supabase flow: approveAuthorization() returns the FINAL redirect_url
      // (Google's redirect_uri) with Supabase's own authorization_code + state embedded.
      // Gemini exchanges that code at Supabase's /oauth/token endpoint natively.
      const result = approved
        ? await supabase.auth.oauth.approveAuthorization(authorizationId)
        : await supabase.auth.oauth.denyAuthorization(authorizationId);

      if (result.error || !result.data?.redirect_url) {
        document.getElementById('decisionError').textContent = result.error?.message || 'No se pudo completar la decisión.';
        document.getElementById('approve').disabled = false; document.getElementById('deny').disabled = false;
        return;
      }
      location.assign(result.data.redirect_url);
    }
    document.getElementById('approve').addEventListener('click', () => decide(true));
    document.getElementById('deny').addEventListener('click', () => decide(false));
    await loadAuthorization();
  } catch (error) { fail(error.message || String(error)); }
</script>
</body>
</html>
    <?php
    exit;
}
add_action('template_redirect', 'tegnamax_oauth_render_consent', 0);
