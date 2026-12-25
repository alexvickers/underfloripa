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
 * Sends the post's text segments to Claude and returns a list of targeted corrections.
 *
 * The prompt is in Brazilian Portuguese on purpose: it describes Portuguese grammar and house style.
 */
class UF_Revisor_Reviewer {

	const CATEGORIES = array( 'ortografia', 'gramatica', 'pontuacao', 'acentuacao', 'estilo_casa' );

	/**
	 * @param array $segments List of [ 'id' => string, 'html' => string, 'kind' => 'title'|'block' ].
	 * @param array $extras  [ 'excerpt' => bool, 'tags' => bool, 'site_tags' => string[] ] What to generate besides the review.
	 * @return array|WP_Error [ 'corrections' => [...], 'excerpt' => string, 'tags' => [...], 'usage' => [...], 'model' => string ]
	 */
	public static function review( array $segments, array $extras = array() ) {
		$want_excerpt = ! empty( $extras['excerpt'] );
		$want_tags    = ! empty( $extras['tags'] );
		$site_tags    = $want_tags ? array_values( (array) ( $extras['site_tags'] ?? array() ) ) : array();
		$api_key = UF_Revisor_Settings::get_api_key();
		if ( '' === $api_key ) {
			return new WP_Error( 'uf_revisor_no_key', __( 'Nenhuma chave da API configurada. Um administrador pode preencher em Configurações do site.', 'under-floripa-revisor' ), array( 'status' => 400 ) );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 200 ); // phpcs:ignore -- a review can take up to ~1 minute.
		}

		$model  = (string) UF_Revisor_Settings::get( 'model' );
		$effort = (string) UF_Revisor_Settings::get( 'effort' );

		$client = new Client(
			apiKey: $api_key,
			requestOptions: array(
				'transporter' => new GuzzleClient( array( 'timeout' => 170.0 ) ),
				'maxRetries'  => 2,
			),
			openTelemetry: false,
		);

		try {
			$message = $client->beta->messages->create(
				model: $model,
				maxTokens: 16000,
				system: self::system_prompt(),
				messages: array(
					array( 'role' => 'user', 'content' => self::user_prompt( $segments, $want_excerpt, $want_tags, $site_tags ) ),
				),
				outputConfig: array(
					'effort' => $effort,
					'format' => array(
						'type'   => 'json_schema',
						'schema' => self::schema(),
					),
				),
				// If the model declines for policy reasons, the API retries on a substitute model.
				fallbacks: 'default',
				betas: array( 'server-side-fallback-2026-07-01' ),
			);
		} catch ( AuthenticationException $e ) {
			return self::error( __( 'A chave da API foi recusada. Um administrador pode conferir em Configurações do site.', 'under-floripa-revisor' ), 401 );
		} catch ( PermissionDeniedException $e ) {
			return self::error( __( 'A chave da API não tem permissão para usar este modelo.', 'under-floripa-revisor' ), 403 );
		} catch ( NotFoundException $e ) {
			return self::error( sprintf( __( 'Modelo "%s" não encontrado. Confira o nome do modelo nas configurações.', 'under-floripa-revisor' ), $model ), 400 );
		} catch ( RateLimitException $e ) {
			return self::error( __( 'Limite de uso da API atingido. Espere um minuto e tente de novo.', 'under-floripa-revisor' ), 429 );
		} catch ( OverloadedException $e ) {
			return self::error( __( 'A API está sobrecarregada no momento. Tente de novo em alguns minutos.', 'under-floripa-revisor' ), 503 );
		} catch ( BadRequestException $e ) {
			return self::error( sprintf( __( 'A API recusou o pedido: %s', 'under-floripa-revisor' ), $e->getMessage() ), 400 );
		} catch ( APIStatusException $e ) {
			return self::error( sprintf( __( 'Erro da API (%1$s): %2$s', 'under-floripa-revisor' ), $e->status ?? '?', $e->getMessage() ), 502 );
		} catch ( APIConnectionException $e ) {
			return self::error( __( 'Não foi possível conectar à API (tempo esgotado ou rede). Tente de novo.', 'under-floripa-revisor' ), 504 );
		} catch ( \Throwable $e ) {
			return self::error( sprintf( __( 'Erro inesperado: %s', 'under-floripa-revisor' ), $e->getMessage() ), 500 );
		}

		if ( 'refusal' === $message->stopReason ) {
			return self::error( __( 'O modelo se recusou a revisar este texto.', 'under-floripa-revisor' ), 422 );
		}
		if ( 'max_tokens' === $message->stopReason ) {
			return self::error( __( 'A resposta ficou longa demais. Tente revisar um texto menor.', 'under-floripa-revisor' ), 422 );
		}

		$json = null;
		foreach ( $message->content as $block ) {
			if ( 'text' === $block->type ) {
				$json = json_decode( $block->text, true );
				break;
			}
		}
		if ( ! is_array( $json ) || ! isset( $json['corrections'] ) || ! is_array( $json['corrections'] ) ) {
			return self::error( __( 'Não consegui ler a resposta do modelo. Tente de novo.', 'under-floripa-revisor' ), 502 );
		}

		return array(
			'corrections' => self::validate( $json['corrections'], $segments ),
			'excerpt'     => $want_excerpt ? self::clean_excerpt( (string) ( $json['excerpt'] ?? '' ) ) : '',
			'tags'        => $want_tags ? self::clean_tags( (array) ( $json['tags'] ?? array() ) ) : array(),
			'model'       => $message->model ?? $model,
			'usage'       => array(
				'input_tokens'  => $message->usage->inputTokens ?? null,
				'output_tokens' => $message->usage->outputTokens ?? null,
			),
		);
	}

	private static function error( $msg, $status ) {
		return new WP_Error( 'uf_revisor_api_error', $msg, array( 'status' => $status ) );
	}

	/**
	 * Keeps only corrections that apply: the original snippet exists in its segment and something changes.
	 */
	public static function validate( array $corrections, array $segments ) {
		$by_id = array();
		foreach ( $segments as $s ) {
			$by_id[ $s['id'] ] = $s['html'];
		}
		$out = array();
		foreach ( $corrections as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			$seg  = (string) ( $c['segment'] ?? '' );
			$orig = (string) ( $c['original'] ?? '' );
			$new  = (string) ( $c['corrected'] ?? '' );
			if ( ! isset( $by_id[ $seg ] ) || '' === $orig || $orig === $new ) {
				continue;
			}
			if ( false === strpos( $by_id[ $seg ], $orig ) ) {
				continue;
			}
			$cat   = in_array( $c['category'] ?? '', self::CATEGORIES, true ) ? $c['category'] : 'gramatica';
			$out[] = array(
				'segment'     => $seg,
				'original'    => $orig,
				'corrected'   => $new,
				'category'    => $cat,
				'explanation' => sanitize_text_field( (string) ( $c['explanation'] ?? '' ) ),
			);
		}
		return $out;
	}

	public static function clean_excerpt( $text ) {
		$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );
		return $text;
	}

	/** Unique names, linked to an existing site tag when one has the same name. */
	public static function clean_tags( array $names ) {
		$out  = array();
		$seen = array();
		foreach ( $names as $name ) {
			$name = trim( sanitize_text_field( (string) $name ) );
			$key  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name ) : strtolower( $name );
			if ( '' === $name || isset( $seen[ $key ] ) || mb_strlen( $name ) > 60 ) {
				continue;
			}
			$seen[ $key ] = true;
			$term         = function_exists( 'get_term_by' ) ? get_term_by( 'name', $name, 'post_tag' ) : false;
			$out[]        = array(
				'name' => $term ? $term->name : $name,
				'id'   => $term ? (int) $term->term_id : null,
			);
			if ( count( $out ) >= 10 ) {
				break;
			}
		}
		return $out;
	}

	public static function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'corrections' => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'properties'           => array(
							'segment'     => array( 'type' => 'string' ),
							'original'    => array( 'type' => 'string' ),
							'corrected'   => array( 'type' => 'string' ),
							'category'    => array(
								'type' => 'string',
								'enum' => self::CATEGORIES,
							),
							'explanation' => array( 'type' => 'string' ),
						),
						'required'             => array( 'segment', 'original', 'corrected', 'category', 'explanation' ),
						'additionalProperties' => false,
					),
				),
				'excerpt'     => array( 'type' => 'string' ),
				'tags'        => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
			'required'             => array( 'corrections', 'excerpt', 'tags' ),
			'additionalProperties' => false,
		);
	}

	public static function system_prompt() {
		$style = trim( (string) UF_Revisor_Settings::get( 'style' ) );
		return <<<PROMPT
Você é revisor(a) do Under Floripa, uma publicação sobre música escrita em português do Brasil. Você recebe os trechos de um post e devolve uma lista de correções pontuais, que o editor vai aceitar ou ignorar uma a uma.

O que corrigir:
1. Ortografia, gramática (concordância, regência, crase, colocação pronominal quando estiver errada), pontuação e acentuação, segundo a norma do português brasileiro e o Acordo Ortográfico vigente.
2. O estilo da casa:
{$style}

O que NÃO fazer (muito importante):
- Não mude o tom, a voz, o ritmo nem a escolha de palavras do autor. Os autores têm controle criativo total. Gírias, coloquialismos, estrangeirismos, frases curtas, repetições intencionais e construções informais são escolhas do autor e ficam.
- Corrija só o que é erro objetivo ou violação do estilo da casa. Na dúvida, não corrija.
- Não reescreva frases para "melhorar". Não sugira sinônimos. Não verifique fatos.
- Não traduza nem "aportuguese" nomes de bandas, músicas ou álbuns, e não mude a grafia oficial deles (respeite maiúsculas, minúsculas e símbolos do nome original).
- Não mexa em links (<a href>), atributos HTML ou outras tags que não sejam <strong> e <em>.

Formato dos trechos:
- Cada trecho vem marcado com um id, por exemplo <segment id="b3">…</segment>. O conteúdo é HTML do editor do WordPress.
- O trecho com kind="title" é o título do post: texto puro, sem HTML. Nele corrija só ortografia, gramática, pontuação e acentuação, o nome "Under Floripa" escrito certo e a caixa alta (regra abaixo); não aplique negrito, itálico nem aspas de estilo no título.
- O trecho com kind="linha_fina" é a linha fina: o título H2 que abre a notícia e complementa o título. Nela não vale negrito nem itálico, nem para nomes de bandas, artistas e álbuns (exceção ao estilo da casa): remova <strong>, <b>, <em> e <i>, mantendo o texto. Nomes de músicas continuam entre aspas e "Under Floripa" continua escrito exatamente assim, só que sem negrito. Também não pode estar em caixa alta (regra abaixo).
- Caixa alta no título e na linha fina: não podem estar escritos todo ou em parte em maiúsculas. Corrija para a caixa normal do português (maiúscula no início da frase e em nomes próprios), categoria estilo_casa. Siglas (MPB, EP, DJ) e nomes cuja grafia oficial é em maiúsculas (por exemplo AC/DC, KISS) ficam como estão. Uma correção cobre o trecho inteiro em caixa alta.
- Se um nome já está formatado do jeito certo (<strong>, <b>, <em>, <i>, aspas), não mexa.
- Em títulos de seção (blocos de cabeçalho), aplique o estilo da casa normalmente.
- Use <strong> para negrito e <em> para itálico.

Como escrever cada correção:
- "segment": o id do trecho.
- "original": um pedaço copiado EXATAMENTE do HTML do trecho, caractere por caractere (incluindo tags, entidades como &nbsp; e espaços). Use o menor pedaço que deixe claro o que mudou, com uma ou duas palavras em volta se precisar, para que ele apareça uma única vez no trecho.
- "corrected": o mesmo pedaço já corrigido, em HTML.
- As correções do mesmo trecho não podem se sobrepor. Se o mesmo erro aparece várias vezes, faça uma correção para cada ocorrência, cada uma com contexto suficiente para ser única.
- "category": ortografia, gramatica, pontuacao, acentuacao ou estilo_casa.
- "explanation": uma frase curta em português explicando a correção.
- Se o texto não tiver nada a corrigir, devolva uma lista vazia.

Resumo e tags:
- Só gere "excerpt" e "tags" quando o pedido disser que faltam. Quando não for pedido, devolva "excerpt" vazio e "tags" como lista vazia.
- "excerpt": resumo do post que também serve de meta description no Google. Português do Brasil, texto puro sem HTML nem markdown, entre 140 e 160 caracteres (nunca mais de 160). Diga do que o post trata de um jeito que dê vontade de clicar, sem clickbait. Use só informações que estão no texto, sem inventar nada. Siga o estilo da casa no que faz sentido em texto puro: nomes de músicas entre aspas e "Under Floripa" escrito exatamente assim (negrito e itálico não se aplicam). Escreva já corrigido, mesmo que o texto tenha erros.
- "tags": de 3 a 8 tags. Prefira sempre tags que já existem no site, copiando o nome exatamente como está na lista. Crie uma nova só para algo central no post que não tenha tag na lista (em geral o nome da banda, artista ou evento principal). Nomes de bandas e artistas com a grafia oficial; o resto em minúsculas, sem #.
PROMPT;
	}

	public static function user_prompt( array $segments, $want_excerpt = false, $want_tags = false, array $site_tags = array() ) {
		$asks = array();
		if ( $want_excerpt ) {
			$asks[] = 'O post não tem resumo: gere o "excerpt".';
		}
		if ( $want_tags ) {
			$asks[] = 'O post não tem tags: sugira "tags".';
			$asks[] = $site_tags
				? 'Tags que já existem no site, separadas por | (as mais usadas primeiro): ' . implode( ' | ', $site_tags )
				: 'O site ainda não tem nenhuma tag.';
		}
		if ( ! $asks ) {
			$asks[] = 'Não gere resumo nem tags.';
		}
		$parts = array( 'Revise os trechos abaixo. ' . implode( "\n", $asks ) );
		foreach ( $segments as $s ) {
			$kind    = in_array( $s['kind'] ?? '', array( 'title', 'linha_fina' ), true ) ? ' kind="' . $s['kind'] . '"' : '';
			$parts[] = '<segment id="' . $s['id'] . '"' . $kind . '>' . $s['html'] . '</segment>';
		}
		return implode( "\n\n", $parts );
	}
}
