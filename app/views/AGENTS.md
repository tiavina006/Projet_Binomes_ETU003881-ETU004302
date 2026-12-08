# AGENTS — Views (PHP)

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML only. **Native PHP templates** under `app/views/` rendered by Flight's `View` engine (`.php`).

## Nuances (easy to get wrong)

1. **Engine:** `services.php` maps `$app->render('name', $data)` to render the template then wrap it in `layout.php` (layout receives the rendered `$content`). Controllers keep calling `$app->render(...)`.
2. **Layout:** full pages are plain PHP templates; set `$title` in the template (or pass it). `layout.php` reads `$title` and prints `$content`. For a bare/partial render pass `['layout' => false]`.
3. **Globals available:** `csp_nonce`, `app_env`, `base_url`, `auth`, `flash`, `csrf_token` (set in `services.php`). Prefer these over hardcoding hosts.
4. **Escaping (CRITICAL):** there is no auto-escaping. Escape **every** dynamic value with `htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` (or `$this->e($str)` inside a template). Never echo raw user input.
5. **No business logic:** no DB calls, no `$_ENV`, no Flight facades in templates. Pass data from the controller.
6. **Links:** `<?= $e($base_url) ?>posts` — `base_url` is normalized with a trailing slash.
7. **CSP:** inline `<script>`/`<style>` must include `nonce="<?= $e($csp_nonce) ?>"` (see `SecurityHeadersMiddleware`).
8. **Partials:** use `include __DIR__ . '/_flash.php';` or render with `['layout' => false]`; keep names clear (`posts/_row.php`).
9. **JSON APIs** do not use views — controllers return `$app->json(...)`.

## Do not

- Reintroduce Twig/Blade as a second system.
- Put secrets or env dumps in templates.
- Echo unescaped user-controlled data.
