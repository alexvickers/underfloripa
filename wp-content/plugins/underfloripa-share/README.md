# Compartilhar Under Floripa

Ready-to-post material for social networks, made from the post in the WordPress editor of [underfloripa.com.br](https://underfloripa.com.br).

- **Version:** 1.9.0
- **Path:** `wp-content/plugins/underfloripa-share`
- **Text domain:** `underfloripa-share`. Admin texts are Portuguese, or English for users whose WordPress profile language is English.
- **Requires:** PHP 8.1+ and WordPress 6.5+. The carousel's texts also need the Revisor Under Floripa plugin (API key, model and SDK).

No settings and no build step. The plugin does not post anything by itself. `readme.txt` is the short Portuguese version that goes in the installable zip.

## WhatsApp message

WhatsApp has no official API for posting to groups, communities or channels, and automating a regular account breaks its terms, so the editor sends the message from their own phone or computer.

- **In the block editor**: right after publishing, the publish panel shows **Compartilhar no WhatsApp** with a ready-made message; published posts also have a **WhatsApp** panel in the post sidebar. The message can be edited, then **Enviar no WhatsApp** opens WhatsApp (`https://wa.me/?text=…`) with the text filled in, to pick the group, and **Copiar** copies it. Works in a phone browser.
- **In the posts list**: a **WhatsApp** link under each published post does the same in one tap.
- **The message**: the title in bold, a short summary and the link (WhatsApp builds the preview from the page's Open Graph tags). House style carries over in WhatsApp's own formatting: album reviews read `*Artist* – _Album_ (Year)`, bold and italic text from the post body stays bold and italic, and **Under Floripa** is bold. The summary is the hand-written excerpt, else the album review summary, else the Rank Math description, else the first 35 words of the text.
- Only published posts that are not password-protected. Filters: `uf_share_post_types` (default `post`; add `event` to share events too), `uf_share_whatsapp_message`, `uf_share_summary_words`.

- **Link preview image**: Converter for Media serves WebP from the same `.jpg` address to apps that accept it, so the plugin points Rank Math's `og:image`, `og:image:secure_url` and `twitter:image` at the original file (`…jpg?original`, Converter for Media's own switch) for JPEGs and PNGs in the uploads folder. Filter `uf_share_original_preview_image` (return false to turn it off).

## Instagram carousels

**Administrators only**, because the texts use the paid Claude key: nobody else sees the panel, and its REST routes refuse them (`uf_carousel_user_can()`).

Posts in the `singles-singulares`, `resenhas`, `indispensaveis`, `entrevistas`, `voce-precisa-conhecer`, `shows`, `musica`, `cinema`, `tv`, `literatura` and `arte-exposicoes` categories have a **Carrossel do Instagram** panel, in the post sidebar and right after publishing. **Montar carrossel** opens a window with every slide. The category decides the type (`uf_carousel_get_types()`); a post in several of them gets the first one in this order.

In every type:

- **Texts**: **Escrever textos com o Claude** writes the slides' texts and the caption from the saved post. Everything can be edited. Captions always end with five hashtags, put together in code (`UF_Carousel_Writer::caption()`): for a column, #SinglesSingulares and three that Claude picks; for a review, the artist, the album and two that Claude picks; then #UnderFloripa. For Indispensáveis: #DiscosIndispensáveis, three that Claude picks (the guest's band first) and #IlhaDeserta, as in Alexandre's own posts. For an interview: the interviewee and four that Claude picks, also as in Alexandre's posts. For the news: #UnderFloripa first and four that Claude picks. For Você Precisa Conhecer: the artist, three that Claude picks (the album first) and #UnderFloripa. The prompts (in Portuguese on purpose) are in `includes/class-uf-carousel-writer.php`.
- **Photos**: from the media library. Drag a photo on the slide to frame it, or zoom. Band photos turn black and white automatically.
- **Baixar imagens** downloads the slides as 1080×1350 JPEGs; phones open the share sheet instead, to save them to the gallery. **Copiar legenda** copies the caption.

### Singles Singulares

- **Singles**: read from the saved post. Each single ends at its Spotify or YouTube player; its title line ("Artist – Song") is the last heading, or else a short paragraph, before the text. Up to 18.
- **Edition number**: the column's position by date in the category. Editable.
- **Texts**: the opening line, a short text for each single and the caption, only from what the column says. It also sorts out columns that put the song before the artist. The caption follows the structure and tone of Alexandre's own posts, with the artists' names where their @ go: Claude never guesses a profile, so swap them in by hand before posting.
- **Covers**: from the player's public oEmbed data, passed through the site (a canvas with an image from another address can't be exported). Only Spotify's and YouTube's image servers are accepted. Any image can replace it.
- **Band photos**: the image that the column has above each single, if any, or one from the media library.

### Album reviews

Three slides:

1. **Cover**: artist, album, label and year from the theme's album review block (`uf_get_album_review_data()`), or from the title in old reviews without it. The album cover is the post's featured image.
2. **Text and photos**: a short headline, a summary of the review and two band photos.
3. **Para quem curte**: up to five similar artists. Claude starts with the ones the review mentions and may complete the list with others; the window names the ones that aren't in the review, to be checked.

The caption follows Alexandre's own posts (`UF_Carousel_Writer::review_caption()`): "Resenha | Artist – Album", a paragraph about the writer and the artist, one about the album, and the fixed invitation to read the review on the site. The writer (the post's author) and the artist appear by name; swap in their @ by hand.

### Indispensáveis

A cover with the guest, one slide per album and a last slide with the question to the readers.

- **Guest**: name and band come from the title ("Os cinco discos indispensáveis de Name (Band)"). Their photo is the post's featured image; it is also the dark background of the last slide. The label at the top of the albums ("Essenciais: Leozinho (tapete tapete)") uses the nickname, when the column has one, and can be edited.
- **Albums**: each one ends at its player, like the singles, so honourable mentions without a player stay out. Titles come both as "Artist — Album" and "Album — Artist": the part in italics is the album, and Claude checks it. Covers come from the player.
- **The guest's words** are a quote, so they are never rewritten. Up to 170 characters (`UF_CAROUSEL_PICKS_QUOTE`) they go on the slide as they are; Claude only cuts the longer ones, and the window warns when a cut changed any word (`uf_carousel_picks_is_cut()`).
- **Year and label** aren't in the posts. Claude fills them in from memory and leaves them empty when unsure, so they must be checked before posting; the window says so.
- **Caption**: three or four paragraphs in the structure and tone of Alexandre's own posts: a playful desert island scene with the guest in it, who they are, sometimes a line on what the artists bring, and the question to the readers. Swap in the guest's @ by hand.

### Interviews

Four slides: the cover, two of the interviewee's lines with a photo each, and "Quer saber mais?" with what the conversation covers.

- **Interviewee and headline**: from titles such as "Name: headline" or "Under Floripa entrevista: Name (SC)". Titles come in many shapes, so Claude confirms the name and writes the headline.
- **The interviewee's words** are a quote: Claude has to copy them word for word, and the window warns when a line isn't in the interview exactly like that (`uf_carousel_interview_has_quote()`). The check can't tell who said it, so read the line in the post when in doubt.
- **Photos**: the featured image on the cover, then the interview's own images in order, with square ones (usually album covers) last. The frames are tall and narrow, so portrait photos work best.
- **Caption**: two paragraphs in the structure and tone of Alexandre's own posts, plus the fixed invitation to read the interview on the site (`UF_Carousel_Writer::interview_caption()`). Swap in the interviewee's @ by hand.

### News

Three slides, for the posts in the news categories, most of them about shows: the cover, a text with the poster, and the show's details.

- **Show's details**: from the events in the post's "Detalhes do evento" block (`uf_carousel_news_get_events()`, which needs the events plugin): venue, address, city, date, doors and "Ingressos via Meaple", from the ticket link's domain. With several events, only the ones in Florianópolis go on the carousel or, without any there, the ones in São Paulo (decided by Alexandre, 2026-12-29; `uf_carousel_news_pick_city()`); São José counts as Florianópolis, as on the agenda. The texts and the caption follow the same rule. With neither city, all of them stay. When more than one is left, each gets one line, up to eight. Past shows lose the tickets. Posts without the block get the details that Claude finds in the text, so check them. News without a show gets "Quer saber mais?" and a short text instead.
- **O que mudou desde o post?** is optional: a replaced band, a new time, sold-out tickets. Claude uses it instead of what the post says, also in the show's details. It is saved with the carousel.
- **"Hoje" and "amanhã"**: Claude gets today's date and how far away each show is, and writes for posting on the same day. To post on another day, say so in that field, and write the texts again if the day changes.
- **Photos**: the featured image on the cover, in black and white. The polaroid keeps its colours and takes the event's featured image, else the first other image of the post, else the featured image again (the window says so).
- **Caption**: Claude writes the text and the farewell in the structure and tone of Alexandre's own posts. Between them go the details with emojis (📅 📌 🕗 🎟️), put together in code (`uf_carousel_news_format_caption_details()`), with "(HOJE)" on the day. Swap in the @ by hand.

### Você Precisa Conhecer

Four slides: the cover with two photos, the artist and where they are from; who they are, with an album cover; a second text with a tall photo; and the show's details.

- **Artist and place** come from the post's title, "Chapterhouse (Reading, UK)". With another kind of title, such as a list of bands, Claude suggests them.
- **With a show coming**, the third slide is about it and the last one has the date, venue, city, who else plays and the tickets, from the "Detalhes do evento" block, with the same city rule as the news. Without the block, Claude takes them from the text, so check them.
- **Without one**, or when the block's shows are over, the third slide has more about the artist and the last one "Quer saber mais?" with a short text. The column stays online for years, so Claude is told which shows have passed and leaves them out.
- **O que mudou desde o post?** works as in the news.
- **Photos**: the featured image on the left of the cover, and the post's other images on the right and in the tall frame. Most columns have only the featured image, so the other two are chosen by hand. The album cover comes from the post's first Spotify album or track, else its first YouTube video; without a player it is chosen by hand too.
- **Caption**: "Você precisa conhecer: Artist.", two or three paragraphs in the structure and tone of Alexandre's own post, and the fixed invitation to read it on the site (`UF_Carousel_Writer::discover_caption()`).

### Saving and drawing

Changes are saved by themselves in the post meta `_uf_carousel`. **Recomeçar a partir do post** reads the post again and starts over.

The slides are drawn in the browser (`assets/carousel-render.js`), so the host needs no image library. Text shrinks to fit, and the window says when it still doesn't.

### Cleaning up uploaded photos

Photos uploaded in the carousel window are marked (attachment meta `_uf_carousel_upload`, with the time). A daily WP-Cron task (`uf_carousel_delete_old_uploads`) deletes them for good 7 days (`UF_CAROUSEL_UPLOAD_DAYS`) after the last change to a carousel that has them. The texts stay saved.

It keeps photos picked from the library, photos that something else uses (a post's text, featured image or fields, a category, a user, a widget; `uf_carousel_is_upload_used()`) and photos of posts that aren't published yet. Photos uploaded before 1.8.1 have no mark, so they stay.

### Art and headline font

The slides' art comes from Alexandre's Canva designs and is **not in this public repository** (`assets/carousel/art/` is in `.gitignore`). Without it the panel says that the images are missing. The folder needs `cover.webp`, `single.webp`, `closing.webp` (1080×1350), `polaroid.webp` and `underline.webp`, plus `review-cover.webp`, `review-text.webp` and `review-closing.webp` (1080×1350) for album reviews, and `picks-cover.webp`, `picks-disc.webp` and `picks-closing.webp` (1080×1350, the last one transparent, to go over the guest's photo) for Indispensáveis, and `interview-cover.webp`, `interview-quote-a.webp`, `interview-quote-b.webp`, `interview-closing.webp` (1080×1350) and `frame.webp` (the tall frame, transparent) for interviews, and `news-cover.webp` (transparent below the torn paper), `news-text.webp` and `news-details.webp` (1080×1350) for the news, and `discover-cover.webp`, `discover-text.webp`, `discover-more.webp` and `discover-details.webp` (1080×1350) for Você Precisa Conhecer; they are in the project's files, under `under-floripa/carrossel/arte/`, and in the installable zip.

Headlines are in Anton, without distress (chosen by Alexandre on 2026-12-27 instead of the paid Zuume Rough Bold of the Canva designs). Fixed labels such as "RESENHA" and "LINK NA BIO!" are not in the art: they are drawn in the same font, from `LABELS` in `assets/carousel-render.js`. Body text is Special Elite. Anton (OFL) and Special Elite (Apache 2.0) are in `assets/carousel/fonts/`.

## Files

- `underfloripa-share.php`: bootstrap.
- `includes/message.php`: WhatsApp message and link. `includes/admin.php`: REST field `uf_whatsapp_share` for editors, editor assets, row action. `includes/preview-image.php`: preview image.
- `includes/carousel.php`: carousel types, reads the column, saved carousel, covers, REST routes (`uf-share/v1/carousel/<post>`, plus `/texts` and `/cover`, for administrators only) and editor assets.
- `includes/carousel-review.php`: what is specific to album reviews (album details, defaults, cleaning). `includes/carousel-picks.php`: the same for Indispensáveis (guest, albums, quotes). `includes/carousel-interview.php`: the same for interviews (interviewee, photos, quotes). `includes/carousel-news.php`: the same for the news (shows, dates, photos). `includes/carousel-discover.php`: the same for Você Precisa Conhecer (artist, show, photos). `includes/carousel-cleanup.php`: deletes old uploads.
- `includes/class-uf-carousel-writer.php`: the request to Claude.
- `assets/editor.js`, `assets/editor.css`: WhatsApp panels. `assets/carousel-editor.js`, `assets/carousel-editor.css`: carousel window. `assets/carousel-render.js`: draws the slides. All plain JS.
- `includes/i18n.php` and `languages/`: admin texts in Portuguese and English.

## Deploying

Zip the whole folder, with `assets/carousel/art/` filled in, and upload it in Plugins › Adicionar novo › Enviar plugin.
