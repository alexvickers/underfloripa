# Revisor Under Floripa

AI proofreading in the WordPress block editor of [underfloripa.com.br](https://underfloripa.com.br), using the Claude API through the official Anthropic PHP SDK.

- **Version:** 1.5.0 (see [Version history](#version-history))
- **Path:** `wp-content/plugins/under-floripa-revisor`
- **Text domain:** `under-floripa-revisor`. Admin texts are Portuguese, or English for users whose WordPress profile language is English.
- **Requires:** PHP 8.1+ and WordPress 6.5+.

`readme.txt` is the short Portuguese version that goes in the installable zip.

## What it does

- A **Revisar texto** sidebar (ABC icon) sends the title and the text blocks (paragraphs, headings, list items, quotes, captions, buttons) to Claude in one request.
- Claude returns targeted corrections: spelling, grammar, punctuation, accents (Brazilian Portuguese) and house style (song names in quotes, album titles in italics, bands and artists in bold, **Under Floripa** spelled exactly so and in bold). It is told not to touch tone, voice or word choice, and not to check facts.
- Titles and linha fina: the title and the linha fina must not be in all caps (acronyms and names officially written in caps stay). On news posts (not album reviews), the first block must be the linha fina, an h2 that complements the title, with no bold or italics; if it isn't, the sidebar shows a card that can turn the opening paragraph into an h2. These rules are built into the prompt, not the editable house style text, so existing sites get them without changing settings.
- Each correction shows the original, the fix and a reason, and is applied only when the editor clicks **Aceitar** (or **Aceitar todas**). Ctrl+Z undoes it.
- If the post has no excerpt, it also suggests one of up to 160 characters (Rank Math uses the excerpt as the meta description when the post has none of its own). If the post has no tags, it suggests 3 to 8, reusing existing site tags first. Both are editable and applied only on click.

## Settings

- API key: set in **Configurações do site › Claude (IA)**, or with the `UNDER_FLORIPA_REVISOR_API_KEY` constant in `wp-config.php`. Every plugin that uses Claude reads it through `UF_Revisor_Settings::get_api_key()`. The key is stored in the `uf_revisor_settings` option, not in ACF's own options, so `get_field()` doesn't return it. Without the site settings page (another theme, or ACF PRO off) the field shows on the Revisor's settings page.
- Settings (Configurações › Revisor Under Floripa): model (default `claude-opus-5-5`), effort, house style rules (editable text), and on/off switches for the excerpt and tag suggestions. Stored in the `uf_revisor_settings` option.

## Files

- `under-floripa-revisor.php`: bootstrap, editor asset loading.
- `includes/class-uf-revisor-settings.php`: settings page and option.
- `includes/class-uf-revisor-site-settings.php`: the API key field on "Configurações do site".
- `includes/class-uf-revisor-rest.php`: REST endpoint `POST /wp-json/under-floripa-revisor/v1/review` (requires `edit_post`).
- `includes/class-uf-revisor-reviewer.php`: the Claude request, prompt (in Portuguese), JSON schema and validation of the answer.
- `assets/editor.js`, `assets/editor.css`: the sidebar (plain JS, no build step).
- `includes/i18n.php`, `languages/`: admin texts in Portuguese and English. Claude's explanations of each correction are always in Portuguese.
- `bin/build-zip.sh`: builds the installable zip.

## Dependencies and install

The Anthropic SDK and Guzzle are installed with Composer into `vendor/`, which is not committed. To install or update on the site, build the zip and upload it in Plugins › Adicionar novo › Enviar plugin (choose "Substituir a versão atual" when updating):

```sh
wp-content/plugins/under-floripa-revisor/bin/build-zip.sh   # writes dist/under-floripa-revisor-<version>.zip
```

Deploying the folder straight from git also works if you run `composer install --no-dev` inside it; without `vendor/` the plugin shows an admin notice and stays inactive.

## Version history

Changes are recorded in the repository's [`CHANGELOG.md`](../../../CHANGELOG.md), under headings such as "[Revisor 1.2.2]". When releasing, bump the version in the plugin header and `UF_REVISOR_VERSION`, in `readme.txt` ("Stable tag"), at the top of this file and in the root README table.
