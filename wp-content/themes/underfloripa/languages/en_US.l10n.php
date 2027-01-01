<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * English texts for the theme's admin screens, used when the user's profile
 * language is English (see inc/i18n.php). Keys are the Portuguese texts in
 * the code, exactly as written there; a text missing here shows in Portuguese.
 *
 * Admin texts only: do not add texts that visitors see.
 */
return [
	'domain'       => 'underfloripa',
	'language'     => 'en_US',
	'plural-forms' => 'nplurals=2; plural=(n != 1);',
	'messages'     => [
		// style.css.
		'Tema leve e personalizado do Under Floripa.' => 'Custom lightweight theme for Under Floripa.',

		// functions.php: menus and sidebar.
		'Menu principal'                       => 'Main menu',
		'Menu do rodapé'                       => 'Footer menu',
		'Barra lateral principal'              => 'Main sidebar',
		'Barra lateral à direita do conteúdo.' => 'Sidebar to the right of the content.',

		// inc/acf-options.php and inc/admin-notices.php.
		'Configurações do site' => 'Site settings',
		'Plugins recomendados:' => 'Recommended plugins:',

		// Widgets: inc/cta-widget.php and inc/latest-posts-widget.php.
		'UF: Chamada com botão'    => 'UF: Call to action',
		'Título, texto curto e um botão (por exemplo, para o grupo do WhatsApp).' => 'A heading, a short text and a button (for example, for the WhatsApp group).',
		'Título'                   => 'Heading',
		'Texto'                    => 'Text',
		'Texto do botão'           => 'Button text',
		'Link do botão'            => 'Button link',
		'Abrir o link em nova aba' => 'Open the link in a new tab',
		'UF: Últimas publicações'  => 'UF: Latest posts',
		'Mostra os 5 posts mais recentes com miniatura, categoria e título.' => 'Shows the 5 latest posts with thumbnail, category and title.',

		// Blocks: inc/gutenberg-blocks.php and template-parts/blocks/.
		'Resenha de álbum' => 'Album review',
		'Ficha do álbum com a nota, para resenhas.' => 'Album details with the score, for reviews.',
		'Preencha os detalhes do álbum na barra lateral.' => 'Fill in the album details in the sidebar.',
		'Autores atuais'   => 'Current writers',
		'Caixas de autor de quem publicou nos últimos 12 meses.' => 'Author boxes for everyone who published in the last 12 months.',
		'Nenhum autor publicou nos últimos 12 meses.' => 'No author has published in the last 12 months.',

		// Genres: inc/album-reviews.php.
		'Gêneros'                        => 'Genres',
		'Gênero'                         => 'Genre',
		'Buscar gêneros'                 => 'Search genres',
		'Todos os gêneros'               => 'All genres',
		'Editar gênero'                  => 'Edit genre',
		'Atualizar gênero'               => 'Update genre',
		'Adicionar novo gênero'          => 'Add new genre',
		'Nome do novo gênero'            => 'New genre name',
		'Nenhum gênero encontrado.'      => 'No genres found.',
		'Gêneros musicais das resenhas.' => 'Music genres for reviews.',

		// "Destaques" box: inc/trending.php. The section keeps its name, as on the home page.
		'Fixar em Destaques por %d dias' => 'Pin to Destaques for %d days',
		'Fixado até %s.'                 => 'Pinned until %s.',
		"pin end date format\4d/m/Y H:i" => 'M j, Y, g:i a',
		'Destaques mostra os posts mais lidos dos últimos %1$d dias. Fixe só o que precisa aparecer já (no máximo %2$d posts fixados de cada vez).' => 'Destaques shows the most-read posts of the last %1$d days. Pin only what needs to show right away (at most %2$d pinned posts at a time).',
		'Visualizações nos últimos %1$d dias: %2$d' => 'Views in the last %1$d days: %2$d',

		// Album review fields: acf-json/group_67ddda74ba926.json.
		'Nome do Artista'   => 'Artist name',
		'Banda ou artista, como deve aparecer no título. Ex.: King Buffalo.' => 'Band or artist, as it should appear in the title. E.g. King Buffalo.',
		'Nome do Álbum'     => 'Album name',
		'Nome do álbum ou EP, sem aspas nem itálico. Ex.: Doomsayer.' => 'Album or EP name, without quotes or italics. E.g. Doomsayer.',
		'Ano de Lançamento' => 'Release year',
		'Quatro dígitos. Ex.: 2026. O título da resenha é gerado como "Artista – Álbum (Ano)".' => 'Four digits. E.g. 2026. The review title is generated as "Artist – Album (Year)".',
		'Gravadora'         => 'Record label',
		'Deixe em branco se não souber. Ex.: Independente.' => 'Leave blank if you don\'t know. E.g. Independente.',
		'Nota'              => 'Score',
		'De 0 a 10, em passos de 0.1, com ponto (ex.: 9.1).' => 'From 0 to 10, in steps of 0.1, with a dot (e.g. 9.1).',
		'Resumo'            => 'Summary',
		'Frase curta exibida no bloco, abaixo da gravadora.' => 'Short sentence shown in the block, below the record label.',

		// Co-authors box: inc/coauthors.php, acf-json/group_6b47e1c0a2d31.json.
		'Coautores'                 => 'Co-authors',
		'Também assinam este texto' => 'Also signed by',
		'Só para textos com mais de um autor. O autor do post aparece primeiro; adicione aqui os outros, na ordem da assinatura.' => 'Only for stories with more than one author. The post\'s author comes first; add the others here, in byline order.',
	],
];
