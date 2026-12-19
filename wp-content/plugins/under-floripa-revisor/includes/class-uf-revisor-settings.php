<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings page: API key, model, effort, house style rules and excerpt/tag suggestions.
 */
class UF_Revisor_Settings {

	const OPTION = 'uf_revisor_settings';

	const DEFAULT_MODEL = 'claude-opus-5-5';

	const DEFAULT_STYLE = <<<TXT
- Nomes de músicas entre aspas: "Nome da Música". Use as mesmas aspas que o texto já usa; se não houver padrão, use aspas curvas “ ”.
- Títulos de álbuns, EPs e discos em itálico: <em>Nome do Álbum</em>.
- Nomes de bandas e artistas sempre em negrito: <strong>Nome</strong>. Vale para todas as ocorrências, não só a primeira.
- "Under Floripa" sempre escrito exatamente assim (U e F maiúsculos, separado) e sempre em negrito: <strong>Under Floripa</strong>.
TXT;

	/** Option name used by versions before 1.2. */
	const LEGACY_OPTION = 'ufr_settings';

	public static function init() {
		self::migrate();
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/** Moves settings saved by versions before 1.2 to the new option name. */
	public static function migrate() {
		if ( false === get_option( self::OPTION ) ) {
			$legacy = get_option( self::LEGACY_OPTION );
			if ( is_array( $legacy ) ) {
				add_option( self::OPTION, $legacy );
				delete_option( self::LEGACY_OPTION );
			}
		}
	}

	public static function defaults() {
		return array(
			'api_key' => '',
			'model'   => self::DEFAULT_MODEL,
			'effort'  => 'medium',
			'style'   => self::DEFAULT_STYLE,
			'excerpt' => 1,
			'tags'    => 1,
		);
	}

	public static function get( $key ) {
		$opts = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		return $opts[ $key ] ?? null;
	}

	/** The wp-config.php constant takes priority over the settings field. */
	public static function get_api_key() {
		if ( defined( 'UNDER_FLORIPA_REVISOR_API_KEY' ) && UNDER_FLORIPA_REVISOR_API_KEY ) {
			return (string) UNDER_FLORIPA_REVISOR_API_KEY;
		}
		return trim( (string) self::get( 'api_key' ) );
	}

	public static function menu() {
		add_options_page( 'Revisor Under Floripa', 'Revisor Under Floripa', 'manage_options', 'uf-revisor-settings', array( __CLASS__, 'render' ) );
	}

	public static function register() {
		register_setting(
			'uf_revisor_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	public static function sanitize( $input ) {
		$old = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		$out = $old;

		$key = isset( $input['api_key'] ) ? trim( (string) $input['api_key'] ) : '';
		if ( ! empty( $input['clear_key'] ) ) {
			$out['api_key'] = '';
		} elseif ( '' !== $key ) {
			$out['api_key'] = sanitize_text_field( $key );
		} // Empty field = keep the current key.

		$model        = isset( $input['model'] ) ? sanitize_text_field( $input['model'] ) : '';
		$out['model'] = preg_match( '/^[a-z0-9.\-_@:]+$/i', $model ) ? $model : self::DEFAULT_MODEL;

		$effort        = $input['effort'] ?? 'medium';
		$out['effort'] = in_array( $effort, array( 'low', 'medium', 'high' ), true ) ? $effort : 'medium';

		// Unchecked checkboxes are not submitted, so missing = off.
		$out['excerpt'] = empty( $input['excerpt'] ) ? 0 : 1;
		$out['tags']    = empty( $input['tags'] ) ? 0 : 1;

		$style        = isset( $input['style'] ) ? sanitize_textarea_field( $input['style'] ) : '';
		$out['style'] = '' !== trim( $style ) ? $style : self::DEFAULT_STYLE;

		return $out;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$const   = defined( 'UNDER_FLORIPA_REVISOR_API_KEY' ) && UNDER_FLORIPA_REVISOR_API_KEY;
		$stored  = trim( (string) self::get( 'api_key' ) );
		$name    = self::OPTION;
		$masked  = $stored ? substr( $stored, 0, 10 ) . '…' . substr( $stored, -4 ) : '';
		?>
		<div class="wrap">
			<h1>Revisor Under Floripa</h1>
			<p>Revisa ortografia, gramática, pontuação, acentuação e o estilo da casa usando o Claude. As sugestões aparecem no editor, no botão <strong>Revisar texto</strong>, e só entram no post se você aceitar.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'uf_revisor_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="uf_revisor_api_key">Chave da API Anthropic</label></th>
						<td>
							<?php if ( $const ) : ?>
								<p><strong>Usando a chave definida no wp-config.php</strong> (UNDER_FLORIPA_REVISOR_API_KEY).</p>
							<?php else : ?>
								<input type="password" id="uf_revisor_api_key" name="<?php echo esc_attr( $name ); ?>[api_key]" value="" class="regular-text" autocomplete="off" placeholder="<?php echo $stored ? esc_attr( 'Salva: ' . $masked ) : 'sk-ant-…'; ?>" />
								<?php if ( $stored ) : ?>
									<label style="margin-left:8px"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[clear_key]" value="1" /> Apagar chave salva</label>
								<?php endif; ?>
								<p class="description">Crie em <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener">platform.claude.com</a>. Deixe em branco para manter a chave atual.</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="uf_revisor_model">Modelo</label></th>
						<td>
							<input type="text" id="uf_revisor_model" name="<?php echo esc_attr( $name ); ?>[model]" value="<?php echo esc_attr( self::get( 'model' ) ); ?>" class="regular-text" />
							<p class="description">Padrão: <code><?php echo esc_html( self::DEFAULT_MODEL ); ?></code>. Outras opções: <code>claude-sonnet-5-5</code> (mais barato), <code>claude-haiku-5-5</code> (bem mais barato, menos cuidadoso).</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="uf_revisor_effort">Esforço</label></th>
						<td>
							<select id="uf_revisor_effort" name="<?php echo esc_attr( $name ); ?>[effort]">
								<?php foreach ( array( 'low' => 'Baixo (mais rápido)', 'medium' => 'Médio (recomendado)', 'high' => 'Alto (mais cuidadoso, mais lento)' ) as $val => $label ) : ?>
									<option value="<?php echo esc_attr( $val ); ?>" <?php selected( self::get( 'effort' ), $val ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="uf_revisor_style">Estilo da casa</label></th>
						<td>
							<textarea id="uf_revisor_style" name="<?php echo esc_attr( $name ); ?>[style]" rows="8" class="large-text code"><?php echo esc_textarea( self::get( 'style' ) ); ?></textarea>
							<p class="description">Uma regra por linha. Apague tudo e salve para voltar ao padrão.</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Quando faltar</th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[excerpt]" value="1" <?php checked( (int) self::get( 'excerpt' ), 1 ); ?> /> Sugerir resumo (excerpt, usado como meta description) quando o post não tiver um</label><br />
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[tags]" value="1" <?php checked( (int) self::get( 'tags' ), 1 ); ?> /> Sugerir tags quando o post não tiver nenhuma</label>
							<p class="description">As sugestões aparecem no painel para você editar e aceitar. Nada é salvo sozinho.</p>
						</td>
					</tr>
				</table>
				<?php submit_button( 'Salvar' ); ?>
			</form>
		</div>
		<?php
	}
}
