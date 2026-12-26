# Editorial Desk

The team's to-do list in the WordPress admin of [underfloripa.com.br](https://underfloripa.com.br): one **Editorial Desk** ("Redação") menu with three tabs, for albums to review, story ideas and singles. New emails to the newsroom join the right tab by themselves. Nothing in it appears on the site, whatever its status ("Published" only means added to the desk).

- **Version:** 1.10.0 (see [Version history](#version-history))
- **Path:** `wp-content/plugins/underfloripa-editorial`
- **Text domain:** `underfloripa-editorial`. English in the code, Brazilian Portuguese in `languages/` (see [Languages](#languages)).

Contents: [Requirements](#requirements) · [The desk](#the-desk) · [Items from email](#items-from-email) · [Languages](#languages) · [Files](#files) · [For developers](#for-developers) · [Deploying](#deploying) · [Roadmap](#roadmap) · [Version history](#version-history)

## Requirements

| Needs | For |
| --- | --- |
| PHP 8.1 or later, WordPress 6.3 or later | Everything. The site runs PHP 8.2. |
| Advanced Custom Fields **PRO** | All fields. The attachments use its repeater. |
| Revisor Under Floripa (`wp-content/plugins/under-floripa-revisor`) | Only for the email import, which uses its Anthropic SDK and API key. |
| WP-Cron running on the host | The nightly refresh (7-day assignments, late stories) and the weekly email check. |

## The desk

### Tabs

| Tab | Post type | What it holds | Order |
| --- | --- | --- | --- |
| **Reviews** ("Resenhas") | `ed_album` | Albums to review: artist, album name, link (Spotify, Bandcamp or Google Drive), optional release notes, **Done** switch. | Back in the queue, then newest first, then done. |
| **Stories** ("Pautas") | `ed_story` | Story ideas: suggested title, text, category, priority (1 to 5), deadline, attachments (files or links), **Done** switch. | Back in the queue, late ("0 · Late"), priority 1 to 5, then done. Oldest first within a level. |
| **Singles** | `ed_single` | Suggestions for the weekly "Singles Singulares" column. The same fields as albums, with a song name instead of the album name. | As Reviews. |

- The title of albums and singles, "Artist – Album", is made from the fields.
- Story ideas use the site's categories but are left out of each category's post count.
- Uploaded attachments go to the media library and have a public address, so unreleased music should be a private link.

### Assignments

- **Assigned to** (`ed_assignee`, "Responsável") is who works on an item. New items start unassigned; the person who added one is only shown as "Added by".
- **7 days**: an item assigned for 7 full days without being marked Done goes back to unassigned in the nightly run, at the top of its list with a pink row and a "Voltou para a fila" label; a story's priority becomes 1. The highlight ends when someone takes it, it is done, or an editor lowers a story's priority. The clock starts when the person changes, and saving again does not restart it: to give someone more time, unassign, save and assign again.
- **Three albums per person**: nobody can be assigned a fourth unfinished album, whatever their role. Albums marked Done, singles and stories don't count, and anyone already above the limit keeps what they have.

### Taking an album

**Pegar esta pauta** is in the "Responsável" column of Reviews, in the widget on the Painel and in the Publish box of the album's form, while nobody has the album. Everyone who can write posts can use it, also on albums they can't open.

- It assigns the album to whoever presses it (with the 7 days and the three-album limit) and opens a draft post of theirs in the category Resenhas, with the title, room for the text, the album review block with artist and album, and the Spotify player when the link is a Spotify album or track. Nothing is written by AI.
- Year, label, score and cover are left for the writer. Items from email may have no artist or album yet; then the draft only has the email's title.
- The link, attachments and release notes are in a "Da Redação" box beside the draft, not in the text, so they can't be published by accident. Links other than Spotify are not embedded, because they may be private previews.
- The person who has the album, also when an editor assigned it, sees **Escrever resenha** instead, which opens the same draft again (or starts it).
- The album is marked Done when the review is sent for review, scheduled or published, unless someone else has the album by then.

### Moving between tabs

"Mover para Singles", "Mover para Resenhas" and "Mover para Pautas" are under each item, in the Publish box of its form, and in the bulk actions for several at once.

- The text, link, attachments, assigned person and its 7 days, author and date go along. A story's first streaming or download link fills the Link field.
- The item keeps its title until the artist and name are filled in, which the form asks for on the first save.
- If the assigned person already has three unfinished albums, an item moved to Reviews becomes unassigned and a notice says so.
- Items someone else has open are skipped. Moving needs permission to edit the item.

### Dashboard widget

"Redação" on the Painel shows up to 8 priority items (back in the queue, late, priorities 1 and 2) and the 5 most recent ones, to everyone who can write posts. Albums can be taken from there.

### Who can do what

| Role | Can |
| --- | --- |
| Contributor | Add items (saved as pending), see everyone's in the lists, open their own, take an album nobody has. Links as attachments, no uploads. |
| Author | The same, with uploads. |
| Editor | Open, change and move everyone's items; see and set priority and deadline. |
| Administrator | The same, and **Redação › E-mail**. |

## Items from email

New emails in the newsroom's inbox (falecom@underfloripa.com.br) join the desk unassigned: singles in Singles, albums and EPs in Resenhas, and everything else, or anything unclear, in Pautas with priority 3. Set up in **Redação › E-mail** (administrators only).

### Setup

1. Allow access from other email apps in the Titan webmail settings (the mailbox is on Titan, HostGator's email service). With two-step login, create an app password there.
2. In **Redação › E-mail**, keep the server `imap.titan.email` and port 993, tick "Verificar a caixa de entrada uma vez por semana", type the mailbox password and save. The page says right away whether it connected.

The password is stored encrypted with the site's secret keys and never shown again. To keep it out of the database, define `UF_EDITORIAL_EMAIL_PASSWORD` in `wp-config.php` instead. Never put it in this repository.

### When it reads

- **Once a week**, a week after the last complete check, everything that arrived since. **Verificar e-mails novos agora** does it at any time. Each run reads up to 40 emails or one minute (20 seconds from the page); while there are more to read, or something failed, the next run comes 5 minutes later (hourly after an hour of failures).
- **Importar todos os e-mails** is for what was already in the inbox, or arrived while the import was off, from the most recent back. The open page keeps going by itself, so it works even where WP-Cron doesn't run; with the page closed, the scheduled checks continue it. It can be stopped and resumed, and disappears once everything has been read. Stories from emails more than 30 days old get priority 5, below the current ones.
- The inbox is opened read-only: nothing is deleted, moved or marked as read.
- The same email never comes in twice, even if its item was moved to another tab or is in the trash.

### What the filter does

- Claude decides whether each email is a story idea (press release, music submission, invitation or interview, tip) or not (spam, business, private, other), and whether it is about a single, an album or neither, which picks the tab. It sees the sender, subject, attachment names and the first 6,000 characters of text.
- It does not rewrite or summarize anything. Artist and name are left for whoever opens the item.
- **E-mails para ignorar** adds the administrators' own instructions to the filter. They are kept in the site's database only, never in this repository.
- The email is untrusted: the model gets it as data, has no tools and can only answer with a category, a kind of release and a reason. Only simple text formatting and links are kept in the item; images (and tracking pixels) are dropped.
- Attachments are not imported. The item lists their names and the files stay in the webmail.
- Model: `claude-haiku-5-5` by default, the cheapest, and editable on the settings page.

### Checking its choices

**E-mails para conferir** lists every email the filter decided about, with the reason, until an administrator checks it, one by one or several at once. **Manter** keeps the item made from it; **Descartar** sends that item to the WordPress trash, whichever tab it is in. Either way the email leaves the list, stays in the inbox and does not come in again. The list holds up to 2,000 emails and shows 200 at a time.

### When something fails

If the AI or the mail server is unavailable, the emails wait and nothing is lost; administrators see a notice after an hour. An email the model cannot judge after 3 attempts is skipped and listed as "Não lido". After a refused password the checks stop until the settings are saved again, so the host does not block the mailbox.

## Languages

Labels follow each person's WordPress profile language (Usuários › Perfil › Idioma). Unlike the other plugins, they are English in the code, with Brazilian Portuguese in `languages/`. When a label changes, update the `.po` and rebuild the `.mo` with `msgfmt` (command at the top of the `.po`).

## Files

| File | What it does |
| --- | --- |
| `underfloripa-editorial.php` | Post types, fields, lists, assignments, moves between tabs and dashboard widget. Loads the files below. |
| `includes/class-uf-editorial-draft.php` | The draft review started by "Pegar esta pauta", its box with the album's material, and marking the album Done. |
| `includes/class-uf-editorial-email.php` | **Redação › E-mail**: settings, schedule, import and the list to check. |
| `includes/class-uf-editorial-email-filter.php` | The Claude request and prompt. |
| `includes/class-uf-editorial-email-parser.php` | Raw email to title, sender and clean HTML. |
| `includes/class-uf-editorial-imap.php` | Small read-only IMAP client (PHP's own `imap` extension left PHP in 8.4). |
| `languages/` | Brazilian Portuguese labels. |

## For developers

- The fields are registered in PHP (`UF_Editorial_Desk::fields()`), not in `acf-json/`, so they are not editable in the ACF admin.
- The limits are constants: `ASSIGNMENT_DAYS` (7) and `MAX_ALBUMS` (3) in `UF_Editorial_Desk`, also written out in the "Assigned to" help text; `LOG_SIZE`, `MAX_PER_RUN` and the others in `UF_Editorial_Email`.
- `_ed_rank` is the sort value saved with each item: -1 back in the queue, 0 late, 1 to 5, 50 album or single waiting, 99 done. Bump `DATA_VERSION` when an update changes these values, so they are recalculated once.
- A draft keeps its album's ID in `_uf_editorial_item`. The album review block is filled in with the field keys of the theme's `acf-json/group_67ddda74ba926.json`; if those change, update `UF_Editorial_Draft::content()`.
- Cron events: `uf_editorial_refresh_priorities` (every night at 00:05: ends the 7-day assignments and refreshes `_ed_rank`) and `uf_editorial_check_email` (each check plans the next).
- The API key comes from the Revisor's `UF_Revisor_Settings::get_api_key()`. Don't add another key field.
- ACF saves its fields on `save_post`, which runs after `save_post_{type}`. Code that needs fresh values hooks `save_post` at priority 20.

## Deploying

Zip the whole `underfloripa-editorial` folder from `main` and upload it in Plugins › Adicionar novo › Enviar plugin, choosing "Substituir a versão atual". Never upload single files. Then open the three tabs, an item, the Painel and **Redação › E-mail** to check that nothing broke.

See **Deploying** in the [root README](../../../README.md#deploying) for the rest of the site.

## Roadmap

Only open work is listed here; what shipped is in the [changelog](../../../CHANGELOG.md).

**Direction:** keep it small. No new pages, blocks or menu items: new requests go into the screens that already exist (decided 2026-12-26). New features are paused until Alexandre has seen how the editors use the desk; improvements will come from that (2026-12-26).

### Next

- [ ] After 2027-01-01, check that the weekly email check ran by itself: "Última verificação" in **Redação › E-mail** should show a new date. Site Health showed no late or failed scheduled events on 2026-12-26, so no cron job is needed at HostGator for now. *Outside the repo.*

### Later

- [ ] AI help with the text of items from email (tidying or summarizing). Left for later on 2026-12-25; for now the filter only sorts.

### Suggestions

Ideas from the docs review of 2026-12-26, **not decided**. All of them fit the existing screens.

- [ ] Hide done items from the lists by default, with a link to show them, so the tabs only hold open work.
- [ ] Send stories from email that nobody took after some weeks to the trash, so Pautas doesn't fill up again.
- [ ] "Pegar esta pauta" for Pautas too: today it is only for albums.

### Open questions

- Should writers be able to open items added by others? Today only editors and administrators can, so authors and contributors see just the titles of what came from email. For albums, "Pegar esta pauta" shows them the material after they take one and marks it done, so this is mostly about stories and singles.

### Decided

- Items start unassigned; the author is only who added it (2026-12-25).
- Assignments last 7 days, then the item goes back to the queue, highlighted (2026-12-25).
- At most three unfinished albums per person (2026-12-25).
- The whole falecom@ inbox is read, read-only, with an AI filter first; once a week after the one-time import (2026-12-25).
- The filter picks the tab, and anything unclear goes to Pautas (2026-12-25).
- Writers take albums themselves with "Pegar esta pauta", which assigns the album and starts the draft (2026-12-26).
- Discarding an imported email also trashes the item made from it (2026-12-25).

## Version history

Changes are recorded in the repository's [`CHANGELOG.md`](../../../CHANGELOG.md), under headings such as "[Editorial 1.7.0]". When releasing, bump the version in the plugin header, at the top of this file and in the root README table.
