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
		'Mensagem pronta para o WhatsApp (título, resumo e link) quando um post é publicado, com botões "Enviar no WhatsApp" e "Copiar". Funciona no celular.' => 'A ready-made WhatsApp message (title, summary and link) when a post is published, with "Send on WhatsApp" and "Copy" buttons. Works on phones.',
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
	],
];
