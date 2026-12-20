# Under Floripa

Custom code for [underfloripa.com.br](https://underfloripa.com.br), a Brazilian music publication running on WordPress.

Only the custom theme and custom plugins live in this repository. WordPress core, uploads, configuration and third-party plugins are ignored (see `.gitignore`).

| Component | Path | Version |
| --- | --- | --- |
| Underfloripa theme | `wp-content/themes/underfloripa` | 1.4.0 |
| Underfloripa Events plugin | `wp-content/plugins/underfloripa-events` | 1.6.1 |
| Revisor Under Floripa plugin | `wp-content/plugins/under-floripa-revisor` | 1.2.2 |

When a new custom plugin is added, give it a section under **Plugins** below, a row in this table, and an exception in `.gitignore` (all of `wp-content/plugins/*` is ignored by default).

## Requirements

- WordPress
- [Advanced Custom Fields](https://www.advancedcustomfields.com/) (used by the theme and the events plugin)
- [Rank Math SEO](https://rankmath.com/) (breadcrumbs in the theme, titles and descriptions for events)

## Deploying

Changes go to production by uploading files to the server by hand. **Always upload the whole plugin or theme folder, never single files.** Files depend on each other: on 2026-12-19 an upload of the updated widget, block and theme files without the new `includes/helpers.php` took the whole site down with a critical error. Since #44 the events plugin's files load the helpers themselves, but a partial upload can still leave the code out of step.

- **Theme and Underfloripa Events**: upload the whole folder from `main`, replacing the one on the server (or zip the folder and use Plugins › Adicionar novo › Enviar plugin › "Substituir a versão atual" for the plugin).
- **Revisor Under Floripa**: build the zip with `bin/build-zip.sh` and upload it (see the plugin's section), because `vendor/` is not in git.
- After uploading, open the home page, a post, `/agenda` and the admin to check that nothing broke.

## Theme: Underfloripa

Custom lightweight theme (`wp-content/themes/underfloripa`, text domain `underfloripa`).

- `functions.php`: setup, asset loading, sidebars, and the AJAX "load more" used by archives, search and the event agenda (`load_more_posts`, `load_more_search`).
- `inc/`: ACF options page, admin notices, Gutenberg blocks (album review), album reviews (`album-reviews.php`), latest posts widget, related posts.
- `acf-json/`: the theme's ACF field groups ("Detalhes do Álbum", for the album review block), loaded automatically.
- `template-parts/`: post cards (`content-*.php`), home page sections (`home/`), block templates (`blocks/`).
- `archive-event.php` and `single-event.php`: the agenda (`/agenda`) and single event pages, built on the events plugin's fields.
- `assets/js/`: header, lazy-loaded ads, load more.
- `sass/`: styles, compiled to `css/` with Gulp. `css/` is not committed.

### Album reviews

A review is a post with the **Album Review** block (`acf/album-review`). Its fields (artist, album, release year, label, score and summary) are stored in the block, not as post meta, so read them with `uf_get_album_review_data()`, not `get_field()` outside the block. `uf_format_album_score()` formats the score with a dot decimal (9.1; 0 and 10 without a decimal).

- **Title**: on save, a post whose block has the artist, the album and a four-digit year gets the title "Artist – Album (Year)". The slug follows it only on first publish, so published URLs never change. Return false from the `uf_album_review_generate_title` filter to turn it off.
- **Genres**: the **Gêneros** taxonomy (`uf_genre`, archive at `/genero/<slug>/`), picked in the post sidebar.
- **Album art**: the featured image is shown square on the review page, with "Capa do álbum X, de Y" as its alt text.
- **Listings**: reviews always use the Resenhas card (`template-parts/content-resenha.php`, styles in the `resenha-card` mixin): on the Resenhas archive, in search results and on other archives (tags, genres), including "load more". Titles in these cards and on the home page "Resenhas" section show the artist in bold on one line and the album in italics on the next (`uf_get_album_review_title_html($post, true)`); the single review page title is **Artist** – *Album* (Year).
- **Outras Resenhas**: reviews of the same genre first, then the same author's, then any other reviews.
- **Structured data**: adds a `Review` of a `MusicAlbum` with the score (`ratingValue`, `bestRating` 10) to Rank Math's JSON-LD, linked to Rank Math's page, author and organization nodes. Skipped when the page already has a `Review` node, so there is no duplicate.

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

Manages and displays upcoming concerts and events (`wp-content/plugins/underfloripa-events`).

**What it does**

- Registers the **Event** post type (public, archive at `/agenda`) and the **Venue** post type (admin only), plus the **City** taxonomy (`venue_city`) on venues, one city per venue.
- A daily cron job (`uf_archive_past_events_daily`) moves events whose date has passed to the custom `past_event` status. They leave the agenda but their pages stay online with "(Expirado)" added to the title.
- Sidebar widget **Underfloripa: Upcoming Events**: the next 5 events with a city dropdown that reloads the list through AJAX (`uf_filter_events_by_city`) and carries the city into its "Ver mais eventos" link.
- **City filter on the agenda**: `/agenda/?cidade=<city slug>` (for example `?cidade=florianopolis-sc`) lists only that city's events, in the first page and in "load more". The selector in the agenda header lists the cities with upcoming events. Each city gets its own title, description and canonical URL; a city with no upcoming events is `noindex`, and an empty or unknown city redirects to `/agenda/`.
- **Venue filter within a city**: once a city with more than one venue is picked, a second selector lists its venues with upcoming events: `/agenda/?cidade=<city slug>&local=<venue slug>`. Venue pages get their own title, description and canonical URL, and "load more" stays in the venue. An empty or unknown venue, or one with no upcoming events, redirects to its city; a venue link without a city redirects to the full URL.
- ACF block **Event Details** ("Serviço"): event details inside articles. Also rendered on single event pages through `underfloripa_render_event_details_block()`.
- Rank Math title and description overrides for single events and the agenda (per city on the agenda).
- **Importar evento** box on the Add Event screen: paste a ticket page link and Claude fills in a **draft** event (title, lineup, date, doors time, age rating, ticket link, venue, city and cover image). It uses the Anthropic API key and model from the Revisor Under Floripa plugin, which must be active. Only links from Pensa no Evento, Meaple, Clube do Ingresso, Fastix, Blumie and Uhuu are accepted; any other link gets a clear error. For other sources, switch the box to **Texto colado** and paste the announcement (for example a press release's "Serviço"): Claude creates one draft per event in the text (a tour in two cities gives two drafts), leaves "a confirmar" fields blank and turns a ticket site given as a bare domain into the ticket link; no image is imported. Venues are matched by name or address, or created as new venues to check.

**Files**

- `underfloripa-events.php`: post types, taxonomy, statuses, cron, block registration, asset loading, single event SEO title.
- `includes/agenda.php`: the agenda's `cidade` parameter and redirects, archive title and description, Rank Math title, description, canonical and robots.
- `includes/widget.php`: the upcoming events widget and admin ordering.
- `includes/ajax-handlers.php`: the widget's city filter.
- `includes/helpers.php`: shared functions (upcoming events query, agenda query and URL per city, cities with upcoming events, venue city name, widget list and item rendering), also used by the theme.
- `includes/importer.php`: event import from ticket links and pasted text (admin only).
- `js/admin-import.js`: script for the "Importar evento" box.
- `blocks/event-details/event-details.php`: block template.
- `js/underfloripa-events.js`: widget city filter script.
- `acf-json/`: ACF field groups, loaded automatically.

**Data model** (ACF fields)

| Post type | Fields |
| --- | --- |
| Event | `event_date` (date, stored `Ymd`), `doors_time`, `venue_post` (Venue), `min_age`, `lineup`, `opening_acts`, `tour`, `link` (related article), `ticket_link`, `free_event`, `ticket_office`, `is_festival`, `show_opening`, `show_tour` |
| Venue | `venue_address`, `venue_city` (City term) |
| Event Details block | `selected_event` (list of Events) |

`is_festival`, `show_opening` and `show_tour` are saved but not used anywhere yet.

### Revisor Under Floripa

AI proofreading in the block editor (`wp-content/plugins/under-floripa-revisor`), using the Claude API through the official Anthropic PHP SDK. Requires PHP 8.1+ and WordPress 6.3+.

**What it does**

- A **Revisar texto** sidebar (ABC icon) sends the title and the text blocks (paragraphs, headings, list items, quotes, captions, buttons) to Claude in one request.
- Claude returns targeted corrections: spelling, grammar, punctuation, accents (Brazilian Portuguese) and house style (song names in quotes, album titles in italics, bands and artists in bold, **Under Floripa** spelled exactly so and in bold). It is told not to touch tone, voice or word choice, and not to check facts.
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

**Status (2026-12-20):** the events plugin is at 1.6.1 with Phases 1, 2, 3 (polish, #59), 4 (city filter on the agenda, #55, and venue filter, #58) and 5 (event import from links, #48, #49, and from pasted text, #56). Website Phase A is done and live (#45, #46), apart from the default share image in the backlog. Website Phase C (album reviews) is done in theme 1.2.0 (#51, #52), theme 1.3.0 adds the agenda's city selector (#55) and 1.4.0 its venue selector (#58); streaming links, country, standout tracks and old title cleanup are in its backlog. The Revisor plugin is in the repo (#42) at 1.2.2 (#43, #53).

### Events plugin

#### Phase 1: Bug fixes (done, #39)

- [x] Show drafts, pending and scheduled events in the admin list again (only Past Events should be hidden by default).
- [x] Event Details block: read `free_event` and `ticket_office` from each event, not from the article it sits in.
- [x] Archiving cron: use the site's local date (`current_time`) instead of UTC, so tonight's shows aren't marked past at 9 PM.
- [x] Register the `past_event` status once (it is registered twice with opposite settings).

#### Phase 2: Cleanup (done, #40)

- [x] Remove the `event_status` conditions from the widget and AJAX queries (no such field exists).
- [x] Remove the widget's second "fill up to 5" query, which never adds anything.
- [x] Shared helpers for the "upcoming events" query and the venue city name, used by the widget, AJAX handler, block and theme.
- [x] Render widget items in one place so the first load and the city filter output the same HTML.
- [x] Remove redundant code: `remove_post_type_support('event', 'editor')`, `setlocale`, the unused jQuery dependency.
- [x] Cache the sidebar widget's event list (15 minutes, cleared when an event changes).
- [x] Keep the `is_festival`, `show_opening` and `show_tour` checkboxes: they show the Line-up, Opening acts and Tour fields in the editor. The importer ticks them when it fills those fields. (#59)

#### Phase 3: Polish (done, #59)

- [x] Send and verify the nonce in the widget's AJAX filter.
- [x] Load the widget script only on pages that show the widget.
- [x] Offer "Past Event" in the status dropdown when creating an event, too.
- [x] Event Details block: hide empty "Endereço" and "Censura" lines and the stray comma.
- [x] Rank Math title: handle venues without a city.
- [x] Replace placeholder text domains; fix invalid HTML (`<span>` in `<ul>`, `</br>`).
- [x] Link "Ver mais eventos" with `get_post_type_archive_link('event')`.
- [x] Bump the plugin version.
- [x] New events get the city in their URL when first published (`/agenda/thrice-sao-paulo/`); published URLs never change.
- [x] Show "A confirmar" for a blank doors time, Portuguese text for an empty block, and let the admin event list sort by any column.

#### Phase 4: City filter on the agenda page (done, #55)

- [x] City parameter in the agenda URL (for example `/agenda/?cidade=florianopolis-sc`, the city term's slug).
- [x] Filter the agenda query in `archive-event.php` by city, through the shared helper.
- [x] Pass the city to the theme's `load_more_posts` so scrolling stays in that city.
- [x] City selector in the agenda header, listing only cities with upcoming events.
- [x] Title, description and canonical URL per city.
- [x] Optionally carry the widget's city choice into its "Ver mais eventos" link.
- [x] Venue filter within the picked city (`&local=<venue slug>`), listing only venues with upcoming events. (#58)

#### Phase 5: Event import (done, #48, #49, #56)

- [x] "Importar evento" box on the Add Event screen: paste a ticket page link.
- [x] WordPress fetches the page server-side; Claude (reusing the Revisor plugin's API setup) extracts title, lineup, date, doors time, venue, address, city, age rating, ticket link and cover image into a **draft** event. Venues are matched by name or address (one address can host several venue names), or a new one is proposed.
- [x] Download the cover image into the media library as the featured image (the event's own image, not a vendor's generic share image).
- [x] Show the supported sites next to the box, and a clear error for any other link. Nothing is published without review.
- [x] Import from pasted text for sites that can't be read: one draft per event in the text, "a confirmar" fields blank, a bare ticket domain as the ticket link. (Replaces the 2026-12-18 decision to import from links only.)

Supported (event data in the page HTML): Pensa no Evento, Meaple, Clube do Ingresso, Fastix, Blumie, Uhuu.
Not supported (JavaScript-only pages or bot protection): 101 Tickets, Livepass, Blueticket, Q2 Ingressos, Eventim, Shotgun, Ingresse. Events from these sites are imported from pasted text or added by hand.

Shotgun moved to the unsupported list on 2026-12-20: it answers servers, the live site included, with a bot check (Vercel "Security Checkpoint", error 429) instead of the event page. Ingresse joined it the same day: Cloudflare blocks servers with a 403 "Sorry, you have been blocked" page.

#### Open questions (events)

- Should past event pages stay public and indexable?
- Use or delete the three unused event checkboxes (`is_festival`, `show_opening`, `show_tour`)?
- City URL format: `?cidade=florianopolis` or `/agenda/florianopolis/`?
- Is there a staging site for testing each phase?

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

- [ ] Branded 1200×630 default share image (Open Graph and Twitter) to replace the stock photo, set in Rank Math. Alexandre will design it. *Outside the repo.*

#### Phase B: Home page and navigation

- [ ] Stop "Destaques", "Últimas Notícias" and "Últimas Publicações" from showing the same five stories (offset or a different source for each).
- [ ] Group the 12 top-level menu items; clarify "Música" versus "Resenhas".
- [ ] Hand-written excerpts and meta descriptions instead of auto-trimmed text ending in "[…]".
- [ ] Surface the local angle, for example a Floripa section or defaulting the agenda to Florianópolis (ties into events Phase 4).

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

##### Phase C backlog

- [ ] Normalize old "Resenha: …" titles (saving an old review with its year filled in now renames it; slugs stay, so no redirects are needed).
- [ ] Streaming links (Spotify, Bandcamp, YouTube Music), country as a taxonomy, standout tracks, a meta description field.

#### Phase D: Instagram carousel generator

Goal: after publishing a review, the three-slide carousel and caption are ready to download and upload to Buffer by hand.

- [ ] Post-level fields for headline (40 characters), blurb (300 characters), similar artists (up to 5), caption and two band photos; featured image as the cover.
- [ ] Fill those fields by pasting ChatGPT's JSON, or with a "Preencher com IA" button that calls the Claude API.
- [ ] "Gerar posts do Instagram" button: renders three 1080×1350 JPEGs with Imagick from the Canva backgrounds, checks text lengths first, saves them to the media library, and shows a copy button for the caption.
- Blocked on: Canva backgrounds exported without dynamic elements (plus brush strokes on black), confirmed font names (Bebas Neue and Special Elite?), and Imagick on the host.

#### Open questions (website)

- Paste ChatGPT output or a built-in Claude button for the carousel text?
- Which of the old review titles should be renamed, and is a redirect plugin already in use?
