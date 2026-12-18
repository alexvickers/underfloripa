# Working on this repository

Custom WordPress theme and plugins for Under Floripa, a Brazilian music publication. See `README.md` for what each part does.

## Workflow

- Never commit to `main` directly. One branch and one pull request per change or roadmap phase. Branch names: `fix/…`, `feature/…`, `docs/…`, `chore/…`.
- Keep pull requests small and focused on one phase or topic so each can be tested and reverted on its own.
- Every pull request adds a line under `## [Unreleased]` in `CHANGELOG.md`, in the right section (Added, Changed, Fixed, Removed), prefixed with the component: **Theme**, **Events** or **Repo**.
- When a roadmap item in `README.md` is done, tick it in the same pull request.
- When a release goes live, move the Unreleased entries under a new version heading with the date, and bump the version in the plugin header (`underfloripa-events.php`) or theme header (`style.css`) and in the README table.
- A new custom plugin needs: a section in the README under **Plugins**, a row in the README table, and a `!wp-content/plugins/<name>/` exception in `.gitignore`.

## Code conventions

- Front-end text is Brazilian Portuguese. Code, comments, commit messages and docs are English.
- Prefix PHP functions, hooks, options and transients with `uf_` (classes `UF_`). Every PHP file starts with the `ABSPATH` guard.
- Escape all output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`) and sanitize all input. AJAX handlers verify a nonce.
- Dates: use `current_time()`, never `date()`, so the site's timezone (America/Sao_Paulo) applies. ACF stores `event_date` as `Ymd`.
- ACF field groups for the events plugin live in `wp-content/plugins/underfloripa-events/acf-json/`. Change fields in the WordPress admin with ACF's JSON sync, or edit the JSON and bump its `modified` value.
- Theme styles are Sass in `sass/`, compiled with Gulp to `css/` (not committed). Do not edit `css/` by hand.

## Testing

- There are no automated tests yet. Before opening a pull request, run `php -l` on every changed PHP file.
- In the pull request, list what to check by hand on the site (admin screens, agenda, widget, single event).

## Dependencies

- Advanced Custom Fields and Rank Math SEO are required. Guard calls to their functions with `function_exists()` where a missing plugin would break the page.
