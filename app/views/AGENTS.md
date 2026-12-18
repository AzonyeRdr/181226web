# AGENTS — PHP Views

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML templates use native PHP under `app/views/` and are rendered by Flight's `flight\\template\\View`.

## Nuances (easy to get wrong)

1. **Engine:** Flight's native PHP view engine is configured in `bootstrap.php`. Controllers call `$app->render('name', $data)` (`.php` is inferred).
2. **Layout:** render page content into an output buffer, then include `layout.php`:

   ```php
   <?php
   $title = 'Page title';
   ob_start();
   ?>
   <h1>Page content</h1>
   <?php
   $content = ob_get_clean();
   require __DIR__ . '/../layout.php';
   ```

3. **Globals available:** `$csp_nonce`, `$app_env`, `$base_url` (from services). Prefer these over hardcoding hosts.
4. **Escaping:** PHP does not escape output automatically. Escape every dynamic HTML value with `htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` (see SECURITY.md).
5. **No business logic:** no DB calls, no `$_ENV`, no Flight facades in templates. Pass data from the controller.
6. **Links:** `<?= $base_url ?>posts` — `Config::baseUrl()` always includes a trailing slash, so `/` or `/myapp` both join correctly. Escape the value when rendering it in HTML.
7. **CSP:** if you add inline `<script>` or `<style>`, attach an escaped `nonce` attribute using `$csp_nonce` and keep `SecurityHeadersMiddleware` in mind.
8. **Partials:** use PHP `include` / `require` for shared snippets and escape all dynamic output.
9. **JSON APIs** do not use views — controllers return `$app->json(...)`.

## Do not

- Add another template engine alongside PHP views.
- Put secrets or env dumps in templates for “debugging” on shared environments.
- Disable autoescape globally.
