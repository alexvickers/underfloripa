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
	'domain'       => 'underfloripa-events',
	'language'     => 'en_US',
	'plural-forms' => 'nplurals=2; plural=(n != 1);',
	'messages'     => [
		// underfloripa-events.php: plugin, post types, statuses and block.
		'Gerencia e mostra os próximos shows e eventos no Under Floripa.' => 'Manage and display upcoming concerts and events on Under Floripa.',
		'Eventos' => 'Events',
		'Evento' => 'Event',
		'Adicionar evento' => 'Add event',
		'Editar evento' => 'Edit event',
		'Buscar eventos' => 'Search events',
		'Nenhum evento encontrado.' => 'No events found.',
		'Locais' => 'Venues',
		'Local' => 'Venue',
		'Adicionar local' => 'Add venue',
		'Editar local' => 'Edit venue',
		'Buscar locais' => 'Search venues',
		'Nenhum local encontrado.' => 'No venues found.',
		'Cidades' => 'Cities',
		'Cidade' => 'City',
		'Evento passado' => 'Past event',
		'Evento passado <span class="count">(%s)</span>' . "\0" . 'Eventos passados <span class="count">(%s)</span>' => 'Past event <span class="count">(%s)</span>' . "\0" . 'Past events <span class="count">(%s)</span>',
		'Detalhes do evento' => 'Event details',
		'Serviço de um ou mais eventos: data, local, horário e ingressos.' => 'Details of one or more events: date, venue, time and tickets.',

		// includes/widget.php.
		'UF: Próximos eventos' => 'UF: Upcoming events',
		'Mostra os próximos 5 eventos, com filtro por cidade.' => 'Shows the next 5 events, with a city filter.',
		'Título:' => 'Title:',

		// includes/importer.php: the box.
		'Importar evento' => 'Import event',
		'Importar de' => 'Import from',
		'Link' => 'Link',
		'Texto colado' => 'Pasted text',
		'Cole o link da página do evento no site de ingressos. O Claude preenche um <strong>rascunho</strong> para você revisar.' => 'Paste the link to the event page on the ticket site. Claude fills in a <strong>draft</strong> for you to review.',
		'Sites aceitos:' => 'Supported sites:',
		'Não funcionam:' => 'Not supported:',
		'Use o texto colado ou cadastre esses eventos à mão.' => 'Use pasted text or add those events by hand.',
		'Cole o texto do evento, por exemplo o "Serviço" de um release ou um post. Se o texto tiver vários eventos (uma turnê em várias cidades), o Claude cria um <strong>rascunho</strong> para cada um.' => 'Paste the event text, for example the "Serviço" of a press release or a post. If the text has several events (a tour in several cities), Claude creates a <strong>draft</strong> for each one.',
		'Campos "a confirmar" ficam em branco. Imagens não são importadas: adicione a imagem destacada à mão.' => '"A confirmar" (to be confirmed) fields stay blank. Images are not imported: add the featured image by hand.',
		'Importar' => 'Import',

		// includes/importer.php: messages.
		'O importador precisa do plugin Advanced Custom Fields ativo.' => 'The importer needs the Advanced Custom Fields plugin to be active.',
		'O importador usa o Claude através do plugin <strong>Revisor Under Floripa</strong>. Ative esse plugin para importar eventos.' => 'The importer uses Claude through the <strong>Revisor Under Floripa</strong> plugin. Activate that plugin to import events.',
		'Falta a chave da API Anthropic. Configure em <a href="%s">Configurações › Revisor Under Floripa</a>.' => 'The Anthropic API key is missing. Set it in <a href="%s">Settings › Revisor Under Floripa</a>.',
		'<strong>Evento importado como rascunho.</strong> Confira os campos antes de publicar.' => '<strong>Event imported as a draft.</strong> Check the fields before publishing.',
		'<strong>Eventos importados do texto como rascunhos.</strong> Abra cada um para conferir os campos antes de publicar.' => '<strong>Events imported from the text as drafts.</strong> Open each one to check the fields before publishing.',
		'Você não tem permissão para criar eventos.' => 'You are not allowed to create events.',
		'Este link já foi importado: "%1$s" (%2$s). Abra esse evento em Eventos.' => 'This link was already imported: "%1$s" (%2$s). Open that event in Events.',
		'A página do %s veio sem os dados do evento. Confira o link ou cadastre o evento à mão.' => 'The %s page came without the event data. Check the link or add the event by hand.',
		'Não encontrei um evento nesta página. Confira se o link abre a página de um evento específico.' => 'No event found on this page. Check that the link opens the page of a specific event.',
		'Cole o texto do evento.' => 'Paste the event text.',
		'O texto é longo demais (máximo de %s caracteres). Cole só a parte com os dados dos eventos.' => 'The text is too long (%s characters at most). Paste only the part with the event details.',
		'Não encontrei nenhum evento com data neste texto. Confira se ele traz pelo menos o nome do show e a data.' => 'No event with a date found in this text. Check that it has at least the name of the show and the date.',
		'O texto tem mais de %d eventos. Divida-o em partes menores.' => 'The text has more than %d events. Split it into smaller parts.',
		'<strong>%1$s</strong> (%2$s) já estava cadastrado: <a href="%3$s">abrir o evento existente</a>. Não criei outro.' => '<strong>%1$s</strong> (%2$s) already exists: <a href="%3$s">open the existing event</a>. No new one was created.',
		'Cole um link completo, começando com https://.' => 'Paste a full link, starting with https://.',
		'O %1$s não pode ser importado: a página não traz os dados do evento para outros sites. Cadastre este evento à mão. Sites aceitos: %2$s.' => '%1$s can\'t be imported: its pages don\'t give the event data to other sites. Add this event by hand. Supported sites: %2$s.',
		'Este site (%1$s) não é aceito pelo importador. Sites aceitos: %2$s. Para outros sites, cadastre o evento à mão.' => 'The importer doesn\'t support this site (%1$s). Supported sites: %2$s. For other sites, add the event by hand.',
		'Não consegui abrir a página: %s' => 'Couldn\'t open the page: %s',
		'O link redireciona para fora dos sites aceitos (%s).' => 'The link redirects outside the supported sites (%s).',
		'O site de ingressos diz que esta página não existe (erro %d). O evento pode ter sido removido.' => 'The ticket site says this page doesn\'t exist (error %d). The event may have been removed.',
		'O site de ingressos bloqueou a leitura automática da página (erro %d). Tente de novo daqui a alguns minutos. Se continuar, cadastre o evento à mão.' => 'The ticket site blocked the automatic reading of the page (error %d). Try again in a few minutes. If it keeps happening, add the event by hand.',
		'O site de ingressos respondeu com erro %d. Tente de novo mais tarde ou cadastre o evento à mão.' => 'The ticket site answered with error %d. Try again later or add the event by hand.',
		'O link redireciona demais. Abra-o no navegador e cole o endereço final.' => 'The link redirects too many times. Open it in the browser and paste the final address.',
		'A chave da API foi recusada. Confira a chave em Configurações › Revisor Under Floripa.' => 'The API key was refused. Check it in Settings › Revisor Under Floripa.',
		'A chave da API não tem permissão para usar este modelo.' => 'The API key is not allowed to use this model.',
		'Modelo "%s" não encontrado. Confira o modelo em Configurações › Revisor Under Floripa.' => 'Model "%s" not found. Check the model in Settings › Revisor Under Floripa.',
		'Limite de uso da API atingido. Espere um minuto e tente de novo.' => 'API usage limit reached. Wait a minute and try again.',
		'A API está sobrecarregada no momento. Tente de novo em alguns minutos.' => 'The API is overloaded right now. Try again in a few minutes.',
		'A API recusou o pedido: %s' => 'The API refused the request: %s',
		'Erro da API (%1$s): %2$s' => 'API error (%1$s): %2$s',
		'Não foi possível conectar à API (tempo esgotado ou rede). Tente de novo.' => 'Couldn\'t connect to the API (timeout or network). Try again.',
		'Erro inesperado: %s' => 'Unexpected error: %s',
		'O modelo se recusou a ler este conteúdo.' => 'The model refused to read this content.',
		'A resposta do modelo ficou incompleta. Tente de novo.' => 'The model\'s answer was incomplete. Try again.',
		'Não consegui ler a resposta do modelo. Tente de novo.' => 'Couldn\'t read the model\'s answer. Try again.',
		'Não consegui salvar o evento: %s' => 'Couldn\'t save the event: %s',
		'A data do evento já passou. Confira.' => 'The event\'s date has passed. Check it.',
		'Não achei a data do evento.' => 'No event date found.',
		'Não achei o horário.' => 'No time found.',
		'Sem classificação etária.' => 'No age rating.',
		'Sem link de ingressos.' => 'No ticket link.',
		'Não consegui baixar a imagem do evento (%s). Adicione a imagem destacada à mão.' => 'Couldn\'t download the event image (%s). Add the featured image by hand.',
		'Nenhuma imagem do evento serviu. Adicione a imagem destacada à mão.' => 'None of the event\'s images fit. Add the featured image by hand.',
		'Adicione a imagem destacada à mão.' => 'Add the featured image by hand.',
		'Observação do Claude: %s' => 'Note from Claude: %s',
		'Local: <strong>%s</strong> (já cadastrado).' => 'Venue: <strong>%s</strong> (already registered).',
		'Sem local. Escolha-o à mão.' => 'No venue. Pick it by hand.',
		'Local novo criado nesta importação: <a href="%1$s"><strong>%2$s</strong></a>. Confira nome, endereço e cidade.' => 'New venue created in this import: <a href="%1$s"><strong>%2$s</strong></a>. Check its name, address and city.',
		'Não consegui criar o local "%s". Escolha-o à mão.' => 'Couldn\'t create the venue "%s". Pick it by hand.',
		'Local novo criado: <a href="%1$s"><strong>%2$s</strong></a>. Confira nome, endereço e cidade, ou troque por um local já cadastrado.' => 'New venue created: <a href="%1$s"><strong>%2$s</strong></a>. Check its name, address and city, or switch to a venue already registered.',
		'o arquivo não é uma imagem JPG, PNG ou WebP' => 'the file is not a JPG, PNG or WebP image',

		"date format\4d/m/Y" => 'M j, Y',

		// js/admin-import.js.
		'Cole o link da página do evento.' => 'Paste the link to the event page.',
		'Lendo o texto. Isso pode levar até um minuto…' => 'Reading the text. This can take up to a minute…',
		'Lendo a página do evento. Isso pode levar até um minuto…' => 'Reading the event page. This can take up to a minute…',
		'%d rascunhos criados! Abrindo a lista de eventos…' => '%d drafts created! Opening the events list…',
		'Pronto! Abrindo o rascunho…' => 'Done! Opening the draft…',
		'Não consegui importar este evento.' => 'Couldn\'t import this event.',
		'O servidor respondeu de um jeito inesperado. Tente de novo.' => 'The server gave an unexpected answer. Try again.',

		// includes/i18n.php: ACF field labels, help texts and choices.
		'Dados do evento' => 'Event details',
		'Dados do local' => 'Venue details',
		'Data do evento' => 'Event date',
		'Abertura das portas' => 'Doors open',
		'Censura' => 'Age rating',
		'Festival?' => 'Festival?',
		'Bandas de abertura?' => 'Opening acts?',
		'Turnê?' => 'Tour?',
		'Atrações' => 'Line-up',
		'Bandas de abertura' => 'Opening acts',
		'Turnê' => 'Tour',
		'Post relacionado' => 'Related post',
		'Link do post sobre o evento' => 'Link to the post about the event',
		'Ingressos' => 'Tickets',
		'Link do site de venda de ingressos' => 'Link to the ticket site',
		'Evento gratuito?' => 'Free event?',
		'Ingressos só na bilheteria?' => 'Tickets only at the box office?',
		'Sim' => 'Yes',
		'Endereço' => 'Address',
		'Cidade/Estado' => 'City/State',
	],
];
