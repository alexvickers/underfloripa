<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Claude API key field on the theme's "Configurações do site" page (ACF options page).
 *
 * Only the field is there: the key stays in the uf_revisor_settings option, read through
 * UF_Revisor_Settings::get_api_key(), so ACF never stores or prints it. Without that page
 * (another theme, or ACF PRO off) the field shows on the Revisor's own settings page.
 */
class UF_Revisor_Site_Settings {

	/** Slug of the options page, set in the theme's inc/acf-options.php. */
	const PAGE = 'site-settings';

	const KEY_FIELD   = 'field_uf_claude_api_key';
	const CLEAR_FIELD = 'field_uf_claude_api_key_clear';

	public static function init() {
		add_action( 'acf/init', array( __CLASS__, 'register_fields' ) );
		add_filter( 'acf/prepare_field/key=' . self::KEY_FIELD, array( __CLASS__, 'prepare_key_field' ) );
		add_filter( 'acf/prepare_field/key=' . self::CLEAR_FIELD, array( __CLASS__, 'prepare_clear_field' ) );
		add_action( 'acf/render_field/key=' . self::KEY_FIELD, array( __CLASS__, 'disable_autofill' ), 20 );
		add_filter( 'acf/validate_value/key=' . self::KEY_FIELD, array( __CLASS__, 'validate' ), 10, 2 );
		add_filter( 'acf/pre_update_value', array( __CLASS__, 'save' ), 10, 4 );
	}

	/** Whether the "Configurações do site" page exists. Call after acf/init. */
	public static function is_available() {
		return function_exists( 'acf_get_options_page' ) && (bool) acf_get_options_page( self::PAGE );
	}

	/** Admin page where the API key is set. */
	public static function key_url() {
		return self::is_available()
			? admin_url( 'admin.php?page=' . self::PAGE )
			: admin_url( 'options-general.php?page=uf-revisor-settings' );
	}

	public static function register_fields() {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		acf_add_local_field_group(
			array(
				'key'        => 'group_uf_claude',
				'title'      => __( 'Claude (IA)', 'under-floripa-revisor' ),
				'menu_order' => 10,
				'location'   => array(
					array(
						array(
							'param'    => 'options_page',
							'operator' => '==',
							'value'    => self::PAGE,
						),
					),
				),
				'fields'     => array(
					array(
						'key'          => self::KEY_FIELD,
						'name'         => 'uf_claude_api_key',
						'label'        => __( 'Chave da API Anthropic', 'under-floripa-revisor' ),
						'type'         => 'password',
						'instructions' => __( 'Usada em tudo o que usa o Claude no site, como a revisão de textos e a importação de eventos. Crie em <a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener">platform.claude.com</a>. Deixe em branco para manter a chave atual.', 'under-floripa-revisor' ),
					),
					array(
						'key'     => self::CLEAR_FIELD,
						'name'    => 'uf_claude_api_key_clear',
						'label'   => '',
						'type'    => 'true_false',
						'message' => __( 'Apagar chave salva', 'under-floripa-revisor' ),
					),
				),
			)
		);
	}

	/** Never prints the key: the field is always empty and the placeholder shows a masked version. */
	public static function prepare_key_field( $field ) {
		if ( ! is_array( $field ) ) {
			return $field;
		}
		if ( UF_Revisor_Settings::has_constant_key() ) {
			$field['type']         = 'message';
			$field['instructions'] = '';
			$field['message']      = __( '<strong>Usando a chave definida no wp-config.php</strong> (UNDER_FLORIPA_REVISOR_API_KEY).', 'under-floripa-revisor' );
			$field['new_lines']    = '';
			$field['esc_html']     = 0;
			return $field;
		}
		$masked               = UF_Revisor_Settings::masked_key();
		$field['value']       = '';
		$field['placeholder'] = '' !== $masked ? sprintf( __( 'Salva: %s', 'under-floripa-revisor' ), $masked ) : 'sk-ant-…';
		return $field;
	}

	/** Shows "delete" only when there is a saved key to delete. */
	public static function prepare_clear_field( $field ) {
		if ( UF_Revisor_Settings::has_constant_key() || '' === UF_Revisor_Settings::masked_key() ) {
			return false;
		}
		return $field;
	}

	/** Keeps the browser from filling in the user's WordPress password. ACF has no setting for this. */
	public static function disable_autofill( $field ) {
		if ( 'password' === $field['type'] ) {
			printf( '<script>document.getElementById(%s).autocomplete = "new-password";</script>', wp_json_encode( $field['id'] ) );
		}
	}

	/** Stops a mistaken paste or an autofilled password from replacing a working key. */
	public static function validate( $valid, $value ) {
		$value = trim( (string) $value );
		if ( true === $valid && '' !== $value && ! preg_match( '/^sk-ant-[A-Za-z0-9_\-]+$/', $value ) ) {
			return __( 'A chave da API começa com "sk-ant-". Deixe o campo em branco para manter a chave atual.', 'under-floripa-revisor' );
		}
		return $valid;
	}

	/** Saves to the Revisor's option instead of ACF's own. Returning non-null makes ACF skip its save. */
	public static function save( $check, $value, $post_id, $field ) {
		$key = $field['key'] ?? '';
		if ( self::KEY_FIELD !== $key && self::CLEAR_FIELD !== $key ) {
			return $check;
		}
		if ( current_user_can( 'manage_options' ) ) {
			if ( self::CLEAR_FIELD === $key ) {
				if ( $value ) {
					UF_Revisor_Settings::save_api_key( '' );
				}
			} elseif ( is_string( $value ) && '' !== trim( $value ) ) {
				UF_Revisor_Settings::save_api_key( $value );
			}
		}
		return true;
	}
}
