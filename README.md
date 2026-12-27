# Under Floripa

Custom code for [underfloripa.com.br](https://underfloripa.com.br), a Brazilian music publication running on WordPress.

Only the custom theme and custom plugins live in this repository. WordPress core, uploads, configuration and third-party plugins are ignored (see `.gitignore`).

| Component | Path | Version |
| --- | --- | --- |
| Underfloripa theme | `wp-content/themes/underfloripa` | 1.29.0 |
| [Underfloripa Events plugin](wp-content/plugins/underfloripa-events/README.md) | `wp-content/plugins/underfloripa-events` | 1.14.0 |
| [Revisor Under Floripa plugin](wp-content/plugins/under-floripa-revisor/README.md) | `wp-content/plugins/under-floripa-revisor` | 1.5.0 |
| Compartilhar Under Floripa plugin | `wp-content/plugins/underfloripa-share` | 1.2.0 |
| [Editorial Desk plugin](wp-content/plugins/underfloripa-editorial/README.md) | `wp-content/plugins/underfloripa-editorial` | 1.10.0 |

When a new custom plugin is added, give it a section under **Plugins** below, a row in this table, and an exception in `.gitignore` (all of `wp-content/plugins/*` is ignored by default). A plugin with more than a few features keeps its details in its own `README.md`, and its section here stays short and links to it.

## Requirements

- WordPress
- [Advanced Custom Fields](https://www.advancedcustomfields.com/) (used by the theme and the events plugin). The Editorial Desk plugin needs the PRO edition, for its attachments repeater.
- [Rank Math SEO](https://rankmath.com/), the free plugin (breadcrumbs, titles, meta descriptions, sitemaps and the JSON-LD that the theme and events plugin add to). Rank Math PRO is not needed: the theme has its own Google News sitemap.
- The event import and the Editorial Desk's email filter use the Revisor Under Floripa plugin's Claude SDK and API key, so keep the Revisor active

## Deploying

Changes go to production by uploading files to the server by hand. **Always upload the whole plugin or theme folder, never single files.** Files depend on each other: on 2026-12-19 an upload of the updated widget, block and theme files without the new `includes/helpers.php` took the whole site down with a critical error. Since #44 the events plugin's files load the helpers themselves, but a partial upload can still leave the code out of step.

- **Theme and Underfloripa Events**: upload the whole folder from `main`, replacing the one on the server (or zip the folder and use Plugins › Adicionar novo › Enviar plugin › "Substituir a versão atual" for the plugin; see the [events plugin README](wp-content/plugins/underfloripa-events/README.md#deploying)).
- **Compartilhar Under Floripa**: zip the whole `underfloripa-share` folder and upload it in Plugins › Adicionar novo › Enviar plugin (first time: activate it).
- **Editorial Desk**: the same, with the `underfloripa-editorial` folder. Activating it schedules the nightly priority refresh.
- **Revisor Under Floripa**: build the zip with `bin/build-zip.sh` and upload it (see the [plugin's README](wp-content/plugins/under-floripa-revisor/README.md#dependencies-and-install)), because `vendor/` is not in git.
- After uploading, open the home page, a post, `/agenda` and the admin to check that nothing broke.

## Theme: Underfloripa

Custom lightweight theme (`wp-content/themes/underfloripa`, text domain `underfloripa`).

- `functions.php`: setup, asset loading, sidebars, the header menu walker (a button opens sub-menus on phones and tablets) and footer menu columns, and the AJAX "load more" used by archives and search (`load_more_posts`, `load_more_search`). Search covers posts and events (`uf_search_post_types()`). Its results (`search.php`) are one compact list under the search box, and they and their "load more" pick each row with `uf_search_result_template()`: events get the event row (`template-parts/content-event-card.php`: poster, "Agenda" label, date with weekday and year, venue and city, a ticket link, or a grey poster and "Este show já aconteceu" for a past event), reviews the Resenhas card and other posts the Notícias item. A search without results shows the latest stories (`template-parts/latest-stories.php`, shared with `404.php`). The agenda has its own compact row, `template-parts/content-event.php`. The host caches theme files for a year, so every stylesheet and script is versioned by its file time (`filemtime()`).
- `inc/`: ACF options page, admin notices, Gutenberg blocks (album review, current writers), album reviews (`album-reviews.php`), the "UF: Chamada com botão" widget (`cta-widget.php`), Rank Math fixes for the video date and the home page meta (`rank-math-fixes.php`), latest posts widget (internal pages only), related posts at the end of a story (`related-posts.php`: posts sharing the rarest tags first, then the latest in the same category, section and site; reviews by genre and author), trending posts for the home page "Destaques" (`trending.php`: a view counter of our own, a "Destaques" box where editors pin a post for 3 days, and `uf_home_section_query()`, which keeps home sections from repeating posts), automatic excerpts and Rank Math meta descriptions that end at a full sentence when a post has none written by hand (`excerpts.php`), the Notícias listing query (`noticias.php`), and the Google News sitemap at `/news-sitemap.xml` (`news-sitemap.php`: posts from the last two days with Google's `news:` tags, publication "Under Floripa", language `pt`; listed in Rank Math's sitemap index and in robots.txt; leaves out posts set to noindex; steps aside if Rank Math PRO's News Sitemap module is on).
- `languages/` and `inc/i18n.php`: the admin in two languages. The theme's admin texts (widgets, blocks, album review fields, Gêneros, the Destaques box, Site settings, menu and sidebar names) are written in Portuguese, which is the default; a user whose profile language is English (Usuários › Perfil › Idioma) sees them in English, from `languages/en_US.l10n.php`. It is a plain PHP list, Portuguese text to English text, with nothing to compile (WordPress 6.5+). The public site always stays in Portuguese.
- `acf-json/`: the theme's ACF field groups ("Detalhes do Álbum", for the album review block), loaded automatically.
- `template-parts/`: post cards (`content-*.php`), home page sections (`home/`: `destaques.php`, `latest-news.php`, `weekend.php` (this weekend's first six shows in the agenda's rows, printed only when there are any), `reviews.php`, `coberturas.php` (the latest three on the Coberturas page's dark stage), `colunas.php` (the newest text of three different columns, from `uf_get_home_column_posts()`)), block templates (`blocks/`).
- `page-noticias.php`: the Notícias page (`/noticias/`, page template "Notícias"). One lead story (`template-parts/content-news-lead.php`) and then a compact list (`template-parts/content-news-item.php`: thumbnail, one category, headline, two-line excerpt, date and author); "load more" appends more compact items. The page and its "load more" share `uf_get_noticias_query_args()` (`inc/noticias.php`), which leaves out Resenhas, Colunas and Coberturas and all their sub-categories (for example "Indispensáveis" and "Singles Singulares"); the list shows Rank Math's primary category (`uf_get_news_primary_category()`). A category filter on top (`template-parts/news-filter.php`: Todas, Música, Shows, Cinema, TV & Streaming, Literatura, Arte & Exposições) links to the category pages, which use the same lead, list and filter (`archive.php`, `uf_is_noticias_filter_category()`). Plain links, no script; the categories are set in `uf_get_noticias_filter_slugs()` and empty ones are left out.
- Archives: `inc/listings.php` decides each archive's layout and card, for the page and its "load more", which asks for the same category, tag, genre, author or date.
  - **Resenhas** (`category-resenhas.php`): covers first. A genre filter, a sort switch and the newest review large on a dark band (`template-parts/content-review-lead.php`), then a grid of covers with the score on the corner (`template-parts/content-review-cover.php`), three per row and two on phones. Filter and sorting are plain links (`?genero=metal`, `?ordem=nota`), explained under **Album reviews**.
  - **Coberturas** (`category-coberturas.php`): photos first. The latest three stories sit on a full-width dark band with the headline over the photo, the rest in a photo grid (`template-parts/content-cobertura.php`). A story without a featured image gets a plain dark box.
  - **Colunas** (`category-colunas.php`): the newest text on its column's colour, then one block per column with its three latest texts and their writers' photos (`template-parts/coluna-block.php`). New columns under Colunas appear by themselves.
  - **One column** (`template-parts/archive-coluna.php`, for every category under Colunas): the name on a band in the column's colour, links to the other columns, and a text-first list. Colours are set by category slug in `sass/pages/_colunas-archive.scss`; a column without one is dark brown.
  - **Authors** (`author.php`): photo, bio, number of texts and Instagram, then a compact list.
  - **Tags, dates and other categories** (`archive.php`, such as Entrevistas and Crônicas): a lead story and the compact list from Notícias. Reviews in these lists are Resenhas cards laid out as rows. Gêneros use the same grid of covers as Resenhas.
- `archive-event.php` and `single-event.php`: the agenda (`/agenda`) and single event pages, built on the events plugin's fields. The agenda is a dated list: a heading per month and per date, then one row per show (doors time, title, line-up, venue and city, small poster), with every upcoming show on one page and no "load more" script. The same template shows the weekend page (`/agenda/fim-de-semana/`), with links on top to switch between the two. On phones the event page keeps an "Ingressos" bar fixed to the bottom of the screen (CSS only). Agenda rows carry no microdata; the event's structured data is on its own page (events plugin).
- Pink (`$color-accent`) is the site's flare: the bar under the logo is plain pink (rainbow in June), and the solid pink label is kept for the Destaques and the home page's lead story. Other lists show the category as small pink text (`uf-category-label` mixin), and the home sections' "Todas as …" are pink text links (`.section-link`).
- `404.php`: the missing page ("Página não encontrada": search, links to the home page, agenda and Resenhas, and the six latest stories). It only shows when Rank Math's Redirections "Fallback Behavior" is "Default 404".
- Cookie banner: Complianz's banner is restyled in `sass/components/_cookie-banner.scss` (dark brown, pink "Aceitar", outlined "Rejeitar" the same size, Archivo Condensed buttons and Heebo text, a bar along the bottom on phones). Colours, fonts and layout come from the theme; the banner text, its buttons and its position stay Complianz settings. Keep the position "bottom right" and the type "Opt-in", which the CSS is built for.
- Images: the browser's own lazy loading (`loading="lazy"`), not Smush's, which is off. Only the page's main image loads at once with `fetchpriority="high"`: the first Destaque on the home page, the featured image on posts and events, and the lead story on Notícias (class `lcp`). WebP copies come from the Converter for Media plugin, so templates keep the normal image URLs.
- Share buttons: under the story on single posts (`template-parts/share-buttons.php`, `inc/share-buttons.php`): WhatsApp, Facebook, X, Threads and Bluesky as plain links to each network's own share page, "Copiar link", and on phones a pink "Compartilhar" button that opens the phone's own share sheet. No third-party scripts or tracking; the icons are inline SVG (Simple Icons, CC0; Lucide, ISC). Filters: `uf_share_links` (add, remove or reorder networks) and `uf_show_share_buttons`.
- Byline: single posts show the author's photo (small and round) and name under the title, both linking to the author page, with the dates underneath. The photo is the one uploaded in the author's profile ("custom_author_avatar"), otherwise their WordPress avatar, from `uf_get_author_avatar_html()` (`inc/authors.php`), which the author box at the end of the post uses too, so the page downloads it once. No script.
- Ads: templates print every AdSense unit with `uf_the_ad()` (`inc/ads.php`), an empty box without Google's code. `assets/js/lazy-ads.js` requests the ad when its box is within 600px of the screen; boxes hidden with CSS, such as the header banner on phones, never request one. Story listings (Notícias, Resenhas, categories, authors) have one ad after the sixth story (`uf_the_listing_ad()`) and the agenda one between two dates, after about 10 shows (`uf_get_agenda_ad_date()`); short lists have none. Posts and events have no ad above the headline. Ads in sidebar widgets are HTML blocks edited in the admin and are not covered unless they use the same markup.
- `assets/js/`: header, lazy-loaded ads, load more, share buttons (`share.js`, single posts only).
- `assets/fonts/`: the self-hosted fonts, Archivo Condensed (headlines and labels) and Heebo (body text), with their licence (`OFL.txt`). Declared in `sass/base/_fonts.scss` and preloaded in `header.php`; nothing loads from Google Fonts.
- `sass/`: styles, compiled to `css/` with Gulp. `css/` is not committed.

### Album reviews

A review is a post with the **Resenha de álbum** (Album review) block (`acf/album-review`). Its fields (artist, album, release year, label, score and summary) are stored in the block, not as post meta, so read them with `uf_get_album_review_data()`, not `get_field()` outside the block. `uf_format_album_score()` formats the score with a dot decimal (9.1; 0 and 10 without a decimal).

- **Title**: on save, a post whose block has the artist, the album and a four-digit year gets the title "Artist – Album (Year)". The slug follows it only on first publish, so published URLs never change. Return false from the `uf_album_review_generate_title` filter to turn it off.
- **Genres**: the **Gêneros** taxonomy (`uf_genre`, archive at `/genero/<slug>/`), picked in the post sidebar.
- **Album art**: the featured image is shown square on the review page, with "Capa do álbum X, de Y" as its alt text.
- **Genre filter and sorting** (`inc/reviews-archive.php`): the filter's groups are set in `uf_get_review_genre_groups()`. A review is in a group when one of its genres ("Gêneros" panel) or one of its tags is on the group's list, so reviews from before the panel are found by their tags; a review with neither only shows under "Todos os gêneros". "Maiores notas" sorts by score, newest first among equal scores, and leaves out reviews without one. The score is copied from the block to the post meta `_uf_review_score` on every save, and once for older reviews after the theme update.
- **Listings**: the Resenhas and genre pages, the home page and "Outras Resenhas" use the cover card (`template-parts/review-card.php`); search results and other archives (tags, dates) use the Resenhas card (`template-parts/content-resenha.php`, styles in the `resenha-card` mixin), including "load more". Titles in these cards and on the home page "Resenhas" section show the artist in bold on one line and the album in italics on the next (`uf_get_album_review_title_html($post, true)`); the single review page title is **Artist** – *Album* (Year).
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

The plugins' admin texts follow each user's profile language (Usuários › Perfil › Idioma): Portuguese by default, English for users who pick it. Events, Compartilhar and Revisor keep their English texts in `languages/<text domain>-en_US.l10n.php`, loaded by `includes/i18n.php`.

### Underfloripa Events

Manages and displays upcoming concerts and events (`wp-content/plugins/underfloripa-events`): the **Event** and **Venue** post types and **City** taxonomy, the agenda at `/agenda` with city and venue filters (`?cidade=<city slug>&local=<venue slug>`), this weekend's shows at `/agenda/fim-de-semana/`, the upcoming events widget, the Event Details block, Rank Math titles, past event pages with a "Este show já aconteceu" notice, São José grouped with Florianópolis on the agenda, a widget that remembers the visitor's city and offers "Perto de mim", and **Importar evento**, which creates draft events from ticket links or pasted text with Claude (through the Revisor plugin).

Features, requirements, fields, supported ticket sites, files and deploy steps are in the plugin's own [README](wp-content/plugins/underfloripa-events/README.md).

### Compartilhar Under Floripa

One-tap WhatsApp sharing for new stories (`wp-content/plugins/underfloripa-share`, text domain `underfloripa-share`). No settings, no build step. It does not post anything by itself: WhatsApp has no official API for posting to groups, communities or channels, and automating a regular account breaks its terms, so the editor sends the message from their own phone or computer.

- **In the block editor**: right after publishing, the publish panel shows **Compartilhar no WhatsApp** with a ready-made message; published posts also have a **WhatsApp** panel in the post sidebar. The message can be edited, then **Enviar no WhatsApp** opens WhatsApp (`https://wa.me/?text=…`) with the text filled in, to pick the group, and **Copiar** copies it. Works in a phone browser.
- **In the posts list**: a **WhatsApp** link under each published post does the same in one tap.
- **The message**: the title in bold, a short summary and the link (WhatsApp builds the preview from the page's Open Graph tags). House style carries over in WhatsApp's own formatting: album reviews read `*Artist* – _Album_ (Year)`, bold and italic text from the post body stays bold and italic, and **Under Floripa** is bold. The summary is the hand-written excerpt, else the album review summary, else the Rank Math description, else the first 35 words of the text.
- Only published posts that are not password-protected. Filters: `uf_share_post_types` (default `post`; add `event` to share events too), `uf_share_whatsapp_message`, `uf_share_summary_words`.

- **Link preview image**: Converter for Media serves WebP from the same `.jpg` address to apps that accept it, so the plugin points Rank Math's `og:image`, `og:image:secure_url` and `twitter:image` at the original file (`…jpg?original`, Converter for Media's own switch) for JPEGs and PNGs in the uploads folder. Filter `uf_share_original_preview_image` (return false to turn it off).

**Files**: `underfloripa-share.php` (bootstrap), `includes/preview-image.php` (preview image), `includes/message.php` (message and link), `includes/admin.php` (REST field `uf_whatsapp_share` for editors, editor assets, row action), `assets/editor.js` and `assets/editor.css` (the editor panels, plain JS), `includes/i18n.php` and `languages/` (admin texts in Portuguese and English).

### Editorial Desk

The team's to-do list in the WordPress admin (`wp-content/plugins/underfloripa-editorial`, "Redação" in Portuguese), with three tabs: **Reviews** (albums to review), **Stories** (story ideas by priority) and **Singles** (suggestions for the weekly "Singles Singulares" column). Items can be moved between them. Items start unassigned, assignments last 7 days, nobody can have more than three unfinished albums, and a dashboard widget shows the priorities and the newest items. New emails to falecom@underfloripa.com.br join the right tab, after an AI filter leaves out spam and private messages. Nothing in it appears on the site.

Requires ACF PRO, and the Revisor plugin (SDK and API key) for the email filter. Features, email setup, files and the plugin's own roadmap are in its [README](wp-content/plugins/underfloripa-editorial/README.md).

### Revisor Under Floripa

AI proofreading in the block editor (`wp-content/plugins/under-floripa-revisor`), using the Claude API. The **Revisar texto** sidebar suggests corrections for grammar, spelling and house style, checks the title and linha fina, and proposes an excerpt and tags when a post has none. Nothing changes until the editor accepts it. The plugin also holds the site's Claude API key and SDK, which the event import and the Editorial Desk use.

Features, settings, files and how to build its zip are in the plugin's own [README](wp-content/plugins/under-floripa-revisor/README.md).

## Roadmap

Only open work is listed here. Finished items are removed once they merge; what shipped, and when, is in `CHANGELOG.md`. Items marked *outside the repo* are WordPress settings, the host or design work, not code here.

**Where things stand (2026-12-27):** theme 1.29.0, Events 1.14.0, Revisor 1.5.0, Compartilhar Under Floripa 1.2.0 and Editorial Desk 1.10.0 are on the live site. The events plugin roadmap and website Phases A, B, C and E are done.

This roadmap is for the website. Plugins with their own keep it in their README: [Editorial Desk](wp-content/plugins/underfloripa-editorial/README.md#roadmap) (paused while the editors try it) and [Underfloripa Events](wp-content/plugins/underfloripa-events/README.md#roadmap) (done, with its decisions).

### Suggested order

A proposal from the docs review of 2026-12-26, **not decided**. Each item is described in the sections below.

1. Editors' accounts to the Editor role (Backlog). It needs no code, only a check with one account first.
2. Album review header with streaming links (Phase F), together with Alexandre's pending notes on the visuals.

The Instagram carousel can start once its Canva backgrounds and font names are ready and the host is known to have Imagick.

### Site refresh (December 2026 review)

From the [December 2026 site review](https://claude.ai/artifact/QrZgYzEdCNHM6Ya8QqZYsF).

**Look and layout (Phase F)**

- [ ] Album review header: cover and score at the top of the review (the score is now at the bottom), with streaming links (Spotify, Bandcamp, YouTube Music).
- [ ] Alexandre's notes on the visuals after the December refresh, still to be collected. The design stays as it is until then.
- [ ] Optional: dark mode.

**New features (Phase G)**

- [ ] Artist pages (an artist taxonomy).
- [ ] A weekly email.

### Album review extras

- [ ] Normalize old "Resenha: …" titles (saving an old review with its year filled in renames it; slugs stay, so no redirects are needed).
- [ ] Country as a taxonomy, standout tracks, a meta description field.

### Instagram carousel generator (Phase D)

Goal: after publishing a review, the three-slide carousel and caption are ready to download and upload to Buffer by hand.

- [ ] Post-level fields for headline (40 characters), blurb (300 characters), similar artists (up to 5), caption and two band photos; featured image as the cover.
- [ ] Fill those fields by pasting ChatGPT's JSON, or with a "Preencher com IA" button that calls the Claude API.
- [ ] "Gerar posts do Instagram" button: renders three 1080×1350 JPEGs with Imagick from the Canva backgrounds, checks text lengths first, saves them to the media library, and shows a copy button for the caption.
- Blocked on: Canva backgrounds exported without dynamic elements (plus brush strokes on black), confirmed font names, and Imagick on the host.

### Backlog

- [ ] Branded 1200×630 default share image (Open Graph and Twitter) to replace the stock photo, set in Rank Math. Alexandre will design it. *Outside the repo.*
- [ ] Serve the site over HTTP/2 (or HTTP/3). PageSpeed Insights flags the server answering in HTTP/1.1, which loads the page's files one after another instead of in parallel. It's a host setting: look in the host panel's LiteSpeed or optimization settings (HTTP/2 needs SSL, which the site has), otherwise ask support to enable HTTP/2 or HTTP/3. Fallback: Cloudflare's free plan. Check in the browser's Network tab (Protocol column shows `h2` or `h3`) or with PageSpeed. *Outside the repo.*
- [ ] Editors' accounts from Administrator to the **Editor** role, with Alexandre as the only administrator, so one leaked password can't take over the site. Editors keep writing, editing and publishing posts, categories, tags and media; they lose plugins, themes, users and settings. Before switching, check with one editor's account: event import, the Revisor sidebar and its "Transformar em H2" button, the WhatsApp share panel, the Destaques pin box, the Redação lists, venues and the Cities submenu, and Rank Math's box in the editor (Rank Math → Role Manager must give Editors its SEO and schema options). Editors won't see "Configurações do site" (ACF options), Revisor settings, **Redação › E-mail** or Complianz; that's intended. *Outside the repo.*

### Shelved

- Online store for merch, and records later: a project for 2027 (2026-12-19).
- Bot traffic that skews the Analytics numbers (2026-12-25). If it comes back, start with the host's access logs.

### Decided

- No staging site for now; shelved until the online store starts (2026-12-20).
- Rank Math PRO is dropped; the free plugin plus the theme's own Google News sitemap cover what's needed (2026-12-21).
- No photo credit field: credits go in the image caption, with "(Reprodução)" as the fallback; only album review covers hide the credit (2026-12-21).
- Pink stays as the site's flare: plain pink, no gradient bar (2026-12-24).
- No visible tag lists on posts; links to artists belong to the future artist pages (2026-12-21).

### Open questions

- Instagram carousel: paste ChatGPT output or a built-in Claude button for the text?
- Which of the old review titles should be renamed?
