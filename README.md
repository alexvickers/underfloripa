# Under Floripa

Custom code for [underfloripa.com.br](https://underfloripa.com.br), a Brazilian music publication running on WordPress.

Only the custom theme and custom plugins live in this repository. WordPress core, uploads, configuration and third-party plugins are ignored (see `.gitignore`).

| Component | Path | Version |
| --- | --- | --- |
| Underfloripa theme | `wp-content/themes/underfloripa` | 1.19.0 |
| [Underfloripa Events plugin](wp-content/plugins/underfloripa-events/README.md) | `wp-content/plugins/underfloripa-events` | 1.10.0 |
| Revisor Under Floripa plugin | `wp-content/plugins/under-floripa-revisor` | 1.3.0 |
| Compartilhar Under Floripa plugin | `wp-content/plugins/underfloripa-share` | 1.0.0 |

When a new custom plugin is added, give it a section under **Plugins** below, a row in this table, and an exception in `.gitignore` (all of `wp-content/plugins/*` is ignored by default). A plugin with more than a few features keeps its details in its own `README.md`, and its section here stays short and links to it.

## Requirements

- WordPress
- [Advanced Custom Fields](https://www.advancedcustomfields.com/) (used by the theme and the events plugin)
- [Rank Math SEO](https://rankmath.com/), the free plugin (breadcrumbs, titles, meta descriptions, sitemaps and the JSON-LD that the theme and events plugin add to). Rank Math PRO is not needed: the theme has its own Google News sitemap.
- The events plugin's import uses the Revisor Under Floripa plugin's Claude setup (see the [events plugin README](wp-content/plugins/underfloripa-events/README.md#requirements))

## Deploying

Changes go to production by uploading files to the server by hand. **Always upload the whole plugin or theme folder, never single files.** Files depend on each other: on 2026-12-19 an upload of the updated widget, block and theme files without the new `includes/helpers.php` took the whole site down with a critical error. Since #44 the events plugin's files load the helpers themselves, but a partial upload can still leave the code out of step.

- **Theme and Underfloripa Events**: upload the whole folder from `main`, replacing the one on the server (or zip the folder and use Plugins › Adicionar novo › Enviar plugin › "Substituir a versão atual" for the plugin; see the [events plugin README](wp-content/plugins/underfloripa-events/README.md#deploying)).
- **Compartilhar Under Floripa**: zip the whole `underfloripa-share` folder and upload it in Plugins › Adicionar novo › Enviar plugin (first time: activate it).
- **Revisor Under Floripa**: build the zip with `bin/build-zip.sh` and upload it (see the plugin's section), because `vendor/` is not in git.
- After uploading, open the home page, a post, `/agenda` and the admin to check that nothing broke.

## Theme: Underfloripa

Custom lightweight theme (`wp-content/themes/underfloripa`, text domain `underfloripa`).

- `functions.php`: setup, asset loading, sidebars, the header menu walker (a button opens sub-menus on phones and tablets) and footer menu columns, and the AJAX "load more" used by archives, search and the event agenda (`load_more_posts`, `load_more_search`). Search results and their "load more" pick each card with `uf_search_result_template()`: events get the event card (`template-parts/content-event-card.php`: poster, "Agenda" label, date with weekday and year, venue and city, a ticket button, or a grey poster and "Este show já aconteceu" for a past event), reviews the Resenhas card and other posts the standard card. The agenda itself keeps `template-parts/content-event.php`. The host caches theme files for a year, so every stylesheet and script is versioned by its file time (`filemtime()`).
- `inc/`: ACF options page, admin notices, Gutenberg blocks (album review, current writers), album reviews (`album-reviews.php`), the "UF: Chamada com botão" widget (`cta-widget.php`), Rank Math fixes for the video date and the home page meta (`rank-math-fixes.php`), latest posts widget (internal pages only), related posts at the end of a story (`related-posts.php`: posts sharing the rarest tags first, then the latest in the same category, section and site; reviews by genre and author), trending posts for the home page "Destaques" (`trending.php`: a view counter of our own, a "Destaques" box where editors pin a post for 3 days, and `uf_home_section_query()`, which keeps home sections from repeating posts), automatic excerpts and Rank Math meta descriptions that end at a full sentence when a post has none written by hand (`excerpts.php`), the Notícias listing query (`noticias.php`), and the Google News sitemap at `/news-sitemap.xml` (`news-sitemap.php`: posts from the last two days with Google's `news:` tags, publication "Under Floripa", language `pt`; listed in Rank Math's sitemap index and in robots.txt; leaves out posts set to noindex; steps aside if Rank Math PRO's News Sitemap module is on).
- `acf-json/`: the theme's ACF field groups ("Detalhes do Álbum", for the album review block), loaded automatically.
- `template-parts/`: post cards (`content-*.php`), home page sections (`home/`: `destaques.php`, `latest-news.php`, `reviews.php`, `coberturas.php`, `colunas.php`), block templates (`blocks/`).
- `page-noticias.php`: the Notícias page (`/noticias/`, page template "Notícias"). One lead story (`template-parts/content-news-lead.php`) and then a compact list (`template-parts/content-news-item.php`: thumbnail, one category, headline, two-line excerpt, date and author); "load more" appends more compact items. The page and its "load more" share `uf_get_noticias_query_args()` (`inc/noticias.php`), which leaves out Resenhas, Colunas and Coberturas and all their sub-categories (for example "Indispensáveis" and "Singles Singulares"); the list shows Rank Math's primary category (`uf_get_news_primary_category()`).
- `archive-event.php` and `single-event.php`: the agenda (`/agenda`) and single event pages, built on the events plugin's fields. Agenda cards carry no microdata; the event's structured data is on its own page (events plugin).
- `404.php`: the missing page ("Página não encontrada": search, links to the home page, agenda and Resenhas, and the six latest stories). It only shows when Rank Math's Redirections "Fallback Behavior" is "Default 404".
- Cookie banner: Complianz's banner is restyled in `sass/components/_cookie-banner.scss` (dark brown, pink "Aceitar", outlined "Rejeitar" the same size, Archivo Condensed buttons and Heebo text, a bar along the bottom on phones). Colours, fonts and layout come from the theme; the banner text, its buttons and its position stay Complianz settings. Keep the position "bottom right" and the type "Opt-in", which the CSS is built for.
- Images: the browser's own lazy loading (`loading="lazy"`), not Smush's, which is off. Only the page's main image loads at once with `fetchpriority="high"`: the first Destaque on the home page, the featured image on posts and events, and the lead story on Notícias (class `lcp`). WebP copies come from the Converter for Media plugin, so templates keep the normal image URLs.
- Share buttons: under the story on single posts (`template-parts/share-buttons.php`, `inc/share-buttons.php`): WhatsApp, Facebook, X, Threads and Bluesky as plain links to each network's own share page, "Copiar link", and on phones a pink "Compartilhar" button that opens the phone's own share sheet. No third-party scripts or tracking; the icons are inline SVG (Simple Icons, CC0; Lucide, ISC). Filters: `uf_share_links` (add, remove or reorder networks) and `uf_show_share_buttons`.
- Byline: single posts show the author's photo (small and round) and name under the title, both linking to the author page, with the dates underneath. The photo is the one uploaded in the author's profile ("custom_author_avatar"), otherwise their WordPress avatar, from `uf_get_author_avatar_html()` (`inc/authors.php`), which the author box at the end of the post uses too, so the page downloads it once. No script.
- `assets/js/`: header, lazy-loaded ads, load more, share buttons (`share.js`, single posts only).
- `assets/fonts/`: the self-hosted fonts, Archivo Condensed (headlines and labels) and Heebo (body text), with their licence (`OFL.txt`). Declared in `sass/base/_fonts.scss` and preloaded in `header.php`; nothing loads from Google Fonts.
- `sass/`: styles, compiled to `css/` with Gulp. `css/` is not committed.

### Album reviews

A review is a post with the **Album Review** block (`acf/album-review`). Its fields (artist, album, release year, label, score and summary) are stored in the block, not as post meta, so read them with `uf_get_album_review_data()`, not `get_field()` outside the block. `uf_format_album_score()` formats the score with a dot decimal (9.1; 0 and 10 without a decimal).

- **Title**: on save, a post whose block has the artist, the album and a four-digit year gets the title "Artist – Album (Year)". The slug follows it only on first publish, so published URLs never change. Return false from the `uf_album_review_generate_title` filter to turn it off.
- **Genres**: the **Gêneros** taxonomy (`uf_genre`, archive at `/genero/<slug>/`), picked in the post sidebar.
- **Album art**: the featured image is shown square on the review page, with "Capa do álbum X, de Y" as its alt text.
- **Listings**: reviews always use the Resenhas card (`template-parts/content-resenha.php`, styles in the `resenha-card` mixin): on the Resenhas archive, in search results and on other archives (tags, genres), including "load more". Titles in these cards and on the home page "Resenhas" section show the artist in bold on one line and the album in italics on the next (`uf_get_album_review_title_html($post, true)`); the single review page title is **Artist** – *Album* (Year).
- **Outras Resenhas**: reviews of the same genre first, then the same author's, then any other reviews.
- **Structured data**: adds a `Review` of a `MusicAlbum` with the score (`ratingValue`, `bestRating` 10) to Rank Math's JSON-LD, linked to Rank Math's page, author and organization nodes. Skipped when the page already has a `Review` node, so there is no duplicate.

### Current writers (Sobre page)

The **Autores atuais** block (`acf/current-writers`, in the Widgets group of the block inserter) shows the end-of-post author box (`template-parts/author-bio.php`) for every author with at least one published post in the last 12 months, sorted by name. Former contributors with nothing in the past year are left out. Authors come from `uf_get_current_writer_ids()` (`inc/current-writers.php`): one query, cached for a day in the `uf_current_writer_ids` transient and cleared when a post is published, unpublished or edited while published. The `uf_current_writer_ids` filter can leave an account out (for example a shared editorial login).

### Building styles

```sh
cd wp-content/themes/underfloripa
npm install
npx gulp build           # one-off build
npx gulp                 # build, then watch for changes
NODE_ENV=production npx gulp build   # minified, no source maps
```

## Plugins

### Underfloripa Events

Manages and displays upcoming concerts and events (`wp-content/plugins/underfloripa-events`): the **Event** and **Venue** post types and **City** taxonomy, the agenda at `/agenda` with city and venue filters (`?cidade=<city slug>&local=<venue slug>`), the upcoming events widget, the Event Details block, Rank Math titles, past event pages with a "Este show já aconteceu" notice, São José grouped with Florianópolis on the agenda, a widget that remembers the visitor's city and offers "Perto de mim", and **Importar evento**, which creates draft events from ticket links or pasted text with Claude (through the Revisor plugin).

Features, requirements, fields, supported ticket sites, files and deploy steps are in the plugin's own [README](wp-content/plugins/underfloripa-events/README.md).

### Compartilhar Under Floripa

One-tap WhatsApp sharing for new stories (`wp-content/plugins/underfloripa-share`, text domain `underfloripa-share`). No settings, no build step. It does not post anything by itself: WhatsApp has no official API for posting to groups, communities or channels, and automating a regular account breaks its terms, so the editor sends the message from their own phone or computer.

- **In the block editor**: right after publishing, the publish panel shows **Compartilhar no WhatsApp** with a ready-made message; published posts also have a **WhatsApp** panel in the post sidebar. The message can be edited, then **Enviar no WhatsApp** opens WhatsApp (`https://wa.me/?text=…`) with the text filled in, to pick the group, and **Copiar** copies it. Works in a phone browser.
- **In the posts list**: a **WhatsApp** link under each published post does the same in one tap.
- **The message**: the title in bold, a short summary and the link (WhatsApp builds the preview from the page's Open Graph tags). House style carries over in WhatsApp's own formatting: album reviews read `*Artist* – _Album_ (Year)`, bold and italic text from the post body stays bold and italic, and **Under Floripa** is bold. The summary is the hand-written excerpt, else the album review summary, else the Rank Math description, else the first 35 words of the text.
- Only published posts that are not password-protected. Filters: `uf_share_post_types` (default `post`; add `event` to share events too), `uf_share_whatsapp_message`, `uf_share_summary_words`.

**Files**: `underfloripa-share.php` (bootstrap), `includes/message.php` (message and link), `includes/admin.php` (REST field `uf_whatsapp_share` for editors, editor assets, row action), `assets/editor.js` and `assets/editor.css` (the editor panels, plain JS).

### Revisor Under Floripa

AI proofreading in the block editor (`wp-content/plugins/under-floripa-revisor`), using the Claude API through the official Anthropic PHP SDK. Requires PHP 8.1+ and WordPress 6.3+.

**What it does**

- A **Revisar texto** sidebar (ABC icon) sends the title and the text blocks (paragraphs, headings, list items, quotes, captions, buttons) to Claude in one request.
- Claude returns targeted corrections: spelling, grammar, punctuation, accents (Brazilian Portuguese) and house style (song names in quotes, album titles in italics, bands and artists in bold, **Under Floripa** spelled exactly so and in bold). It is told not to touch tone, voice or word choice, and not to check facts.
- Titles and linha fina: the title and the linha fina must not be in all caps (acronyms and names officially written in caps stay). On news posts (not album reviews), the first block must be the linha fina, an h2 that complements the title, with no bold or italics; if it isn't, the sidebar shows a card that can turn the opening paragraph into an h2. These rules are built into the prompt, not the editable house style text, so existing sites get them without changing settings.
- Each correction shows the original, the fix and a reason, and is applied only when the editor clicks **Aceitar** (or **Aceitar todas**). Ctrl+Z undoes it.
- If the post has no excerpt, it also suggests one of up to 160 characters (Rank Math uses the excerpt as the meta description when the post has none of its own). If the post has no tags, it suggests 3 to 8, reusing existing site tags first. Both are editable and applied only on click.
- Settings (Configurações › Revisor Under Floripa): API key (or the `UNDER_FLORIPA_REVISOR_API_KEY` constant in `wp-config.php`), model (default `claude-opus-5-5`), effort, house style rules (editable text), and on/off switches for the excerpt and tag suggestions. Stored in the `uf_revisor_settings` option.

**Files**

- `under-floripa-revisor.php`: bootstrap, editor asset loading.
- `includes/class-uf-revisor-settings.php`: settings page and option.
- `includes/class-uf-revisor-rest.php`: REST endpoint `POST /wp-json/under-floripa-revisor/v1/review` (requires `edit_post`).
- `includes/class-uf-revisor-reviewer.php`: the Claude request, prompt (in Portuguese), JSON schema and validation of the answer.
- `assets/editor.js`, `assets/editor.css`: the sidebar (plain JS, no build step).
- `bin/build-zip.sh`: builds the installable zip.

**Dependencies and install**

The Anthropic SDK and Guzzle are installed with Composer into `vendor/`, which is not committed. To install or update on the site, build the zip and upload it in Plugins › Adicionar novo › Enviar plugin (choose "Substituir a versão atual" when updating):

```sh
wp-content/plugins/under-floripa-revisor/bin/build-zip.sh   # writes dist/under-floripa-revisor-<version>.zip
```

Deploying the folder straight from git also works if you run `composer install --no-dev` inside it; without `vendor/` the plugin shows an admin notice and stays inactive.

## Roadmap

Each phase ships as its own pull request. Tick items off here as they merge and record them in `CHANGELOG.md`.

**Status (2026-12-21):** the events plugin roadmap is done; since then Events 1.6.2 added Minha Entrada to the importer (#62), 1.7.0 the past event notice (#63), 1.8.0 São José under Florianópolis on the agenda (#66) 1.9.0 a sidebar widget that remembers the visitor's city and has a "Perto de mim" button (#74) and 1.10.0 event structured data and meta descriptions (#83). Website Phases A (#45, #46), B (#64 to #67) and C (#51, #52) are done, and theme 1.19.0 is current (since Phase B: the Autores atuais block, sentence-boundary excerpts, event cards in search, the Notícias listing #77, the linha fina style #78 and an in-house Google News sitemap that replaces Rank Math PRO's #86, native image lazy loading #87, reader share buttons #88, related "Outras matérias" cards #91, swipeable Destaques on phones #92 and the author photo and name under post titles #93). Next up is the album review extras in the Phase C backlog. The default share image waits on Alexandre's design, and Phase D (Instagram generator) is blocked on design assets. The Revisor plugin is at 1.3.0 (#42, #43, #53, #78) and Compartilhar Under Floripa at 1.0.0 (#68).

### Events plugin

Done: Phases 1 to 5 of the events roadmap (bug fixes, cleanup, polish, city and venue filters, import from links and pasted text) shipped in Events 1.3.0 to 1.6.1. What is left (open questions) is in the [plugin README](wp-content/plugins/underfloripa-events/README.md#roadmap), and each change is in `CHANGELOG.md`.

### Website

Collected from the site review of November 2026 (home page, a review page, the album review ACF group). Items marked *outside the repo* are WordPress settings or third-party plugins, not code here.

#### Phase A: Quick fixes (done, #45, #46)

- [x] Find and remove the counter appended to image `title` and `alt` text ("… (2026) 13"). It does not come from the theme: it is Rank Math PRO's image SEO title format (`%title% %count(title)%`, with title case). *Outside the repo (Rank Math > General Settings > Images); fixed there.*
- [x] Fix the malformed `ya:ovs:upload_date` meta (`2026-10-21GMT-030019:54:21-03:00`, an unescaped `T` in a date format). It comes from Rank Math PRO's video markup; the theme repairs it with a filter (`inc/rank-math-fixes.php`).
- [x] Twitter card `summary_large_image`. *Outside the repo (Rank Math).* The branded default share image moved to the backlog below.
- [x] Turn off post-style metadata on the home page (author, reading time, July 2025 modified date). The home page is a static page, which Rank Math's settings cannot change, so the theme removes the dates, labels and Article schema there (`inc/rank-math-fixes.php`).
- [x] Replace the "Não perca nada" image banner with real text and a button. The theme now has a "UF: Chamada com botão" widget; swap it in for the image widget under Appearance > Widgets.
- [x] Tidy social links: `facebook.com` instead of `web.facebook.com`, no tracking parameter on WhatsApp, `aria-label` on icon links.
- [x] Add a "Sobre / Contato / Envie seu material" page and link it in the footer. The theme now has a `page.php` template for plain pages; the page itself and the footer menu link are made in wp-admin.
- [x] Deactivate the WPGatsby and WPGraphQL plugins (the Gatsby front end is shelved). *Outside the repo;* both deleted.

#### Backlog

- [x] Send new stories to the WhatsApp community group. There is no official way to post automatically, so the Compartilhar Under Floripa plugin gives a one-tap share with a ready-made message instead (#68).
- [ ] Branded 1200×630 default share image (Open Graph and Twitter) to replace the stock photo, set in Rank Math. Alexandre will design it. *Outside the repo.*
- [x] ~~Hand-written excerpts and meta descriptions~~ (moved from Phase B): dropped. The automatic excerpt and Rank Math meta description now end at a full sentence without "[…]" (#73), and the Revisor suggests an excerpt when a post has none.
- [ ] Rank Math PRO News Sitemap settings: the "News Sitemap" tab is missing under Rank Math → Sitemap Settings, and opening it from the Rank Math dashboard breaks the page layout. The sitemap itself works (`/news-sitemap.xml` lists the last two days of posts from every category and is in the sitemap index), so only its settings can't be changed. Not caused by the theme or our plugins, which load nothing on Rank Math's screens. Likely fixes, in order: update Rank Math and Rank Math PRO together to matching versions (and check the account is connected under Rank Math → Dashboard → Help), clear the caching plugin and host cache and hard-reload, switch Rank Math to Advanced mode. *Outside the repo.*
- [ ] Editors' accounts from Administrator to the **Editor** role, with Alexandre as the only administrator, so one leaked password can't take over the site (requested 2026-12-21). Editors keep writing, editing and publishing anyone's posts, categories, tags and media; they lose plugins, themes, users and settings. Before switching, check with one editor's account: event import (needs only the right to create events; the Revisor's API key and model are read from settings, which still works), the Revisor sidebar and its "Transformar em H2" button, the WhatsApp share panel, the Destaques pin box, venues and the Cities submenu, and Rank Math's box in the editor (Rank Math → Role Manager must give Editors its SEO and schema options). Editors won't see Site Settings (ACF options), Revisor settings or Complianz; that's intended. *Outside the repo.*
- [ ] Serve the site over HTTP/2 (or HTTP/3). PageSpeed Insights flags the server answering in HTTP/1.1, which loads the page's many files one after another instead of in parallel (requested 2026-12-21). It's a host setting, not code: cPanel usually has no switch for it, so look in the host panel's LiteSpeed or optimization settings (HTTP/2 needs SSL active, which the site has), and otherwise open a support ticket asking for HTTP/2 or HTTP/3 to be enabled. Fallback: put the site behind Cloudflare's free plan, which serves HTTP/2 and HTTP/3 to visitors. Check afterwards in the browser's Network tab (Protocol column shows `h2` or `h3`) or by running PageSpeed again. *Outside the repo.*
- [x] Surface the local angle (moved from Phase B): the sidebar agenda widget remembers the visitor's city and has a "Perto de mim" button (#74), and the agenda's Florianópolis filter includes São José (#66).

#### Phase B: Home page and navigation (done, #64 to #67)

- [x] Stop "Destaques", "Últimas Notícias" and "Últimas Publicações" from showing the same five stories. Destaques now shows the most read posts of the last 7 days (theme view counter) with up to two editor pins, each home section skips posts shown above it, and "Últimas Publicações" only appears on internal pages (#64).
- [x] Group the 12 top-level menu items; clarify "Música" versus "Resenhas". The header now has six items with "Notícias" and "Colunas" dropdowns, and the footer lists the sections, columns, agenda cities and site pages in columns for crawlers. The theme opens sub-menus with a button on phones and shows grouped footer menus as columns; the menus themselves are built in wp-admin and are live (#65, #67). São José events are listed under Florianópolis on the agenda (#66).

#### Phase C: Album reviews (done, #51, #52)

- [x] Album Details field group: remove `media_type` and the GraphQL settings; `Nota` required, 0 to 10, step 0.1, no default; album and artist names required; Portuguese labels and help text. Now in the theme's `acf-json/`.
- [x] Add a required `release_year` field and show "Ano:" in the block.
- [x] Block: hide empty lines, `aria-label` on the score, keep the dot decimal. Heading in the same order as titles, "Artist – Album", artist in bold and album in italics.
- [x] Generate review titles as "Artist – Album (Year)" on save.
- [x] Fix the album art conditionals in `single.php`, which have never worked properly: square cover and real alt text, detected from the block.
- [x] Genre as a taxonomy (`uf_genre`).
- [x] "Outras Resenhas": related by genre instead of random posts from the same category (`inc/related-posts.php`).
- [x] `MusicAlbum` / `Review` structured data from the fields.
- [x] One review card everywhere: the Resenhas archive card in search and tag or genre archives, the home page card in "Outras Resenhas", titles in house style (artist in bold, album in italics, stacked in cards).

##### Phase C backlog (next)

- [ ] Normalize old "Resenha: …" titles (saving an old review with its year filled in now renames it; slugs stay, so no redirects are needed).
- [ ] Streaming links (Spotify, Bandcamp, YouTube Music), country as a taxonomy, standout tracks, a meta description field.

#### Phase D: Instagram carousel generator

Goal: after publishing a review, the three-slide carousel and caption are ready to download and upload to Buffer by hand.

- [ ] Post-level fields for headline (40 characters), blurb (300 characters), similar artists (up to 5), caption and two band photos; featured image as the cover.
- [ ] Fill those fields by pasting ChatGPT's JSON, or with a "Preencher com IA" button that calls the Claude API.
- [ ] "Gerar posts do Instagram" button: renders three 1080×1350 JPEGs with Imagick from the Canva backgrounds, checks text lengths first, saves them to the media library, and shows a copy button for the caption.
- Blocked on: Canva backgrounds exported without dynamic elements (plus brush strokes on black), confirmed font names (Bebas Neue and Special Elite?), and Imagick on the host.

#### Site refresh (December 2026 review)

From the [December 2026 site review](https://claude.ai/artifact/QrZgYzEdCNHM6Ya8QqZYsF). Only the items picked so far are listed here.

- [x] Notícias listing: one lead story and a compact list instead of eleven equal cards with long excerpts (#77).
- [x] Notícias listing: leave out the sub-categories of Colunas (and of Resenhas and Coberturas), not only the parents, on the page and in "load more" (#77).
- [ ] Notícias listing: category chips at the top (Música, Shows, Cinema, TV, Literatura, Arte).
- [x] Fonts: headlines in Archivo Condensed in sentence case instead of all-caps Bebas Neue, body text in Heebo 400 instead of 300, labels and section titles in Archivo Condensed capitals, and the fonts self-hosted in the theme instead of loaded from Google Fonts (#79).
- [x] News pages: story text capped at about 70 characters a line (680px) and centred under the featured image, and a bolder linha fina (#80, #81).
- [x] Phase E, search: MusicEvent structured data and a meta description for events, a real 404 page, "Agenda" in the breadcrumb, doors times as "19h", "Ver detalhes" on agenda cards, the update date only when a post changed on a later day (#83).
- [x] Phase E: the cookie banner in the site's colours and fonts, a slim bar on phones (#83).
- [ ] Phase E, settings in wp-admin (Alexandre): Rank Math 404 fallback to "Default 404", News sitemap (now built into the theme, #86), Resenhas description "do Sul", Luciano Vitor's author URL, shorter Complianz banner text.
- [x] Phase E: images as WebP (the Converter for Media plugin, set up by Alexandre), one eager Destaques image, native lazy loading instead of Smush's (#87).
- [x] Phase G: reader share buttons under each story (WhatsApp, Facebook, X, Threads, Bluesky, copy link, the phone's share sheet) (#88).
- [x] News pages: "Outras matérias" picks related stories (shared tags first, then the same category and section, then the latest) and shows them as cards in the new fonts (#91).
- [x] Phase F: home page Destaques swipeable on phones, the first story large on top and the other four in a CSS scroll-snap row, no JavaScript (#92).

#### Decided (website)

- No staging site for now; shelved until the online store starts (2026-12-20).

#### Open questions (website)

- Paste ChatGPT output or a built-in Claude button for the carousel text?
- Which of the old review titles should be renamed, and is a redirect plugin already in use?
