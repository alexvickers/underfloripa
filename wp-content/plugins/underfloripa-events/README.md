# Under Floripa Events

Manages and displays upcoming concerts and events on [underfloripa.com.br](https://underfloripa.com.br): the agenda at `/agenda`, single event pages, a sidebar widget, an event details block for articles, and an importer that fills in draft events from ticket pages or pasted announcements.

- **Version:** 1.14.4 (see [Version history](#version-history))
- **Path:** `wp-content/plugins/underfloripa-events`
- **Text domain:** `underfloripa-events`. Front-end text is Brazilian Portuguese. Admin texts are Portuguese too, or English for users whose WordPress profile language is English (see [Languages](#languages)).

The theme (`wp-content/themes/underfloripa`) renders the agenda (`archive-event.php`) and single events (`single-event.php`) from this plugin's fields and helpers.

## Requirements

| Plugin | Needed for |
| --- | --- |
| [Advanced Custom Fields](https://www.advancedcustomfields.com/) | All event, venue and block fields, and the Event Details block. Required. |
| [Rank Math SEO](https://rankmath.com/) | Titles, descriptions, canonical URLs and robots for single events and the agenda. Without it the pages work but keep WordPress's defaults. |
| Revisor Under Floripa (`wp-content/plugins/under-floripa-revisor`) | Only for **Importar evento**: the importer uses its Anthropic SDK, API key and model. Without it the import box explains what is missing and everything else works. |

The site runs PHP 8.2. The Revisor, and so the importer, needs PHP 8.1 or later.

## Features

### Post types, taxonomy and statuses

- **Event** (`event`): public, archive at `/agenda`, single events at `/agenda/<slug>/`. Supports title, featured image and custom fields.
- **Venue** (`venue`): admin only, listed under Eventos › Locais (Events › Venues), ordered alphabetically.
- **City** (`venue_city`): taxonomy on venues, one city per venue (extra cities are dropped on save). Terms are named "Cidade - UF", for example "Florianópolis - SC" (slug `florianopolis-sc`).
- **Past Event** (`past_event`): a custom status. A daily cron job (`uf_archive_past_events_daily`, using the site's local date) moves events whose date has passed to it. Past events leave the agenda but their pages stay online and indexed, with their plain title (see [Past events](#past-events)). The admin list labels them "Evento passado". They are hidden from the admin list by default, and "Evento passado" can be picked in the status dropdown on Add Event and Edit.
- **Event URLs**: a new event gets its city in the slug when first published or scheduled, for example `/agenda/thrice-sao-paulo/` (city without the state, no venue). Published URLs and slugs typed by hand never change.
- **Admin list**: sorted by event date by default, and by any column on click. Events without a date (for example Duplicate Post drafts) still show.

### Agenda list

The agenda lists every upcoming event on one page, grouped by month and date, earliest doors first and events without a doors time last (`uf_get_events_by_date()`). Dates read "Sáb, 9 jan" (`uf_format_event_date_short()`) under a month heading with the year (`uf_format_event_month()`). Old page addresses such as `/agenda/page/2/` redirect (301) to the first page.

A ticket link shows only when there is something to buy online (`uf_get_event_ticket_url()`): not for past events, free events or shows sold only at the door.

### Agenda filters

The agenda can be narrowed to one city, and within a city to one venue.

| URL | Shows |
| --- | --- |
| `/agenda/` | All upcoming events. |
| `/agenda/?cidade=<city slug>` | Upcoming events in one city, for example `/agenda/?cidade=florianopolis-sc`. |
| `/agenda/?cidade=<city slug>&local=<venue slug>` | Upcoming events at one venue in that city. |

- The city selector in the agenda header lists only cities with upcoming events. Once a city with more than one venue is picked, a second selector lists its venues with upcoming events.
- Each city and venue page has its own title, heading, description and canonical URL in Rank Math, for example "Agenda de Shows e Eventos em Venue, Cidade (UF)". A city with no upcoming events is `noindex`.
- Grouped cities: São José is listed and filtered as part of Florianópolis ("Florianópolis e São José (SC)"), because readers don't tell the two apart. `/agenda/?cidade=florianopolis-sc` shows events in both, the selectors and the sidebar widget list only Florianópolis, and `?cidade=sao-jose-sc` redirects to it. Groups are set in `uf_get_city_groups()` (filter `uf_city_groups`).
- Redirects (301): an empty or unknown city goes to `/agenda/`; a city merged into another goes to that city; an empty or unknown venue, or one with no upcoming events, goes to its city; a venue without a city goes to the full city and venue URL.

### Weekend page

`/agenda/fim-de-semana/` is the agenda with only this weekend's events, Friday to Sunday, and keeps itself up to date: from Monday to Thursday it shows the coming weekend, from Friday to Sunday the current one without the days already gone (`uf_get_weekend_range()`). The address never changes, so it can go in menus, on Instagram and on WhatsApp.

- `?cidade=<city slug>` narrows it to one city, for example `/agenda/fim-de-semana/?cidade=florianopolis-sc`, with the same redirects and grouped cities as the agenda. Its selector lists only cities with events this weekend. There is no venue filter.
- "Todos os shows" and "Neste fim de semana" at the top of both pages switch between them and keep the city.
- It has its own title, heading, description with the dates, canonical URL and breadcrumb. A city with nothing this weekend is `noindex`.
- The address comes from a rewrite rule. After an update by upload the plugin rebuilds the saved rules by itself when the page's rule is missing, so there is no need to save Configurações › Links permanentes.

### Sidebar widget

**UF: Próximos eventos** (UF: Upcoming events) shows the next 5 events with a city dropdown. Picking a city reloads the list through AJAX (`uf_filter_events_by_city`, nonce checked) and carries the city into the "Ver mais eventos" link. The script loads only on pages that show the widget. The list is cached for 15 minutes and cleared when an event or venue changes.

Pages are cached, so the widget adapts to the visitor in the browser:

- **Remembered city**: the city a visitor picks is kept in their browser's `localStorage` (key `ufEventsCity`, the city slug only) and picked again on their next page view, as long as that city still has upcoming events. Picking "Todas as cidades" forgets it.
- **Perto de mim**: a button next to the dropdown, shown only on HTTPS in browsers with geolocation. The browser asks for the visitor's location only when they press it. The script compares the position with each listed city's coordinates (`data-lat` and `data-lng` on the options, from `uf_get_city_coordinates()`, filter `uf_city_coordinates`) and picks the nearest city with upcoming events within 150 km, or "Todas as cidades" with a short note if none is that close. The position is never stored or sent to the site or anyone else; only the chosen city is remembered. A city without coordinates still works in the dropdown but is never picked by the button.
- If the list can't be reloaded (for example a cached page whose nonce has expired), the dropdown goes back to the city the list still shows.

### Event Details block

ACF block **Detalhes do evento** (Event details, "Serviço" on the page) shows the details of one or more events inside an article: date, doors time ("A confirmar" when blank), venue and address, age rating, line-up, ticket link, free entry and box office. Empty lines are hidden. Single event pages render the same block through `underfloripa_render_event_details_block()`, without the event name and city, which the page title already gives; the tour gets its own "Turnê" line there.

### Add to calendar

"Salvar na agenda" in the event details, on event pages and in articles, has two plain links for each upcoming event (`includes/calendar.php`, no script). Past events have none.

- **Google** opens Google Calendar with the event filled in. Its address is printed with `esc_attr()`, because `esc_url()` deletes the line breaks in the description.
- **Apple/Outlook** is an `.ics` file at the event's address plus `?calendario=ics`. Phones open it in their calendar and computers download it.
- Both have the title, line-up, opening acts, doors time, venue, address, ticket link and the event page. The event starts at the doors time and lasts 4 hours (`UF_CALENDAR_HOURS`), because events have no end time; without a doors time it takes the whole day.

### Event import

The **Importar evento** box on the Add Event screen creates **draft** events with Claude. Nothing is published without review.

- **Link** mode: paste a ticket page link. WordPress fetches the page, Claude reads it, and the plugin saves a draft with the title, line-up, date, doors time, age rating, ticket link, venue, city and the event's own cover image as the featured image. A link that was already imported gets an error naming the existing event.
- **Texto colado** mode: paste an announcement, such as a press release's "Serviço". Claude creates one draft per event in the text (a tour in two cities gives two drafts). Fields given as "a confirmar" stay blank, a ticket site given as a bare domain becomes the ticket link, and no image is imported. An event with the same title and date as an existing one is skipped.
- Venues are matched by name or address (one address can host several venue names). When none matches, a new venue is created for the editor to check.
- When the age rating lists ages with and without a guardian ("de 05 a 15 anos acompanhados, de 16 a 17 anos desacompanhados"), the rating is the youngest age allowed in alone: "16 Anos".
- The importer ticks Festival, Abertura or Turnê when it fills Line-up, Opening acts or Tour, so those fields show in the editor.

**Supported sites** (event data in the page HTML): Pensa no Evento, Meaple, Clube do Ingresso, Fastix, Blumie, Uhuu, Minha Entrada, Ticket360, Bilheteria Digital, Sympla, Cheers.

**Not supported** (JavaScript-only pages or bot protection): 101 Tickets, Livepass, Eventim, Blueticket, Q2 Ingressos, Shotgun, Ingresse, Pixel Ticket. The import box lists only the supported sites. A link from these, or from any other site, gets an error that suggests pasted text or adding the event by hand.

- Shotgun answers servers, the live site included, with a bot check (Vercel "Security Checkpoint", error 429).
- Ingresse and Pixel Ticket block servers with a Cloudflare 403 page.
- 101 Tickets is a Flutter app. Its client code contains private API credentials, which must never be used: only public page content or an official API.
- Pensa no Evento returns 410 for past events.
- Uhuu and Minha Entrada pages give the venue name and city but no street address, so a new venue from them has no address.

To add a site, check that its event pages carry the data in the HTML when fetched from a server, then add it to `UF_Event_Importer::SITES` in `includes/importer.php` and to the lists above.

### SEO

Rank Math title overrides for single events ("Event - Venue, City | Under Floripa", or without the city when the venue has none), and title, description, canonical and robots for the agenda, per city and venue as described under [Agenda filters](#agenda-filters).

Single events also get (`includes/seo.php`, all through Rank Math's filters):

- **MusicEvent structured data** (`uf_get_event_schema()`), which makes shows eligible for Google's event listings. It has what Google requires (name, `startDate`, and a `Place` with a postal address) plus description, poster, performers, tour (`superEvent`), status and, for shows still to come, an offer with the ticket link (price 0 for free events; Google warns that other offers have no price, which is not an error). `startDate` is the date plus the doors time with the site's timezone, or the date alone when the doors time is blank. Performers come from the Lineup and Opening acts fields, or from the title ("Banda + Banda (RS)") when Lineup is empty; names are split on commas, semicolons, "+" and line breaks, never on "e" or "&". Events without a date or venue get none, because Google would reject them. If an Event schema has been set up in Rank Math for one event, that one is kept instead.
- **A meta description** (`uf_get_event_description()`, also used for `og:description`) when none is written in Rank Math: "Show: 7 de janeiro de 2027, Venue, Cidade (UF). Portas às 19h. Censura 18 anos. Ingressos e serviço completo." Past events say when the show was and point to the agenda.
- **"Agenda" in breadcrumbs** and their BreadcrumbList data, instead of the post type's admin name "Events".

Doors times show Brazilian style everywhere ("19h", "19h30") through `uf_format_doors_time()`.


## Languages

Admin texts are written in Portuguese in the code, inside `__('…', 'underfloripa-events')`, with their English version in `languages/underfloripa-events-en_US.l10n.php`, a plain PHP list with nothing to compile. `includes/i18n.php` loads it, uses it for every English variant and passes the texts to `js/admin-import.js` (`uf_events_add_script_translations()`).

The ACF field labels saved in the field groups mix both languages. `uf_events_acf_texts()` maps each saved label to its Portuguese text when the field is shown; the saved groups don't change. When a label changes in ACF, or a field is added, update that list and the field keys below it.

Texts visitors see must not go in the English file. Claude's notes on an import are always in Portuguese.

## Past events

Past event pages stay online and in search results, because they still bring visitors from searches for a band, venue or tour.

- An event counts as past when it has the Past Event status, or its date is before today (`uf_is_past_event()`), so the page is right even before the daily cron runs.
- `uf_render_past_event_notice()` builds the notice the theme shows under the title on a past event: "Este show já aconteceu", the date, up to three upcoming shows in the same city, and buttons to the agenda for the venue and the city (each only when it has upcoming shows) and the full agenda.
- The theme greys out the poster of a past event.
- The Event Details block ("Serviço") shows "Este show já aconteceu." instead of the ticket button, so old articles stop sending readers to dead ticket links.
- Titles no longer get "(Expirado)", so SEO titles, breadcrumbs and share cards keep the plain name.
- The MusicEvent structured data of a past event has no ticket offer, and any other Event schema Rank Math prints for it has its `offers` removed, so Google does not show tickets for a show that is over.

## Fields

Field groups live in `acf-json/` and load automatically. Change them in the WordPress admin with ACF's JSON sync, or edit the JSON and bump its `modified` value.

| Group | Fields |
| --- | --- |
| Event ("Under Floripa Events") | `event_date` (date, stored `Ymd`), `doors_time`, `venue_post` (Venue), `min_age` (for example "18 Anos"), `is_festival`, `show_opening`, `show_tour`, `lineup`, `opening_acts`, `tour`, `link` (related article), `ticket_link`, `free_event`, `ticket_office` |
| Venue | `venue_address`, `venue_city` (City term) |
| Event Details block | `selected_event` (list of Events) |

`is_festival`, `show_opening` and `show_tour` show the Line-up, Opening acts and Tour fields in the editor. The front end shows those fields whenever they are filled in.

Site conventions: titles are "Band + Band", or the festival name with the acts in Line-up. Band names never carry their state ("(RS)"); in Line-up, foreign acts keep their country ("Hirax (EUA)").

## Files

| File | What it does |
| --- | --- |
| `underfloripa-events.php` | Post types, taxonomy, statuses, cron, block registration, asset loading, single event SEO title, ticket offers removed from past events' structured data. |
| `includes/i18n.php` | Admin texts in Portuguese and English, ACF field labels. |
| `languages/` | The English admin texts. |
| `includes/helpers.php` | Shared functions, also used by the theme: past event check and notice, upcoming events query, city groups (`uf_get_city_groups()`, `uf_get_main_city_slug()`, `uf_get_city_group_slugs()`, `uf_get_city_name()`), city coordinates for "Perto de mim" (`uf_get_city_coordinates()`), agenda query and URL per city and venue, this weekend's dates, query, cities and URL (`uf_get_weekend_range()`, `uf_get_weekend_query_args()`, `uf_get_weekend_cities()`, `uf_get_weekend_url()`), events grouped by date, short date and month formats, ticket link, cities and venues with upcoming events, venue city name, doors time format (`uf_format_doors_time()`), widget list and item rendering. |
| `includes/agenda.php` | The agenda's `cidade` and `local` parameters and redirects, the weekend page's address, archive title and description, Rank Math title, description, canonical and robots. |
| `includes/event-slug.php` | City in the slug of new events. |
| `includes/seo.php` | MusicEvent structured data and meta description for single events, "Agenda" in breadcrumbs. Loaded by `underfloripa-events.php`. |
| `includes/calendar.php` | "Salvar na agenda": Google Calendar link and `.ics` file. Loaded by `underfloripa-events.php` and the block. |
| `includes/widget.php` | The upcoming events widget, cache clearing, admin list ordering. |
| `includes/ajax-handlers.php` | The widget's city filter. |
| `includes/importer.php` | Event import from ticket links and pasted text (admin only). |
| `js/admin-import.js` | Script for the "Importar evento" box. |
| `js/underfloripa-events.js` | Widget script: city filter, remembered city and "Perto de mim". |
| `blocks/event-details/event-details.php` | Event Details block template. |
| `acf-json/` | ACF field groups. |

### For developers

- Event queries go through `includes/helpers.php` (`uf_get_upcoming_events_query_args()`, `uf_get_agenda_query_args()`, `uf_get_events_by_date()`, `uf_get_city_meta_query()` (covers every city in a group), `uf_get_venue_city_name()`, `uf_render_widget_event_item()`). Extend these rather than writing a new event query. Theme code that calls them checks `function_exists()` first.
- Every file that uses the helpers loads `includes/helpers.php` itself with `require_once`.
- Caches: `uf_widget_event_ids_<Ymd>`, `uf_cities_with_upcoming_events` and `uf_venues_with_upcoming_events` (15 minutes each), all cleared by `uf_clear_upcoming_event_cache()` when an event or venue is saved or deleted.
- Dates use `current_time()`, so the site's timezone (America/Sao_Paulo) applies.

## Deploying

Upload the **whole plugin folder**, never single files: files load each other, and a partial upload took the site down on 2026-12-19.

1. Zip the `underfloripa-events` folder from `main` (or replace the folder on the server by FTP).
2. In the admin, Plugins › Adicionar novo › Enviar plugin, pick the zip and choose "Substituir a versão atual".
3. Open `/agenda`, `/agenda/fim-de-semana/`, a city on the agenda, a single event, a page with the widget, and Add Event (the import box) to check that nothing broke.

See **Deploying** in the [root README](../../../README.md#deploying) for the theme and the Revisor.

## Roadmap

The original roadmap is done: Phase 1 bug fixes (#39), Phase 2 cleanup and widget caching (#40), Phase 3 polish (#59, #60), Phase 4 city filter (#55) and venue filter (#58), and Phase 5 import from links (#48, #49, #57) and pasted text (#56). Details are in the changelog.

Decided:

- Past event pages stay public and indexed, with a "já aconteceu" notice and no ticket offers (2026-12-20, #63). See [Past events](#past-events).
- No staging site for now; shelved until the online store starts (2026-12-20).
- The widget follows the visitor's city in the browser only: the picked city is kept in `localStorage`, and "Perto de mim" asks for the location only on a button press and never stores or sends it (2026-12-20, #74).

## Version history

Changes are recorded in the repository's [`CHANGELOG.md`](../../../CHANGELOG.md), under headings such as "[Events 1.6.1]". When releasing, bump the version in the plugin header, at the top of this file and in the root README table.
