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

## Baseline (2026-12-18)

Versions in the code when this changelog started. Earlier history is in the git log.

- **Theme**: 1.1.1
- **Events**: 1.2
