# Tegnamax OAuth Consent

Micro-plugin de WordPress que implementa una **pantalla de consentimiento OAuth 2.1** para conectar «Tegnamax Commerce» con clientes externos (en producción se usa con Gemini Spark) sobre Supabase Auth.

> Pieza de portafolio de **Lucas Matías Guanin Chusin** (Lucmatek), desarrollada para Tegnamax, tienda de tecnología de Quito.

## Problema que resuelve

Supabase Auth permite autorizar aplicaciones OAuth, pero la experiencia de consentimiento necesita una página propia, en español y con la marca de la tienda, sin exponer credenciales: la página pública solo recibe configuración pública (URL del proyecto + clave publicable) y toda la decisión (aprobar/denegar) la ejecuta el SDK oficial de Supabase con la sesión del administrador.

## Cómo funciona

1. El plugin registra la ruta `^oauth/consent/?$` (rewrite + query var, sin redirección canónica).
2. Al visitarla con `?authorization_id=...`, la página pide la configuración pública a una Edge Function de Supabase.
3. Si no hay sesión, muestra login (correo/contraseña contra Supabase Auth); con sesión, carga el detalle de la autorización (`supabase.auth.oauth.getAuthorizationDetails`).
4. El administrador aprueba o deniega (`approveAuthorization` / `denyAuthorization`) y el navegador sigue el `redirect_url` final que devuelve Supabase.

## Seguridad

- Cabeceras estrictas: CSP con nonce por petición y `connect-src` limitado al origen configurado, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `X-Content-Type-Options: nosniff`, `Permissions-Policy` restrictiva.
- Sin credenciales en el código: la clave que usa el navegador es la *publishable key* de Supabase (pública por diseño, protegida por RLS).
- Incluye test de seguridad en `tests/plugin-security-test.php` que verifica que el plugin no contiene claves de gateway, secretos de consumidor ni claves `service_role`.

## Configuración

La URL del endpoint de configuración es **configurable y por defecto está vacía**. Defínela en `wp-config.php`:

```php
define('TEGNAMAX_OAUTH_CONFIG_URL', 'https://TU-PROYECTO.supabase.co/functions/v1/oauth-consent?config=1');
```

o en tiempo de ejecución con el filtro `tegnamax_oauth_config_url`. Sin configurarla, la pantalla muestra un error claro en vez de fallar en silencio.

Contrato esperado de la Edge Function: responde JSON con `{ "supabaseUrl": "...", "publishableKey": "..." }`.

## Instalación

1. Copia la carpeta del plugin en `wp-content/plugins/`.
2. Actívalo en WordPress (registra la regla de reescritura al activar).
3. Define la constante de configuración como se indica arriba.

Requisitos: WordPress 6.0+, PHP 7.4+.

## Estructura

- `tegnamax-oauth-consent.php` — plugin completo en un solo archivo (ruta, render y lógica del navegador).
- `tests/plugin-security-test.php` — test de seguridad.

## Autor

Lucas Matías Guanin Chusin — Lucmatek · Quito, Ecuador

## Licencia

MIT
