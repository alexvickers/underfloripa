# Changelog

All notable changes to the Under Floripa theme and plugins are recorded here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Each entry names the component it touches: **Theme**, **Events** (plugin), or **Repo**.

## [Unreleased]

### Added

- **Repo**: `README.md` describing the theme, the events plugin, the events plugin roadmap and the website roadmap.
- **Repo**: `CHANGELOG.md` (this file).
- **Repo**: `CLAUDE.md` with working conventions for this repository.

### Fixed

- **Events**: the admin event list shows drafts, pending, scheduled and private events again; only past events are hidden from the default view.
- **Events**: the Event Details block reads "free event" and "box office only" from each event instead of the post it is placed in.
- **Events**: the daily archiving job uses the site's local date, so tonight's events are no longer marked past after 21:00.
- **Events**: the "Past Event" status is registered once (it was registered twice with conflicting settings; the public one, already in effect, is kept).
- **Theme**: the agenda page and its "load more" use the site's local date, so today's events stay listed until midnight.

### Changed

- **Events**: shared helpers in `includes/helpers.php` for the upcoming events query, the city filter and the venue city name, used by the widget, its city filter, the Event Details block and the theme.
- **Events**: the sidebar widget caches its event list for 15 minutes; the cache is cleared whenever an event is saved or deleted, and never carries over to the next day.
- **Events**: the widget's first load and its city filter render items with the same code, so they look the same (links no longer open in a new tab after filtering).
- **Theme**: the agenda page, its "load more" and the event cards use the plugin's helpers.

### Removed

- **Events**: filters on a nonexistent `event_status` field, which added two joins to every widget query.
- **Events**: the widget's second "fill up to 5" query, which never added events.
- **Events**: redundant code (`remove_post_type_support` for the editor, `setlocale` in the block, the unused jQuery dependency).

## Baseline (2026-12-18)

Versions in the code when this changelog started. Earlier history is in the git log.

- **Theme**: 1.1.1
- **Events**: 1.2
