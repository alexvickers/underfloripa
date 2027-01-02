# Changelog

All notable changes to the Under Floripa theme and plugins are recorded here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Each entry names the component it touches: **Theme**, **Events** (plugin), **Revisor** (plugin), **Share** (plugin), **Editorial** (plugin), or **Repo**.

## [Unreleased]

### Added

- **Share**: Instagram carousel for the Você Precisa Conhecer column, in four slides: cover with two photos, who the artist is with an album cover, a second text with a tall photo, and the show's date, venue and tickets, or a short text when there is no show coming. Claude writes the texts and the caption. New file `includes/carousel-discover.php`. Version 1.9.0. (#165)

### Changed

- **Share**: the news carousel of a post with several shows uses only the one in Florianópolis or, without one there, the one in São Paulo, on the slides and in the texts and caption. Posts with neither keep all the dates. Version 1.8.2. (#156)
- **Theme**: the theme's name in the admin and the logo's text for screen readers are written "Under Floripa". Version 1.30.3. (#171)
- **Events**: the plugin and its group of event fields are called "Under Floripa Events". Version 1.14.4. (#171)
- **Repo**: the name is written "Under Floripa" everywhere in the docs, and `CLAUDE.md` has the rule. (#171)

## [Theme 1.30.2 and Events 1.14.3] - 2027-01-01

### Changed

- **Theme**: the menu and ads scripts (`header.js`, `lazy-ads.js`) are deferred, so the page and its main image no longer compete with them while it opens. Version 1.30.2. (#170)
- **Events**: the widget's script (`underfloripa-events.js`) is deferred, so the page and its main image no longer compete with it while it opens. Version 1.14.3. (#170)

## [Theme 1.30.1] - 2027-01-01

### Changed

- **Theme**: stories signed by several authors show only the main author's box at the end. The byline, lists and author pages still name everyone. Version 1.30.1. (#168)

## [Theme 1.30.0] - 2027-01-01

### Added

- **Theme**: stories can be signed by two or more authors. A "Coautores" box in the post editor adds the others after the post's author, and every name shows in the byline, in the lists and cards, and as its own box at the end of the story. The story is listed on each author's page, and co-authors count for "Autores atuais", the RSS feed, link previews and the data Google reads. Posts with one author look the same. New files `inc/coauthors.php` and `acf-json/group_6b47e1c0a2d31.json`. Version 1.30.0. (#166)

### Changed

- **Theme**: Google's ad code no longer loads while a page opens. Site Kit's copy of the AdSense library is left out of the top of the page (`googlesitekit_adsense_tag_blocked`), and `assets/js/lazy-ads.js` loads it for the first ad that comes near the screen, after the reader scrolls, touches, moves the mouse or presses a key. Version 1.29.9. (#164)

## [Theme 1.29.8] - 2026-12-31

### Changed

- **Theme**: the first Destaque's photo, the home page's main image on phones, is announced at the top of the page (`uf_preload_lead_destaque()` in `inc/trending.php`), so it no longer waits behind the styles and Google's scripts. Version 1.29.8. (#163)

## [Theme 1.29.7] - 2026-12-31

### Changed

- **Theme**: PageSpeed's "render-blocking requests" are gone. The theme's stylesheet and the two of Complianz's cookie banner are printed inside the page instead of being three files the browser waits for, so pages appear sooner, with the same look and no jump. New file `inc/inline-styles.php`. Version 1.29.6. (#160)
- **Theme**: in tag, author and date archives and in search results, album reviews show the whole square cover and a line about the album: the "Resumo" from the album details or, without one, the post's excerpt (in search, the excerpt with the words searched for). Artist and album are on one line, except on phones. The date and author sit right under the summary and the score in the bottom corner. On phones the line and the author are hidden, as on the other stories. Version 1.29.7. (#161)
- **Theme**: the score on album covers (home page, Resenhas, genre pages and "Outras Resenhas") is bigger, most of all on computers. Version 1.29.7. (#161)

### Fixed

- **Theme**: album reviews show their "Resenhas" tag above the title in tag, author and date archives and in search results, like the other stories there. Version 1.29.5. (#159)

## [Theme 1.29.4] - 2026-12-31

### Fixed

- **Theme**: the logo, menu and everything under them no longer jump while a page loads (PageSpeed's "layout shift"). The theme's stylesheet was loaded in the background, so pages appeared unstyled for a moment first; it now loads before the page is drawn. Both logos carry their size, and their files are about 40% smaller with the same look. Version 1.29.3. (#157)
- **Theme**: the home page's top images load right away on computers. PageSpeed warned that the main image was lazy-loaded and had no high priority; there it can be any of the five Destaques or the lead photo of Últimas Notícias, depending on the ad above the news. None of them is lazy now, and wide screens fetch them first (`uf_the_wide_screen_preload()` in `inc/trending.php`). On phones only the first Destaque keeps high priority. Version 1.29.4. (#158)

## [Share 1.8.2] - 2026-12-29

### Changed

- **Share**: the news carousel of a post with several shows uses only the one in Florianópolis or, without one there, the one in São Paulo, on the slides and in the texts and caption. Posts with neither keep all the dates. Version 1.8.2. (#156)

## [Share 1.8.1] - 2026-12-29

### Added

- **Share**: photos uploaded in the carousel window are deleted by themselves 7 days after the last change to the carousel, by a daily task. Photos picked from the library, used anywhere else on the site or belonging to a post not yet published stay, and so do the texts. New file `includes/carousel-cleanup.php`. Version 1.8.1. (#153)

### Changed

- **Events**: the importer no longer adds the state after band names ("Gorila Muy Loco (RS)"), in the title, line-up or opening acts. Foreign acts keep their country in the line-up. Version 1.14.2. (#155)

## [Events 1.14.1] - 2026-12-29

### Changed

- **Events**: the importer reads age ratings that list ages with and without a guardian ("de 05 a 15 anos acompanhados, de 16 a 17 anos desacompanhados") as the youngest age allowed in alone, here "16 Anos". Applies to links and pasted text. Version 1.14.1. (#154)

## [Share 1.8.0] - 2026-12-29

### Added

- **Share**: Instagram carousel for the news (Shows, Música, Cinema, TV, Literatura and Arte e exposições), in the same **Montar carrossel** window: cover over a black and white photo, text with the show's poster, and the show's details. Venue, address, date, doors and tickets come from the "Detalhes do evento" block, or from the text when the post has none. A new field, "O que mudou desde o post?", takes last-minute changes that Claude uses instead of what the post says. New file `includes/carousel-news.php`. The three new art files are not in the repository. Version 1.8.0. (#152)

## [Share 1.7.0] - 2026-12-28

### Added

- **Share**: Instagram carousel for interviews, in the same **Montar carrossel** window: cover, two of the interviewee's lines with a photo each, and "Quer saber mais?". Name, headline and photos come from the post; Claude picks the lines and writes the texts and the caption, and the window warns if a line isn't in the interview word for word. New file `includes/carousel-interview.php`. The five new art files are not in the repository. Version 1.7.0. (#151)

## [Share 1.6.0] - 2026-12-28

### Added

- **Share**: Instagram carousel for the Indispensáveis column, in the same **Montar carrossel** window: cover with the guest's photo, one slide per album and a last slide with the question to the readers. Guest, albums and covers come from the post. The guest's words are only cut, never rewritten, and the window warns if a cut changed any word. Claude also suggests the year and label, to be checked. New file `includes/carousel-picks.php`. The three new art files are not in the repository. Version 1.6.0. (#150)

## [Share 1.5.0] - 2026-12-27

### Changed

- **Share**: the carousels' headlines are in clean Anton, without the worn-ink texture, and the fixed labels ("RESENHA", "SINGLES SINGULARES", "LINK NA BIO!" and the others) are now drawn in the same font instead of being part of the art. The art files changed, so upload the whole zip. Version 1.5.0. (#149)

### Removed

- **Share**: the worn-ink texture and the option to add a paid headline font file. Version 1.5.0. (#149)

## [Share 1.4.1] - 2026-12-27

### Changed

- **Share**: the album review carousel's caption follows the format and tone of the ones Alexandre writes: "Resenha | Artist – Album", the writer and the artist, the album, the invitation to read it on the site, and five hashtags with the artist, the album, two for the genre or origin and #UnderFloripa. Version 1.4.1. (#148)

## [Share 1.4.0] - 2026-12-27

### Added

- **Share**: Instagram carousel for album reviews, in the same **Montar carrossel** window: cover, short text with two band photos, and "Para quem curte". Artist, album, label, year and cover come from the review; Claude writes the texts and the caption, and the window names the suggested artists that the review doesn't mention. New file `includes/carousel-review.php`. The three new art files are not in the repository. Version 1.4.0. (#147)

### Changed

- **Share**: small headlines on the carousels have lighter wear, so they stay readable. Version 1.4.0. (#147)

## [Share 1.3.1] - 2026-12-27

### Changed

- **Share**: the Singles Singulares carousel's caption follows the structure and tone of the ones Alexandre writes: opening, genres, artists, invitation and always five hashtags (#SinglesSingulares, three for the edition, #UnderFloripa), instead of a list of songs. Version 1.3.1. (#146)

## [Share 1.3.0] - 2026-12-27

### Added

- **Share**: Instagram carousel for the Singles Singulares column. **Montar carrossel**, in the post editor, reads the singles, gets the covers from the players, writes the short texts and the caption with Claude, and downloads the slides ready to post. Administrators only. New files `includes/carousel.php`, `includes/class-uf-carousel-writer.php`, `assets/carousel-editor.js`, `assets/carousel-editor.css`, `assets/carousel-render.js` and `assets/carousel/`. The Canva art is not in the repository (see the plugin's README). Now needs PHP 8.1. Version 1.3.0. (#145)

## [Theme 1.29.2] - 2026-12-27

### Changed

- **Theme**: the site's pink is a touch darker (`#dc006e` instead of `#e60073`), so pink text on the light background and light text on pink pass PageSpeed's contrast check (4.5:1). Version 1.29.2. (#143)

## [Theme 1.29.1] - 2026-12-27

### Changed

- **Theme**: pages with their own search box (search results and the missing page) no longer repeat it in the sidebar. Version 1.29.1. (#141)

### Fixed

- **Theme**: PageSpeed's accessibility warnings in the sidebar: the search field's label was there but hidden from screen readers too, and the photo links in "Últimas Publicações" had no text. Those photos also load the small size instead of the full one. (#141)

## [Theme 1.29.0] - 2026-12-27

### Added

- **Theme**: a genre filter and "Mais recentes / Maiores notas" sorting on Resenhas, as plain links. Genres come from the "Gêneros" panel and, for older reviews, from their tags. New files `inc/reviews-archive.php`, `template-parts/review-filter.php`, `template-parts/content-review-lead.php` and `template-parts/content-review-cover.php`. Version 1.29.0. (#137)

### Changed

- **Theme**: Resenhas opens with the newest review, large, on a dark band, followed by a grid of big covers with the score on the corner: three per row, two on phones. Genre pages use the same grid. (#137)
- **Theme**: search results match the new archives: the search box on top, then one compact list where stories, reviews and shows share the same row, instead of cards of different shapes and heights. A search without results suggests what to try and shows the latest stories. New files `template-parts/latest-stories.php` and `sass/pages/_search-results.scss`; `template-parts/content-ajax.php` is gone. Version 1.28.0. (#136)

### Fixed

- **Theme**: search's "load more" asks only for published stories and events, so it can't list drafts or scheduled posts, and works for searches with an apostrophe or "&". (#136)

## [Share 1.2.0] - 2026-12-27

### Fixed

- **Share**: link previews (WhatsApp and other apps) could show no image, because Converter for Media sends WebP from the `.jpg` address to apps that accept it while the tags say JPEG. The `og:image`, `og:image:secure_url` and `twitter:image` tags now point to the original file (`?original`). New file `includes/preview-image.php`. Version 1.2.0. (#138)

## [Theme 1.27.1] - 2026-12-27

### Fixed

- **Theme**: on Coberturas, every fifth photo fills the whole row on a computer, as designed. The minified styles dropped that rule. Version 1.27.1. (#134)

## [Theme 1.27.0] - 2026-12-27

### Added

- **Theme**: Coberturas, Colunas, each column and author pages have their own look: a dark band with large photos on Coberturas, a colour per column and the writers' photos on Colunas, and photo, bio and Instagram on author pages. New files, among them `inc/listings.php`, `category-coberturas.php`, `category-colunas.php` and `author.php`. Version 1.27.0. (#133)

### Changed

- **Theme**: the home page's Coberturas and Colunas match the new pages: the latest three stories on a dark block with large photos (it was two), and one card per column, in the column's colour, with the writer's photo. On phones and tablets the column cards are swiped sideways. (#133)
- **Theme**: the home page is much shorter on phones, with the same stories: Resenhas shows two covers per row, and the stories after the lead in Últimas Notícias are compact rows with a small photo. (#133)
- **Theme**: tags, dates and categories such as Entrevistas and Crônicas show a lead story and a compact list, like Notícias, with reviews as rows of the same list. (#133)

### Fixed

- **Theme**: "load more" on tag, genre and date pages brought the site's latest posts instead of more from the same tag, genre or date. (#133)

## [Theme 1.26.0 and Events 1.14.0] - 2026-12-27

### Added

- **Events**: "Salvar na agenda" links in the event details, for Google Calendar and for Apple Calendar or Outlook, on upcoming events. New file `includes/calendar.php`. Version 1.14.0. (#131)
- **Theme**: a "Neste fim de semana" section on the home page, between Últimas Notícias and Resenhas, with the weekend's first six shows and a link to the weekend page. It is left out when the weekend has no shows. New file `template-parts/home/weekend.php`. Version 1.26.0. (#130)

## [Revisor 1.5.0] - 2026-12-27

### Changed

- **Revisor**: the Claude API key field moved from the Revisor's settings to **Configurações do site**, in a "Claude (IA)" box. The saved key carries over. The field only accepts keys that start with `sk-ant-`. New file `includes/class-uf-revisor-site-settings.php`. Version 1.5.0. (#116)

## [Theme 1.25.0 and Events 1.13.0] - 2026-12-27

### Added

- **Events**: a page with this weekend's shows, Friday to Sunday, at `/agenda/fim-de-semana/`, which moves on to the next weekend every Monday by itself. It takes the agenda's city filter and has its own title, description and breadcrumb. Version 1.13.0. (#129)
- **Theme**: "Todos os shows" and "Neste fim de semana" links at the top of the agenda. Needs Events 1.13.0. Version 1.25.0. (#129)

## [Editorial 1.10.0] - 2026-12-27

### Added

- **Editorial**: "Pegar esta pauta" button on albums nobody has: assigns the album to the writer and opens a draft review with title, category, album block and Spotify player, and the release material in a box beside it. The album is marked done when the review is sent for review, scheduled or published. Version 1.10.0. (#128)

## [Events 1.12.2] - 2026-12-27

Includes 1.12.1, which was never uploaded on its own.

### Changed

- **Events**: Pixel Ticket links get the "not supported" error, since Cloudflare blocks servers from its event pages; import its events from pasted text. Version 1.12.1. (#123)
- **Events**: the import box no longer lists the ticket sites that don't work. A link from one of them still gets the error, which now also suggests pasted text. Version 1.12.2. (#127)

## [Editorial 1.9.1] - 2026-12-26

### Removed

- **Editorial**: the one-time clean-up of stories from email, now that it has been used. Version 1.9.1. (#125)

## [Editorial 1.9.0] - 2026-12-26

Includes 1.8.0, which was never uploaded on its own.

### Added

- **Editorial**: a one-time clean-up, opened from **Redação › E-mail**, where the AI reads the stories that came from email and suggests which ones to discard or move to Singles or Resenhas. Nothing changes until each group is confirmed. Version 1.9.0. (#122)

### Changed

- **Editorial**: email filter improved. Version 1.8.0. (#121)

## [Editorial 1.7.0] - 2026-12-25

Includes 1.6.0, which was never uploaded on its own.

### Added

- **Editorial**: a **Singles** tab with suggestions for the weekly "Singles Singulares" column. Version 1.7.0. (#120)
- **Editorial**: actions to move items between Pautas, Singles and Resenhas, one by one or several at once, keeping their text, link, attachments and assigned person. (#120)
- **Editorial**: the email filter puts singles in Singles and albums in Resenhas; everything else, or anything unclear, goes to Pautas. (#120)
- **Editorial**: every imported email waits in a list to be checked (**Redação › E-mail › E-mails para conferir**). "Manter" keeps the item made from it and "Descartar" sends that item to the trash, one by one or several at once. It replaces "Últimos e-mails", which kept only the last 200. (#120)

## [Editorial 1.5.1] - 2026-12-25

### Fixed

- **Editorial**: importing the emails already in the inbox starts right away with one button and continues while the page is open, instead of waiting for WordPress's background tasks. The page shows how many emails are in the inbox and how many are still to be read, and a check the host cuts off blocks the next one for 3 minutes instead of 10. Version 1.5.1. (#119)

## [Editorial 1.5.0] - 2026-12-25

### Added

- **Editorial**: import all the emails already in the inbox, through the same AI filter (**Redação › E-mail › Buscar e-mails antigos**). It shows how many there are before starting, runs in batches and can be stopped. Stories from emails more than 30 days old get priority 5. The list of filter decisions keeps the last 200 instead of 50. Version 1.5.0. (#118)

### Changed

- **Editorial**: the inbox is checked once a week instead of every 5 minutes, and reads everything that arrived since. "Verificar agora" checks it in between. (#118)
- **Editorial**: the email import's default server and help text are for Titan, HostGator's email service (`imap.titan.email`). (#118)

## [Editorial 1.4.0] - 2026-12-25

Includes 1.1.0, 1.2.0 and 1.3.0, which were never uploaded on their own.

### Added

- **Editorial**: an **Assigned to** ("Responsável") field and column for albums and story ideas. Version 1.1.0. (#113)
- **Editorial**: assignments last 7 days. An album or story not marked as done by then goes back to unassigned in the nightly run, at the top of its list with a pink row and a "Voltou para a fila" label; a story's priority becomes 1. The "Responsável" column shows until when each person has the item. Version 1.2.0. (#114)
- **Editorial**: a "Redação" widget on the WordPress dashboard (Painel) with the priority items and the most recent ones. (#114)
- **Editorial**: albums have a **Done** ("Concluída") switch and a Status column; done albums go to the bottom of the list. (#114)
- **Editorial**: new emails to falecom@underfloripa.com.br become unassigned stories, after an AI filter leaves out spam, business and private messages. Set up in **Redação › E-mail**. The inbox is only read, never changed. Needs the Revisor plugin's API key and PHP 8.1+. Version 1.3.0. (#115)
- **Editorial**: nobody can have more than three unfinished albums at a time. Assigning a fourth shows an error; albums marked as done and stories don't count. Version 1.4.0. (#117)

### Changed

- **Editorial**: new items start unassigned instead of belonging to whoever added them. The person who added an item is still shown in its own column ("Criado por"), and the Author box is gone. (#113)

## [Theme 1.24.1] - 2026-12-24

### Removed

- **Theme**: Google's grid of small ads at the bottom of event pages, which left two ads in a row. One ad stays below the show's details. Version 1.24.1. (#112)

## [Theme 1.24.0] - 2026-12-24

### Added

- **Theme**: one ad between two dates of the agenda, after about 10 shows, and one between two stories in Notícias, Resenhas and the category, tag and author pages, after the sixth story. Short lists and "load more" get none, and a box Google has no ad for leaves no gap. Version 1.24.0. (#111)

### Changed

- **Theme**: no ad above the headline any more: removed from posts, and moved below the show's details on event pages. (#111)

## [Theme 1.23.0] - 2026-12-24

### Fixed

- **Theme**: the theme's Google ads load as the reader scrolls near them. `lazy-ads.js` never did anything before, because every ad box already held Google's full code and requested its ad as the page opened. The header banner, hidden on phones, no longer requests an ad there. Templates print ads with `uf_the_ad()` (new file `inc/ads.php`). Version 1.23.0. (#110)

## [Editorial 1.0.0] - 2026-12-24

### Added

- **Editorial**: new Editorial Desk plugin, a to-do list for the team in the admin with two tabs: **Reviews** (albums to review, with link and release notes) and **Stories** (story ideas with priority, deadline, category and attachments, most urgent first). Labels are in Portuguese or English, following each person's WordPress profile language. Needs ACF PRO. Version 1.0.0. (#104)

## [Events 1.12.0, Revisor 1.4.0 and Share 1.1.0] - 2026-12-24

### Added

- **Events**, **Revisor**, **Share**: admin texts in Portuguese and English: Portuguese by default, English for users whose WordPress profile language is English. Covers the menus, import box and its messages, event and venue fields, widget and block names (Events), the sidebar, settings page and errors (Revisor), and the WhatsApp panels and posts list link (Share). English texts are in each plugin's `languages/` folder. The public site stays in Portuguese. (#108)

### Changed

- **Events**: admin names that were only in English are Portuguese by default: Eventos, Locais, Cidades, "Evento passado", the "UF: Próximos eventos" widget, the "Detalhes do evento" block and the event fields ("Atrações", "Bandas de abertura", "Turnê"). Saved field groups and event data don't change. (#108)
- **Revisor**, **Share**: require WordPress 6.5 (was 6.3), for the translation file format. (#108)

## [Theme 1.22.1] - 2026-12-24

### Changed

- **Theme**: the "UF: Chamada com botão" box ("Não perca nada") uses the header's colors instead of a gradient: brown title, pink bar, near-black body and a pink button. Version 1.22.1. (#107)

## [Theme 1.22.0] - 2026-12-24

### Added

- **Theme**: the theme's admin texts come in Portuguese and English: Portuguese by default, English for users whose WordPress profile language is English. Covers the widgets, blocks, album review fields, Gêneros, the Destaques box, Site settings, the recommended plugins notice, and the menu and sidebar names. English texts are in `languages/en_US.l10n.php`. The public site stays in Portuguese. (#106)

### Changed

- **Theme**: admin texts that were only in English are now in Portuguese by default, for example "Configurações do site" (was "Site Settings") and the "Resenha de álbum" block (was "Album Review"). (#106)

### Fixed

- **Theme**: two English texts on the public site: "No posts found." on empty archives and the screen reader label of the author's Instagram link. The latest posts widget's description said 10 posts; it shows 5. Version 1.22.0. (#106)

## [Theme 1.21.0] - 2026-12-24

### Added

- **Theme**: a category filter at the top of Notícias (Todas, Música, Shows, Cinema, TV & Streaming, Literatura, Arte & Exposições), a row to swipe on phones. Plain links to the category pages, no script. (#105)

### Changed

- **Theme**: the bar under the logo and the stripe on the cookie banner are plain pink instead of a gradient. The June pride bar stays. (#105)
- **Theme**: the pages of the categories in the filter look like Notícias (lead story, compact list), "load more" included. (#105)
- **Theme**: fewer solid pink labels: the Destaques and the home page's lead story keep them; news cards on the home page and cards on archives and search show the category as small pink text above the headline, and the home sections' "Todas as …" buttons are pink text links. Labels in the Destaques stay on one line. (#105)

### Fixed

- **Theme**: large gaps between the home page sections on phones, and the "Todas as notícias" button running off the screen. Version 1.21.0. (#105)

## [Events 1.11.4] - 2026-12-23

### Added

- **Events**: the event importer accepts Cheers event links (`cheers.com.br/evento/…`; date with year, address, city, age rating and banner image in the page's event data). Version 1.11.4. (#102)
## [Share 1.0.1] - 2026-12-24

### Fixed

- **Share**: the **WhatsApp** link in the posts list lost the message's line breaks (`esc_url()` deletes encoded newlines), so the title, summary and link arrived glued together and WhatsApp showed no link preview. Version 1.0.1. (#103)

## [Events 1.11.3] - 2026-12-22

### Added

- **Events**: the event importer accepts Sympla event links (`sympla.com.br/evento/…`; date, venue, city and description with the address in the page HTML). The prompt tells Claude to prefer the doors or show time from the description over a ticket validity window such as "às 08h00; até às 23h45". Version 1.11.3. (#101)

## [Events 1.11.2] - 2026-12-22

### Added

- **Events**: the event importer accepts Bilheteria Digital links (event details, address and age rating in the page's description block). Version 1.11.2. (#100)

## [Events 1.11.1] - 2026-12-22

### Added

- **Events**: the event importer accepts Ticket360 links (event data in the page's JSON-LD and HTML, address and age rating included). Version 1.11.1. (#99)

## [Theme 1.20.1] - 2026-12-21

### Fixed

- **Theme**: event pages use the same content and sidebar widths (75% and 25%) as the rest of the site; their columns had no set width and shrank to fit the text. Version 1.20.1. (#98)

## [Theme 1.20.0 and Events 1.11.0] - 2026-12-21

### Added

- **Theme**: the Notícias page shows an intro under its title, like the description on category pages: the text typed in the Notícias page's own editor (Páginas › Notícias). Nothing shows while it is empty. (#95)

### Changed

- **Theme**: the agenda is a compact dated list instead of tall poster cards: a heading per month and date ("Sáb, 9 jan"), then one row per show with the doors time, title, line-up, venue and city and a small poster. All upcoming shows are on one page, so the agenda no longer loads the "load more" script. Tickets are a text link on wider screens instead of pink buttons. The city and venue filters work as before. (#97)
- **Theme**: event pages on phones keep an "Ingressos" button fixed to the bottom of the screen, with the date and time, while tickets are on sale online (CSS only); it replaces the button in "Serviço" there. Version 1.20.0. (#97)
- **Events**: the agenda query returns every upcoming event, grouped by date with the earliest doors first (`uf_get_events_by_date()`); `/agenda/page/2/` and the like redirect to the agenda. (#97)
- **Events**: "Serviço" on an event's own page no longer repeats the event name and city; a tour name gets its own "Turnê" line. Version 1.11.0. (#97)
- **Theme**: archive titles show the section name alone, without the "Categoria:" (or "Tag:", "Autor:") prefix, for example "Cinema" instead of "Categoria: Cinema". (#96)

## [Theme 1.19.0] - 2026-12-21

### Changed

- **Theme**: single posts show the author's photo (small and round) and name under the title, both linking to the author page, with the publish and update dates underneath in grey. The name is an Archivo Condensed label. The photo comes from the new `uf_get_author_avatar_html()` (`inc/authors.php`), which the author box at the end of the post now shares, so the page downloads the same file once; no script and no new requests. Version 1.19.0. (#93)

## [Theme 1.18.0] - 2026-12-21

### Changed

- **Theme**: home page Destaques on phones (640px and narrower): the first story stays large on top, and the other four sit in one row the reader swipes sideways, the next card peeking in from the edge. Pure CSS scroll-snap, no JavaScript, arrows, dots or autoplay; the section is less than half as tall as the five stacked cards were (about 720px instead of 1,750px on a 390px phone). Tablets and desktop are unchanged, and only the first image still loads eagerly. Version 1.18.0. (#92)

## [Theme 1.17.0] - 2026-12-21

### Changed

- **Theme**: "Outras matérias" (and "Outras colunas", "Outras coberturas", "Você também precisa conhecer") at the end of a story is now related to it: posts that share its tags come first, rarer tags such as an artist's counting more than broad ones, then the latest posts in its category, its section and the whole site. It never shows the story itself or repeats one, and is no longer random from the last week. Shown as three cards (image, category, headline in Archivo Condensed, date), a compact list on phones; fixes a link nested inside another link. The section title is now an `h2`. "Outras Resenhas" keeps its rules and review cards. The cache now resets whenever a published post changes, instead of clearing posts category by category. Version 1.17.0. (#91)
- **Theme**: album reviews no longer show the image credit ("(Reprodução)" or the caption) under the cover; the cover keeps 3rem of space below it. Other posts keep their credit line. (#90)

## [Theme 1.16.0] - 2026-12-21

### Added

- **Theme**: share buttons under the story on single posts: WhatsApp, Facebook, X, Threads and Bluesky, "Copiar link", and on phones a "Compartilhar" button that opens the phone's own share sheet. Plain links and a small script of our own (`assets/js/share.js`, loaded on single posts only), no third-party scripts or tracking. Version 1.16.0. (#88)

## [Theme 1.15.0] - 2026-12-21

### Changed

- **Theme**: faster home page images. Only the first Destaque loads at once with high priority (all five did); the other Destaques, Últimas, Resenhas, Coberturas, Colunas, "Outras matérias" and "load more" images use the browser's own lazy loading, now that Smush's lazy load is off. Colunas cards show a real image instead of a CSS background so it can lazy-load. Post and event featured images load first. Placeholder posters get their size, and every image keeps its proportions (`height: auto`). Version 1.15.0. (#87)

## [Theme 1.14.0] - 2026-12-21

### Added

- **Theme**: a Google News sitemap of our own at `/news-sitemap.xml` (`inc/news-sitemap.php`), so the site no longer needs Rank Math PRO. Posts from the last two days with Google's `news:` tags (publication "Under Floripa", language `pt`), noindex posts left out, cached for 15 minutes and refreshed on publish. Listed in Rank Math's sitemap index and in robots.txt, and steps aside if Rank Math PRO's News Sitemap module is ever turned back on. Version 1.14.0. (#86)

## [Docs] - 2026-12-26

Repository documentation only; nothing to upload to the site.

### Added

- **Repo**: `README.md` describing the theme, the events plugin, the events plugin roadmap and the website roadmap. (#38)
- **Repo**: `CHANGELOG.md` (this file). (#38)
- **Repo**: `CLAUDE.md` with working conventions for this repository. (#38)
- **Repo**: roadmap status, PR references in the changelog, and helper, cache and decision notes in `CLAUDE.md`. (#41)
- **Repo**: "Deploying" section in `README.md` and deploy rules in `CLAUDE.md` (always upload whole plugin or theme folders, never single files); website Phase A marked done, with the default share image moved to a backlog; roadmap status updated. (#47)
- **Repo**: theme 1.2.0 and Revisor 1.2.2 release sections in the changelog; website Phase C marked done in the README roadmap, with its open items in a Phase C backlog; album review helpers, card templates and title style in `CLAUDE.md`. (#54)
- **Events**: plugin `README.md` covering features, requirements, fields, supported and unsupported import sites, agenda filter URLs, files, deploying and the version history. (#61)

### Changed

- **Repo**: docs updated now that theme 1.26.0, Events 1.14.0 and Revisor 1.5.0 are live. (#132)
- **Repo**: docs brought up to date: what is live, a suggested order for the open work, shelved ideas, and the Editorial Desk's roadmap paused while the editors try it. (#126)
- **Repo**: docs brought up to date. The Editorial Desk's README is reorganized and has its own roadmap; the Revisor has its own `README.md`; the root README keeps short entries that link to them and says what is live; `CLAUDE.md` covers the plugin READMEs and the Editorial Desk's rules. (#124)
- **Repo**: docs cleaned up after theme 1.19.0: the README roadmap lists only open work (finished items removed, history stays in this changelog), the Rank Math PRO settings item dropped now that PRO is gone, the finished wp-admin settings removed, and new decisions (no PRO, no photo credit field, no visible tags, CSS before scripts) in the README and `CLAUDE.md`. (#94)
- **Repo**: backlog item to serve the site over HTTP/2 or HTTP/3 (PageSpeed flags HTTP/1.1), with where to switch it on at the host and Cloudflare as a fallback. (#89)
- **Repo**: backlog item to move editors from Administrator to the Editor role, with what to check first. (#85)
- **Repo**: backlog item for the missing Rank Math PRO News Sitemap settings tab, with likely fixes; the News sitemap itself is on. (#84)
- **Repo**: docs brought up to date with #71 to #75 and tidied: roadmap status, the excerpt backlog item marked dropped and the local angle done, Phase C backlog marked as next, privacy and excerpt rules in `CLAUDE.md` and the events plugin README, and the docs-only changelog entries grouped under their own heading. (#76)
- **Repo**: docs brought up to date with #62 to #69: roadmap status, website Phase B marked done with its two open items moved to the backlog, staging decision, theme files and menus in the README, city group helpers in the events plugin README, and asset versioning, home section and Destaques rules in `CLAUDE.md`. (#70)
- **Repo**: root `README.md` keeps a short events plugin entry that links to the plugin README, and the finished events roadmap is summarized there instead of listed in full; `CLAUDE.md` says where events docs live. (#61)

## [Theme 1.13.0 and Events 1.10.0] - 2026-12-21

### Added

- **Events**: MusicEvent structured data on event pages (`includes/seo.php`, through Rank Math), so shows can appear in Google's event listings: date and doors time, venue with address, poster, performers from the lineup or the title, tour, and the ticket link as an offer while the show is still to come. Until now event pages only had the breadcrumb. (#83)
- **Events**: an automatic meta description (and share card description) for events without one written in Rank Math: date, venue, city, doors time and age rating. (#83)
- **Theme**: a real "Página não encontrada" page (`404.php`) with search, links to the home page, agenda and Resenhas, and the latest stories. Missing pages still redirect to the home page until Rank Math's 404 fallback is changed to "Default 404". (#83)

### Changed

- **Events**: the agenda is "Agenda" in breadcrumbs and their structured data, not "Events". Doors times read "19h" or "19h30" everywhere (agenda cards, widget, Serviço), through the new `uf_format_doors_time()`. Version 1.10.0. (#83)
- **Theme**: the Complianz cookie banner uses the site's colours and fonts (dark brown, pink "Aceitar", an outlined "Rejeitar" of the same size, gradient stripe) and is a slim bar along the bottom on phones with the buttons side by side, about a third of the screen instead of more than half (about a fifth with a shorter banner text). (#83)
- **Theme**: agenda cards say "Ver detalhes" instead of "Leia Mais", show doors times as "19h" instead of "7:00 pm", and no longer carry incomplete Event microdata. (#83)
- **Theme**: posts show "Última atualização" only when the update came on a later day than publishing, so same-day edits no longer repeat the date. Version 1.13.0. (#83)

## [Theme 1.12.0] - 2026-12-21

### Changed

- **Theme**: every heading is weight 800: the linha fina now uses the headline font at 800 (24px), and capital-letter labels and section titles go from 700 to 800. Related post titles use the headline font too.
- **Theme**: one type scale in `sass/base/_variables.scss` (`$fs-xs` 12px to `$fs-h1`, plus `$lh-heading` and `$lh-title`) replaces about 30 different font sizes and line heights across the theme. In-article h2 is 24px and h3 20px (were 28.8 and 25.6), and phones keep 17px body text instead of dropping to 15px. Home section titles no longer wrap next to their button on phones. Version 1.12.0. (#82)

## [Theme 1.11.2] - 2026-12-21

### Changed

- **Theme**: on single posts the 680px story column is centred under the featured image, with the breadcrumbs, title and date in the same column so they line up; text stays left-aligned. Version 1.11.2. (#81)

## [Theme 1.11.1] - 2026-12-21

### Changed

- **Theme**: story text on single posts is capped at 680px wide (about 70 characters a line) instead of running the whole column, the linha fina is medium weight (500) and darker instead of light (300), and capital-letter labels and section titles are set slightly tighter (letter spacing -0.5px). Version 1.11.1. (#80)

## [Theme 1.11.0] - 2026-12-21

### Changed

- **Theme**: new fonts. Headlines and titles are in Archivo Condensed (weight 800) in sentence case, as typed, instead of all-caps Bebas Neue; body text is Heebo 400 instead of 300, with bold at 700; section titles, widget headings and labels use Archivo Condensed in capitals, and Bebas Neue is gone. Fonts are self-hosted in `assets/fonts/` (about 110 KB for the four files) and preloaded, instead of loaded from Google Fonts. Version 1.11.0. (#79)

## [Theme 1.10.0 and Revisor 1.3.0] - 2026-12-21

### Added

- **Revisor**: house style rules for titles and the linha fina. The title and the linha fina are flagged when written in all caps (acronyms and official names stay). News posts (not album reviews) must open with the linha fina, an h2 that complements the title, with no bold or italics; the sidebar shows a card that turns an opening paragraph into that h2. Built into the prompt, so existing settings need no change. Version 1.3.0. (#78)
- **Theme**: the linha fina (the h2 that opens a news post) is styled as a deck: body font, larger, light and in normal case instead of all-caps headings. Album reviews are left as they are, marked with a new `is-album-review` post class. Version 1.10.0. (#78)

## [Theme 1.9.0] - 2026-12-21

### Changed

- **Theme**: the Notícias page leads with one big story and then lists the rest compactly (thumbnail, one category, headline, two-line excerpt, date and author) instead of eleven equal cards with long excerpts, so the page is about a quarter as tall. "Load more" appends the same compact items. Version 1.9.0. (#77)

### Fixed

- **Theme**: column posts ("Indispensáveis", "Singles Singulares" and other sub-categories of Colunas, Resenhas and Coberturas) no longer show up on the Notícias page or its "load more". Both now use `uf_get_noticias_query_args()`, which excludes sub-categories, and "load more" no longer takes the excluded categories from the browser; its script is versioned by file time. (#77)

## [Theme 1.8.4] - 2026-12-20

### Fixed

- **Theme**: events in search results show as events instead of as articles with a publish date and author: a new event card (`template-parts/content-event-card.php`) with the poster, an "Agenda" label, the show's date with weekday and year, venue and city, and a ticket button, or a grey poster and "Este show já aconteceu" for a past event. Search's "load more" uses the same cards as the first page (through `uf_search_result_template()`) and now includes past events too. Version 1.8.4. (#75)

## [Events 1.9.0 and Theme 1.8.3] - 2026-12-20

The sidebar agenda widget follows the visitor's city.

### Added

- **Events**: the sidebar widget remembers the city a visitor picked (in their browser only) and shows it again on their next page view, and a "Perto de mim" button picks the nearest city with upcoming events from the browser's location, asked only when the button is pressed and never sent to the site or stored. City coordinates come from `uf_get_city_coordinates()` (filter `uf_city_coordinates`). The widget script is now versioned by file time. Version 1.9.0. (#74)
- **Theme**: styles for the "Perto de mim" button and its status line beside the widget's city dropdown. Version 1.8.3. (#74)

## [Theme 1.8.2] - 2026-12-20

### Changed

- **Theme**: when a post has no hand-written excerpt, the automatic excerpt (home page, archives, search, related posts) keeps whole sentences up to the usual 55 words instead of cutting mid-sentence and adding "[…]", and Rank Math's automatic meta description keeps whole sentences up to 160 characters (`inc/excerpts.php`). Hand-written excerpts and Rank Math descriptions are unchanged. Version 1.8.2. (#73)

## [Theme 1.8.1] - 2026-12-20

### Fixed

- **Theme**: buttons inside plain pages (such as the author boxes on the Sobre page) no longer take the page's link color, which made their text invisible, and the "Autores atuais" boxes keep the same heading and text sizes as at the end of a post. Version 1.8.1. (#72)

## [Theme 1.8.0] - 2026-12-20

### Added

- **Theme**: "Autores atuais" block for the Sobre page, showing the end-of-post author box for every author with a published post in the last 12 months (cached for a day, cleared when posts are published or unpublished). The author box template now takes an `author_id`. Version 1.8.0. (#71)

## [Theme 1.7.3] - 2026-12-20

### Changed

- **Theme**: the home page "Destaques" section's code is named after it: `template-parts/home/destaques.php` and `sass/sections/_destaques.scss` (were `top-stories`), with `.destaques`, `.destaques-grid` and `.destaque*` classes. No visible change. Version 1.7.3. (#69)

## [Share 1.0.0] - 2026-12-20

One-tap WhatsApp sharing.

### Added

- **Share**: new Compartilhar Under Floripa plugin. After publishing, the block editor shows a ready-made WhatsApp message (title in bold, summary, link; album reviews as *Artist* – _Album_ (Year)) that can be edited, with **Enviar no WhatsApp** (opens `wa.me` with the text filled in) and **Copiar** buttons; published posts also get a WhatsApp panel in the sidebar and a **WhatsApp** link in the posts list. Version 1.0.0. (#68)
- **Repo**: README section and table row for the plugin, `.gitignore` exception, WhatsApp item ticked in the website backlog. (#68)

## [Theme 1.7.2] - 2026-12-20

Phone menu fixes.

### Fixed

- **Theme**: browsers kept year-old copies of `main.css` and `header.js` because `header.php` loaded `main.css` a second time without a version and `header.js` had none, so iPhones still ran the old menu code and the new dropdowns didn't open. `main.css` now loads only through `wp_enqueue_style()` (the `<noscript>` fallback carries the version too), and `header.js` and `lazy-ads.js` are versioned by file time. Version 1.7.2. (#67)
- **Theme**: the menu's close button stays where the hamburger was instead of moving over the search icon. (#67)

## [Events 1.8.0 and Theme 1.7.1] - 2026-12-20

Florianópolis and São José share one agenda.

### Changed

- **Events**: São José is treated as part of Florianópolis on the agenda: `/agenda/?cidade=florianopolis-sc` lists events in both cities under "Florianópolis e São José (SC)", the agenda and widget city selectors no longer list São José on its own, past event pages in São José point to that agenda, and `?cidade=sao-jose-sc` redirects (301) to it. Groups live in `uf_get_city_groups()` (filter `uf_city_groups`), with `uf_get_main_city_slug()`, `uf_get_city_group_slugs()` and `uf_get_city_name()`. Version 1.8.0. (#66)
- **Theme**: the agenda's empty-city message and city selector use the group name. Version 1.7.1. (#66)

## [Theme 1.7.0] - 2026-12-20

Navigation menus with dropdowns that work on phones, and a footer menu in columns.

### Added

- **Theme**: header menu items with a sub-menu get a button that opens it in the phone and tablet menu, so the parent link still goes to its page. Version 1.7.0. (#65)
- **Theme**: a footer menu with nested items shows each top-level item as a column heading; a custom link with the URL `#` becomes a heading without a link. (#65)

### Changed

- **Theme**: header dropdowns open on hover or keyboard focus only above 1024px, where the hamburger menu ends. (#65)

## [Theme 1.6.0] - 2026-12-20

Home page sections without repeated posts.

### Added

- **Theme**: "Destaques" shows what is trending: the most read posts of the last 7 days among those published in the last 14 days, counted by a lightweight view counter of our own (`inc/trending.php`; staff and bots are not counted), filled with the newest posts while there is not enough data. Editors can pin up to two posts for 3 days from a "Destaques" box on the post edit screen. Version 1.6.0. (#64)

### Changed

- **Theme**: the home page sections (Destaques, Últimas Notícias, Resenhas, Coberturas, Colunas) skip posts already shown higher up the page (by fetching a few extra posts and dropping repeats in PHP, not with `post__not_in`). (#64)
- **Theme**: the "Últimas Publicações" widget no longer appears on the home page, only on internal pages. (#64)

### Removed

- **Theme**: Destaques no longer reads the authors' `top_story` checkbox. (#64)

## [Events 1.7.0 and Theme 1.5.0] - 2026-12-20

Clearer past event pages.

### Added

- **Events**: past event pages show a notice, "Este show já aconteceu", with the date, up to three upcoming shows in the same city, and links to the agenda for the venue, the city and the full agenda (`uf_render_past_event_notice()`, `uf_is_past_event()` in `includes/helpers.php`). Version 1.7.0. (#63)
- **Events**: ticket offers are removed from past events' Rank Math structured data, as a safeguard (Rank Math outputs no Event schema today). (#63)
- **Theme**: style for the past event notice, and a greyed-out poster on past event pages. Version 1.5.0. (#63)

### Changed

- **Events**: past events no longer get "(Expirado)" in their title, so their SEO title, breadcrumbs and share cards keep the plain name; the admin list labels them "Past Event" instead. (#63)
- **Events**: the Event Details block shows "Este show já aconteceu." instead of the ticket button for past events. (#63)
- **Theme**: the single event page shows the plugin's past event notice instead of "Este evento já aconteceu." (#63)

## [Events 1.6.2] - 2026-12-20

### Added

- **Events**: the event importer accepts Minha Entrada links (event data in the page's JSON-LD and HTML; no street address). Version 1.6.2. (#62)

## [Events 1.6.1] - 2026-12-20

Roadmap Phase 3: polish.

### Added

- **Events**: new events get the city in their URL when they are first published or scheduled, for example `/agenda/thrice-sao-paulo/` instead of `/agenda/thrice-2/` (city without the state, no venue). Events that were already published keep their URLs, and a slug typed by hand is kept. New `includes/event-slug.php`. (#59)
- **Events**: "Past Event" is in the status dropdown on Add Event too, not only on Edit. (#59)

### Changed

- **Events**: the widget's city filter sends and checks a nonce, and its script loads only on pages that show the widget. (#59)
- **Events**: Event Details block ("Serviço"): a blank doors time shows "A confirmar" instead of "Horário desconhecido", empty "Endereço" and "Censura" lines are hidden (no stray comma), the "Com:" line is a list item, and an empty block says "Nenhum evento selecionado." (#59)
- **Events**: the importer ticks Festival, Abertura or Turnê when it fills Line-up, Opening acts or Tour, so those fields show in the editor on imported drafts. The checkboxes stay: they show those fields in the editor. (#59)
- **Events**: the admin event list still sorts by event date by default, but clicking a column header now sorts by that column. (#59)
- **Events**: events with no date (for example drafts made by Duplicate Post) show in the admin event list again; sorting by event date used to hide them. (#60)
- **Events**: Rank Math title for an event whose venue has no city drops the empty ", " part. (#59)
- **Events**: text domain `underfloripa-events` in the plugin header and block labels, replacing the placeholder; the daily archive job is unscheduled when the plugin is deactivated. Version 1.6.1 in the plugin header and the README. (#59)

## [Events 1.6.0] - 2026-12-20

### Added

- **Events**: venue filter on the agenda, within the picked city: `/agenda/?cidade=<city slug>&local=<venue slug>` lists only that venue's events, with its own title, heading, description and canonical URL in Rank Math ("Agenda de Shows e Eventos em Venue, Cidade (UF)"). Only venues with upcoming events count: an empty or unknown venue, or one with no upcoming events, redirects (301) to its city, and a venue link without a city redirects to the full URL. New helpers `uf_get_venues_with_upcoming_events()` and `uf_get_agenda_venue()`; `uf_get_agenda_query_args()` and `uf_get_agenda_url()` take a venue. (#58)

### Changed

- **Events**: cities and venues with upcoming events are built in one pass and cached together (new transient `uf_venues_with_upcoming_events`); saving a venue now clears the caches too, so a renamed venue or one moved to another city shows up at once. Version 1.6.0 in the plugin header and the README. (#58)

## [Theme 1.4.0] - 2026-12-20

### Added

- **Theme**: venue selector in the agenda header, next to the city selector, shown once a city with more than one venue is picked; "load more" stays in the picked venue. The two selectors sit side by side on desktop and stack on mobile. (#58)

### Changed

- **Theme**: version 1.4.0 in `style.css` and the README. (#58)

## [Events 1.5.0] - 2026-12-20

### Added

- **Events**: import from pasted text in the "Importar evento" box, next to the link import: paste an event announcement (for example a press release's "Serviço") and Claude creates one **draft** per event in it, so a tour with dates in two cities gives two drafts. Fields marked "a confirmar" stay blank, a ticket site given only as a domain becomes the ticket link (`101tickets.com.br` → `https://101tickets.com.br`), venues are matched by name or address as in the link import, a new venue is created only once per paste, and an event with the same title and date as an existing one is skipped. No image is imported. After a paste with several events, the events list shows links to each new draft. (#56)

### Changed

- **Events**: Ingresse links get the "not supported" error: Cloudflare blocks servers from its event pages. (#57)
- **Events**: the link and text imports share one Claude call and the same field rules in the prompt. Version 1.5.0 in the plugin header and the README. (#56)

## [Events 1.4.0] - 2026-12-20

Roadmap Phase 4: city filter on the agenda.

### Added

- **Events**: city filter on the agenda: `/agenda/?cidade=<city slug>` lists only that city's events. Each city page has its own title, heading, description and canonical URL in Rank Math; a city with no upcoming events is `noindex`, and an empty or unknown city redirects (301) to `/agenda/`. New `includes/agenda.php`, and helpers `uf_get_agenda_query_args()`, `uf_get_agenda_city()`, `uf_get_agenda_url()`, `uf_get_cities_with_upcoming_events()` and `uf_format_city_name()`. (#55)
- **Events**: the widget's "Ver mais eventos" link follows the city picked in its dropdown. (#55)

### Changed

- **Events**: the agenda title and description filters move from `underfloripa-events.php` to `includes/agenda.php`; the widget's city list comes from the shared, cached `uf_get_cities_with_upcoming_events()` and is sorted by name. Version 1.4.0 in the plugin header and the README. (#55)

## [Theme 1.3.0] - 2026-12-20

### Added

- **Theme**: city selector in the agenda header (a plain form, so it also works without JavaScript), listing the cities with upcoming events; "load more" stays in the picked city, and a city with no events shows a message with a link back to all cities. (#55)

### Changed

- **Theme**: version 1.3.0 in `style.css` and the README; the "load more" script is versioned with the theme so browsers pick up changes. (#55)

## [Theme 1.2.0] - 2026-12-20

First theme release since this changelog started: website Phases A and C (album reviews), and the agenda fixes.

### Added

- **Theme**: "UF: Chamada com botão" widget (heading, text and a button as real text), to replace the "Não perca nada" image banner in the sidebar. (#45)
- **Theme**: `page.php` template for plain pages such as "Sobre / Contato", with the same layout as posts; pages used to fall back to the bare `index.php`. (#45)
- **Theme**: album reviews (website Phase C): the "Detalhes do Álbum" field group moves into the theme's `acf-json/` with a required release year, required score (0 to 10, dot decimal) and Portuguese help text; review titles are generated as "Artist – Album (Year)" on save; a **Gêneros** taxonomy; "Outras Resenhas" picks reviews of the same genre first; and `Review` / `MusicAlbum` structured data with the score is added to Rank Math's schema. (#51)

### Changed

- **Theme**: version 1.2.0 in `style.css` and the README. (#54)
- **Theme**: the agenda page, its "load more" and the event cards use the plugin's helpers. (#40)
- **Theme**: the album review block shows its heading as "Artist – Album" (the title's order), with the artist in bold and the album in italics, adds "Ano:", hides empty lines and gives the score an `aria-label`. (#51)

### Fixed

- **Theme**: social links in the header point to `facebook.com` instead of `web.facebook.com`, the WhatsApp link drops its tracking parameter, and the icon links have descriptive Portuguese `aria-label`s with the icons hidden from screen readers. (#45)
- **Theme**: the footer year uses the site's timezone (`current_time()`). (#45)
- **Theme**: repairs the `ya:ovs:upload_date` meta tag that Rank Math PRO prints for posts with a video (`2026-12-19GMT-030000:20:00-03:00` becomes `2026-12-19T00:20:00-03:00`). (#46)
- **Theme**: the home page (a static page) no longer carries article metadata from Rank Math: no published or modified dates, no "Escrito por" or "Tempo para leitura" labels, and no Article schema. (#46)
- **Theme**: the whole "UF: Chamada com botão" card is clickable, not only its button. (#46)
- **Theme**: the agenda page no longer crashes when the events plugin is inactive or out of date. (#43)
- **Theme**: the agenda page and its "load more" use the site's local date, so today's events stay listed until midnight. (#39)
- **Theme**: the title on single review pages uses the same house style as the listings: **Artist** – *Album* (Year). "Outras Resenhas" at the end of a review now uses the home page review card (square cover with the score, title in house style, author and date), shared as `template-parts/review-card.php`. Review titles in cards (home page, "Outras Resenhas", Resenhas archive, search) show the artist in bold on one line and the album in italics on the next; the single review title and the album review block keep "Artist – Album". (#52)
- **Theme**: review listings follow the same standard: the Resenhas archive and the home page "Resenhas" section show titles in house style (**Artist** – *Album* (Year)), the score with an `aria-label` (and on the cover on the home page), and "Capa do álbum X, de Y" alt text. Search results and other archives (tags, genres) now show reviews with the Resenhas archive card instead of the generic one, as "load more" on archives already did; its styles moved to a shared `resenha-card` mixin. The search page is in Portuguese and loses a stray closing `</div>`. (#51)
- **Theme**: album covers on review pages are shown whole and square instead of cropped to 16:9 on desktop, with "Capa do álbum X, de Y" as alt text; the album fields were never read there before. (#51)

## [Revisor 1.2.2] - 2026-12-20

### Changed

- **Revisor**: version 1.2.2 in the plugin header, `UF_REVISOR_VERSION`, `readme.txt` and the README. (#54)

### Fixed

- **Revisor**: the editor sidebar script is no longer loaded in the Customizer, which logged a "wp-editor must not be enqueued with the new widgets editor" notice. (#53)

## [Events 1.3.0] - 2026-12-20

First events plugin release since this changelog started: roadmap Phases 1 and 2, the widget cache, and event import from ticket links (Phase 5).

### Added

- **Events**: "Importar evento" box on the Add Event screen. Paste a link from Pensa no Evento, Shotgun, Meaple, Clube do Ingresso or Fastix and Claude (through the Revisor plugin's API key and model) fills in a draft event: title, lineup, tour, date, doors time, age rating, ticket link, venue (matched by name or address, or created) and the event's cover image as the featured image. Other links get a clear error listing the supported sites; links already imported are refused. (#48)

### Changed

- **Events**: version 1.3.0 in the plugin header and the README. (#50)
- **Events**: the event importer accepts Blumie and Uhuu links, and no longer accepts Shotgun links, which are blocked by Shotgun's bot check; they get the "not supported" error. (#49)
- **Events**: shared helpers in `includes/helpers.php` for the upcoming events query, the city filter and the venue city name, used by the widget, its city filter, the Event Details block and the theme. (#40)
- **Events**: the sidebar widget caches its event list for 15 minutes; the cache is cleared whenever an event is saved or deleted, and never carries over to the next day. (#40)
- **Events**: the widget's first load and its city filter render items with the same code, so they look the same (links no longer open in a new tab after filtering). (#40)

### Fixed

- **Events**: the widget, its city filter and the Event Details block load `includes/helpers.php` themselves, so updating those files without the main plugin file no longer crashes the site. (#44)
- **Events**: the admin event list shows drafts, pending, scheduled and private events again; only past events are hidden from the default view. (#39)
- **Events**: the Event Details block reads "free event" and "box office only" from each event instead of the post it is placed in. (#39)
- **Events**: the daily archiving job uses the site's local date, so tonight's events are no longer marked past after 21:00. (#39)
- **Events**: the "Past Event" status is registered once (it was registered twice with conflicting settings; the public one, already in effect, is kept). (#39)

### Removed

- **Events**: filters on a nonexistent `event_status` field, which added two joins to every widget query. (#40)
- **Events**: the widget's second "fill up to 5" query, which never added events. (#40)
- **Events**: redundant code (`remove_post_type_support` for the editor, `setlocale` in the block, the unused jQuery dependency). (#40)

## [Revisor 1.2.1] - 2026-12-20

### Fixed

- **Revisor**: version 1.2.1. The 1.2.0 zip would crash the whole site on PHP 8.1, because one of its dependencies (OpenTelemetry) needed PHP 8.2. Dependencies are now locked to versions that run on PHP 8.1, and a dependency failure shows an admin notice instead of crashing the site. (#43)

## [Revisor 1.2.0] - 2026-12-19

### Added

- **Revisor**: the Revisor Under Floripa proofreading plugin (1.1.0, previously shipped only as a zip) is now in the repository, with a README section and `bin/build-zip.sh` to build the installable zip. Composer's `vendor/` is not committed. (#42)

### Changed

- **Revisor**: version 1.2.0. PHP names follow the repo's `uf_` / `UF_` prefixes, the settings option is now `uf_revisor_settings` (settings saved under the old `ufr_settings` move over automatically), and code comments are in English. Shows an admin notice instead of a fatal error when `vendor/` is missing. (#42)

## Baseline (2026-12-18)

Versions in the code when this changelog started. Earlier history is in the git log.

- **Theme**: 1.1.1
- **Events**: 1.2
- **Revisor**: 1.1.0 (added to the repo on 2026-12-19)
