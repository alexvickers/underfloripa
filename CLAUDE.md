# Working on this repository

Custom WordPress theme and plugins for Under Floripa, a Brazilian music publication. See `README.md` for what each part does.

## Workflow

- Never commit to `main` directly. One branch and one pull request per change or roadmap phase. Branch names: `fix/…`, `feature/…`, `docs/…`, `chore/…`.
- Keep pull requests small and focused on one phase or topic so each can be tested and reverted on its own.
- Every pull request adds a line under `## [Unreleased]` in `CHANGELOG.md`, in the right section (Added, Changed, Fixed, Removed), prefixed with the component: **Theme**, **Events**, **Revisor**, **Share**, **Editorial** or **Repo**.
- When a roadmap item is done, remove it from the root `README.md` roadmap in the same pull request (the README lists open work only; the changelog keeps the history), and update the "Where things stand" line if versions changed. The events plugin's decisions and the Editorial Desk's roadmap are in their own `README.md`, not the root one.
- Events, Revisor, Share and Editorial Desk are documented in the `README.md` of each plugin's folder (features, settings or fields, files; for Events also the supported import sites). Update it in the same pull request when they change; the root README keeps only a short entry that links to it. In a roadmap, list ideas Alexandre hasn't decided on under Suggestions, separate from agreed work.
- This repository is public. Keep passwords, private contacts and private details of the newsroom out of docs, code, commits and pull requests.
- When a release goes live, move the Unreleased entries under a new version heading with the date, and bump the version in the plugin header (`underfloripa-events.php`, `under-floripa-revisor.php` and its `UF_REVISOR_VERSION`, `underfloripa-share.php` and its `UF_SHARE_VERSION`, `underfloripa-editorial.php`) or theme header (`style.css`), in the README table, and at the top of the plugin's own README if it has one (for the Revisor also `readme.txt`). Docs-only **Repo** lines have no release: once merged, move them to the `[Docs]` section below Unreleased.
- A new custom plugin needs: a section in the README under **Plugins**, a row in the README table, and a `!wp-content/plugins/<name>/` exception in `.gitignore`. Once it has more than a few features, give it its own `README.md` and keep the root section short.

## Deploying

- Production is updated by uploading files by hand. Always tell Alexandre to upload the whole plugin or theme folder (or the built zip), never single changed files: a partial upload without `includes/helpers.php` crashed the site on 2026-12-19. See **Deploying** in `README.md`.
- When a change adds a new file that other files load, say so in the pull request's testing notes.
- Every new file that uses events helpers loads `includes/helpers.php` itself (`require_once`), as the widget, AJAX handler and block do since #44.

## Code conventions

- The name is always written "Under Floripa", two words with capitals, in docs, pull requests and texts people read. Only folders, file names, code, addresses and the #UnderFloripa hashtag write it together.
- Front-end text is Brazilian Portuguese. Code, comments, commit messages and docs are English.
- Admin texts in the theme are written in Portuguese inside `__('…', 'underfloripa')` (or `esc_html__()` and the like), with the English version in the theme's `languages/en_US.l10n.php` in the same pull request (the album review fields' labels go there too; a new field's key goes in `inc/i18n.php`). Each user sees the language of their WordPress profile. Never put a text visitors see in that file: the public site stays in Portuguese.
- The Events, Share and Revisor plugins work the same way: Portuguese in the code with the plugin's text domain, English in `languages/<text domain>-en_US.l10n.php`, loaded by `includes/i18n.php`. Scripts use `wp.i18n` (helper `t()`) and get the English texts from `uf_events_add_script_translations()`, `uf_share_add_script_translations()` or `uf_revisor_add_script_translations()`. The Editorial Desk plugin is the other way round: English in the code, Portuguese in its `.po`/`.mo`.
- Prefix PHP functions, hooks, options and transients with `uf_` (classes `UF_`). Every PHP file starts with the `ABSPATH` guard.
- Escape all output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`) and sanitize all input. AJAX handlers verify a nonce.
- Dates: use `current_time()`, never `date()`, so the site's timezone (America/Sao_Paulo) applies. ACF stores `event_date` as `Ymd`.
- ACF field groups for the events plugin live in `wp-content/plugins/underfloripa-events/acf-json/`, and the theme's album review group ("Detalhes do Álbum") in `wp-content/themes/underfloripa/acf-json/`. Change fields in the WordPress admin with ACF's JSON sync, or edit the JSON and bump its `modified` value.
- Events queries go through `includes/helpers.php` (`uf_get_upcoming_events_query_args()`, `uf_get_agenda_query_args()` and `uf_get_events_by_date()` for the agenda, which lists every upcoming event on one page, `uf_get_weekend_query_args()` for the weekend page, `uf_get_event_ticket_url()` for whether to show a ticket link, `uf_get_city_meta_query()`, `uf_get_venue_city_name()`, `uf_render_widget_event_item()`). Cities merged on the agenda (São José under Florianópolis) are set in `uf_get_city_groups()`; use `uf_get_main_city_slug()` and `uf_get_city_name()` rather than the raw term. Extend these rather than writing a new event query. Theme code that calls them checks `function_exists()` first.
- When an event changes something the widget shows, make sure `uf_clear_upcoming_event_cache()` still clears the caches (`uf_cities_with_upcoming_events`, `uf_venues_with_upcoming_events`, `uf_widget_event_ids_<Ymd>`).
- Album review data and titles go through the theme's `inc/album-reviews.php` (`uf_get_album_review_data()`, `uf_format_album_score()`, `uf_get_album_review_title_html()`, `uf_get_album_cover_alt()`). Review listings use the shared cards (`template-parts/review-card.php` for Resenhas, genre pages, the home page and "Outras Resenhas"; `template-parts/content-resenha.php` for other archives, where lists style it as a row, and search) rather than new markup. The Resenhas filter and sorting, page and "load more", go through `uf_get_reviews_query_args()` (`inc/reviews-archive.php`). Search results choose their card in `uf_search_result_template()` (events use `template-parts/content-event-card.php`).
- Bylines go through the theme's `inc/coauthors.php` (`uf_get_post_authors_names()`, `uf_get_post_authors_links()`, `uf_get_news_meta_authors()`, `uf_get_post_author_ids()`), never `the_author()` or `post_author` alone, so stories with co-authors name everyone. The box at the end of a story is only for the post's own author (2027-01-01). An author query that should include co-signed stories sets `uf_with_coauthored`.
- Archive layouts, their cards and "load more" go through the theme's `inc/listings.php` (`uf_get_listing_layout()`, `uf_get_listing_template()`), so a page and its "load more" always match. Column colours are set in `sass/pages/_colunas-archive.scss`; white text sits on them, so keep the contrast at 4.5:1 or more.
- Automatic excerpts and Rank Math's automatic meta descriptions go through the theme's `inc/excerpts.php`, which ends them at a full sentence. Don't add another `excerpt_length` or `excerpt_more` filter.
- Theme styles are Sass in `sass/`, compiled with Gulp to `css/` (not committed). Do not edit `css/` by hand.
- Fonts are self-hosted in the theme (`assets/fonts/`, declared in `sass/base/_fonts.scss`): Archivo Condensed for headlines (`$font-headings`, sentence case, never `text-transform: uppercase`) and Heebo 400 for body text (`$font-body`). Labels, section titles, menus and buttons use `@include uf-label` (Archivo Condensed capitals). Every heading is weight 800 (`$font-weight-headings`, `$font-weight-label`). Font sizes and heading line heights come from the type scale in `sass/base/_variables.scss` (`$fs-xs` to `$fs-h1`, `$lh-heading`, `$lh-title`); don't add raw sizes. Do not load fonts from Google Fonts or another CDN.
- The host caches theme files for a year, so every stylesheet and script is enqueued with a version (`filemtime()` of the file), never loaded unversioned (#67). New front-end scripts are deferred (`['strategy' => 'defer', 'in_footer' => true]`). `main.css` and Complianz's banner styles are enqueued as usual but printed inside the page by `inc/inline-styles.php`; don't load them in the background, which makes the page or the banner jump.
- Ads in templates are printed with `uf_the_ad()` (`inc/ads.php`), never with Google's snippet pasted in: `assets/js/lazy-ads.js` requests each one near the screen, after the reader's first scroll, touch, mouse move or key press, and loads Google's library then (Site Kit's copy at the top of the page is turned off in `inc/ads.php`; don't bring it back). The `<ins>` must not carry the `adsbygoogle` class in the HTML, because Google fills the first unfilled one on the page.
- Images use native lazy loading (Smush lazy load is off, WebP comes from Converter for Media). Only a page's main image gets `loading="eager"` and `fetchpriority="high"` (first Destaque, post and event featured image, class `lcp` on the Notícias lead); on the home page, whose main image on computers can be any Destaque or the news lead, those are eager too and get high priority on wide screens only, through `uf_the_wide_screen_preload()` in `inc/trending.php`, and the first Destaque is also preloaded in the `<head>` (`uf_preload_lead_destaque()`; a preload's size and `sizes` must match the `<img>`); give other images in templates `loading="lazy"` and keep the width and height WordPress adds. Use `<img>`, not CSS background images, for post images.
- Home page sections get their posts through the theme's `uf_home_section_query()` (`inc/trending.php`), which skips posts already shown higher up. Over-fetch and drop repeats in PHP; do not use `post__not_in`.

## Decisions to respect

- Event import (roadmap Phase 5) takes a ticket link from the supported sites (with a clear error for any other link) or pasted text (decided 2026-12-20, replacing the earlier link-only rule). Pasted text creates one draft per event, leaves "a confirmar" fields blank and uses a bare ticket domain as the ticket link. No flyer or image reading.
- Never use credentials or private APIs found in a third-party site's client code (for example 101 Tickets). Only public page content or an official API.
- Album review titles follow house style: **Artist** – *Album* (Year) on the single review, and in cards the artist in bold on one line and the album in italics on the next, without the year (rows in archives and search put both on one line, "Artist – Album", except on phones; 2026-12-31). The album review block keeps "Artist – Album".
- Score display in album reviews keeps the dot decimal (9.1). The Gatsby/GraphQL export is shelved.
- The home page "Destaques" is trending posts from the theme's own view counter, not the authors' `top_story` checkbox and not Site Kit or Rank Math analytics (#64).
- WhatsApp sharing stays one-tap from the editor's own phone or computer (Share plugin): no unofficial WhatsApp automation, which breaks its terms.
- Instagram carousels are built in the post editor by the Share plugin and drawn in the browser, not on the server (2026-12-28). Headlines and fixed labels are in clean Anton, drawn in code, with no distressed texture. The Canva art stays out of this public repository (`assets/carousel/art/`, git-ignored); the installable zip must include that folder. Administrators only (`uf_carousel_user_can()`), on every carousel type and route.
- No staging site until the online store starts (decided 2026-12-20).
- The agenda widget adapts in the browser because pages are cached: the picked city lives in `localStorage`, and the "Perto de mim" location is asked only on a button press and never stored or sent to the site (#74).
- Rank Math PRO is dropped (2026-12-21): use only the free plugin's features; the Google News sitemap is the theme's own (`inc/news-sitemap.php`).
- No photo credit field and no visible tag lists on posts (2026-12-21).
- Pink is the brand's flare (it's punk, flashy and contrasts with the dark tones on Instagram): keep it plain pink, no gradient bar, and don't tone it down. On the site it is `$color-accent` (`#dc006e`), slightly darker than the brand's `#e60073` so text passes the 4.5:1 contrast check (2026-12-27). Solid pink labels only on the Destaques and the home lead story; elsewhere use the `uf-category-label` mixin (2026-12-24).
- Performance first: prefer CSS-only solutions and add JavaScript only when there is no other way (swipeable Destaques is pure CSS scroll-snap).
- Hand-written excerpts are not required; the sentence-boundary automatic excerpt replaces that backlog item (2026-12-20).
- Story ideas from email (2026-12-25): the Editorial Desk reads the whole falecom@ inbox, read-only, once a week (older emails only through the one-time import), and an AI filter decides what becomes a story and which tab it goes to (Singles, Resenhas, or Pautas when unsure). No AI rewriting or summaries for now. The mailbox password never goes in the repo.
- Keep the Editorial Desk small (2026-12-26): no new pages, blocks or menu items; new requests go into the screens that already exist. Its limits (7-day assignments, three unfinished albums per person) are in its README. New features are paused until Alexandre reports how the editors use it; don't start the README's suggestions before that.

## Testing

- There are no automated tests yet. Before opening a pull request, run `php -l` on every changed PHP file.
- In the pull request, list what to check by hand on the site (admin screens, agenda, widget, single event).
- Changelog lines end with the pull request number, for example `(#40)`.
- If a pull request depends on another unmerged one, base it on that branch; GitHub retargets it to `main` when the first one merges.

## Dependencies

- The Revisor plugin's Composer dependencies (`vendor/`) are not committed. Build the installable zip with `wp-content/plugins/under-floripa-revisor/bin/build-zip.sh`. Its Claude prompt is deliberately in Portuguese.

- Advanced Custom Fields and Rank Math SEO are required. Guard calls to their functions with `function_exists()` where a missing plugin would break the page.
