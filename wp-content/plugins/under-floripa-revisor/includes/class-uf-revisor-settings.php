<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings page: model, effort, house style rules and excerpt/tag suggestions. The API key
 * field is on "Configurações do site" (see UF_Revisor_Site_Settings) but stored here.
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

	public static function has_constant_key() {
		return defined( 'UNDER_FLORIPA_REVISOR_API_KEY' ) && UNDER_FLORIPA_REVISOR_API_KEY;
	}

	/**
	 * The Claude API key, shared by every plugin that calls Claude (Revisor, event import).
	 * The wp-config.php constant takes priority over the settings field.
	 */
	public static function get_api_key() {
		if ( self::has_constant_key() ) {
			return (string) UNDER_FLORIPA_REVISOR_API_KEY;
		}
		return trim( (string) self::get( 'api_key' ) );
	}

	/** The saved key with its middle hidden, or an empty string. */
	public static function masked_key() {
		$stored = trim( (string) self::get( 'api_key' ) );
		return '' !== $stored ? substr( $stored, 0, 10 ) . '…' . substr( $stored, -4 ) : '';
	}

	/** Saves the key, or deletes it when empty, leaving the other settings as they are. */
	public static function save_api_key( $key ) {
		$opts            = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		$opts['api_key'] = sanitize_text_field( $key );
		// In the admin, update_option() runs sanitize(), which reads an empty key as "keep the
		// current one" unless clear_key is set, and drops clear_key from what is saved.
		if ( '' === $opts['api_key'] && has_filter( 'sanitize_option_' . self::OPTION ) ) {
			$opts['clear_key'] = 1;
		}
		update_option( self::OPTION, $opts );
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
		$const  = self::has_constant_key();
		$masked = self::masked_key();
		$stored = '' !== $masked;
		$name   = self::OPTION;
		$moved  = UF_Revisor_Site_Settings::is_available();
		?>
		<div class="wrap">
			<h1>Revisor Under Floripa</h1>
			<p><?php echo wp_kses_post( __( 'Revisa ortografia, gramática, pontuação, acentuação e o estilo da casa usando o Claude. As sugestões aparecem no editor, no botão <strong>Revisar texto</strong>, e só entram no post se você aceitar.', 'under-floripa-revisor' ) ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'uf_revisor_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php if ( $const || $moved ) : ?><?php esc_html_e( 'Chave da API Anthropic', 'under-floripa-revisor' ); ?><?php else : ?><label for="uf_revisor_api_key"><?php esc_html_e( 'Chave da API Anthropic', 'under-floripa-revisor' ); ?></label><?php endif; ?></th>
						<td>
							<?php if ( $const ) : ?>
								<p><?php echo wp_kses_post( __( '<strong>Usando a chave definida no wp-config.php</strong> (UNDER_FLORIPA_REVISOR_API_KEY).', 'under-floripa-revisor' ) ); ?></p>
							<?php elseif ( $moved ) : ?>
								<p>
									<?php echo esc_html( $stored ? sprintf( __( 'Salva: %s', 'under-floripa-revisor' ), $masked ) : __( 'Nenhuma chave salva.', 'under-floripa-revisor' ) ); ?>
									<a href="<?php echo esc_url( UF_Revisor_Site_Settings::key_url() ); ?>"><?php esc_html_e( 'Alterar em Configurações do site', 'under-floripa-revisor' ); ?></a>
								</p>
							<?php else : ?>
								<input type="password" id="uf_revisor_api_key" name="<?php echo esc_attr( $name ); ?>[api_key]" value="" class="regular-text" autocomplete="off" placeholder="<?php echo $stored ? esc_attr( sprintf( __( 'Salva: %s', 'under-floripa-revisor' ), $masked ) ) : 'sk-ant-…'; ?>" />
								<?php if ( $stored ) : ?>
									<label style="margin-left:8px"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[clear_key]" value="1" /> <?php esc_html_e( 'Apagar chave salva', 'under-floripa-revisor' ); ?></label>
								<?php endif; ?>
								<p class="description"><?php echo wp_kses_post( __( 'Crie em <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener">platform.claude.com</a>. Deixe em branco para manter a chave atual.', 'under-floripa-revisor' ) ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="uf_revisor_model"><?php esc_html_e( 'Modelo', 'under-floripa-revisor' ); ?></label></th>
						<td>
							<input type="text" id="uf_revisor_model" name="<?php echo esc_attr( $name ); ?>[model]" value="<?php echo esc_attr( self::get( 'model' ) ); ?>" class="regular-text" />
							<p class="description"><?php echo wp_kses_post( sprintf( __( 'Padrão: <code>%s</code>. Outras opções: <code>claude-sonnet-5-5</code> (mais barato), <code>claude-haiku-5-5</code> (bem mais barato, menos cuidadoso).', 'under-floripa-revisor' ), esc_html( self::DEFAULT_MODEL ) ) ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="uf_revisor_effort"><?php esc_html_e( 'Esforço', 'under-floripa-revisor' ); ?></label></th>
						<td>
							<select id="uf_revisor_effort" name="<?php echo esc_attr( $name ); ?>[effort]">
								<?php foreach ( array( 'low' => __( 'Baixo (mais rápido)', 'under-floripa-revisor' ), 'medium' => __( 'Médio (recomendado)', 'under-floripa-revisor' ), 'high' => __( 'Alto (mais cuidadoso, mais lento)', 'under-floripa-revisor' ) ) as $val => $label ) : ?>
									<option value="<?php echo esc_attr( $val ); ?>" <?php selected( self::get( 'effort' ), $val ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="uf_revisor_style"><?php esc_html_e( 'Estilo da casa', 'under-floripa-revisor' ); ?></label></th>
						<td>
							<textarea id="uf_revisor_style" name="<?php echo esc_attr( $name ); ?>[style]" rows="8" class="large-text code"><?php echo esc_textarea( self::get( 'style' ) ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Uma regra por linha. Apague tudo e salve para voltar ao padrão.', 'under-floripa-revisor' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Quando faltar', 'under-floripa-revisor' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[excerpt]" value="1" <?php checked( (int) self::get( 'excerpt' ), 1 ); ?> /> <?php esc_html_e( 'Sugerir resumo (excerpt, usado como meta description) quando o post não tiver um', 'under-floripa-revisor' ); ?></label><br />
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[tags]" value="1" <?php checked( (int) self::get( 'tags' ), 1 ); ?> /> <?php esc_html_e( 'Sugerir tags quando o post não tiver nenhuma', 'under-floripa-revisor' ); ?></label>
							<p class="description"><?php esc_html_e( 'As sugestões aparecem no painel para você editar e aceitar. Nada é salvo sozinho.', 'under-floripa-revisor' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Salvar', 'under-floripa-revisor' ) ); ?>
			</form>
		</div>
		<?php
	}
}
