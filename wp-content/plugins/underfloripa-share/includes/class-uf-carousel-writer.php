<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\BadRequestException;
use Anthropic\Core\Exceptions\NotFoundException;
use Anthropic\Core\Exceptions\OverloadedException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;
use GuzzleHttp\Client as GuzzleClient;

/**
 * Asks Claude for the short texts of a carousel, from the column's own words.
 * Uses the Revisor plugin's API key, model and SDK.
 *
 * The prompt is in Brazilian Portuguese on purpose: so are the texts.
 */
class UF_Carousel_Writer {

	/**
	 * Why Claude can't write the texts on this site, or an empty string.
	 */
	public static function setup_problem() {
		if ( ! class_exists( 'UF_Revisor_Settings' ) || ! class_exists( Client::class ) ) {
			return __( 'Para escrever os textos com o Claude, ative o plugin Revisor Under Floripa.', 'underfloripa-share' );
		}
		if ( '' === UF_Revisor_Settings::get_api_key() ) {
			return __( 'Falta a chave da API. Um administrador pode preencher em Configurações do site.', 'underfloripa-share' );
		}
		return '';
	}

	/**
	 * Writes the texts of a post's carousel.
	 *
	 * @param WP_Post $post Column, review or interview.
	 * @return array|WP_Error See write_singles(), write_review(), write_picks() and write_interview().
	 */
	public static function write( $post ) {
		$problem = self::setup_problem();
		if ( '' !== $problem ) {
			return self::error( $problem, 400 );
		}
		switch ( uf_carousel_get_type( $post ) ) {
			case 'review':
				return self::write_review( $post );
			case 'picks':
				return self::write_picks( $post );
			case 'interview':
				return self::write_interview( $post );
		}
		return self::write_singles( $post );
	}

	/**
	 * @param WP_Post $post Review.
	 * @return array|WP_Error [ 'caption', 'headline', 'text', 'names' (one per line), 'outside' => names the review doesn't mention ]
	 */
	private static function write_review( $post ) {
		$text = uf_carousel_review_get_text( $post );
		if ( '' === $text ) {
			return self::error( __( 'Esta resenha ainda não tem texto. Salve o post e tente de novo.', 'underfloripa-share' ), 400 );
		}
		$answer = self::call_claude( self::review_system_prompt(), self::review_user_prompt( $post, $text ), self::review_schema() );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$album = uf_carousel_review_get_album( $post );
		$names = uf_carousel_review_clean_names( implode( "\n", array_filter( (array) ( $answer['para_quem_curte'] ?? array() ), 'is_string' ) ) );
		return array(
			'caption'  => self::review_caption( $answer['legenda'] ?? '', (array) ( $answer['hashtags'] ?? array() ), $album['artist'], $album['album'] ),
			'headline' => self::clean( $answer['chamada'] ?? '' ),
			'text'     => self::clean( $answer['texto'] ?? '' ),
			'names'    => $names,
			'outside'  => '' === $names ? array() : uf_carousel_review_get_outside_names( explode( "\n", $names ), $text ),
		);
	}

	/**
	 * @param WP_Post $post Column.
	 * @return array|WP_Error [ 'subtitle' => string, 'caption' => string, 'items' => [ [ 'source', 'artist', 'song', 'text' ] ] ]
	 */
	private static function write_singles( $post ) {
		$singles = uf_carousel_parse_items( $post->post_content );
		if ( ! $singles ) {
			return self::error( __( 'Não encontrei singles neste post. Cada um precisa de um texto seguido do player do Spotify ou do YouTube. Salve o post e tente de novo.', 'underfloripa-share' ), 400 );
		}

		$answer = self::call_claude( self::system_prompt(), self::user_prompt( $post, $singles ), self::schema() );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		$by_number = array();
		foreach ( (array) ( $answer['singles'] ?? array() ) as $single ) {
			if ( is_array( $single ) ) {
				$by_number[ (int) ( $single['numero'] ?? 0 ) ] = $single;
			}
		}
		$items = array();
		foreach ( $singles as $i => $single ) {
			$written = $by_number[ $i + 1 ] ?? array();
			$items[] = array(
				'source' => $single['source'],
				'artist' => self::clean( $written['artista'] ?? '' ) ?: $single['artist'],
				'song'   => self::clean( $written['musica'] ?? '' ) ?: $single['song'],
				'text'   => self::clean( $written['texto'] ?? '' ),
			);
		}
		return array(
			'subtitle' => self::clean( $answer['subtitulo'] ?? '' ),
			'caption'  => self::caption( $answer['legenda'] ?? '', (array) ( $answer['hashtags'] ?? array() ) ),
			'items'    => $items,
		);
	}

	/**
	 * @param WP_Post $post Indispensáveis column.
	 * @return array|WP_Error [ 'subtitle', 'caption', 'tag', 'items' => [ [ 'source', 'artist', 'album', 'year', 'label', 'text', 'altered' => whether the text is more than a cut of the guest's words ] ] ]
	 */
	private static function write_picks( $post ) {
		$discs = uf_carousel_picks_parse( $post->post_content );
		if ( ! $discs ) {
			return self::error( __( 'Não encontrei discos neste post. Cada um precisa de um título, um texto e o player do Spotify ou do YouTube. Salve o post e tente de novo.', 'underfloripa-share' ), 400 );
		}
		$answer = self::call_claude( self::picks_system_prompt(), self::picks_user_prompt( $post, $discs ), self::picks_schema() );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		$by_number = array();
		foreach ( (array) ( $answer['discos'] ?? array() ) as $disc ) {
			if ( is_array( $disc ) ) {
				$by_number[ (int) ( $disc['numero'] ?? 0 ) ] = $disc;
			}
		}
		$items = array();
		foreach ( $discs as $i => $disc ) {
			$written = $by_number[ $i + 1 ] ?? array();
			$body    = trim( (string) preg_replace( '/\s+/u', ' ', $disc['body'] ) );
			// These are somebody's words, so a quote that already fits is never rewritten.
			$text    = mb_strlen( $body ) <= UF_CAROUSEL_PICKS_QUOTE ? $body : self::clean( $written['fala'] ?? '' );
			$year    = self::clean( $written['ano'] ?? '' );
			$items[] = array(
				'source'  => $disc['source'],
				'artist'  => self::clean( $written['artista'] ?? '' ) ?: $disc['artist'],
				'album'   => self::clean( $written['disco'] ?? '' ) ?: $disc['album'],
				'year'    => preg_match( '/^\d{4}$/', $year ) ? $year : '',
				'label'   => self::clean( $written['gravadora'] ?? '' ),
				'text'    => $text,
				'altered' => ! uf_carousel_picks_is_cut( $text, $body ),
			);
		}
		$guest = uf_carousel_picks_get_guest( $post );
		return array(
			'subtitle' => self::clean( $answer['subtitulo'] ?? '' ),
			'caption'  => self::caption(
				$answer['legenda'] ?? '',
				(array) ( $answer['hashtags'] ?? array() ),
				array( 'DiscosIndispensáveis' ),
				array( 'MúsicaIndependente', 'Discos', 'Música' ),
				'IlhaDeserta'
			),
			'tag'      => uf_carousel_picks_get_tag( self::clean( $answer['apelido'] ?? '' ) ?: $guest['guest'], $guest['group'] ),
			'items'    => $items,
		);
	}

	/**
	 * @param WP_Post $post Interview.
	 * @return array|WP_Error [ 'artist', 'headline', 'intro', 'closing', 'caption', 'items' => [ [ 'quote', 'text', 'altered' => whether the quote is not in the interview word for word ] ] ]
	 */
	private static function write_interview( $post ) {
		$text = uf_carousel_review_get_text( $post );
		if ( '' === $text ) {
			return self::error( __( 'Esta entrevista ainda não tem texto. Salve o post e tente de novo.', 'underfloripa-share' ), 400 );
		}
		$answer = self::call_claude( self::interview_system_prompt(), self::interview_user_prompt( $post, $text ), self::interview_schema() );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		$items = array();
		foreach ( array_slice( (array) ( $answer['falas'] ?? array() ), 0, UF_CAROUSEL_INTERVIEW_QUOTES ) as $written ) {
			$quote   = (string) preg_replace( '/^[\s"“”]+|[\s"“”]+$/u', '', self::clean( $written['fala'] ?? '' ) );
			$items[] = array(
				'quote'   => $quote,
				'text'    => self::clean( $written['texto'] ?? '' ),
				'altered' => ! uf_carousel_interview_has_quote( $quote, $text ),
			);
		}
		$artist = self::clean( $answer['artista'] ?? '' ) ?: uf_carousel_interview_get_subject( $post )['artist'];
		return array(
			'artist'   => $artist,
			'headline' => self::clean( $answer['chamada'] ?? '' ),
			'intro'    => self::clean( $answer['abertura'] ?? '' ),
			'closing'  => self::clean( $answer['encerramento'] ?? '' ),
			'caption'  => self::interview_caption( $answer['legenda'] ?? '', (array) ( $answer['hashtags'] ?? array() ), $artist ),
			'items'    => $items,
		);
	}

	private static function clean( $text ) {
		return trim( sanitize_textarea_field( is_string( $text ) ? $text : '' ) );
	}

	/**
	 * Caption with exactly five hashtags on its last line, whatever the model sent:
	 * the fixed ones first and last, if any, and the model's between them.
	 *
	 * @param mixed    $text     Caption.
	 * @param array    $hashtags Hashtags picked by the model.
	 * @param string[] $first    Hashtags that always come first.
	 * @param string[] $usual    Hashtags that complete the list when some are missing.
	 * @param string   $last     Hashtag that always comes last, or an empty string.
	 * @return string
	 */
	public static function caption( $text, array $hashtags, array $first = array( 'SinglesSingulares' ), array $usual = array( 'MúsicaIndependente', 'RockNacional', 'IndieBrasil' ), $last = 'UnderFloripa' ) {
		// Hashtags belong only on the last line, so any in the text go.
		$text = preg_replace( '/[ \t]*#[\p{L}\p{N}_]+/u', '', self::clean( $text ) );
		$text = trim( preg_replace( '/\n{3,}/', "\n\n", $text ) );
		if ( '' === $text ) {
			return '';
		}
		$lower = static function ( $tag ) {
			return function_exists( 'mb_strtolower' ) ? mb_strtolower( $tag, 'UTF-8' ) : strtolower( $tag );
		};
		$tags  = array();
		$room  = '' === $last ? 5 : 4;
		foreach ( array_merge( $first, $hashtags, $usual ) as $tag ) {
			$tag = self::hashtag( $tag );
			$key = $lower( $tag );
			if ( '' !== $key && $lower( $last ) !== $key && ! isset( $tags[ $key ] ) && count( $tags ) < $room ) {
				$tags[ $key ] = '#' . $tag;
			}
		}
		return $text . "\n\n" . implode( ' ', $tags ) . ( '' !== $last ? ' #' . $last : '' );
	}

	/**
	 * Caption of a review, in the format of Alexandre's posts: "Resenha | Artist – Album",
	 * the model's text, the invitation to read it on the site and the hashtags.
	 *
	 * @param mixed  $text     The model's text.
	 * @param array  $hashtags Hashtags picked by the model.
	 * @param string $artist   Artist.
	 * @param string $album    Album.
	 * @return string
	 */
	public static function review_caption( $text, array $hashtags, $artist, $album ) {
		$text = self::clean( $text );
		if ( '' === $text ) {
			return '';
		}
		$album = (string) preg_replace( '/\s+EP$/u', '', $album );
		$names = implode( ' – ', array_filter( array( $artist, $album ), 'strlen' ) );
		return self::caption(
			( '' !== $names ? 'Resenha | ' . $names . "\n\n" : '' ) . $text . "\n\nLeia a resenha completa no site.\nO link tá na bio.",
			$hashtags,
			// A very long name makes a hashtag nobody reads.
			array_filter(
				array( $artist, $album ),
				static function ( $name ) {
					return mb_strlen( self::hashtag( $name ) ) <= 30;
				}
			),
			array( 'Resenha', 'NovaMúsica', 'Disco', 'Música' )
		);
	}

	/**
	 * Caption of an interview, in the format of Alexandre's posts: the model's text,
	 * the invitation to read it on the site and the hashtags, the interviewee's first.
	 *
	 * @param mixed  $text     The model's text.
	 * @param array  $hashtags Hashtags picked by the model.
	 * @param string $artist   Interviewee.
	 * @return string
	 */
	public static function interview_caption( $text, array $hashtags, $artist ) {
		$text = self::clean( $text );
		if ( '' === $text ) {
			return '';
		}
		// Several people, or a very long name, make a hashtag nobody reads.
		$first = false === strpos( $artist, ',' ) && mb_strlen( self::hashtag( $artist ) ) <= 30 ? array( $artist ) : array();
		return self::caption(
			$text . "\n\nLeia a entrevista completa no site.\nO link tá na bio.",
			$hashtags,
			$first,
			array( 'Entrevista', 'Música', 'UnderFloripa', 'Shows', 'MúsicaAoVivo' ),
			''
		);
	}

	/**
	 * A name as a hashtag, without the #: "Um Para Infinito" becomes "UmParaInfinito".
	 *
	 * @param mixed $name Name.
	 * @return string Empty when there is no letter in it: Instagram ignores those.
	 */
	private static function hashtag( $name ) {
		// Dots and apostrophes don't separate words: "D.C.", "Nature's".
		$name  = preg_replace( '/[.\'’]+/u', '', is_string( $name ) ? $name : '' );
		$words = preg_split( '/[^\p{L}\p{N}_]+/u', (string) $name, -1, PREG_SPLIT_NO_EMPTY );
		$tag   = '';
		foreach ( (array) $words as $word ) {
			$tag .= mb_strtoupper( mb_substr( $word, 0, 1 ) ) . mb_substr( $word, 1 );
		}
		return preg_match( '/\p{L}/u', $tag ) ? $tag : '';
	}

	private static function error( $message, $status ) {
		return new WP_Error( 'uf_carousel_writer', $message, array( 'status' => $status ) );
	}

	private static function call_claude( $system, $user, array $schema ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 200 ); // phpcs:ignore -- writing the texts can take up to a minute.
		}

		$model  = (string) UF_Revisor_Settings::get( 'model' );
		$client = new Client(
			apiKey: UF_Revisor_Settings::get_api_key(),
			requestOptions: array(
				'transporter' => new GuzzleClient( array( 'timeout' => 170.0 ) ),
				'maxRetries'  => 1,
			),
			openTelemetry: false,
		);

		try {
			$message = $client->beta->messages->create(
				model: $model,
				maxTokens: 16000,
				system: $system,
				messages: array(
					array( 'role' => 'user', 'content' => $user ),
				),
				outputConfig: array(
					'effort' => 'medium',
					'format' => array(
						'type'   => 'json_schema',
						'schema' => $schema,
					),
				),
				// If the model declines for policy reasons, the API retries on a substitute model.
				fallbacks: 'default',
				betas: array( 'server-side-fallback-2026-07-01' ),
			);
		} catch ( AuthenticationException $e ) {
			return self::error( __( 'A chave da API foi recusada. Um administrador pode conferir em Configurações do site.', 'underfloripa-share' ), 502 );
		} catch ( PermissionDeniedException $e ) {
			return self::error( __( 'A chave da API não tem permissão para usar este modelo.', 'underfloripa-share' ), 502 );
		} catch ( NotFoundException $e ) {
			return self::error( sprintf( __( 'Modelo "%s" não encontrado. Confira o nome nas configurações do Revisor.', 'underfloripa-share' ), $model ), 502 );
		} catch ( RateLimitException $e ) {
			return self::error( __( 'Limite de uso da API atingido. Espere um minuto e tente de novo.', 'underfloripa-share' ), 429 );
		} catch ( OverloadedException $e ) {
			return self::error( __( 'A API está sobrecarregada no momento. Tente de novo em alguns minutos.', 'underfloripa-share' ), 503 );
		} catch ( BadRequestException $e ) {
			return self::error( sprintf( __( 'A API recusou o pedido: %s', 'underfloripa-share' ), $e->getMessage() ), 502 );
		} catch ( APIStatusException $e ) {
			return self::error( sprintf( __( 'Erro da API (%1$s): %2$s', 'underfloripa-share' ), $e->status ?? '?', $e->getMessage() ), 502 );
		} catch ( APIConnectionException $e ) {
			return self::error( __( 'Não foi possível conectar à API (tempo esgotado ou rede). Tente de novo.', 'underfloripa-share' ), 504 );
		} catch ( \Throwable $e ) {
			return self::error( sprintf( __( 'Erro inesperado: %s', 'underfloripa-share' ), $e->getMessage() ), 500 );
		}

		if ( 'end_turn' === $message->stopReason ) {
			foreach ( $message->content as $block ) {
				if ( 'text' === $block->type ) {
					$json = json_decode( $block->text, true );
					if ( is_array( $json ) ) {
						return $json;
					}
				}
			}
		}
		if ( 'refusal' === $message->stopReason ) {
			return self::error( __( 'O modelo se recusou a escrever sobre este texto.', 'underfloripa-share' ), 422 );
		}
		return self::error( __( 'Não consegui ler a resposta do modelo. Tente de novo.', 'underfloripa-share' ), 502 );
	}

	public static function schema() {
		$string = array( 'type' => 'string' );
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'subtitulo' => $string,
				'singles'   => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'properties'           => array(
							'numero'  => array( 'type' => 'integer' ),
							'artista' => $string,
							'musica'  => $string,
							'texto'   => $string,
						),
						'required'             => array( 'numero', 'artista', 'musica', 'texto' ),
						'additionalProperties' => false,
					),
				),
				'legenda'   => $string,
				'hashtags'  => array( 'type' => 'array', 'items' => $string ),
			),
			'required'             => array( 'subtitulo', 'singles', 'legenda', 'hashtags' ),
			'additionalProperties' => false,
		);
	}

	public static function picks_schema() {
		$string = array( 'type' => 'string' );
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'apelido'   => $string,
				'subtitulo' => $string,
				'discos'    => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'properties'           => array(
							'numero'    => array( 'type' => 'integer' ),
							'artista'   => $string,
							'disco'     => $string,
							'ano'       => $string,
							'gravadora' => $string,
							'fala'      => $string,
						),
						'required'             => array( 'numero', 'artista', 'disco', 'ano', 'gravadora', 'fala' ),
						'additionalProperties' => false,
					),
				),
				'legenda'   => $string,
				'hashtags'  => array( 'type' => 'array', 'items' => $string ),
			),
			'required'             => array( 'apelido', 'subtitulo', 'discos', 'legenda', 'hashtags' ),
			'additionalProperties' => false,
		);
	}

	public static function picks_system_prompt() {
		return <<<'PROMPT'
Você prepara os textos do carrossel de Instagram da "Indispensáveis", a coluna do Under Floripa, uma publicação brasileira sobre música, em que uma pessoa convidada escolhe os discos que levaria para uma ilha deserta. Você recebe a coluna já publicada e devolve textos curtos para os cards.

Regras gerais:
- Português do Brasil, texto puro, sem HTML, markdown ou emoji.
- Use só informações que estão na coluna. As únicas exceções são "ano" e "gravadora", explicados abaixo.
- Mantenha a grafia oficial dos nomes de artistas, bandas e discos. Se a coluna escreve um nome em minúsculas, como tapete tapete, mantenha.

"apelido": como a coluna chama a pessoa convidada depois de apresentá-la: o apelido, se houver (por exemplo, "Leozinho"), ou o nome artístico. Se a coluna usar só o nome completo ou o primeiro nome, devolva o nome completo do título. Sem o nome da banda.

"subtitulo" (capa do carrossel):
- Uma frase de até 85 caracteres dizendo quem escolheu os discos e o que essa pessoa faz, se a coluna disser.
- Exemplo: "Cinco discos indispensáveis escolhidos pelo Leozinho, sintetista da tapete tapete."
- Se a coluna não deixar claro o gênero da pessoa, escreva a frase sem artigo antes do nome: "escolhidos por".

"discos": um item para cada disco recebido, com o mesmo "numero".
- "artista" e "disco": alguns títulos vêm como "Artista — Disco" e outros como "Disco — Artista". Use o texto e o que você sabe para pôr cada um no lugar certo.
- "ano": ano do lançamento original do disco, com quatro dígitos, e não o de uma reedição.
- "gravadora": selo ou gravadora do lançamento original, só o nome, curto. Exemplo: "Island Records".
- Se não tiver certeza do ano ou da gravadora, devolva uma string vazia. É muito melhor deixar em branco do que errar.
- "fala": as palavras da pessoa convidada sobre o disco, com no máximo 170 caracteres. É uma citação: você só pode cortar. Escolha as frases mais fortes e pessoais e tire o resto, mantendo a ordem e cada palavra como está, na primeira pessoa. Não troque, não acrescente e não resuma com palavras suas. Pode cortar um trecho do meio de uma frase se ela continuar correta e com o mesmo sentido. Sem aspas em volta e sem reticências nos cortes. Se a fala já tiver até 170 caracteres, devolva-a inteira.
- Exemplo. Original: "Pra mim, esse é o melhor álbum do universo Spinetta, com destaque para “A Estos Hombres Tristes”. A melancolia das letras associada a andamentos bem criativos não me deixa enjoar do álbum nunca." Fala: "Pra mim, esse é o melhor álbum do universo Spinetta. A melancolia das letras associada a andamentos bem criativos não me deixa enjoar do álbum nunca."

"legenda" (texto do post no Instagram): três ou quatro blocos separados por uma linha em branco, em texto corrido, sem listas, sem emoji e sem hashtags.
1. Duas ou três frases que criam uma cena divertida na ilha deserta a partir do clima da seleção e do que a pessoa disse sobre os discos, e põem essa pessoa dentro da cena, citada pelo nome. Pode abrir com uma pergunta ("E se…") ou com uma observação ("Tem gente que…"). Exagere na imaginação, não nos fatos.
2. Uma frase que começa com "Convidamos", com o nome da pessoa, o que ela faz e sua banda ou ligação com a cena, se a coluna disser, "para escolher cinco discos" (ou a quantidade recebida) e um final que retoma a brincadeira do primeiro bloco.
3. Opcional, quando os discos e as palavras da pessoa derem assunto: uma ou duas frases sobre o clima da seleção, com os artistas citados em texto corrido e o que cada um traz, sem inventar o que a coluna não diz sobre a pessoa. Sem isso, pule este bloco.
4. Uma frase que convida a arrastar para ver as escolhas da pessoa e termina com uma pergunta para o leitor responder nos comentários, sobre os discos que levaria.
- Tom de conversa, com humor e um pouco de ironia, como nos exemplos. A publicação fala como "a gente". Não cite os títulos dos discos: eles estão nos cards. Não mande ler a coluna nem clicar no link da bio. Não use @ nem invente perfis: quem publica troca os nomes pelos perfis.
- Os exemplos mostram o tom e a estrutura. Os fatos vêm da coluna recebida, e a cena e as frases devem ser novas, não uma cópia com outros nomes.
- Exemplo sem o bloco 3:
"""
E se a ilha deserta não fosse exatamente deserta, mas o cenário de uma viagem psicodélica sem volta? Entre alucinações, pistas de dança imaginárias e pores do sol que parecem durar uma eternidade, Carlos, o Verdadeiro já tem a trilha sonora para atravessar essa experiência — mesmo que encontre uma planta meio suspeita pelo caminho.

Convidamos Carlos, o Verdadeiro, músico, produtor e feat. dos shows da tapete tapete, para escolher cinco discos que não poderiam ficar de fora dessa aventura/roubada.

Arraste para conferir as escolhas do Carlos, o Verdadeiro, e conta pra gente: quais cinco discos você salvaria antes de ser abandonado numa ilha deserta?
"""
- Exemplo com o bloco 3:
"""
Tem gente que escolheria cinco discos para espantar a solidão de uma ilha deserta. Outros prefeririam uma trilha sonora para mergulhar de cabeça nela. Pelo visto, Leozinho pertence ao segundo grupo.

Convidamos Leozinho, que pilota os sintetizadores da tapete tapete, para escolher cinco discos que não poderiam ficar de fora dessa aventura/roubada.

Na mala sonora, temos a melancolia argentina do Almendra, o isolamento eletrônico do Portishead, as viagens instrumentais de Arthur Verocai, as experimentações do Radiohead e as atmosferas sombrias do Joy Division. Tem sintetizador para criar outros mundos, música para fugir da ilha e discos que parecem acompanhar uma vida inteira.

Arraste para conferir as escolhas do Leozinho e conta pra gente: quais cinco discos você salvaria antes de ser abandonado numa ilha deserta?
"""

"hashtags": três hashtags, sem o #, com acentos e iniciais maiúsculas: primeiro a banda da pessoa convidada ou aquela a que a coluna a liga (sem nenhuma, o nome artístico), depois a cena ou o gênero e a origem dela, se a coluna disser. Exemplo: "TapeteTapete", "MúsicaIndependente", "CenaCatarinense". Não inclua DiscosIndispensáveis nem IlhaDeserta, que entram sozinhas.
PROMPT;
	}

	public static function picks_user_prompt( $post, array $discs ) {
		$parts = array( '<titulo>' . uf_share_plain_text( get_the_title( $post ) ) . '</titulo>' );
		if ( '' !== $discs[0]['intro'] ) {
			$parts[] = '<introducao>' . $discs[0]['intro'] . '</introducao>';
		}
		foreach ( $discs as $i => $disc ) {
			$parts[] = '<disco numero="' . ( $i + 1 ) . '">' . "\n" . trim( $disc['line'] . "\n" . $disc['body'] ) . "\n</disco>";
		}
		$parts[] = 'Escreva os textos do carrossel desta coluna, com ' . count( $discs ) . ' discos.';
		return implode( "\n\n", $parts );
	}

	public static function interview_schema() {
		$string = array( 'type' => 'string' );
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'artista'      => $string,
				'chamada'      => $string,
				'abertura'     => $string,
				'falas'        => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'properties'           => array(
							'fala'  => $string,
							'texto' => $string,
						),
						'required'             => array( 'fala', 'texto' ),
						'additionalProperties' => false,
					),
				),
				'encerramento' => $string,
				'legenda'      => $string,
				'hashtags'     => array( 'type' => 'array', 'items' => $string ),
			),
			'required'             => array( 'artista', 'chamada', 'abertura', 'falas', 'encerramento', 'legenda', 'hashtags' ),
			'additionalProperties' => false,
		);
	}

	public static function interview_system_prompt() {
		return <<<'PROMPT'
Você escreve os textos do carrossel de Instagram das entrevistas do Under Floripa, uma publicação brasileira sobre música. Você recebe a entrevista já publicada e devolve textos curtos para os cards, que dão vontade de ler a conversa inteira.

Regras gerais:
- Português do Brasil, texto puro, sem HTML, markdown ou emoji.
- Use só informações que estão na entrevista. Não acrescente fatos, datas, gêneros nem opiniões, e não exagere o que a pessoa disse.
- Escreva em terceira pessoa. A única exceção é "fala", que é uma citação.
- Se a entrevista não deixar claro o gênero da pessoa, escreva sem marcá-lo.
- Tom direto e caloroso. Evite clichês de divulgação ("imperdível", "não perca"). Trate com respeito temas como racismo, luto e violência, sem sensacionalismo.
- Corrija erros de português, menos em "fala", e mantenha a grafia oficial dos nomes de artistas, discos e músicas.

"artista" (título dos cards): nome de quem foi entrevistado, pessoa ou banda, como o público conhece, sem cidade nem estado. Se forem várias pessoas, separe com vírgulas e "e". Se a pessoa fala por uma banda, use o nome que o título destaca.

"chamada" (primeiro card): uma frase de impacto de até 40 caracteres, sem ponto final e sem o nome da pessoa. Se o título da entrevista já trouxer uma, aproveite. Exemplo, do título "Stefanie: luta de décadas e respostas afiadas!": "Luta de décadas, respostas afiadas".

"abertura" (primeiro card): uma frase de 90 a 140 caracteres que apresenta a pessoa e o que marca sua trajetória, com o nome dela. Exemplo: "Com mais de duas décadas no rap nacional, Stefanie construiu uma trajetória marcada pela resistência e pela força de suas experiências."

"falas": exatamente dois itens, na ordem em que aparecem na entrevista e sobre assuntos diferentes.
- "fala": de 25 a 90 caracteres, copiados da entrevista palavra por palavra, em um trecho seguido, sem cortar nada no meio, corrigir nem juntar frases. Tem que ser dita pela pessoa entrevistada, nunca por quem entrevista nem pelo texto da matéria. Escolha frases fortes, que se entendem sozinhas e não distorcem o que a pessoa quis dizer. As que a matéria destaca em intertítulos costumam ser boas. Sem aspas em volta.
- "texto": de 90 a 170 caracteres, em uma ou duas frases, com o contexto da fala: do que a pessoa estava falando e por que importa. Não repita a fala. Se houver mais de uma pessoa entrevistada, diga quem falou.
- Exemplo. Fala: "O hip hop é muito forte, o hip hop é muito poderoso." Texto: "Para Stefanie, o rap carrega um poder transformador: provocar reflexão, questionar estruturas e abrir espaço para novas perspectivas."
- Exemplo. Fala: "Não… não vai ser desconfortável pra gente. Eu sei meu valor, sei minha história." Texto: "Em “Desconforto”, Stefanie transforma uma experiência de racismo vivida ainda na infância em uma música sobre identidade e autoestima."

"encerramento" (último card, embaixo de "Quer saber mais?"): uma frase de 130 a 220 caracteres com os assuntos da conversa, para quem quer ler tudo. Exemplo: "Stefanie fala sobre sua trajetória no rap, as referências que moldaram sua carreira e as histórias por trás de BUNMI em uma conversa sobre música, identidade, racismo, maternidade e o poder transformador da arte."

"legenda" (texto do post no Instagram): dois parágrafos separados por uma linha em branco, em texto corrido, sem listas, sem emoji e sem hashtags. O convite para ler no site e as hashtags entram sozinhos: não os escreva.
1. Duas frases: uma que apresenta a trajetória da pessoa e o que está em jogo nela, e outra com o nome da pessoa e os assuntos de que ela fala.
2. Uma ou duas frases sobre um disco, música, show ou história da conversa que dê vontade de ler. Nomes de músicas entre aspas.
- A publicação fala como "a gente". Não use @ nem invente perfis: quem publica troca os nomes pelos perfis. Não copie as frases dos cards.
- O exemplo mostra o tom e a estrutura. Os fatos vêm da entrevista recebida, e as frases devem ser novas, não uma cópia com outros nomes.
- Exemplo:
"""
Mais de duas décadas de rap, experiências transformadas em música e uma trajetória construída na contramão de muitos dos lugares que ainda tentam limitar a arte feita por mulheres negras. Stefanie fala sobre o poder transformador do hip hop, racismo, maternidade, consciência racial e as referências que ajudaram a formar sua trajetória.

A rapper também revisita as histórias por trás de BUNMI, seu primeiro álbum solo, e de faixas como “Desconforto”, em que transforma uma experiência vivida na infância em uma mensagem de identidade e autoestima.
"""

"hashtags": cinco hashtags, da mais para a menos importante, sem o #, com acentos e iniciais maiúsculas: primeiro o disco, projeto ou festival de que a conversa trata, se houver, depois o gênero musical e a origem do artista. Exemplo: "BUNMI", "RapNacional", "HipHop", "MúsicaBrasileira", "RapFeminino". Não inclua o nome de quem foi entrevistado, que entra sozinho, a não ser que sejam várias pessoas.
PROMPT;
	}

	public static function interview_user_prompt( $post, $text ) {
		$parts = array( '<titulo>' . uf_share_plain_text( get_the_title( $post ) ) . '</titulo>' );
		if ( '' !== trim( $post->post_excerpt ) ) {
			$parts[] = '<resumo>' . uf_share_plain_text( $post->post_excerpt ) . '</resumo>';
		}
		$parts[] = "<entrevista>\n" . $text . "\n</entrevista>";
		$parts[] = 'Escreva os textos do carrossel desta entrevista.';
		return implode( "\n\n", $parts );
	}

	public static function review_schema() {
		$string = array( 'type' => 'string' );
		$list   = array( 'type' => 'array', 'items' => $string );
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'chamada'         => $string,
				'texto'           => $string,
				'para_quem_curte' => $list,
				'legenda'         => $string,
				'hashtags'        => $list,
			),
			'required'             => array( 'chamada', 'texto', 'para_quem_curte', 'legenda', 'hashtags' ),
			'additionalProperties' => false,
		);
	}

	public static function review_system_prompt() {
		return <<<'PROMPT'
Você escreve os textos do carrossel de Instagram das resenhas de discos do Under Floripa, uma publicação brasileira sobre música. Você recebe a resenha já escrita e devolve textos curtos para os cards. A opinião é de quem assina a resenha: você condensa o que essa pessoa disse, com a mesma energia, sem inventar nem suavizar as críticas.

Regras gerais:
- Português do Brasil, texto puro, sem HTML, markdown ou emoji.
- Use só informações e opiniões que estão na resenha. A única exceção é "para_quem_curte", explicada abaixo.
- Nos cards, escreva em terceira pessoa ou de forma impessoal, mesmo quando a resenha usa "eu".
- Tom direto, caloroso, de quem indica música para um amigo. Evite clichês de divulgação ("imperdível", "não perca").
- Corrija erros de português da resenha, mas mantenha a grafia oficial dos nomes de artistas, discos e músicas.

"chamada" (título do segundo card):
- Uma frase de impacto que resume o disco, com no máximo 32 caracteres, terminada em ponto. Não use o nome do artista nem do disco.
- Exemplo: "Punk pra encarar o caos."

"texto" (segundo card):
- De 220 a 330 caracteres, em duas ou três frases: como o disco soa, do que ele fala e o que fica dele. Não dê a nota e não repita a chamada.
- Exemplo: "Entre riffs frenéticos, melodias mais elaboradas e letras que acertam em cheio as contradições do nosso tempo, o quarteto português transforma o terror cotidiano em música. Mas, no meio de tanta revolta, também há espaço para encontrar alento e lembrar que ninguém precisa enfrentar tudo sozinho."

"para_quem_curte" (terceiro card):
- Cinco nomes de artistas ou bandas, só o nome, para quem gosta deles descobrir este disco.
- Comece pelos que a resenha cita como influência ou semelhança. Não use os que ela cita por contraste, nem o próprio artista, seus integrantes ou os projetos deles.
- Se faltarem nomes, complete com artistas reais e conhecidos de som muito próximo ao que a resenha descreve. Se não tiver certeza de que um nome existe e combina, deixe a lista menor.

"legenda" (texto do post no Instagram): dois parágrafos separados por uma linha em branco, em texto corrido, sem listas, sem emoji e sem hashtags. O título, o convite para ler no site e as hashtags entram sozinhos: não os escreva.
1. Duas ou três frases que puxam o leitor pelo lado humano da resenha: quem escreveu, citado pelo nome que está em <autor>, e a relação dessa pessoa com o artista, a expectativa ou o dilema que a resenha conta. Se a resenha não contar nada disso, abra com o que torna o disco curioso. Cite o artista.
2. De três a cinco frases sobre o disco, citando o nome dele: de onde vem o som, o que se ouve, o que funciona e o que não funciona, com a mesma avaliação da resenha. Termine com uma faixa ou um momento que dê vontade de ouvir. Nomes de músicas entre aspas.
- Tom de conversa, com humor e opinião, como no exemplo. A publicação fala como "a gente". Não dê a nota, não use @ nem invente perfis e não copie as frases do "texto".
- O exemplo mostra o tom e a estrutura. Os fatos vêm da resenha recebida, e as frases devem ser novas, não uma cópia com outros nomes.
- Exemplo (resenha de Alexandre Vickers sobre Corcel, de Carmino):
"""
A gente costuma dizer que faz resenha, não release. Mas o bardo Alexandre Vickers confessa que escrever sobre artistas de quem gosta muito é sempre um exercício delicado. Desta vez, ele encarou o desafio com o novo EP de Carmino.

Em Corcel, o músico mantém os pés no indie pop, mas olha para os anos 80 em busca de novas referências. Guitarras carregadas de chorus, teclados expansivos, paredes de som e melodias dançantes convivem com momentos de melancolia e experimentação. Não é perfeito, mas é um passo adiante. E, depois de ouvir "Castelo no Céu", fica difícil não querer descobrir como essas músicas vão soar ao vivo.
"""

"hashtags": quatro hashtags, da mais para a menos importante, sem o #, com acentos e iniciais maiúsculas: primeiro o gênero principal do disco, depois a origem do artista, depois outros gêneros. Exemplo: "IndiePop", "MúsicaBrasileira", "SynthPop", "DreamPop". Não inclua o artista, o disco nem UnderFloripa, que entram sozinhos.
PROMPT;
	}

	public static function review_user_prompt( $post, $text ) {
		$album = uf_carousel_review_get_album( $post );
		$parts = array( '<titulo>' . uf_share_plain_text( get_the_title( $post ) ) . '</titulo>' );
		foreach ( array( 'artista' => 'artist', 'disco' => 'album', 'ano' => 'year', 'gravadora' => 'label' ) as $tag => $key ) {
			if ( '' !== $album[ $key ] ) {
				$parts[] = "<$tag>" . $album[ $key ] . "</$tag>";
			}
		}
		$author = uf_share_plain_text( get_the_author_meta( 'display_name', (int) $post->post_author ) );
		if ( '' !== $author ) {
			$parts[] = '<autor>' . $author . '</autor>';
		}
		$parts[] = "<resenha>\n" . $text . "\n</resenha>";
		if ( '' !== $album['description'] ) {
			$parts[] = '<conclusao>' . $album['description'] . '</conclusao>';
		}
		$parts[] = 'Escreva os textos do carrossel desta resenha.';
		return implode( "\n\n", $parts );
	}

	public static function system_prompt() {
		return <<<'PROMPT'
Você escreve os textos do carrossel de Instagram da "Singles Singulares", a coluna de singles do Under Floripa, uma publicação brasileira sobre música. Você recebe a coluna já publicada e devolve textos curtos para os cards. A opinião é de quem assina a coluna: você condensa o que essa pessoa disse, com a mesma energia, sem inventar.

Regras gerais:
- Português do Brasil, texto puro, sem HTML, markdown ou emoji nos cards.
- Use só informações e opiniões que estão na coluna. Não acrescente fatos, gêneros, comparações, datas nem lugares.
- Escreva em terceira pessoa ou de forma impessoal, mesmo quando a coluna usa "eu".
- Tom direto, caloroso, de quem indica música para um amigo. Evite clichês de divulgação ("imperdível", "não perca").
- Corrija erros de português da coluna, mas mantenha a grafia oficial dos nomes de artistas e músicas.

"subtitulo" (capa do carrossel):
- Uma ou duas frases curtas que resumem a edição, com no máximo 110 caracteres no total. Se forem duas frases e a primeira tiver até 35 caracteres, separe-as com uma quebra de linha.
- Se citar a quantidade de lançamentos, conte os singles recebidos.
- Exemplo: "De Espírito Santo à Suécia.\nCinco lançamentos, estilos diferentes e muita música boa pra descobrir."

"singles": um item para cada single recebido, com o mesmo "numero".
- "artista": só o nome do artista ou da dupla/parceria, sem cidade, estado ou país. Alguns colunistas escrevem "Artista – Música" e outros "Música – Artista": use o texto para saber qual é qual. Se o título estiver todo em maiúsculas e o texto mostrar a grafia normal do nome, use a do texto.
- "musica": só o nome da faixa, sem aspas. Se o título listar várias faixas, escolha a que o texto destaca; se nenhuma se destacar, a primeira.
- "texto": de 120 a 230 caracteres, em uma a três frases, dizendo como a música soa e por que ouvir. Não comece repetindo o nome do artista e da música, que já aparecem logo acima no card.
- Exemplos de texto:
  "Rock direto e sem firulas: SOMAA e Rodrigo Lima juntam forças em uma parceria que ainda anuncia o novo álbum do vocalista do Dead Fish."
  "Folk rock, MPB, indie e ritmos brasileiros se encontram na voz limpa e cristalina de Julia Benford. A faixa mostra uma artista que sabe misturar referências sem perder sua própria identidade."

"legenda" (texto do post no Instagram): quatro blocos separados por uma linha em branco, em texto corrido, sem listas, sem emoji e sem hashtags.
1. Uma frase que apresenta a edição: de onde vêm os artistas, se a coluna disser, quantos lançamentos são e o que eles têm em comum ou de diferente.
2. Uma frase com os gêneros e climas que aparecem na coluna.
3. Uma frase com todos os artistas, na ordem dos cards e com os nomes escritos exatamente como em "artista", terminando com algo como "são os nomes da vez". Não use @ nem invente perfis: quem publica troca os nomes pelos perfis.
4. Um convite para ouvir, falando com o leitor ("você").
- Tom de conversa, com opinião e ritmo, como no exemplo. Não cite os nomes das músicas nem mande ler a coluna ou clicar no link da bio.
- O exemplo mostra o tom e a estrutura. Os fatos vêm da coluna recebida, e as frases devem ser novas, não uma cópia com outros nomes.
- Exemplo:
"""
Do Espírito Santo à Suécia, passando por São Paulo, Paraná e Santa Catarina, a nova edição da nossa coluna reúne cinco lançamentos que mostram como não existe um único caminho para fazer música boa.

Tem rock, indie, folk, MPB, misturas improváveis e artistas que estão só começando a mostrar do que são capazes.

SOMAA & Rodrigo Lima, Elephant Run, Julia Benford, RESP/3X/NIKO e Lóca são os nomes da vez.

Agora é com você: pare alguns minutos, dê o play e descubra qual desses sons vai parar na sua playlist.
"""

"hashtags": três hashtags que combinem com os gêneros e a origem dos artistas desta edição, sem o #, com acentos e iniciais maiúsculas. Exemplo: "MúsicaIndependente", "RockNacional", "IndieBrasil". Não inclua SinglesSingulares nem UnderFloripa, que entram sozinhas.
PROMPT;
	}

	public static function user_prompt( $post, array $singles ) {
		$parts = array(
			'<titulo>' . uf_share_plain_text( get_the_title( $post ) ) . '</titulo>',
		);
		$intro = uf_share_plain_text( $post->post_excerpt );
		if ( '' !== $intro ) {
			$parts[] = '<resumo>' . $intro . '</resumo>';
		}
		if ( '' !== $singles[0]['intro'] ) {
			$parts[] = '<introducao>' . $singles[0]['intro'] . '</introducao>';
		}
		foreach ( $singles as $i => $single ) {
			$parts[] = '<single numero="' . ( $i + 1 ) . '">' . "\n" . trim( $single['line'] . "\n" . $single['body'] ) . "\n</single>";
		}
		$parts[] = 'Escreva os textos do carrossel desta coluna, com ' . count( $singles ) . ' singles.';
		return implode( "\n\n", $parts );
	}
}
