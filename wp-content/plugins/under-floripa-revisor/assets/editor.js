/* Revisor Under Floripa: block editor sidebar. Plain JS, no build step. */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var registerPlugin = wp.plugins.registerPlugin;
	var editorPkg = wp.editor || {};
	var editPostPkg = wp.editPost || {};
	var PluginSidebar = editorPkg.PluginSidebar || editPostPkg.PluginSidebar;
	var PluginSidebarMoreMenuItem = editorPkg.PluginSidebarMoreMenuItem || editPostPkg.PluginSidebarMoreMenuItem;
	var C = wp.components;
	var data = wp.data;
	var apiFetch = wp.apiFetch;
	var CFG = window.ufRevisor || {};

	// Blocks and text attributes included in the review.
	var SUPPORTED = {
		'core/paragraph': [ 'content' ],
		'core/heading': [ 'content' ],
		'core/list-item': [ 'content' ],
		'core/verse': [ 'content' ],
		'core/quote': [ 'citation' ],
		'core/pullquote': [ 'value', 'citation' ],
		'core/image': [ 'caption' ],
		'core/embed': [ 'caption' ],
		'core/video': [ 'caption' ],
		'core/audio': [ 'caption' ],
		'core/table': [ 'caption' ],
		'core/button': [ 'text' ]
	};

	// Portuguese text, or English for users with an English profile (includes/i18n.php).
	function t( text ) {
		return wp.i18n.__( text, 'under-floripa-revisor' );
	}

	var CATEGORY_LABELS = {
		ortografia: t( 'Ortografia' ),
		gramatica: t( 'Gramática' ),
		pontuacao: t( 'Pontuação' ),
		acentuacao: t( 'Acentuação' ),
		estilo_casa: t( 'Estilo da casa' )
	};

	function toHtml( v ) {
		if ( v === undefined || v === null ) return '';
		if ( typeof v === 'string' ) return v;
		if ( typeof v.toHTMLString === 'function' ) return v.toHTMLString();
		return String( v );
	}

	// Album reviews (Resenhas category or the album review block) don't open with a linha fina.
	function isAlbumReview( blocks ) {
		var ed = data.select( 'core/editor' );
		if ( ed.getCurrentPostType() !== 'post' ) return true;
		var cats = ed.getEditedPostAttribute( 'categories' ) || [];
		if ( CFG.reviewCategory && cats.indexOf( CFG.reviewCategory ) !== -1 ) return true;
		return blocks.some( function hasReviewBlock( b ) {
			return b.name === 'acf/album-review' || ( b.innerBlocks || [] ).some( hasReviewBlock );
		} );
	}

	// The first block with content, skipping empty paragraphs.
	function firstBlock( blocks ) {
		for ( var i = 0; i < blocks.length; i++ ) {
			var b = blocks[ i ];
			if ( b.name === 'core/paragraph' && ! toHtml( b.attributes.content ).replace( /<[^>]*>/g, '' ).trim() ) continue;
			return b;
		}
		return null;
	}

	function isLinhaFina( block ) {
		return !! block && block.name === 'core/heading' && ( block.attributes.level || 2 ) === 2;
	}

	// News posts open with the linha fina: an h2 that complements the title.
	// Returns null when the post is fine, or what's wrong with its opening.
	function checkLinhaFina( blocks ) {
		if ( isAlbumReview( blocks ) ) return null;
		var first = firstBlock( blocks );
		if ( ! first || isLinhaFina( first ) ) return null;
		var convertible = first.name === 'core/paragraph' || first.name === 'core/heading';
		return { status: 'pending', clientId: first.clientId, convertible: convertible, heading: first.name === 'core/heading' };
	}

	function collectSegments() {
		var be = data.select( 'core/block-editor' );
		var segments = [];
		var map = {};
		var n = 0;
		var top = be.getBlocks();
		var linhaFina = isAlbumReview( top ) ? null : firstBlock( top );
		if ( ! isLinhaFina( linhaFina ) ) linhaFina = null;

		var title = data.select( 'core/editor' ).getEditedPostAttribute( 'title' ) || '';
		if ( title.trim() ) {
			segments.push( { id: 'title', html: title } );
			map.title = { type: 'title' };
		}

		function walk( blocks ) {
			blocks.forEach( function ( block ) {
				var attrs = SUPPORTED[ block.name ];
				if ( attrs ) {
					attrs.forEach( function ( attr ) {
						var html = toHtml( block.attributes[ attr ] );
						if ( html.replace( /<[^>]*>/g, '' ).trim() ) {
							n++;
							var id = 'b' + n;
							var seg = { id: id, html: html };
							if ( linhaFina && block.clientId === linhaFina.clientId ) seg.kind = 'linha_fina';
							segments.push( seg );
							map[ id ] = { type: 'block', clientId: block.clientId, attr: attr };
						}
					} );
				}
				if ( block.innerBlocks && block.innerBlocks.length ) walk( block.innerBlocks );
			} );
		}
		walk( top );
		return { segments: segments, map: map, linhaFina: checkLinhaFina( top ) };
	}

	function currentValue( target ) {
		if ( target.type === 'title' ) {
			return data.select( 'core/editor' ).getEditedPostAttribute( 'title' ) || '';
		}
		var block = data.select( 'core/block-editor' ).getBlock( target.clientId );
		return block ? toHtml( block.attributes[ target.attr ] ) : null;
	}

	function writeValue( target, value ) {
		if ( target.type === 'title' ) {
			data.dispatch( 'core/editor' ).editPost( { title: value } );
		} else {
			var attrs = {};
			attrs[ target.attr ] = value;
			data.dispatch( 'core/block-editor' ).updateBlockAttributes( target.clientId, attrs );
		}
	}

	// Applies a correction to the current text. Returns true on success.
	function applyCorrection( c, map ) {
		var target = map[ c.segment ];
		if ( ! target ) return false;
		var cur = currentValue( target );
		if ( cur === null ) return false;
		var idx = cur.indexOf( c.original );
		if ( idx === -1 ) return false;
		writeValue( target, cur.slice( 0, idx ) + c.corrected + cur.slice( idx + c.original.length ) );
		return true;
	}

	// Renders HTML as React elements, keeping only bold and italic (no innerHTML).
	var ALLOWED = { STRONG: 'strong', B: 'strong', EM: 'em', I: 'em' };
	function renderSafe( html ) {
		var doc = new DOMParser().parseFromString( '<div>' + html + '</div>', 'text/html' );
		var key = 0;
		function conv( node ) {
			if ( node.nodeType === 3 ) return node.nodeValue;
			if ( node.nodeType !== 1 ) return null;
			var kids = Array.prototype.map.call( node.childNodes, conv );
			var tag = ALLOWED[ node.tagName ];
			if ( tag ) return el( tag, { key: key++ }, kids );
			return el( Fragment, { key: key++ }, kids );
		}
		return conv( doc.body.firstChild );
	}

	function selectTarget( target ) {
		if ( target && target.type === 'block' ) {
			data.dispatch( 'core/block-editor' ).selectBlock( target.clientId );
		}
	}

	function CorrectionCard( props ) {
		var c = props.c;
		var status = c.status;
		var cls = 'ufr-card ufr-' + status;
		return el(
			'div',
			{ className: cls },
			el(
				'div',
				{ className: 'ufr-card-head' },
				el( 'span', { className: 'ufr-badge ufr-cat-' + c.category }, CATEGORY_LABELS[ c.category ] || c.category ),
				c.segment === 'title' ? el( 'span', { className: 'ufr-where' }, t( 'Título' ) ) : null,
				c.segment !== 'title' ? el( C.Button, { variant: 'link', className: 'ufr-goto', onClick: function () { selectTarget( props.map[ c.segment ] ); } }, t( 'ver no texto' ) ) : null
			),
			el(
				'div',
				{ className: 'ufr-diff' },
				el( 'div', { className: 'ufr-old' }, renderSafe( c.original ) ),
				el( 'div', { className: 'ufr-new' }, renderSafe( c.corrected ) )
			),
			c.explanation ? el( 'p', { className: 'ufr-expl' }, c.explanation ) : null,
			status === 'pending'
				? el(
						'div',
						{ className: 'ufr-actions' },
						el( C.Button, { variant: 'primary', size: 'compact', onClick: props.onAccept }, t( 'Aceitar' ) ),
						el( C.Button, { variant: 'tertiary', size: 'compact', onClick: props.onIgnore }, t( 'Ignorar' ) )
				  )
				: el(
						'p',
						{ className: 'ufr-status' },
						status === 'accepted' ? t( '✓ Aplicada' ) : status === 'ignored' ? t( 'Ignorada' ) : t( 'Não deu para aplicar: o trecho mudou desde a revisão.' )
				  )
		);
	}

	function LinhaFinaCard( props ) {
		var lf = props.lf;
		return el(
			'div',
			{ className: 'ufr-card ufr-' + lf.status },
			el( 'div', { className: 'ufr-card-head' },
				el( 'span', { className: 'ufr-badge ufr-cat-estilo_casa' }, t( 'Estilo da casa' ) ),
				el( 'span', { className: 'ufr-where' }, t( 'Linha fina' ) ),
				el( C.Button, { variant: 'link', className: 'ufr-goto', onClick: function () { selectTarget( { type: 'block', clientId: lf.clientId } ); } }, t( 'ver no texto' ) )
			),
			el( 'p', { className: 'ufr-expl' },
				lf.convertible
					? ( lf.heading ? t( 'O primeiro título do post deve ser H2: é a linha fina, que complementa o título.' ) : t( 'Notícias começam com a linha fina: um título H2 que complementa o título, sem negrito, sem itálico e sem caixa alta. Se o primeiro parágrafo já é a linha fina, transforme-o em H2.' ) )
					: t( 'Notícias começam com a linha fina: um título H2 que complementa o título, sem negrito, sem itálico e sem caixa alta. Adicione um bloco de título H2 no início do post.' )
			),
			lf.status === 'pending'
				? el( 'div', { className: 'ufr-actions' },
						lf.convertible ? el( C.Button, { variant: 'primary', size: 'compact', onClick: props.onAccept }, t( 'Transformar em H2' ) ) : null,
						el( C.Button, { variant: 'tertiary', size: 'compact', onClick: props.onIgnore }, t( 'Ignorar' ) )
				  )
				: el( 'p', { className: 'ufr-status' },
						lf.status === 'accepted' ? t( '✓ Agora é a linha fina (H2)' ) : lf.status === 'ignored' ? t( 'Ignorada' ) : t( 'Não deu para aplicar: o bloco mudou desde a revisão.' ) )
		);
	}

	var EXCERPT_MAX = 160;

	function ExcerptCard( props ) {
		var ex = props.ex;
		var len = ex.text.length;
		return el(
			'div',
			{ className: 'ufr-card ufr-extra ufr-' + ex.status },
			el( 'div', { className: 'ufr-card-head' }, el( 'span', { className: 'ufr-badge ufr-cat-extra' }, t( 'Resumo (meta description)' ) ) ),
			ex.status === 'pending'
				? el( Fragment, null,
						el( C.TextareaControl, { value: ex.text, rows: 5, onChange: props.onChange, __nextHasNoMarginBottom: true } ),
						el( 'p', { className: 'ufr-count' + ( len > EXCERPT_MAX ? ' ufr-over' : '' ) }, wp.i18n.sprintf( len > EXCERPT_MAX ? t( '%1$d / %2$d caracteres: o Google pode cortar o final' ) : t( '%1$d / %2$d caracteres' ), len, EXCERPT_MAX ) ),
						el( 'div', { className: 'ufr-actions' },
							el( C.Button, { variant: 'primary', size: 'compact', onClick: props.onAccept, disabled: ! ex.text.trim() }, t( 'Usar como resumo' ) ),
							el( C.Button, { variant: 'tertiary', size: 'compact', onClick: props.onIgnore }, t( 'Ignorar' ) )
						)
				  )
				: el( Fragment, null,
						el( 'p', { className: 'ufr-diff' }, ex.text ),
						el( 'p', { className: 'ufr-status' }, ex.status === 'accepted' ? t( '✓ Salvo no campo Resumo do post' ) : t( 'Ignorado' ) )
				  )
		);
	}

	function TagsCard( props ) {
		var tg = props.tags;
		var chosen = tg.items.filter( function ( i ) { return i.checked; } ).length;
		return el(
			'div',
			{ className: 'ufr-card ufr-extra ufr-' + tg.status },
			el( 'div', { className: 'ufr-card-head' }, el( 'span', { className: 'ufr-badge ufr-cat-extra' }, t( 'Tags sugeridas' ) ) ),
			tg.items.map( function ( item, i ) {
				return el( C.CheckboxControl, {
					key: i,
					label: item.id ? item.name : wp.i18n.sprintf( t( '%s (nova)' ), item.name ),
					checked: item.checked,
					disabled: tg.status !== 'pending',
					onChange: function ( v ) { props.onToggle( i, v ); },
					__nextHasNoMarginBottom: true
				} );
			} ),
			tg.status === 'pending' || tg.status === 'saving'
				? el( 'div', { className: 'ufr-actions' },
						el( C.Button, { variant: 'primary', size: 'compact', onClick: props.onAccept, isBusy: tg.status === 'saving', disabled: ! chosen || tg.status === 'saving' }, wp.i18n.sprintf( wp.i18n._n( 'Adicionar %d tag', 'Adicionar %d tags', chosen, 'under-floripa-revisor' ), chosen ) ),
						el( C.Button, { variant: 'tertiary', size: 'compact', onClick: props.onIgnore, disabled: tg.status === 'saving' }, t( 'Ignorar' ) )
				  )
				: el( 'p', { className: 'ufr-status' },
						tg.status === 'accepted' ? t( '✓ Tags adicionadas ao post' ) : tg.status === 'error' ? wp.i18n.sprintf( t( 'Erro ao criar tags: %s' ), tg.error ) : t( 'Ignoradas' ) )
		);
	}

	function Panel() {
		var s = useState( { phase: 'idle' } );
		var state = s[ 0 ];
		var setState = s[ 1 ];

		function run() {
			var col = collectSegments();
			if ( ! col.segments.length ) {
				setState( { phase: 'error', message: t( 'Não encontrei texto para revisar.' ) } );
				return;
			}
			var ed = data.select( 'core/editor' );
			var curTags = ed.getEditedPostAttribute( 'tags' );
			var wantExcerpt = !! CFG.excerpt && ! String( ed.getEditedPostAttribute( 'excerpt' ) || '' ).trim();
			var wantTags = !! CFG.tags && Array.isArray( curTags ) && curTags.length === 0;
			setState( { phase: 'loading' } );
			apiFetch( {
				path: '/under-floripa-revisor/v1/review',
				method: 'POST',
				data: { post_id: ed.getCurrentPostId(), segments: col.segments, want_excerpt: wantExcerpt, want_tags: wantTags }
			} )
				.then( function ( res ) {
					var list = ( res.corrections || [] ).map( function ( c, i ) {
						return Object.assign( { idx: i, status: 'pending' }, c );
					} );
					setState( {
						phase: 'done',
						corrections: list,
						map: col.map,
						linhaFina: col.linhaFina,
						usage: res.usage,
						excerpt: res.excerpt ? { text: res.excerpt, status: 'pending' } : null,
						tags: res.tags && res.tags.length
							? { status: 'pending', items: res.tags.map( function ( x ) { return { name: x.name, id: x.id, checked: true }; } ) }
							: null
					} );
				} )
				.catch( function ( err ) {
					setState( { phase: 'error', message: ( err && err.message ) || t( 'Erro desconhecido.' ) } );
				} );
		}

		function setStatus( idx, status ) {
			setState( function ( prev ) {
				return Object.assign( {}, prev, {
					corrections: prev.corrections.map( function ( c ) {
						return c.idx === idx ? Object.assign( {}, c, { status: status } ) : c;
					} )
				} );
			} );
		}

		function accept( c ) {
			setStatus( c.idx, applyCorrection( c, state.map ) ? 'accepted' : 'failed' );
		}

		function acceptAll() {
			var results = {};
			state.corrections.forEach( function ( c ) {
				if ( c.status === 'pending' ) results[ c.idx ] = applyCorrection( c, state.map ) ? 'accepted' : 'failed';
			} );
			setState( function ( prev ) {
				return Object.assign( {}, prev, {
					corrections: prev.corrections.map( function ( c ) {
						return results[ c.idx ] ? Object.assign( {}, c, { status: results[ c.idx ] } ) : c;
					} )
				} );
			} );
		}

		function patch( obj ) {
			setState( function ( prev ) { return Object.assign( {}, prev, obj ); } );
		}

		// Turns the opening paragraph (or a non-h2 heading) into the h2 linha fina,
		// without bold or italics.
		function acceptLinhaFina() {
			var lf = state.linhaFina;
			var block = data.select( 'core/block-editor' ).getBlock( lf.clientId );
			if ( ! block ) {
				patch( { linhaFina: Object.assign( {}, lf, { status: 'failed' } ) } );
				return;
			}
			var content = toHtml( block.attributes.content ).replace( /<\/?(strong|b|em|i)(\s[^>]*)?>/gi, '' );
			data.dispatch( 'core/block-editor' ).replaceBlock( lf.clientId, wp.blocks.createBlock( 'core/heading', { level: 2, content: content } ) );
			patch( { linhaFina: Object.assign( {}, lf, { status: 'accepted' } ) } );
		}

		function acceptExcerpt() {
			data.dispatch( 'core/editor' ).editPost( { excerpt: state.excerpt.text.trim() } );
			patch( { excerpt: Object.assign( {}, state.excerpt, { status: 'accepted' } ) } );
		}

		function toggleTag( i, v ) {
			var items = state.tags.items.map( function ( it, j ) { return j === i ? Object.assign( {}, it, { checked: v } ) : it; } );
			patch( { tags: Object.assign( {}, state.tags, { items: items } ) } );
		}

		function acceptTags() {
			var chosen = state.tags.items.filter( function ( i ) { return i.checked; } );
			patch( { tags: Object.assign( {}, state.tags, { status: 'saving' } ) } );
			Promise.all( chosen.map( function ( item ) {
				if ( item.id ) return Promise.resolve( item.id );
				return apiFetch( { path: '/wp/v2/tags', method: 'POST', data: { name: item.name } } )
					.then( function ( term ) { return term.id; } )
					.catch( function ( err ) {
						if ( err && err.code === 'term_exists' && err.data && err.data.term_id ) return err.data.term_id;
						throw err;
					} );
			} ) )
				.then( function ( ids ) {
					var cur = data.select( 'core/editor' ).getEditedPostAttribute( 'tags' ) || [];
					var merged = cur.slice();
					ids.forEach( function ( id ) { if ( merged.indexOf( id ) === -1 ) merged.push( id ); } );
					data.dispatch( 'core/editor' ).editPost( { tags: merged } );
					patch( { tags: Object.assign( {}, state.tags, { status: 'accepted' } ) } );
				} )
				.catch( function ( err ) {
					patch( { tags: Object.assign( {}, state.tags, { status: 'error', error: ( err && err.message ) || t( 'erro desconhecido' ) } ) } );
				} );
		}

		var body = [];

		if ( ! CFG.hasKey ) {
			body.push(
				el( C.Notice, { key: 'nokey', status: 'warning', isDismissible: false },
					t( 'Falta configurar a chave da API.' ) + ' ',
					CFG.settingsUrl ? el( 'a', { href: CFG.settingsUrl }, t( 'Abrir configurações' ) ) : t( 'Peça a um administrador.' )
				)
			);
		}

		body.push(
			el( 'p', { key: 'intro', className: 'ufr-intro' }, t( 'Revisa ortografia, gramática, pontuação, acentuação e o estilo da casa. Se faltar resumo ou tags, sugere também. Nada muda no post até você aceitar.' ) ),
			el( C.Button, { key: 'run', variant: 'primary', onClick: run, isBusy: state.phase === 'loading', disabled: state.phase === 'loading' || ! CFG.hasKey, className: 'ufr-run' },
				state.phase === 'done' ? t( 'Revisar de novo' ) : t( 'Revisar texto' ) )
		);

		if ( state.phase === 'loading' ) {
			body.push( el( 'div', { key: 'load', className: 'ufr-loading' }, el( C.Spinner ), ' ' + t( 'Revisando… pode levar até um minuto.' ) ) );
		}
		if ( state.phase === 'error' ) {
			body.push( el( C.Notice, { key: 'err', status: 'error', isDismissible: false }, state.message ) );
		}
		if ( state.phase === 'done' && state.linhaFina ) {
			body.push( el( LinhaFinaCard, {
				key: 'linhafina',
				lf: state.linhaFina,
				onAccept: acceptLinhaFina,
				onIgnore: function () { patch( { linhaFina: Object.assign( {}, state.linhaFina, { status: 'ignored' } ) } ); }
			} ) );
		}
		if ( state.phase === 'done' && state.excerpt ) {
			body.push( el( ExcerptCard, {
				key: 'excerpt',
				ex: state.excerpt,
				onChange: function ( v ) { patch( { excerpt: Object.assign( {}, state.excerpt, { text: v } ) } ); },
				onAccept: acceptExcerpt,
				onIgnore: function () { patch( { excerpt: Object.assign( {}, state.excerpt, { status: 'ignored' } ) } ); }
			} ) );
		}
		if ( state.phase === 'done' && state.tags ) {
			body.push( el( TagsCard, {
				key: 'tags',
				tags: state.tags,
				onToggle: toggleTag,
				onAccept: acceptTags,
				onIgnore: function () { patch( { tags: Object.assign( {}, state.tags, { status: 'ignored' } ) } ); }
			} ) );
		}
		if ( state.phase === 'done' ) {
			var pending = state.corrections.filter( function ( c ) { return c.status === 'pending'; } ).length;
			if ( ! state.corrections.length ) {
				body.push( el( C.Notice, { key: 'ok', status: 'success', isDismissible: false }, t( 'Nenhuma correção encontrada. 🎸' ) ) );
			} else {
				body.push(
					el( 'div', { key: 'sum', className: 'ufr-summary' },
						el( 'span', null, wp.i18n.sprintf( wp.i18n._n( '%d sugestão', '%d sugestões', state.corrections.length, 'under-floripa-revisor' ), state.corrections.length ) + ( pending ? ', ' + wp.i18n.sprintf( wp.i18n._n( '%d pendente', '%d pendentes', pending, 'under-floripa-revisor' ), pending ) : '' ) ),
						pending > 1 ? el( C.Button, { variant: 'secondary', size: 'compact', onClick: acceptAll }, t( 'Aceitar todas' ) ) : null
					)
				);
				state.corrections.forEach( function ( c ) {
					body.push(
						el( CorrectionCard, {
							key: 'c' + c.idx,
							c: c,
							map: state.map,
							onAccept: function () { accept( c ); },
							onIgnore: function () { setStatus( c.idx, 'ignored' ); }
						} )
					);
				} );
				body.push( el( 'p', { key: 'undo', className: 'ufr-hint' }, t( 'Aceitou sem querer? Ctrl+Z (ou Cmd+Z) desfaz no editor.' ) ) );
			}
		}

		return el( C.PanelBody, { className: 'ufr-panel' }, body );
	}

	var ICON = 'editor-spellcheck';

	registerPlugin( 'under-floripa-revisor', {
		icon: ICON,
		render: function () {
			return el(
				Fragment,
				null,
				PluginSidebarMoreMenuItem ? el( PluginSidebarMoreMenuItem, { target: 'ufr-sidebar', icon: ICON }, t( 'Revisar texto' ) ) : null,
				el( PluginSidebar, { name: 'ufr-sidebar', title: t( 'Revisar texto' ), icon: ICON }, el( Panel ) )
			);
		}
	} );
} )( window.wp );
