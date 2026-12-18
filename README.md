# Under Floripa

Custom code for [underfloripa.com.br](https://underfloripa.com.br), a Brazilian music publication running on WordPress.

Only the custom theme and custom plugins live in this repository. WordPress core, uploads, configuration and third-party plugins are ignored (see `.gitignore`).

| Component | Path | Version |
| --- | --- | --- |
| Underfloripa theme | `wp-content/themes/underfloripa` | 1.1.1 |
| Underfloripa Events plugin | `wp-content/plugins/underfloripa-events` | 1.2 |

When a new custom plugin is added, give it a section under **Plugins** below, a row in this table, and an exception in `.gitignore` (all of `wp-content/plugins/*` is ignored by default).

## Requirements

- WordPress with PHP 8.x
- [Advanced Custom Fields](https://www.advancedcustomfields.com/) (used by the theme and the events plugin)
- [Rank Math SEO](https://rankmath.com/) (breadcrumbs in the theme, titles and descriptions for events)

## Theme: Underfloripa

Custom lightweight theme (`wp-content/themes/underfloripa`, text domain `underfloripa`).

- `functions.php`: setup, asset loading, sidebars, and the AJAX "load more" used by archives, search and the event agenda (`load_more_posts`, `load_more_search`).
- `inc/`: ACF options page, admin notices, Gutenberg blocks (album review), latest posts widget, related posts.
- `template-parts/`: post cards (`content-*.php`), home page sections (`home/`), block templates (`blocks/`).
- `archive-event.php` and `single-event.php`: the agenda (`/agenda`) and single event pages, built on the events plugin's fields.
- `assets/js/`: header, lazy-loaded ads, load more.
- `sass/`: styles, compiled to `css/` with Gulp. `css/` is not committed.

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
- Sidebar widget **Underfloripa: Upcoming Events**: the next 5 events with a city dropdown that reloads the list through AJAX (`uf_filter_events_by_city`).
- ACF block **Event Details** ("Serviço"): event details inside articles. Also rendered on single event pages through `underfloripa_render_event_details_block()`.
- Rank Math title and description overrides for single events and the agenda.

**Files**

- `underfloripa-events.php`: post types, taxonomy, statuses, cron, block registration, asset loading, SEO filters.
- `includes/widget.php`: the upcoming events widget and admin ordering.
- `includes/ajax-handlers.php`: the widget's city filter.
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

## Roadmap

Each phase ships as its own pull request. Tick items off here as they merge and record them in `CHANGELOG.md`.

### Phase 1: Bug fixes

- [ ] Show drafts, pending and scheduled events in the admin list again (only Past Events should be hidden by default).
- [ ] Event Details block: read `free_event` and `ticket_office` from each event, not from the article it sits in.
- [ ] Archiving cron: use the site's local date (`current_time`) instead of UTC, so tonight's shows aren't marked past at 9 PM.
- [ ] Register the `past_event` status once (it is registered twice with opposite settings).

### Phase 2: Cleanup

- [ ] Remove the `event_status` conditions from the widget and AJAX queries (no such field exists).
- [ ] Remove the widget's second "fill up to 5" query, which never adds anything.
- [ ] Shared helpers for the "upcoming events" query and the venue city name, used by the widget, AJAX handler, block and theme.
- [ ] Render widget items in one place so the first load and the city filter output the same HTML.
- [ ] Remove redundant code: `remove_post_type_support('event', 'editor')`, `setlocale`, the unused jQuery dependency.
- [ ] Use or delete the `is_festival`, `show_opening` and `show_tour` fields.

### Phase 3: Polish

- [ ] Send and verify the nonce in the widget's AJAX filter.
- [ ] Load the widget script only on pages that show the widget.
- [ ] Offer "Past Event" in the status dropdown when creating an event, too.
- [ ] Event Details block: hide empty "Endereço" and "Censura" lines and the stray comma.
- [ ] Rank Math title: handle venues without a city.
- [ ] Replace placeholder text domains; fix invalid HTML (`<span>` in `<ul>`, `</br>`).
- [ ] Link "Ver mais eventos" with `get_post_type_archive_link('event')`.
- [ ] Bump the plugin to 1.3.

### Phase 4: City filter on the agenda page

- [ ] City parameter in the agenda URL (for example `/agenda/?cidade=florianopolis`).
- [ ] Filter the agenda query in `archive-event.php` by city, through the shared helper.
- [ ] Pass the city to the theme's `load_more_posts` so scrolling stays in that city.
- [ ] City selector in the agenda header, listing only cities with upcoming events.
- [ ] Title, description and canonical URL per city.
- [ ] Optionally carry the widget's city choice into its "Ver mais eventos" link.

### Open questions

- Should past event pages stay public and indexable?
- Use or delete the three unused event checkboxes?
- City URL format: `?cidade=florianopolis` or `/agenda/florianopolis/`?
- Is there a staging site for testing each phase?
