/* Compartilhar Under Floripa: Instagram carousel in the post editor. Plain JS, no build step. */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var useSelect = wp.data.useSelect;
	var C = wp.components;
	var editorPkg = wp.editor || {};
	var editPostPkg = wp.editPost || {};
	var PluginPostPublishPanel = editorPkg.PluginPostPublishPanel || editPostPkg.PluginPostPublishPanel;
	var PluginDocumentSettingPanel = editorPkg.PluginDocumentSettingPanel || editPostPkg.PluginDocumentSettingPanel;
	var render = window.ufCarouselRender;
	var config = window.ufCarousel;

	// Portuguese text, or English for users with an English profile (includes/i18n.php).
	function t( text ) {
		return wp.i18n.__( text, 'underfloripa-share' );
	}

	function api( postId, path, options ) {
		return wp.apiFetch( Object.assign( { path: '/uf-share/v1/carousel/' + postId + path }, options || {} ) );
	}

	function message( error ) {
		return ( error && error.message ) || t( 'Algo deu errado. Tente de novo.' );
	}

	function copyText( text ) {
		if ( window.navigator.clipboard && window.isSecureContext ) {
			return window.navigator.clipboard.writeText( text );
		}
		return Promise.reject();
	}

	/** Photos of each item, by carousel type. An Indispensáveis, interview or news carousel also has one of its own, on the cover. */
	var PHOTOS = { singles: [ 'cover', 'band' ], review: [ 'cover', 'band', 'band2' ], picks: [ 'cover' ], interview: [ 'photo' ], news: [ 'photo' ], discover: [ 'band', 'band2', 'cover', 'photo' ] };

	/** Position of each photo as the server stores it, without the loaded image. */
	function forServer( carousel ) {
		function photo( p ) {
			return { id: p.id || 0, zoom: p.zoom || 1, x: p.x || 0, y: p.y || 0 };
		}
		if ( 'review' === carousel.type ) {
			return {
				caption: carousel.caption,
				items: carousel.items.map( function ( item ) {
					return {
						artist: item.artist,
						album: item.album,
						details: item.details,
						headline: item.headline,
						text: item.text,
						names: item.names,
						cover: photo( item.cover ),
						band: photo( item.band ),
						band2: photo( item.band2 )
					};
				} )
			};
		}
		if ( 'picks' === carousel.type ) {
			return {
				guest: carousel.guest,
				group: carousel.group,
				tag: carousel.tag,
				subtitle: carousel.subtitle,
				caption: carousel.caption,
				photo: photo( carousel.photo ),
				items: carousel.items.map( function ( item ) {
					return {
						artist: item.artist,
						album: item.album,
						year: item.year,
						label: item.label,
						text: item.text,
						source: item.source,
						cover: photo( item.cover )
					};
				} )
			};
		}
		if ( 'interview' === carousel.type ) {
			return {
				artist: carousel.artist,
				headline: carousel.headline,
				intro: carousel.intro,
				closing: carousel.closing,
				caption: carousel.caption,
				photo: photo( carousel.photo ),
				items: carousel.items.map( function ( item ) {
					return { quote: item.quote, text: item.text, photo: photo( item.photo ) };
				} )
			};
		}
		if ( 'news' === carousel.type ) {
			return {
				headline: carousel.headline,
				intro: carousel.intro,
				event: carousel.event,
				details: carousel.details,
				note: carousel.note,
				caption: carousel.caption,
				photo: photo( carousel.photo ),
				items: carousel.items.map( function ( item ) {
					return { headline: item.headline, text: item.text, photo: photo( item.photo ) };
				} )
			};
		}
		if ( 'discover' === carousel.type ) {
			return {
				artist: carousel.artist,
				place: carousel.place,
				event: carousel.event,
				details: carousel.details,
				note: carousel.note,
				caption: carousel.caption,
				items: carousel.items.map( function ( item ) {
					return {
						text: item.text,
						headline: item.headline,
						more: item.more,
						source: item.source,
						band: photo( item.band ),
						band2: photo( item.band2 ),
						cover: photo( item.cover ),
						photo: photo( item.photo )
					};
				} )
			};
		}
		return {
			number: carousel.number,
			subtitle: carousel.subtitle,
			caption: carousel.caption,
			items: carousel.items.map( function ( item ) {
				return {
					artist: item.artist,
					song: item.song,
					text: item.text,
					source: item.source,
					cover: photo( item.cover ),
					band: photo( item.band )
				};
			} )
		};
	}

	/** All slides, in order. */
	function slidesOf( carousel ) {
		if ( 'review' === carousel.type ) {
			return [ 'review-cover', 'review-text', 'review-closing' ].map( function ( type ) {
				return Object.assign( {}, carousel.items[ 0 ], { type: type } );
			} );
		}
		if ( 'picks' === carousel.type ) {
			var shared = { count: carousel.items.length, photo: carousel.photo };
			return [ Object.assign( { type: 'picks-cover', guest: carousel.guest, group: carousel.group, subtitle: carousel.subtitle }, shared ) ].concat(
				carousel.items.map( function ( item ) {
					return Object.assign( { type: 'picks-disc', tag: carousel.tag }, item );
				} ),
				[ Object.assign( { type: 'picks-closing' }, shared ) ]
			);
		}
		if ( 'interview' === carousel.type ) {
			return [ { type: 'interview-cover', artist: carousel.artist, headline: carousel.headline, intro: carousel.intro, photo: carousel.photo } ].concat(
				carousel.items.map( function ( item ) {
					return Object.assign( { type: 'interview-quote', artist: carousel.artist }, item );
				} ),
				[ { type: 'interview-closing', closing: carousel.closing } ]
			);
		}
		if ( 'news' === carousel.type ) {
			return [
				{ type: 'news-cover', headline: carousel.headline, intro: carousel.intro, photo: carousel.photo },
				Object.assign( {}, carousel.items[ 0 ], { type: 'news-text' } ),
				{ type: 'news-details', event: carousel.event, details: carousel.details }
			];
		}
		if ( 'discover' === carousel.type ) {
			var only = carousel.items[ 0 ];
			return [
				{ type: 'discover-cover', artist: carousel.artist, place: carousel.place, band: only.band, band2: only.band2 },
				{ type: 'discover-text', headline: carousel.artist, text: only.text, cover: only.cover },
				{ type: 'discover-more', headline: only.headline, text: only.more, photo: only.photo },
				{ type: 'discover-details', event: carousel.event, details: carousel.details }
			];
		}
		return [ { type: 'cover', subtitle: carousel.subtitle, number: carousel.number } ].concat(
			carousel.items.map( function ( item ) {
				return Object.assign( { type: 'single' }, item );
			} ),
			[ { type: 'closing' } ]
		);
	}

	function slug( text ) {
		return text.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase()
			.replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' ).slice( 0, 60 );
	}

	function fileName( carousel, index ) {
		var name = 'singles-singulares-' + ( carousel.number || 'x' );
		if ( 'review' === carousel.type ) {
			name = 'resenha-' + ( slug( carousel.items[ 0 ].artist + '-' + carousel.items[ 0 ].album ) || 'disco' );
		} else if ( 'picks' === carousel.type ) {
			name = 'indispensaveis-' + ( slug( carousel.guest ) || 'x' );
		} else if ( 'interview' === carousel.type ) {
			name = 'entrevista-' + ( slug( carousel.artist ) || 'x' );
		} else if ( 'news' === carousel.type ) {
			name = 'noticia-' + ( slug( carousel.headline ) || 'x' );
		} else if ( 'discover' === carousel.type ) {
			name = 'voce-precisa-conhecer-' + ( slug( carousel.artist ) || 'x' );
		}
		return name + '-' + ( index < 9 ? '0' : '' ) + ( index + 1 ) + '.jpg';
	}

	function toBlob( slide, index ) {
		var canvas = document.createElement( 'canvas' );
		render.draw( canvas, slide, index - 1 );
		return new Promise( function ( resolve, reject ) {
			canvas.toBlob( function ( blob ) {
				if ( blob ) {
					resolve( blob );
				} else {
					reject( new Error( t( 'Não consegui gerar a imagem.' ) ) );
				}
			}, 'image/jpeg', 0.93 );
		} );
	}

	function download( blob, name ) {
		var url = URL.createObjectURL( blob );
		var a = document.createElement( 'a' );
		a.href = url;
		a.download = name;
		document.body.appendChild( a );
		a.click();
		document.body.removeChild( a );
		setTimeout( function () {
			URL.revokeObjectURL( url );
		}, 60000 );
	}

	function wait( ms ) {
		return new Promise( function ( resolve ) {
			setTimeout( resolve, ms );
		} );
	}

	/** Preview of one slide. Photos can be dragged inside their frames. */
	function Preview( props ) {
		var ref = useRef( null );
		var drag = useRef( null );
		var problemState = useState( '' );
		var problems = problemState[ 0 ];

		useEffect( function () {
			problemState[ 1 ]( render.draw( ref.current, props.slide, props.index ).join() );
		} );

		function point( event ) {
			var box = ref.current.getBoundingClientRect();
			var scale = render.WIDTH / box.width;
			return { x: ( event.clientX - box.left ) * scale, y: ( event.clientY - box.top ) * scale };
		}

		var handlers = props.onMove ? {
			onPointerDown: function ( event ) {
				var p = point( event );
				var name = render.photoAt( props.slide, props.index, p.x, p.y );
				if ( name && props.slide[ name ].img ) {
					drag.current = { name: name, x: p.x, y: p.y };
					ref.current.setPointerCapture( event.pointerId );
					event.preventDefault();
				}
			},
			onPointerMove: function ( event ) {
				if ( ! drag.current ) {
					return;
				}
				var p = point( event );
				var name = drag.current.name;
				props.onMove( name, render.move( props.slide, props.index, name, p.x - drag.current.x, p.y - drag.current.y ) );
				drag.current = { name: name, x: p.x, y: p.y };
			},
			onPointerUp: function () {
				drag.current = null;
			},
			onPointerCancel: function () {
				drag.current = null;
			}
		} : {};

		return el(
			'div',
			{ className: 'uf-carousel__preview' },
			el( 'canvas', Object.assign( {
				ref: ref,
				role: 'img',
				'aria-label': props.label,
				className: props.onMove ? 'is-draggable' : ''
			}, handlers ) ),
			problems ? el( 'p', { className: 'uf-carousel__warning', role: 'status' }, t( 'O texto não cabe neste card. Encurte um pouco.' ) ) : null
		);
	}

	/** Buttons and zoom of one photo. */
	function PhotoControl( props ) {
		var photo = props.photo;

		function choose() {
			var frame = window.wp.media( {
				title: props.label,
				library: { type: 'image' },
				multiple: false,
				button: { text: t( 'Usar esta imagem' ) }
			} );
			// Marks what is uploaded here, so that the site deletes it later (includes/carousel-cleanup.php).
			frame.on( 'uploader:ready', function () {
				frame.uploader.uploader.param( 'uf_carousel', wp.data.select( 'core/editor' ).getCurrentPostId() );
			} );
			frame.on( 'select', function () {
				var file = frame.state().get( 'selection' ).first().toJSON();
				var size = ( file.sizes && file.sizes.large ) || file;
				props.onChange( { id: file.id, url: size.url, img: null, failed: false, zoom: 1, x: 0, y: 0 } );
			} );
			frame.open();
		}

		return el(
			'div',
			{ className: 'uf-carousel__photo' },
			el(
				'div',
				{ className: 'uf-carousel__photo-head' },
				el( 'strong', null, props.label ),
				photo.loading ? el( C.Spinner ) : null,
				el( C.Button, { variant: 'secondary', size: 'compact', onClick: choose }, photo.img ? t( 'Trocar' ) : t( 'Escolher imagem' ) )
			),
			photo.failed ? el( 'p', { className: 'uf-carousel__warning' }, props.failedText ) : null,
			photo.img
				? el( C.RangeControl, {
					label: t( 'Zoom' ),
					value: photo.zoom || 1,
					min: 1,
					max: 3,
					step: 0.05,
					withInputField: false,
					__nextHasNoMarginBottom: true,
					onChange: function ( value ) {
						props.onChange( { zoom: value } );
					}
				} )
				: null
		);
	}

	function Carousel( props ) {
		var postId = props.postId;
		var dataState = useState( null );
		var carousel = dataState[ 0 ];
		var setCarousel = dataState[ 1 ];
		var busyState = useState( '' );
		var busy = busyState[ 0 ];
		var setBusy = busyState[ 1 ];
		var noticeState = useState( null );
		var notice = noticeState[ 0 ];
		var setNotice = noticeState[ 1 ];
		var outsideState = useState( [] );
		var saveTimer = useRef( null );
		var pending = useRef( null );
		var alive = useRef( true );

		function fail( error ) {
			if ( alive.current ) {
				setNotice( { status: 'error', text: message( error ) } );
			}
		}

		function save() {
			clearTimeout( saveTimer.current );
			if ( ! pending.current ) {
				return Promise.resolve();
			}
			var data = pending.current;
			pending.current = null;
			return api( postId, '', { method: 'POST', data: { carousel: data } } ).catch( function ( error ) {
				// Keep it for the next attempt unless something newer is waiting.
				pending.current = pending.current || data;
				fail( error );
			} );
		}

		/** Changes the carousel and saves it a moment later. */
		function change( update, silent ) {
			setCarousel( function ( current ) {
				if ( ! current ) {
					return current;
				}
				var next = Object.assign( {}, current, update( current ) );
				if ( ! silent ) {
					pending.current = forServer( next );
					clearTimeout( saveTimer.current );
					saveTimer.current = setTimeout( save, 1500 );
				}
				return next;
			} );
		}

		function changeItem( key, update, silent ) {
			change( function ( current ) {
				return {
					items: current.items.map( function ( item ) {
						return item.key === key ? Object.assign( {}, item, 'function' === typeof update ? update( item ) : update ) : item;
					} )
				};
			}, silent );
		}

		/** Changes a photo of an item or, without a key, of the carousel itself. */
		function changePhoto( key, name, values, silent ) {
			if ( ! key ) {
				change( function ( current ) {
					var update = {};
					update[ name ] = Object.assign( {}, current[ name ], values );
					return update;
				}, silent );
				return;
			}
			changeItem( key, function ( item ) {
				var update = {};
				update[ name ] = Object.assign( {}, item[ name ], values );
				return update;
			}, silent );
		}

		function withKeys( data ) {
			data.items = data.items.map( function ( item, i ) {
				return Object.assign( {}, item, { key: Date.now() + '-' + i } );
			} );
			return data;
		}

		function open( fresh ) {
			setBusy( 'load' );
			setNotice( null );
			return api( postId, fresh ? '?fresh=1' : '' ).then( function ( data ) {
				// The saved post decides the type, in case its category was just changed.
				return render.load( config, data.type ).then( function () {
					return data;
				} );
			} ).then( function ( data ) {
				if ( ! alive.current ) {
					return;
				}
				setCarousel( withKeys( data ) );
				outsideState[ 1 ]( [] );
				if ( ! data.items.length ) {
					setNotice( { status: 'warning', text: 'picks' === data.type
						? t( 'Não encontrei discos neste post. Cada um precisa de um título, um texto e o player do Spotify ou do YouTube. Salve o post e tente de novo.' )
						: t( 'Não encontrei singles neste post. Cada um precisa de um texto seguido do player do Spotify ou do YouTube. Salve o post e tente de novo.' ) } );
				}
			} ).catch( fail ).then( function () {
				if ( alive.current ) {
					setBusy( '' );
				}
			} );
		}

		useEffect( function () {
			alive.current = true;
			open( false );
			return function () {
				save();
				alive.current = false;
			};
		}, [] );

		// Load whatever photo is chosen but not loaded yet.
		useEffect( function () {
			if ( ! carousel ) {
				return;
			}
			carousel.items.concat( carousel.photo ? [ carousel ] : [] ).forEach( function ( item ) {
				( item === carousel ? [ 'photo' ] : PHOTOS[ carousel.type ] ).forEach( function ( name ) {
					var photo = item[ name ];
					if ( photo.img || photo.loading || photo.failed || ( ! photo.url && ( 'cover' !== name || ! item.source ) ) ) {
						return;
					}
					changePhoto( item.key, name, { loading: true }, true );
					( photo.url
						? render.loadImage( photo.url )
						: api( postId, '/cover?source=' + encodeURIComponent( item.source ) ).then( function ( result ) {
							return render.loadImage( result.image );
						} )
					).then( function ( img ) {
						changePhoto( item.key, name, { img: img, loading: false }, true );
					}, function () {
						changePhoto( item.key, name, { loading: false, failed: true }, true );
					} );
				} );
			} );
		} );

		function write() {
			var hasTexts = carousel.subtitle || carousel.intro || carousel.caption || carousel.items.some( function ( item ) {
				return item.text || item.quote || item.headline || item.names;
			} );
			// A second click on the button confirms.
			if ( hasTexts && 'confirm' !== busy ) {
				setBusy( 'confirm' );
				return;
			}
			setBusy( 'write' );
			setNotice( null );
			api( postId, '/texts', { method: 'POST', data: { note: carousel.note || '' } } ).then( function ( texts ) {
				if ( ! alive.current ) {
					return;
				}
				if ( 'review' === carousel.type ) {
					outsideState[ 1 ]( texts.outside );
					change( function ( current ) {
						return {
							caption: texts.caption,
							items: [ Object.assign( {}, current.items[ 0 ], { headline: texts.headline, text: texts.text, names: texts.names } ) ]
						};
					} );
					return;
				}
				if ( 'news' === carousel.type ) {
					change( function ( current ) {
						return {
							headline: texts.headline,
							intro: texts.intro,
							event: texts.event,
							details: texts.details,
							caption: texts.caption,
							items: [ Object.assign( {}, current.items[ 0 ], texts.items[ 0 ] ) ]
						};
					} );
					return;
				}
				if ( 'discover' === carousel.type ) {
					change( function ( current ) {
						return {
							artist: texts.artist,
							place: texts.place,
							event: texts.event,
							details: texts.details,
							caption: texts.caption,
							items: [ Object.assign( {}, current.items[ 0 ], texts.items[ 0 ] ) ]
						};
					} );
					return;
				}
				if ( 'interview' === carousel.type ) {
					change( function ( current ) {
						return {
							artist: texts.artist,
							headline: texts.headline,
							intro: texts.intro,
							closing: texts.closing,
							caption: texts.caption,
							items: current.items.map( function ( item, i ) {
								return Object.assign( {}, item, texts.items[ i ] );
							} )
						};
					} );
					return;
				}
				change( function ( current ) {
					var written = texts.items.slice();
					return {
						subtitle: texts.subtitle,
						caption: texts.caption,
						tag: texts.tag,
						// Match by player, so singles the editor moved or removed stay that way.
						items: current.items.map( function ( item, i ) {
							var at = written.findIndex( function ( w ) {
								return w && ( item.source ? w.source === item.source : ! w.source && w.artist === item.artist );
							} );
							if ( at < 0 && ! item.source && texts.items.length === current.items.length && written[ i ] ) {
								at = i;
							}
							if ( at < 0 ) {
								return item;
							}
							var w = written[ at ];
							written[ at ] = null;
							return Object.assign( {}, item, w, { source: item.source } );
						} )
					};
				} );
			} ).catch( fail ).then( function () {
				if ( alive.current ) {
					setBusy( '' );
				}
			} );
		}

		function makeFiles() {
			return Promise.all( slidesOf( carousel ).map( function ( slide, i ) {
				return toBlob( slide, i ).then( function ( blob ) {
					return new File( [ blob ], fileName( carousel, i ), { type: 'image/jpeg' } );
				} );
			} ) );
		}

		function downloadAll() {
			setBusy( 'download' );
			setNotice( null );
			save();
			makeFiles().then( function ( files ) {
				// On phones the share sheet saves every image to the gallery at once.
				var touch = window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches;
				if ( touch && navigator.canShare && navigator.canShare( { files: files } ) ) {
					return navigator.share( { files: files } ).catch( function ( error ) {
						if ( 'AbortError' !== error.name ) {
							throw error;
						}
					} );
				}
				return files.reduce( function ( chain, file ) {
					return chain.then( function () {
						download( file, file.name );
						return wait( 350 );
					} );
				}, Promise.resolve() );
			} ).catch( fail ).then( function () {
				if ( alive.current ) {
					setBusy( '' );
				}
			} );
		}

		function moveItem( index, by ) {
			change( function ( current ) {
				var items = current.items.slice();
				items.splice( index + by, 0, items.splice( index, 1 )[ 0 ] );
				return { items: items };
			} );
		}

		if ( ! carousel ) {
			return el(
				'div',
				{ className: 'uf-carousel' },
				notice ? el( C.Notice, { status: notice.status, isDismissible: false }, notice.text ) : el( C.Spinner )
			);
		}

		function captionBox() {
			return el(
				wp.element.Fragment,
				null,
				el( 'h3', null, t( 'Legenda do post' ) ),
				el( C.TextareaControl, {
					label: t( 'Legenda' ),
					hideLabelFromVision: true,
					value: carousel.caption,
					rows: 12,
					__nextHasNoMarginBottom: true,
					onChange: function ( value ) {
						change( function () {
							return { caption: value };
						} );
					}
				} ),
				el( C.Button, {
					variant: 'secondary',
					disabled: ! carousel.caption,
					onClick: function () {
						copyText( carousel.caption ).then( function () {
							setNotice( null );
							setBusy( 'copied' );
							setTimeout( function () {
								if ( alive.current ) {
									setBusy( function ( now ) { return 'copied' === now ? '' : now; } );
								}
							}, 2000 );
						}, function () {
							setNotice( { status: 'error', text: t( 'Não deu para copiar. Selecione o texto e copie à mão.' ) } );
						} );
					}
				}, 'copied' === busy ? t( 'Legenda copiada.' ) : t( 'Copiar legenda' ) )
			);
		}

		/** Name of an item, with the buttons to move and remove it. */
		function itemHead( item, i, name ) {
			return el(
				'div',
				{ className: 'uf-carousel__title' },
				el( 'h3', null, ( i + 1 ) + '. ' + name ),
				el( C.Button, { size: 'small', icon: 'arrow-up-alt2', label: t( 'Mover para cima' ), disabled: 0 === i, onClick: function () { moveItem( i, -1 ); } } ),
				el( C.Button, { size: 'small', icon: 'arrow-down-alt2', label: t( 'Mover para baixo' ), disabled: i === carousel.items.length - 1, onClick: function () { moveItem( i, 1 ); } } ),
				el( C.Button, {
					size: 'small',
					icon: 'trash',
					label: t( 'Tirar do carrossel' ),
					onClick: function () {
						change( function ( current ) {
							return { items: current.items.filter( function ( other ) { return other.key !== item.key; } ) };
						} );
					}
				} )
			);
		}

		/** Change handler of one of the carousel's own fields. */
		function ownField( key ) {
			return function ( value ) {
				change( function () {
					var update = {};
					update[ key ] = value;
					return update;
				} );
			};
		}

		/** Slides of an interview, with their fields. */
		function interviewSlides() {
			var slides = slidesOf( carousel );
			function photoControl( key, photo ) {
				return el( PhotoControl, {
					label: t( 'Foto' ),
					photo: photo,
					failedText: t( 'Não consegui abrir a foto. Escolha outra.' ),
					onChange: function ( values ) {
						changePhoto( key, 'photo', values );
					}
				} );
			}
			function preview( index, key, label ) {
				return el( Preview, {
					slide: slides[ index ],
					index: Math.max( 0, index - 1 ),
					label: label,
					onMove: function ( photo, position ) {
						changePhoto( key, photo, position );
					}
				} );
			}
			return [
				el(
					'div',
					{ className: 'uf-carousel__slide', key: 'cover' },
					preview( 0, '', t( 'Card de abertura' ) ),
					el(
						'div',
						{ className: 'uf-carousel__fields' },
						el( 'h3', null, t( 'Abertura' ) ),
						el( C.TextControl, { label: t( 'Entrevistado' ), value: carousel.artist, __nextHasNoMarginBottom: true, onChange: ownField( 'artist' ) } ),
						el( C.TextControl, { label: t( 'Chamada' ), value: carousel.headline, __nextHasNoMarginBottom: true, onChange: ownField( 'headline' ) } ),
						el( C.TextareaControl, { label: t( 'Frase de abertura' ), value: carousel.intro, rows: 4, __nextHasNoMarginBottom: true, onChange: ownField( 'intro' ) } ),
						photoControl( '', carousel.photo ),
						el( 'p', { className: 'uf-carousel__note' }, t( 'Arraste a foto no card para ajustar o enquadramento. Ela fica em preto e branco sozinha. O quadro é alto e estreito: fotos em pé funcionam melhor.' ) )
					)
				)
			].concat(
				carousel.items.map( function ( item, i ) {
					var name = t( 'Fala' ) + ' ' + ( i + 1 );
					function field( key ) {
						return function ( value ) {
							var update = {};
							update[ key ] = value;
							if ( 'quote' === key ) {
								update.altered = false;
							}
							changeItem( item.key, update );
						};
					}
					return el(
						'div',
						{ className: 'uf-carousel__slide', key: item.key },
						preview( i + 1, item.key, name ),
						el(
							'div',
							{ className: 'uf-carousel__fields' },
							itemHead( item, i, t( 'Fala' ) ),
							el( C.TextareaControl, { label: t( 'Fala do entrevistado' ), help: t( 'As aspas entram sozinhas.' ), value: item.quote, rows: 3, __nextHasNoMarginBottom: true, onChange: field( 'quote' ) } ),
							item.altered ? el( 'p', { className: 'uf-carousel__warning' }, t( 'Esta fala não está na entrevista palavra por palavra. Compare com o post.' ) ) : null,
							el( C.TextareaControl, { label: t( 'Texto' ), value: item.text, rows: 5, __nextHasNoMarginBottom: true, onChange: field( 'text' ) } ),
							photoControl( item.key, item.photo )
						)
					);
				} ),
				[ el(
					'div',
					{ className: 'uf-carousel__slide', key: 'closing' },
					el( Preview, { slide: slides[ slides.length - 1 ], index: 0, label: t( 'Card final' ) } ),
					el(
						'div',
						{ className: 'uf-carousel__fields' },
						el( 'h3', null, t( 'Card final' ) ),
						el( C.TextareaControl, { label: t( 'Assuntos da conversa' ), value: carousel.closing, rows: 5, __nextHasNoMarginBottom: true, onChange: ownField( 'closing' ) } ),
						captionBox()
					)
				) ]
			);
		}

		/** What Claude should know besides the post, for the news and Você Precisa Conhecer. */
		function noteBox() {
			return el(
				'div',
				{ className: 'uf-carousel__fields uf-carousel__intro', key: 'note' },
				el( C.TextareaControl, {
					label: t( 'O que mudou desde o post? (opcional)' ),
					help: t( 'Troca de banda, novo horário, ingressos esgotados. O Claude usa isto no lugar do que está no post. Ele escreve para publicar hoje: se for outro dia, diga aqui.' ),
					value: carousel.note,
					rows: 2,
					__nextHasNoMarginBottom: true,
					onChange: ownField( 'note' )
				} )
			);
		}

		/** Slides of a news story, with their fields. */
		function newsSlides() {
			var slides = slidesOf( carousel );
			var item = carousel.items[ 0 ];
			function itemField( key ) {
				return function ( value ) {
					var update = {};
					update[ key ] = value;
					changeItem( item.key, update );
				};
			}
			// key: '' for the cover's photo, which is the carousel's own.
			function photoControl( key, label, photo ) {
				return el( PhotoControl, {
					label: label,
					photo: photo,
					failedText: t( 'Não consegui abrir a foto. Escolha outra.' ),
					onChange: function ( values ) {
						changePhoto( key, 'photo', values );
					}
				} );
			}
			function row( index, key, label, fields ) {
				return el(
					'div',
					{ className: 'uf-carousel__slide', key: index },
					el( Preview, {
						slide: slides[ index ],
						index: 0,
						label: label,
						onMove: index < 2 ? function ( photo, position ) {
							changePhoto( key, photo, position );
						} : null
					} ),
					el( 'div', { className: 'uf-carousel__fields' }, el( 'h3', null, label ), fields )
				);
			}
			return [
				noteBox(),
				row( 0, '', t( 'Abertura' ), el(
					wp.element.Fragment,
					null,
					el( C.TextControl, { label: t( 'Título' ), value: carousel.headline, __nextHasNoMarginBottom: true, onChange: ownField( 'headline' ) } ),
					el( C.TextareaControl, { label: t( 'Frase de abertura' ), value: carousel.intro, rows: 3, __nextHasNoMarginBottom: true, onChange: ownField( 'intro' ) } ),
					photoControl( '', t( 'Foto' ), carousel.photo ),
					el( 'p', { className: 'uf-carousel__note' }, t( 'Arraste a foto no card para ajustar o enquadramento. Ela fica em preto e branco sozinha.' ) )
				) ),
				row( 1, item.key, t( 'Texto e cartaz' ), el(
					wp.element.Fragment,
					null,
					el( C.TextControl, { label: t( 'Chamada' ), value: item.headline, __nextHasNoMarginBottom: true, onChange: itemField( 'headline' ) } ),
					el( C.TextareaControl, { label: t( 'Texto' ), value: item.text, rows: 6, __nextHasNoMarginBottom: true, onChange: itemField( 'text' ) } ),
					photoControl( item.key, t( 'Cartaz ou foto' ), item.photo ),
					item.photo.id && item.photo.id === carousel.photo.id
						? el( 'p', { className: 'uf-carousel__note' }, t( 'É a mesma foto da abertura. Se tiver o cartaz do show, use aqui.' ) )
						: null
				) ),
				row( 2, '', t( 'Serviço' ), el(
					wp.element.Fragment,
					null,
					el( C.TextControl, { label: t( 'Nome do evento' ), value: carousel.event, __nextHasNoMarginBottom: true, onChange: ownField( 'event' ) } ),
					el( C.TextareaControl, { label: t( 'Local, data e ingressos' ), help: t( 'Uma linha em branco separa os blocos.' ), value: carousel.details, rows: 8, __nextHasNoMarginBottom: true, onChange: ownField( 'details' ) } ),
					captionBox()
				) )
			];
		}

		/** Slides of a Você Precisa Conhecer column, with their fields. */
		function discoverSlides() {
			var slides = slidesOf( carousel );
			var item = carousel.items[ 0 ];
			function itemField( key ) {
				return function ( value ) {
					var update = {};
					update[ key ] = value;
					changeItem( item.key, update );
				};
			}
			function photoControl( name, label, failedText ) {
				return el( PhotoControl, {
					label: label,
					photo: item[ name ],
					failedText: failedText || t( 'Não consegui abrir a foto. Escolha outra.' ),
					onChange: function ( values ) {
						changePhoto( item.key, name, values );
					}
				} );
			}
			function row( index, label, fields ) {
				return el(
					'div',
					{ className: 'uf-carousel__slide', key: index },
					el( Preview, {
						slide: slides[ index ],
						index: 0,
						label: label,
						onMove: index < 3 ? function ( photo, position ) {
							changePhoto( item.key, photo, position );
						} : null
					} ),
					el( 'div', { className: 'uf-carousel__fields' }, el( 'h3', null, label ), fields )
				);
			}
			return [
				noteBox(),
				row( 0, t( 'Abertura' ), el(
					wp.element.Fragment,
					null,
					el( 'div', { className: 'uf-carousel__pair' },
						el( C.TextControl, { label: t( 'Artista' ), value: carousel.artist, __nextHasNoMarginBottom: true, onChange: ownField( 'artist' ) } ),
						el( C.TextControl, { label: t( 'De onde é' ), value: carousel.place, __nextHasNoMarginBottom: true, onChange: ownField( 'place' ) } )
					),
					el( 'div', { className: 'uf-carousel__pair' },
						photoControl( 'band', t( 'Foto da esquerda' ) ),
						photoControl( 'band2', t( 'Foto da direita' ) )
					),
					el( 'p', { className: 'uf-carousel__note' }, t( 'Arraste as fotos no card para ajustar o enquadramento. Elas ficam em preto e branco sozinhas.' ) )
				) ),
				row( 1, t( 'Quem é' ), el(
					wp.element.Fragment,
					null,
					el( C.TextareaControl, { label: t( 'Texto' ), value: item.text, rows: 6, __nextHasNoMarginBottom: true, onChange: itemField( 'text' ) } ),
					photoControl( 'cover', t( 'Capa do álbum' ), t( 'Não consegui buscar a capa. Escolha uma imagem.' ) ),
					el( 'p', { className: 'uf-carousel__note' }, t( 'A capa vem do player do post. Se o texto fala de outro disco, troque.' ) )
				) ),
				row( 2, t( 'Show ou mais sobre o artista' ), el(
					wp.element.Fragment,
					null,
					el( C.TextControl, { label: t( 'Chamada' ), value: item.headline, __nextHasNoMarginBottom: true, onChange: itemField( 'headline' ) } ),
					el( C.TextareaControl, { label: t( 'Texto' ), value: item.more, rows: 6, __nextHasNoMarginBottom: true, onChange: itemField( 'more' ) } ),
					photoControl( 'photo', t( 'Foto' ) ),
					el( 'p', { className: 'uf-carousel__note' }, t( 'O quadro é alto e estreito: fotos em pé funcionam melhor.' ) )
				) ),
				row( 3, t( 'Card final' ), el(
					wp.element.Fragment,
					null,
					el( C.TextControl, { label: t( 'Faixa no topo' ), value: carousel.event, __nextHasNoMarginBottom: true, onChange: ownField( 'event' ) } ),
					el( C.TextareaControl, { label: t( 'Serviço do show ou resumo' ), help: t( 'Uma linha em branco separa os blocos.' ), value: carousel.details, rows: 8, __nextHasNoMarginBottom: true, onChange: ownField( 'details' ) } ),
					captionBox()
				) )
			];
		}

		/** Slides of an Indispensáveis column, with their fields. */
		function picksSlides() {
			var slides = slidesOf( carousel );
			return [
				el(
					'div',
					{ className: 'uf-carousel__slide', key: 'cover' },
					el( Preview, {
						slide: slides[ 0 ],
						index: 0,
						label: t( 'Card de abertura' ),
						onMove: function ( photo, position ) {
							changePhoto( '', photo, position );
						}
					} ),
					el(
						'div',
						{ className: 'uf-carousel__fields' },
						el( 'h3', null, t( 'Abertura' ) ),
						el( 'div', { className: 'uf-carousel__pair' },
							el( C.TextControl, { label: t( 'Convidado' ), value: carousel.guest, __nextHasNoMarginBottom: true, onChange: ownField( 'guest' ) } ),
							el( C.TextControl, { label: t( 'Banda' ), value: carousel.group, __nextHasNoMarginBottom: true, onChange: ownField( 'group' ) } )
						),
						el( C.TextareaControl, { label: t( 'Frase de abertura' ), value: carousel.subtitle, rows: 3, __nextHasNoMarginBottom: true, onChange: ownField( 'subtitle' ) } ),
						el( C.TextControl, { label: t( 'Faixa no topo dos discos' ), value: carousel.tag, __nextHasNoMarginBottom: true, onChange: ownField( 'tag' ) } ),
						el( PhotoControl, {
							label: t( 'Foto do convidado' ),
							photo: carousel.photo,
							failedText: t( 'Não consegui abrir a foto. Escolha outra.' ),
							onChange: function ( values ) {
								changePhoto( '', 'photo', values );
							}
						} ),
						el( 'p', { className: 'uf-carousel__note' }, t( 'Arraste a foto no card para ajustar o enquadramento. Ela fica em preto e branco sozinha e aparece também no fundo do card final.' ) )
					)
				)
			].concat(
				carousel.items.map( function ( item, i ) {
					var name = item.artist || t( 'Disco' ) + ' ' + ( i + 1 );
					function field( key ) {
						return function ( value ) {
							var update = {};
							update[ key ] = value;
							if ( 'text' === key ) {
								update.altered = false;
							}
							changeItem( item.key, update );
						};
					}
					return el(
						'div',
						{ className: 'uf-carousel__slide', key: item.key },
						el( Preview, {
							slide: slides[ i + 1 ],
							index: i,
							label: name,
							onMove: function ( photo, position ) {
								changePhoto( item.key, photo, position );
							}
						} ),
						el(
							'div',
							{ className: 'uf-carousel__fields' },
							itemHead( item, i, name ),
							el( 'div', { className: 'uf-carousel__pair' },
								el( C.TextControl, { label: t( 'Artista' ), value: item.artist, __nextHasNoMarginBottom: true, onChange: field( 'artist' ) } ),
								el( C.TextControl, { label: t( 'Álbum' ), value: item.album, __nextHasNoMarginBottom: true, onChange: field( 'album' ) } )
							),
							el( 'div', { className: 'uf-carousel__pair' },
								el( C.TextControl, { label: t( 'Ano' ), value: item.year, inputMode: 'numeric', __nextHasNoMarginBottom: true, onChange: field( 'year' ) } ),
								el( C.TextControl, { label: t( 'Gravadora' ), value: item.label, __nextHasNoMarginBottom: true, onChange: field( 'label' ) } )
							),
							el( 'p', { className: 'uf-carousel__note' }, t( 'O ano e a gravadora não estão no post: o Claude preenche de memória, então confira.' ) ),
							el( C.TextareaControl, { label: t( 'Fala do convidado' ), value: item.text, rows: 4, __nextHasNoMarginBottom: true, onChange: field( 'text' ) } ),
							item.altered ? el( 'p', { className: 'uf-carousel__warning' }, t( 'O Claude mudou palavras da fala, além de cortar. Compare com o post.' ) ) : null,
							el( PhotoControl, {
								label: t( 'Capa do álbum' ),
								photo: item.cover,
								failedText: t( 'Não consegui buscar a capa. Escolha uma imagem.' ),
								onChange: function ( values ) {
									changePhoto( item.key, 'cover', values );
								}
							} )
						)
					);
				} ),
				[ el(
					'div',
					{ className: 'uf-carousel__slide', key: 'closing' },
					el( Preview, { slide: slides[ slides.length - 1 ], index: 0, label: t( 'Card final' ) } ),
					el( 'div', { className: 'uf-carousel__fields' }, captionBox() )
				) ]
			);
		}

		/** Slides of an album review, with their fields. */
		function reviewSlides() {
			var slides = slidesOf( carousel );
			var item = carousel.items[ 0 ];
			var outside = outsideState[ 0 ].filter( function ( name ) {
				return item.names.split( '\n' ).indexOf( name ) >= 0;
			} );
			function field( key ) {
				return function ( value ) {
					var update = {};
					update[ key ] = value;
					changeItem( item.key, update );
				};
			}
			function photoControl( name, label, failedText ) {
				return el( PhotoControl, {
					label: label,
					photo: item[ name ],
					failedText: failedText,
					onChange: function ( values ) {
						changePhoto( item.key, name, values );
					}
				} );
			}
			function row( index, label, fields ) {
				return el(
					'div',
					{ className: 'uf-carousel__slide', key: index },
					el( Preview, {
						slide: slides[ index ],
						index: 0,
						label: label,
						onMove: index < 2 ? function ( photo, position ) {
							changePhoto( item.key, photo, position );
						} : null
					} ),
					el( 'div', { className: 'uf-carousel__fields' }, el( 'h3', null, label ), fields )
				);
			}
			return [
				row( 0, t( 'Capa' ), el(
					wp.element.Fragment,
					null,
					el( 'div', { className: 'uf-carousel__pair' },
						el( C.TextControl, { label: t( 'Artista' ), value: item.artist, __nextHasNoMarginBottom: true, onChange: field( 'artist' ) } ),
						el( C.TextControl, { label: t( 'Álbum' ), value: item.album, __nextHasNoMarginBottom: true, onChange: field( 'album' ) } )
					),
					el( C.TextControl, { label: t( 'Gravadora e ano' ), value: item.details, __nextHasNoMarginBottom: true, onChange: field( 'details' ) } ),
					photoControl( 'cover', t( 'Capa do álbum' ), t( 'Não consegui abrir a capa. Escolha outra imagem.' ) )
				) ),
				row( 1, t( 'Texto e fotos' ), el(
					wp.element.Fragment,
					null,
					el( C.TextControl, { label: t( 'Chamada' ), value: item.headline, __nextHasNoMarginBottom: true, onChange: field( 'headline' ) } ),
					el( C.TextareaControl, { label: t( 'Texto' ), value: item.text, rows: 6, __nextHasNoMarginBottom: true, onChange: field( 'text' ) } ),
					el( 'div', { className: 'uf-carousel__pair' },
						photoControl( 'band', t( 'Foto da esquerda' ), t( 'Não consegui abrir a foto. Escolha outra.' ) ),
						photoControl( 'band2', t( 'Foto da direita' ), t( 'Não consegui abrir a foto. Escolha outra.' ) )
					),
					el( 'p', { className: 'uf-carousel__note' }, t( 'Arraste as fotos no card para ajustar o enquadramento. Elas ficam em preto e branco sozinhas.' ) )
				) ),
				row( 2, t( 'Para quem curte' ), el(
					wp.element.Fragment,
					null,
					el( C.TextareaControl, {
						label: t( 'Artistas parecidos' ),
						help: t( 'Um por linha, até cinco.' ),
						value: item.names,
						rows: 5,
						__nextHasNoMarginBottom: true,
						onChange: field( 'names' )
					} ),
					outside.length
						? el( 'p', { className: 'uf-carousel__warning' }, wp.i18n.sprintf( t( 'Sugestões do Claude que não estão na resenha, confira: %s' ), outside.join( ', ' ) ) )
						: null,
					captionBox()
				) )
			];
		}

		var isReview = 'review' === carousel.type;
		var isPicks = 'picks' === carousel.type;
		var isInterview = 'interview' === carousel.type;
		var isNews = 'news' === carousel.type;
		var isDiscover = 'discover' === carousel.type;
		var isSingles = 'singles' === carousel.type;
		// Something is missing on a slide of a review, an interview, a news story or a Você Precisa Conhecer.
		var incomplete = isReview || isDiscover
			? ! carousel.items[ 0 ].text || ( isDiscover && ( ! carousel.items[ 0 ].more || ! carousel.details ) ) || PHOTOS[ carousel.type ].some( function ( name ) { return ! carousel.items[ 0 ][ name ].img; } )
			: isNews ? ! carousel.headline || ! carousel.intro || ! carousel.details || ! carousel.photo.img || ! carousel.items[ 0 ].text || ! carousel.items[ 0 ].photo.img
			: isInterview && ( ! carousel.intro || ! carousel.photo.img || carousel.items.some( function ( item ) { return ! item.quote || ! item.photo.img; } ) );
		var missing = isReview || isInterview || isNews || isDiscover ? 0 : carousel.items.filter( function ( item ) {
			return ! item.text || ! item.cover.img || ( item.band && ! item.band.img );
		} ).length;
		var working = 'load' === busy || 'write' === busy || 'download' === busy;

		return el(
			'div',
			{ className: 'uf-carousel' },
			el(
				'div',
				{ className: 'uf-carousel__bar' },
				el( C.Button, {
					variant: 'secondary',
					onClick: write,
					isBusy: 'write' === busy,
					disabled: working || !! config.aiProblem || ! carousel.items.length,
					accessibleWhenDisabled: true
				}, 'write' === busy
					? t( 'Escrevendo…' )
					: ( 'confirm' === busy ? t( 'Substituir os textos atuais?' ) : t( 'Escrever textos com o Claude' ) ) ),
				el( C.Button, {
					variant: 'primary',
					onClick: downloadAll,
					isBusy: 'download' === busy,
					disabled: working || ! carousel.items.length,
					accessibleWhenDisabled: true
				}, t( 'Baixar imagens' ) ),
				el( C.Button, {
					variant: 'tertiary',
					disabled: working,
					accessibleWhenDisabled: true,
					onClick: function () {
						open( true );
					}
				}, t( 'Recomeçar a partir do post' ) ),
				incomplete
					? el( 'span', { className: 'uf-carousel__note' }, t( 'Falta texto ou foto em algum card.' ) )
					: null,
				missing ? el( 'span', { className: 'uf-carousel__note' }, wp.i18n.sprintf( isPicks ? t( 'Discos com texto ou capa faltando: %d' ) : t( 'Singles com texto ou foto faltando: %d' ), missing ) ) : null
			),
			config.aiProblem ? el( 'p', { className: 'uf-carousel__note' }, config.aiProblem ) : null,
			el( 'p', { className: 'uf-carousel__note' }, wp.i18n.sprintf( t( 'Fotos enviadas por esta janela são apagadas %d dias depois da última alteração no carrossel, se nada mais no site usar. Baixe as imagens antes.' ), config.keepDays ) ),
			notice ? el( C.Notice, { status: notice.status, onRemove: function () { setNotice( null ); } }, notice.text ) : null,
			isReview ? reviewSlides() : null,
			isPicks ? picksSlides() : null,
			isInterview ? interviewSlides() : null,
			isNews ? newsSlides() : null,
			isDiscover ? discoverSlides() : null,
			! isSingles ? null : el(
				'div',
				{ className: 'uf-carousel__slide' },
				el( Preview, {
					slide: { type: 'cover', subtitle: carousel.subtitle, number: carousel.number },
					label: t( 'Card de abertura' )
				} ),
				el(
					'div',
					{ className: 'uf-carousel__fields' },
					el( 'h3', null, t( 'Abertura' ) ),
					el( C.TextControl, {
						label: t( 'Número da edição' ),
						value: carousel.number,
						inputMode: 'numeric',
						__nextHasNoMarginBottom: true,
						onChange: function ( value ) {
							change( function () {
								return { number: value.replace( /\D/g, '' ).slice( 0, 4 ) };
							} );
						}
					} ),
					el( C.TextareaControl, {
						label: t( 'Frase de abertura' ),
						value: carousel.subtitle,
						rows: 3,
						__nextHasNoMarginBottom: true,
						onChange: function ( value ) {
							change( function () {
								return { subtitle: value };
							} );
						}
					} )
				)
			),
			! isSingles ? null : carousel.items.map( function ( item, i ) {
				var name = item.artist || t( 'Single' ) + ' ' + ( i + 1 );
				function field( key ) {
					return function ( value ) {
						var update = {};
						update[ key ] = value;
						changeItem( item.key, update );
					};
				}
				return el(
					'div',
					{ className: 'uf-carousel__slide', key: item.key },
					el( Preview, {
						slide: Object.assign( { type: 'single' }, item ),
						index: i,
						label: name,
						onMove: function ( photo, position ) {
							changePhoto( item.key, photo, position );
						}
					} ),
					el(
						'div',
						{ className: 'uf-carousel__fields' },
						itemHead( item, i, name ),
						el( 'div', { className: 'uf-carousel__pair' },
							el( C.TextControl, { label: t( 'Artista' ), value: item.artist, __nextHasNoMarginBottom: true, onChange: field( 'artist' ) } ),
							el( C.TextControl, { label: t( 'Música' ), value: item.song, __nextHasNoMarginBottom: true, onChange: field( 'song' ) } )
						),
						el( C.TextareaControl, { label: t( 'Texto' ), value: item.text, rows: 4, __nextHasNoMarginBottom: true, onChange: field( 'text' ) } ),
						el( 'div', { className: 'uf-carousel__pair' },
							el( PhotoControl, {
								label: t( 'Capa do single' ),
								photo: item.cover,
								failedText: t( 'Não consegui buscar a capa. Escolha uma imagem.' ),
								onChange: function ( values ) {
									changePhoto( item.key, 'cover', values );
								}
							} ),
							el( PhotoControl, {
								label: t( 'Foto da banda' ),
								photo: item.band,
								failedText: t( 'Não consegui abrir a foto. Escolha outra.' ),
								onChange: function ( values ) {
									changePhoto( item.key, 'band', values );
								}
							} )
						),
						el( 'p', { className: 'uf-carousel__note' }, t( 'Arraste a foto no card para ajustar o enquadramento. A foto da banda fica em preto e branco sozinha.' ) )
					)
				);
			} ),
			! isSingles ? null : el(
				'div',
				{ className: 'uf-carousel__slide' },
				el( Preview, { slide: { type: 'closing' }, label: t( 'Card final' ) } ),
				el( 'div', { className: 'uf-carousel__fields' }, captionBox() )
			)
		);
	}

	function CarouselBox( props ) {
		var openState = useState( false );
		var state = useSelect( function ( select ) {
			var editor = select( 'core/editor' );
			return { id: editor.getCurrentPostId(), dirty: editor.isEditedPostDirty() };
		}, [] );

		if ( ! config.hasArt ) {
			return el( 'p', { className: 'uf-share__note' }, t( 'Faltam as imagens do carrossel. Envie a pasta inteira do plugin Compartilhar.' ) );
		}
		return el(
			'div',
			null,
			el( 'p', { className: 'uf-share__note' }, {
				review: t( 'Monta os cards da resenha com a capa, os textos e as fotos.' ),
				interview: t( 'Monta os cards da entrevista com as falas, os textos e as fotos.' ),
				news: t( 'Monta os cards da notícia com os textos, as fotos e o serviço do show.' )
			}[ props.type ] || t( 'Monta os cards da coluna com os textos, as capas e as fotos.' ) ),
			state.dirty ? el( 'p', { className: 'uf-share__note' }, t( 'Há alterações não salvas. O carrossel usa a versão salva do post.' ) ) : null,
			el( C.Button, { variant: 'secondary', onClick: function () { openState[ 1 ]( true ); } }, t( 'Montar carrossel' ) ),
			openState[ 0 ]
				? el( C.Modal, {
					title: {
						singles: t( 'Carrossel da Singles Singulares' ),
						review: t( 'Carrossel da resenha' ),
						picks: t( 'Carrossel da Indispensáveis' ),
						interview: t( 'Carrossel da entrevista' ),
						news: t( 'Carrossel da notícia' ),
						discover: t( 'Carrossel da Você Precisa Conhecer' )
					}[ props.type ],
					className: 'uf-carousel-modal',
					shouldCloseOnClickOutside: false,
					onRequestClose: function () {
						openState[ 1 ]( false );
					}
				}, el( Carousel, { postId: state.id } ) )
				: null
		);
	}

	function CarouselPlugin() {
		var type = useSelect( function ( select ) {
			var categories = ( select( 'core/editor' ).getCurrentPostAttribute( 'categories' ) || [] ).map( Number );
			var found = categories.map( function ( id ) {
				return config.types[ id ];
			} );
			// Same order as the server: a post in several of these categories gets the first carousel.
			return [ 'singles', 'review', 'picks', 'interview', 'discover', 'news' ].filter( function ( type ) {
				return found.indexOf( type ) >= 0;
			} )[ 0 ] || '';
		}, [] );
		if ( ! type ) {
			return null;
		}
		return el(
			wp.element.Fragment,
			null,
			PluginPostPublishPanel
				? el( PluginPostPublishPanel, { title: t( 'Carrossel do Instagram' ), initialOpen: true, className: 'uf-share-panel' }, el( CarouselBox, { type: type, key: type } ) )
				: null,
			PluginDocumentSettingPanel
				? el( PluginDocumentSettingPanel, { name: 'uf-carousel', title: t( 'Carrossel do Instagram' ), className: 'uf-share-panel' }, el( CarouselBox, { type: type, key: type } ) )
				: null
		);
	}

	wp.plugins.registerPlugin( 'uf-carousel', { render: CarouselPlugin } );
} )( window.wp );
