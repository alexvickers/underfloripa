# Compartilhar Under Floripa

Ready-to-post material for social networks, made from the post in the WordPress editor of [underfloripa.com.br](https://underfloripa.com.br).

- **Version:** 1.3.1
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

## Instagram carousel (Singles Singulares)

**Administrators only**, because the texts use the paid Claude key: nobody else sees the panel, and its REST routes refuse them (`uf_carousel_user_can()`).

Posts in the `singles-singulares` category have a **Carrossel do Instagram** panel, in the post sidebar and right after publishing. **Montar carrossel** opens a window with every slide:

- **Singles**: read from the saved post. Each single ends at its Spotify or YouTube player; its title line ("Artist – Song") is the last heading, or else a short paragraph, before the text. Up to 18.
- **Edition number**: the column's position by date in the category. Editable.
- **Texts**: **Escrever textos com o Claude** writes the opening line, a short text for each single and the caption, only from what the column says. It also sorts out columns that put the song before the artist. The caption follows the structure and tone of Alexandre's own posts, with the artists' names where their @ go: Claude never guesses a profile, so swap them in by hand before posting. It always ends with five hashtags, put together in code (`UF_Carousel_Writer::caption()`): #SinglesSingulares, three that Claude picks for the edition and #UnderFloripa. Everything can be edited. The prompt (in Portuguese on purpose) is in `includes/class-uf-carousel-writer.php`.
- **Covers**: from the player's public oEmbed data, passed through the site (a canvas with an image from another address can't be exported). Only Spotify's and YouTube's image servers are accepted. Any image can replace it.
- **Band photos**: the image that the column has above each single, if any, or one from the media library. Turned to black and white automatically. Drag a photo on the slide to frame it, or zoom.
- **Baixar imagens** downloads the slides as 1080×1350 JPEGs; phones open the share sheet instead, to save them to the gallery. **Copiar legenda** copies the caption.

Changes are saved by themselves in the post meta `_uf_carousel`. **Recomeçar a partir do post** reads the column again and starts over.

The slides are drawn in the browser (`assets/carousel-render.js`), so the host needs no image library. Text shrinks to fit, and the window says when it still doesn't.

### Art and headline font

The slides' art comes from Alexandre's Canva designs and is **not in this public repository** (`assets/carousel/art/` is in `.gitignore`). Without it the panel says that the images are missing. The folder needs `cover.webp`, `single.webp`, `closing.webp` (1080×1350), `polaroid.webp` and `underline.webp`; they are in the project's files, under `under-floripa/carrossel/arte/`, and in the installable zip.

The original headline font, Zuume Rough Bold, is a paid one. To use it, put the licensed file in the same folder as `headline.woff2` (or `.woff`, `.otf`, `.ttf`). Without it, headlines use Anton with a worn-ink texture (`assets/carousel/worn.webp`). Body text is Special Elite. Anton (OFL) and Special Elite (Apache 2.0) are in `assets/carousel/fonts/`.

## Files

- `underfloripa-share.php`: bootstrap.
- `includes/message.php`: WhatsApp message and link. `includes/admin.php`: REST field `uf_whatsapp_share` for editors, editor assets, row action. `includes/preview-image.php`: preview image.
- `includes/carousel.php`: reads the column, saved carousel, covers, REST routes (`uf-share/v1/carousel/<post>`, plus `/texts` and `/cover`, for administrators only) and editor assets.
- `includes/class-uf-carousel-writer.php`: the request to Claude.
- `assets/editor.js`, `assets/editor.css`: WhatsApp panels. `assets/carousel-editor.js`, `assets/carousel-editor.css`: carousel window. `assets/carousel-render.js`: draws the slides. All plain JS.
- `includes/i18n.php` and `languages/`: admin texts in Portuguese and English.

## Deploying

Zip the whole folder, with `assets/carousel/art/` filled in, and upload it in Plugins › Adicionar novo › Enviar plugin.
