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
	'domain'       => 'under-floripa-revisor',
	'language'     => 'en_US',
	'plural-forms' => 'nplurals=2; plural=(n != 1);',
	'messages'     => [
		// under-floripa-revisor.php.
		'Revisão de gramática e estilo da casa com IA (Claude), direto no editor de blocos. Sugere correções para você aceitar ou ignorar.' => 'Grammar and house style proofreading with AI (Claude), right in the block editor. Suggests corrections for you to accept or ignore.',
		'Revisor Under Floripa precisa de PHP 8.1 ou mais novo. Este servidor usa PHP %s. Peça à hospedagem para atualizar.' => 'Revisor Under Floripa needs PHP 8.1 or newer. This server runs PHP %s. Ask the host to update it.',
		'Revisor Under Floripa: faltam as dependências (pasta vendor). Instale pelo arquivo .zip ou rode "composer install --no-dev" na pasta do plugin.' => 'Revisor Under Floripa: the dependencies (vendor folder) are missing. Install from the .zip file or run "composer install --no-dev" in the plugin folder.',
		'Revisor Under Floripa ficou desativado porque as dependências (pasta vendor) não carregaram: %s' => 'Revisor Under Floripa was turned off because its dependencies (vendor folder) did not load: %s',
		'Configurações' => 'Settings',

		// includes/class-uf-revisor-settings.php.
		'Revisa ortografia, gramática, pontuação, acentuação e o estilo da casa usando o Claude. As sugestões aparecem no editor, no botão <strong>Revisar texto</strong>, e só entram no post se você aceitar.' => 'Checks spelling, grammar, punctuation, accents and house style with Claude. Suggestions show in the editor, under the <strong>Proofread</strong> button, and only go into the post if you accept them.',
		'Chave da API Anthropic' => 'Anthropic API key',
		'<strong>Usando a chave definida no wp-config.php</strong> (UNDER_FLORIPA_REVISOR_API_KEY).' => '<strong>Using the key set in wp-config.php</strong> (UNDER_FLORIPA_REVISOR_API_KEY).',
		'Salva: %s' => 'Saved: %s',
		'Apagar chave salva' => 'Delete the saved key',
		'Crie em <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener">platform.claude.com</a>. Deixe em branco para manter a chave atual.' => 'Create one at <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener">platform.claude.com</a>. Leave blank to keep the current key.',
		'Nenhuma chave salva.' => 'No key saved.',
		'Alterar em Configurações do site' => 'Change it in Site settings',
		'Modelo' => 'Model',
		'Padrão: <code>%s</code>. Outras opções: <code>claude-sonnet-5-5</code> (mais barato), <code>claude-haiku-5-5</code> (bem mais barato, menos cuidadoso).' => 'Default: <code>%s</code>. Other options: <code>claude-sonnet-5-5</code> (cheaper), <code>claude-haiku-5-5</code> (much cheaper, less careful).',
		'Esforço' => 'Effort',
		'Baixo (mais rápido)' => 'Low (faster)',
		'Médio (recomendado)' => 'Medium (recommended)',
		'Alto (mais cuidadoso, mais lento)' => 'High (more careful, slower)',
		'Estilo da casa' => 'House style',
		'Uma regra por linha. Apague tudo e salve para voltar ao padrão.' => 'One rule per line, in Portuguese. Delete everything and save to go back to the default.',
		'Quando faltar' => 'When missing',
		'Sugerir resumo (excerpt, usado como meta description) quando o post não tiver um' => 'Suggest an excerpt (used as the meta description) when the post has none',
		'Sugerir tags quando o post não tiver nenhuma' => 'Suggest tags when the post has none',
		'As sugestões aparecem no painel para você editar e aceitar. Nada é salvo sozinho.' => 'Suggestions show in the panel for you to edit and accept. Nothing is saved on its own.',
		'Salvar' => 'Save',

		// includes/class-uf-revisor-site-settings.php.
		'Claude (IA)' => 'Claude (AI)',
		'Usada em tudo o que usa o Claude no site, como a revisão de textos e a importação de eventos. Crie em <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener">platform.claude.com</a>. Deixe em branco para manter a chave atual.' => 'Used by everything on the site that runs on Claude, such as proofreading and the event import. Create one at <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener">platform.claude.com</a>. Leave blank to keep the current key.',
		'A chave da API começa com "sk-ant-". Deixe o campo em branco para manter a chave atual.' => 'The API key starts with "sk-ant-". Leave the field blank to keep the current key.',

		// includes/class-uf-revisor-rest.php and class-uf-revisor-reviewer.php.
		'Não há texto para revisar.' => 'There is no text to proofread.',
		'O texto é longo demais para uma revisão só.' => 'The text is too long for a single review.',
		'Nenhuma chave da API configurada. Um administrador pode preencher em Configurações do site.' => 'No API key set. An administrator can add it in Site settings.',
		'A chave da API foi recusada. Um administrador pode conferir em Configurações do site.' => 'The API key was refused. An administrator can check it in Site settings.',
		'A chave da API não tem permissão para usar este modelo.' => 'The API key is not allowed to use this model.',
		'Modelo "%s" não encontrado. Confira o nome do modelo nas configurações.' => 'Model "%s" not found. Check the model name in the settings.',
		'Limite de uso da API atingido. Espere um minuto e tente de novo.' => 'API usage limit reached. Wait a minute and try again.',
		'A API está sobrecarregada no momento. Tente de novo em alguns minutos.' => 'The API is overloaded right now. Try again in a few minutes.',
		'A API recusou o pedido: %s' => 'The API refused the request: %s',
		'Erro da API (%1$s): %2$s' => 'API error (%1$s): %2$s',
		'Não foi possível conectar à API (tempo esgotado ou rede). Tente de novo.' => 'Couldn\'t connect to the API (timeout or network). Try again.',
		'Erro inesperado: %s' => 'Unexpected error: %s',
		'O modelo se recusou a revisar este texto.' => 'The model refused to proofread this text.',
		'A resposta ficou longa demais. Tente revisar um texto menor.' => 'The answer was too long. Try a shorter text.',
		'Não consegui ler a resposta do modelo. Tente de novo.' => 'Couldn\'t read the model\'s answer. Try again.',

		// assets/editor.js.
		'Ortografia' => 'Spelling',
		'Gramática' => 'Grammar',
		'Pontuação' => 'Punctuation',
		'Acentuação' => 'Accents',
		'Título' => 'Title',
		'ver no texto' => 'see in the text',
		'Aceitar' => 'Accept',
		'Ignorar' => 'Ignore',
		'✓ Aplicada' => '✓ Applied',
		'Ignorada' => 'Ignored',
		'Não deu para aplicar: o trecho mudou desde a revisão.' => 'Couldn\'t apply it: the passage changed since the review.',
		'Linha fina' => 'Linha fina (standfirst)',
		'O primeiro título do post deve ser H2: é a linha fina, que complementa o título.' => 'The first heading of the post must be an H2: it is the linha fina, which complements the title.',
		'Notícias começam com a linha fina: um título H2 que complementa o título, sem negrito, sem itálico e sem caixa alta. Se o primeiro parágrafo já é a linha fina, transforme-o em H2.' => 'News posts open with the linha fina: an H2 heading that complements the title, with no bold, italics or all caps. If the first paragraph already is the linha fina, turn it into an H2.',
		'Notícias começam com a linha fina: um título H2 que complementa o título, sem negrito, sem itálico e sem caixa alta. Adicione um bloco de título H2 no início do post.' => 'News posts open with the linha fina: an H2 heading that complements the title, with no bold, italics or all caps. Add an H2 heading block at the start of the post.',
		'Transformar em H2' => 'Turn into H2',
		'✓ Agora é a linha fina (H2)' => '✓ Now it is the linha fina (H2)',
		'Não deu para aplicar: o bloco mudou desde a revisão.' => 'Couldn\'t apply it: the block changed since the review.',
		'Resumo (meta description)' => 'Excerpt (meta description)',
		'%1$d / %2$d caracteres: o Google pode cortar o final' => '%1$d / %2$d characters: Google may cut off the end',
		'%1$d / %2$d caracteres' => '%1$d / %2$d characters',
		'Usar como resumo' => 'Use as excerpt',
		'✓ Salvo no campo Resumo do post' => '✓ Saved in the post\'s Excerpt field',
		'Ignorado' => 'Ignored',
		'Tags sugeridas' => 'Suggested tags',
		'%s (nova)' => '%s (new)',
		'✓ Tags adicionadas ao post' => '✓ Tags added to the post',
		'Erro ao criar tags: %s' => 'Error creating tags: %s',
		'Ignoradas' => 'Ignored',
		'Não encontrei texto para revisar.' => 'No text found to proofread.',
		'Erro desconhecido.' => 'Unknown error.',
		'erro desconhecido' => 'unknown error',
		'Falta configurar a chave da API.' => 'The API key is not set.',
		'Abrir configurações' => 'Open settings',
		'Peça a um administrador.' => 'Ask an administrator.',
		'Revisa ortografia, gramática, pontuação, acentuação e o estilo da casa. Se faltar resumo ou tags, sugere também. Nada muda no post até você aceitar.' => 'Checks spelling, grammar, punctuation, accents and house style. If the excerpt or tags are missing, it suggests them too. Nothing changes in the post until you accept.',
		'Revisar de novo' => 'Proofread again',
		'Revisar texto' => 'Proofread',
		'Revisando… pode levar até um minuto.' => 'Proofreading… this can take up to a minute.',
		'Nenhuma correção encontrada. 🎸' => 'No corrections found. 🎸',
		'Aceitar todas' => 'Accept all',
		'Aceitou sem querer? Ctrl+Z (ou Cmd+Z) desfaz no editor.' => 'Accepted by mistake? Ctrl+Z (or Cmd+Z) undoes it in the editor.',
		'Adicionar %d tag' . "\0" . 'Adicionar %d tags' => 'Add %d tag' . "\0" . 'Add %d tags',
		'%d sugestão' . "\0" . '%d sugestões' => '%d suggestion' . "\0" . '%d suggestions',
		'%d pendente' . "\0" . '%d pendentes' => '%d pending' . "\0" . '%d pending',
	],
];
