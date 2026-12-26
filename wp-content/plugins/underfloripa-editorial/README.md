# Editorial Desk

Version 1.9.0. The team's to-do list in the WordPress admin. One **Editorial Desk** ("Redação") menu with three tabs, no build step. Nothing in it appears on the site, whatever its status ("Published" only means added to the desk).

Requires PHP 8.1+ and ACF PRO. The email import also needs the Revisor Under Floripa plugin, for the Anthropic SDK and API key.

## The desk

- **Reviews** (`ed_album`): albums to review, with artist, album name, link (Spotify, Bandcamp or Google Drive) optional release notes and a **Done** switch. The title "Artist – Album" is made from the fields.
- **Stories** (`ed_story`): story ideas with a suggested title, text, category, priority (1 to 5), deadline, a **Done** switch and attachments (files or links). The list opens with the most urgent first: late stories (shown as "0 · Late"), then 1 to 5, then done; oldest first within a level. Reviews open with albums back in the queue first, then newest first, then done.
- **Singles** (`ed_single`): suggestions for the weekly "Singles Singulares" column. The same fields as albums, with a song name instead of the album name, and the same order. There is no limit per person.
- **Moving between tabs**: "Mover para Singles", "Mover para Resenhas" and "Mover para Pautas" under each item, in the Publish box of its form, and in the bulk actions for several at once. The text, link, attachments, assigned person and its 7 days, author and date go along. A story's first streaming or download link fills the Link field. The item keeps its title until the artist and name are filled in, which the form asks for on the first save. If the assigned person already has three unfinished albums, an item moved to Reviews becomes unassigned and a notice says so. Items someone else has open are skipped. Moving needs permission to edit the item.
- **Assigned to** (`ed_assignee`, "Responsável"): who works on an album or story. New items start unassigned; the person who added the item is only shown as "Added by".
- **7-day assignments**: an item assigned for 7 full days without being marked Done goes back to unassigned in the nightly run, at the top of its list with a pink row and a "Voltou para a fila" label; a story's priority becomes 1. The highlight ends when someone takes it, it is done, or an editor lowers a story's priority. The clock starts when the person changes; saving again does not restart it (unassign, save and assign again to give someone more time). Items assigned before 1.2.0 get their 7 days from the update. The number of days is the `ASSIGNMENT_DAYS` constant.
- **Three albums per person**: nobody can be assigned a fourth unfinished album, whatever their role. Albums marked Done, singles and stories don't count, and anyone already above the limit keeps what they have. The number is the `MAX_ALBUMS` constant (also mentioned in the field's help text).
- **Dashboard widget** ("Redação" on the Painel): up to 8 priority items (back in the queue, late, priorities 1 and 2) and the 5 most recent ones, for everyone who can write posts.
- **Who can do what**: anyone who can write posts can add items and sees everyone's in every list; opening or changing someone else's needs the Editor role. Only editors and administrators see and set priority and deadline. Contributors' items are saved as pending, and they can add links but not upload files.
- **Sort value**: `_ed_rank` (-1 back in the queue, 0 late, 1 to 5, 50 album or single waiting, 99 done) is saved with each item and refreshed every night at 00:05 by the `uf_editorial_refresh_priorities` cron event, which also ends the 7-day assignments. Bump `DATA_VERSION` when an update changes these values, so they are recalculated once.
- Uploaded attachments go to the media library and have a public address, so unreleased music should be a private link.
- Story ideas use the site's categories but are left out of each category's post count.
- **Language**: labels follow each person's WordPress profile language (Usuários › Perfil › Idioma). They are English in the code, with Brazilian Portuguese ("Redação", with the tabs Resenhas, Pautas and Singles) in `languages/`. When a label changes, update the `.po` and rebuild the `.mo` with `msgfmt` (command at the top of the `.po`).
- The fields are registered in PHP in the plugin, not in `acf-json/`, so they are not editable in the ACF admin.

## Stories from email

New emails in the newsroom's inbox (falecom@underfloripa.com.br) join the desk unassigned: singles in Singles, albums and EPs in Resenhas, and everything else, or anything unclear, in Pautas with priority 3. Set up in **Redação › E-mail** (administrators only).

**Setup**

1. Tick "Verificar a caixa de entrada uma vez por semana", type the mailbox password and save. The page says right away whether it connected.
2. The mailbox is on Titan, HostGator's email service: server `imap.titan.email`, port 993 (the defaults). Access from other email apps must first be allowed in the Titan webmail settings, and with two-step login the import needs an app password.

The password is stored encrypted with the site's secret keys and never shown again. To keep it out of the database, define `UF_EDITORIAL_EMAIL_PASSWORD` in `wp-config.php` instead. Never put it in this repository.

**How it works**

- The `uf_editorial_check_email` cron event runs a week after the last complete check, and **Verificar e-mails novos agora** on the settings page runs it at any time. Each run reads up to 40 emails or one minute (20 seconds from the page); while there are more to read, or something failed, the next run comes 5 minutes later (hourly after an hour of failures).
- The inbox is opened read-only: nothing is deleted, moved or marked as read. Emails from before the import was turned on, or from while it was off, only come in through the option below.
- **Importar todos os e-mails** on the settings page is for the emails that were already in the inbox, from the most recent back. The first batch is read right away and the open page keeps going by itself, so it works even where WP-Cron doesn't run; with the page closed, the scheduled checks continue it. It can be stopped and resumed. The emails go through the same filter, those already checked are skipped, and their stories keep the email's own date. Stories from emails more than 30 days old get priority 5, below the current ones.
- Claude decides whether each email is a story idea (press release, music submission, invitation or interview, tip) or not (spam, business, private, other). It sees the sender, subject, attachment names and the first 6,000 characters of text. It also says whether the story is about a single, an album or neither, which picks the tab. It does not rewrite or summarize anything. Artist and name are left for whoever opens the item.
- **E-mails para ignorar** on the settings page adds the administrators' own instructions to the filter. They are kept in the site's database only.
- The email is untrusted: the model gets it as data, has no tools and can only answer yes or no with a category, a kind of release and a reason. Only simple text formatting and links are kept in the story; images (and tracking pixels) are dropped.
- Attachments are not imported. The story lists their names and the files stay in the webmail.
- The same email never comes in twice, even if its item was moved to another tab or is in the trash.
- "E-mails para conferir" on the settings page lists every email the filter decided about, with the reason, until an administrator checks it. **Manter** keeps the item made from it; **Descartar** sends that item to the WordPress trash, whichever tab it is in. Either way the email leaves the list, one by one or several at once, and stays in the inbox; it does not come in again. The list has its own option (`uf_editorial_email_log`) and holds up to 2,000 emails (`LOG_SIZE`), showing 200 at a time.
- If the AI or the mail server is unavailable, the emails wait and nothing is lost. An email the model cannot judge after 3 attempts is skipped and listed as "Não lido". After a refused password the checks stop until the settings are saved again, so the host does not block the mailbox. Administrators see a notice when the import has been failing for an hour.
- Model: `claude-haiku-5-5` by default, the cheapest, and editable on the settings page.

## Cleaning up the stories

A one-time tool for after the whole inbox was imported, to be removed once it has been used. It has no menu item: the link "Organizar … pautas de e-mail" in **Redação › E-mail** (administrators only) opens it while there are stories to go through. It has Claude read the stories that came from email and suggest one thing for each: move to Singles or Resenhas, discard (the event has passed, old news, events outside southern Brazil, off topic, or the administrators' own rules), or keep.

- Nothing changes until an administrator confirms a group. Ticked stories are moved or sent to the WordPress trash, unticked ones stay in Pautas and are not suggested again unless all are read again.
- Only unassigned stories from email are read. Stories written by hand, assigned, back in the queue or done, and everything in Resenhas and Singles, are left alone.
- The open page reads the stories in batches of about 20 seconds until it is done; it can be stopped and resumed. The suggestions are stored with each story (`_ed_suggestion`, `_ed_suggestion_reason`).
- Stories handled here also leave "E-mails para conferir".

## Files

- `underfloripa-editorial.php`: post types, fields, lists, assignments, moves between tabs and dashboard widget. Loads the files below.
- `includes/class-uf-editorial-email.php`: settings page, schedule and import.
- `includes/class-uf-editorial-email-filter.php`: the Claude request and prompt.
- `includes/class-uf-editorial-cleanup.php`: the one-time clean-up page.
- `includes/class-uf-editorial-email-parser.php`: raw email to title, sender and clean HTML.
- `includes/class-uf-editorial-imap.php`: small read-only IMAP client (PHP's own `imap` extension left PHP in 8.4).
- `languages/`: Brazilian Portuguese labels.
