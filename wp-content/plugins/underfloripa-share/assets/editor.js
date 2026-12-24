/* Compartilhar Under Floripa: WhatsApp box in the block editor. Plain JS, no build step. */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useSelect = wp.data.useSelect;
	var C = wp.components;
	var editorPkg = wp.editor || {};
	var editPostPkg = wp.editPost || {};
	var PluginPostPublishPanel = editorPkg.PluginPostPublishPanel || editPostPkg.PluginPostPublishPanel;
	var PluginDocumentSettingPanel = editorPkg.PluginDocumentSettingPanel || editPostPkg.PluginDocumentSettingPanel;

	// Portuguese text, or English for users with an English profile (includes/i18n.php).
	function t( text ) {
		return wp.i18n.__( text, 'underfloripa-share' );
	}

	function waUrl( text ) {
		return 'https://wa.me/?text=' + encodeURIComponent( text );
	}

	function copyText( text ) {
		if ( window.navigator.clipboard && window.isSecureContext ) {
			return window.navigator.clipboard.writeText( text );
		}
		// Fallback for older phone browsers.
		return new Promise( function ( resolve, reject ) {
			var area = document.createElement( 'textarea' );
			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();
			var ok = false;
			try {
				ok = document.execCommand( 'copy' );
			} catch ( e ) {}
			document.body.removeChild( area );
			if ( ok ) {
				resolve();
			} else {
				reject();
			}
		} );
	}

	function ShareBox() {
		var state = useSelect( function ( select ) {
			var editor = select( 'core/editor' );
			var post = editor.getCurrentPost() || {};
			return {
				status: post.status,
				share: post.uf_whatsapp_share || null,
				dirty: editor.isEditedPostDirty()
			};
		}, [] );

		var serverMessage = state.share ? state.share.message : '';
		var textState = useState( serverMessage );
		var text = textState[ 0 ];
		var setText = textState[ 1 ];
		var copiedState = useState( '' );
		var copied = copiedState[ 0 ];
		var setCopied = copiedState[ 1 ];

		// Start again from the saved post whenever it changes.
		useEffect( function () {
			setText( serverMessage );
		}, [ serverMessage ] );

		if ( 'publish' !== state.status ) {
			return el( 'p', { className: 'uf-share__note' }, t( 'A mensagem para o WhatsApp aparece aqui depois que o post for publicado.' ) );
		}
		if ( ! state.share ) {
			return el( 'p', { className: 'uf-share__note' }, t( 'Este post não pode ser compartilhado (está protegido por senha?).' ) );
		}

		function onCopy() {
			copyText( text ).then(
				function () {
					setCopied( t( 'Mensagem copiada.' ) );
				},
				function () {
					setCopied( t( 'Não deu para copiar. Selecione o texto e copie à mão.' ) );
				}
			);
		}

		return el(
			'div',
			{ className: 'uf-share' },
			el( C.TextareaControl, {
				label: t( 'Mensagem' ),
				help: t( 'Dá para editar antes de enviar. No WhatsApp, *asteriscos* viram negrito e _sublinhados_ viram itálico.' ),
				value: text,
				rows: 8,
				onChange: function ( value ) {
					setText( value );
					setCopied( '' );
				}
			} ),
			state.dirty
				? el( 'p', { className: 'uf-share__note' }, t( 'Há alterações não salvas. Atualize o post para a mensagem usar a versão nova.' ) )
				: null,
			el(
				'div',
				{ className: 'uf-share__buttons' },
				el(
					'a',
					{
						className: 'components-button is-primary uf-share__whatsapp',
						href: waUrl( text ),
						target: '_blank',
						rel: 'noopener noreferrer'
					},
					t( 'Enviar no WhatsApp' )
				),
				el( C.Button, { variant: 'secondary', onClick: onCopy }, t( 'Copiar' ) )
			),
			copied ? el( 'p', { className: 'uf-share__note', role: 'status' }, copied ) : null,
			text !== serverMessage
				? el( C.Button, { variant: 'link', onClick: function () { setText( serverMessage ); } }, t( 'Voltar à mensagem original' ) )
				: null
		);
	}

	function SharePlugin() {
		var status = useSelect( function ( select ) {
			return ( select( 'core/editor' ).getCurrentPost() || {} ).status;
		}, [] );

		return el(
			wp.element.Fragment,
			null,
			PluginPostPublishPanel
				? el( PluginPostPublishPanel, { title: t( 'Compartilhar no WhatsApp' ), initialOpen: true, className: 'uf-share-panel' }, el( ShareBox ) )
				: null,
			PluginDocumentSettingPanel && 'publish' === status
				? el( PluginDocumentSettingPanel, { name: 'uf-share-whatsapp', title: 'WhatsApp', className: 'uf-share-panel' }, el( ShareBox ) )
				: null
		);
	}

	wp.plugins.registerPlugin( 'uf-share', { render: SharePlugin } );
} )( window.wp );
