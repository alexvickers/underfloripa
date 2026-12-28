<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * English admin texts, used when the user's profile language is English (see
 * includes/i18n.php). Keys are the Portuguese texts in the code, exactly as
 * written there; a text missing here shows in Portuguese. "\0" separates the
 * singular and the plural.
 *
 * Admin texts only: do not add texts that visitors see.
 */
return [
	'domain'       => 'underfloripa-share',
	'language'     => 'en_US',
	'plural-forms' => 'nplurals=2; plural=(n != 1);',
	'messages'     => [
		// underfloripa-share.php and includes/admin.php.
		'Mensagem pronta para o WhatsApp (título, resumo e link) quando um post é publicado, com botões "Enviar no WhatsApp" e "Copiar". Também monta o carrossel de Instagram da coluna Singles Singulares.' => 'A ready-made WhatsApp message (title, summary and link) when a post is published, with "Send on WhatsApp" and "Copy" buttons. Also builds the Singles Singulares column\'s Instagram carousel.',
		'Enviar “%s” no WhatsApp' => 'Send “%s” on WhatsApp',

		// assets/editor.js.
		'A mensagem para o WhatsApp aparece aqui depois que o post for publicado.' => 'The WhatsApp message shows here once the post is published.',
		'Este post não pode ser compartilhado (está protegido por senha?).' => 'This post can\'t be shared (is it password-protected?).',
		'Mensagem copiada.' => 'Message copied.',
		'Não deu para copiar. Selecione o texto e copie à mão.' => 'Couldn\'t copy. Select the text and copy it by hand.',
		'Mensagem' => 'Message',
		'Dá para editar antes de enviar. No WhatsApp, *asteriscos* viram negrito e _sublinhados_ viram itálico.' => 'You can edit it before sending. On WhatsApp, *asterisks* turn into bold and _underscores_ into italics.',
		'Há alterações não salvas. Atualize o post para a mensagem usar a versão nova.' => 'There are unsaved changes. Update the post so the message uses the new version.',
		'Enviar no WhatsApp' => 'Send on WhatsApp',
		'Copiar' => 'Copy',
		'Voltar à mensagem original' => 'Back to the original message',
		'Compartilhar no WhatsApp' => 'Share on WhatsApp',

		// Carousel: includes/carousel.php, includes/class-uf-carousel-writer.php and assets/carousel-editor.js.
		'Para escrever os textos com o Claude, ative o plugin Revisor Under Floripa.' => 'To have Claude write the texts, activate the Revisor Under Floripa plugin.',
		'Falta a chave da API. Um administrador pode preencher em Configurações do site.' => 'The API key is missing. An administrator can add it in Configurações do site.',
		'Não encontrei singles neste post. Cada um precisa de um texto seguido do player do Spotify ou do YouTube. Salve o post e tente de novo.' => 'No singles found in this post. Each one needs a text followed by the Spotify or YouTube player. Save the post and try again.',
		'A chave da API foi recusada. Um administrador pode conferir em Configurações do site.' => 'The API key was refused. An administrator can check it in Configurações do site.',
		'A chave da API não tem permissão para usar este modelo.' => 'The API key isn\'t allowed to use this model.',
		'Modelo "%s" não encontrado. Confira o nome nas configurações do Revisor.' => 'Model "%s" not found. Check the name in the Revisor settings.',
		'Limite de uso da API atingido. Espere um minuto e tente de novo.' => 'API usage limit reached. Wait a minute and try again.',
		'A API está sobrecarregada no momento. Tente de novo em alguns minutos.' => 'The API is overloaded right now. Try again in a few minutes.',
		'A API recusou o pedido: %s' => 'The API refused the request: %s',
		'Erro da API (%1$s): %2$s' => 'API error (%1$s): %2$s',
		'Não foi possível conectar à API (tempo esgotado ou rede). Tente de novo.' => 'Couldn\'t connect to the API (timeout or network). Try again.',
		'Erro inesperado: %s' => 'Unexpected error: %s',
		'O modelo se recusou a escrever sobre este texto.' => 'The model declined to write about this text.',
		'Não consegui ler a resposta do modelo. Tente de novo.' => 'Couldn\'t read the model\'s answer. Try again.',
		'Não consegui buscar a capa deste single. Escolha uma imagem.' => 'Couldn\'t get this single\'s cover. Choose an image.',
		'Algo deu errado. Tente de novo.' => 'Something went wrong. Try again.',
		'Não consegui gerar a imagem.' => 'Couldn\'t create the image.',
		'O texto não cabe neste card. Encurte um pouco.' => 'The text doesn\'t fit this slide. Shorten it a little.',
		'Usar esta imagem' => 'Use this image',
		'Trocar' => 'Change',
		'Escolher imagem' => 'Choose image',
		'Zoom' => 'Zoom',
		'Escrevendo…' => 'Writing…',
		'Substituir os textos atuais?' => 'Replace the current texts?',
		'Escrever textos com o Claude' => 'Write texts with Claude',
		'Baixar imagens' => 'Download images',
		'Recomeçar a partir do post' => 'Start over from the post',
		'Singles com texto ou foto faltando: %d' => 'Singles missing text or a photo: %d',
		'Card de abertura' => 'Opening slide',
		'Abertura' => 'Opening',
		'Número da edição' => 'Edition number',
		'Frase de abertura' => 'Opening line',
		'Single' => 'Single',
		'Mover para cima' => 'Move up',
		'Mover para baixo' => 'Move down',
		'Tirar do carrossel' => 'Remove from the carousel',
		'Artista' => 'Artist',
		'Música' => 'Song',
		'Texto' => 'Text',
		'Capa do single' => 'Single\'s cover',
		'Não consegui buscar a capa. Escolha uma imagem.' => 'Couldn\'t get the cover. Choose an image.',
		'Foto da banda' => 'Band photo',
		'Não consegui abrir a foto. Escolha outra.' => 'Couldn\'t open the photo. Choose another.',
		'Arraste a foto no card para ajustar o enquadramento. A foto da banda fica em preto e branco sozinha.' => 'Drag the photo on the slide to adjust the framing. The band photo turns black and white by itself.',
		'Card final' => 'Closing slide',
		'Legenda do post' => 'Post caption',
		'Legenda' => 'Caption',
		'Legenda copiada.' => 'Caption copied.',
		'Copiar legenda' => 'Copy caption',
		'Faltam as imagens do carrossel. Envie a pasta inteira do plugin Compartilhar.' => 'The carousel\'s images are missing. Upload the whole Compartilhar plugin folder.',
		'Monta os cards da coluna com os textos, as capas e as fotos.' => 'Builds the column\'s slides with the texts, covers and photos.',
		'Há alterações não salvas. O carrossel usa a versão salva do post.' => 'There are unsaved changes. The carousel uses the saved version of the post.',
		'Este post não é uma resenha nem da coluna Singles Singulares. Marque a categoria e salve.' => 'This post isn\'t a review or a Singles Singulares column. Tick the category and save.',
		'Esta resenha ainda não tem texto. Salve o post e tente de novo.' => 'This review has no text yet. Save the post and try again.',
		'Capa' => 'Cover',
		'Álbum' => 'Album',
		'Gravadora e ano' => 'Label and year',
		'Capa do álbum' => 'Album cover',
		'Não consegui abrir a capa. Escolha outra imagem.' => 'Couldn\'t open the cover. Choose another image.',
		'Texto e fotos' => 'Text and photos',
		'Chamada' => 'Headline',
		'Foto da esquerda' => 'Photo on the left',
		'Foto da direita' => 'Photo on the right',
		'Arraste as fotos no card para ajustar o enquadramento. Elas ficam em preto e branco sozinhas.' => 'Drag the photos on the slide to adjust the framing. They turn black and white by themselves.',
		'Para quem curte' => 'For fans of',
		'Artistas parecidos' => 'Similar artists',
		'Um por linha, até cinco.' => 'One per line, up to five.',
		'Sugestões do Claude que não estão na resenha, confira: %s' => 'Claude\'s suggestions that aren\'t in the review, please check: %s',
		'Falta texto ou foto em algum card.' => 'A slide is missing text or a photo.',
		'Monta os cards da resenha com a capa, os textos e as fotos.' => 'Builds the review\'s slides with the cover, texts and photos.',
		'Carrossel da resenha' => 'Review carousel',
		'Montar carrossel' => 'Build carousel',
		'Carrossel da Singles Singulares' => 'Singles Singulares carousel',
		'Carrossel do Instagram' => 'Instagram carousel',
	],
];
