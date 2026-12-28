/* Compartilhar Under Floripa: draws the Instagram carousel slides on a canvas. Plain JS, no build step. */
( function ( window ) {
	'use strict';

	var WIDTH = 1080;
	var HEIGHT = 1350;
	var WHITE = '#f7f6f5';

	// Polaroid (art/polaroid.webp): frame of FRAME_W × FRAME_H, with the tape sticking out above it.
	var FRAME_W = 496;
	var FRAME_H = 471;
	var POLAROID_SCALE = FRAME_W / 994;
	var POLAROID_TOP = 140 * POLAROID_SCALE;
	// The photo goes under the frame and shows through its hole, a little larger than the hole.
	var PHOTO_W = 480;
	var PHOTO_H = 446;

	// Centre and tilt of the two polaroids, copied from the hand-made carousels. Slides take turns.
	var LAYOUTS = [
		{ cover: [ 280, 515, 2 ], band: [ 281, 1106, -3.5 ] },
		{ cover: [ 262, 515, 2 ], band: [ 265, 1095, 5.8 ] },
		{ cover: [ 277, 505, -4.2 ], band: [ 268, 1095, -6.5 ] },
		{ cover: [ 273, 515, -2.7 ], band: [ 277, 1121, 1.8 ] },
		{ cover: [ 267, 511, -1.8 ], band: [ 276, 1076, 5.6 ] }
	];

	// Polaroids of the album review's slides: centre, tilt and size.
	var REVIEW_COVER = [ 540, 584, 0, 656 / FRAME_W ];
	var REVIEW_BANDS = { band: [ 320, 957, 4.9, 470 / FRAME_W ], band2: [ 805, 1093, -3.5, 470 / FRAME_W ] };

	// Art files each carousel needs.
	var ART = {
		singles: [ 'cover', 'single', 'closing', 'polaroid', 'underline' ],
		review: [ 'review-cover', 'review-text', 'review-closing', 'polaroid' ]
	};

	// Fixed labels of each art file: text, centre, baseline and size.
	var LABELS = {
		cover: [ [ 'Coluna', 540, 140, 59 ], [ 'Singles', 540, 435, 159 ], [ 'Singulares', 540, 617, 159 ] ],
		single: [ [ 'Singles Singulares', 540, 140, 58 ] ],
		closing: [ [ 'Ouça. Descubra.', 540, 246, 83 ], [ 'Compartilhe.', 540, 354, 83 ], [ 'Link na bio!', 566, 1009, 85 ] ],
		'review-cover': [ [ 'Resenha', 540, 140, 59 ] ],
		'review-closing': [ [ 'Para quem curte:', 540, 172, 59 ], [ 'Link na bio!', 566, 1009, 85 ] ]
	};

	// Space between the headline font's letters, as a part of the size.
	var HEADLINE_TRACKING = -0.012;

	// Text column of a single's slide.
	var COL_X = 781;
	var COL_W = 424;

	var assets = {};
	var loading = {};

	function loadImage( src ) {
		return new Promise( function ( resolve, reject ) {
			var img = new Image();
			img.onload = function () {
				resolve( img );
			};
			img.onerror = function () {
				reject( new Error( src ) );
			};
			img.src = src;
		} );
	}

	function loadFont( family, url, descriptors ) {
		return new window.FontFace( family, 'url("' + url + '")', descriptors || {} ).load().then( function ( face ) {
			document.fonts.add( face );
		} );
	}

	/**
	 * Loads the art and the fonts of one carousel type once.
	 *
	 * config.art: URLs by name, see ART.
	 * config.fonts: URLs of body, headline and headlineExt.
	 */
	function load( config, type ) {
		if ( loading[ type ] ) {
			return loading[ type ];
		}
		var names = ART[ type ];
		var fonts = [
			loadFont( 'UF Carousel Body', config.fonts.body ),
			loadFont( 'UF Carousel Headline', config.fonts.headline ),
			loadFont( 'UF Carousel Headline Ext', config.fonts.headlineExt )
		];
		loading[ type ] = Promise.all( [
			Promise.all( names.map( function ( name ) {
				return loadImage( config.art[ name ] );
			} ) ),
			Promise.all( fonts )
		] ).then( function ( loaded ) {
			names.forEach( function ( name, i ) {
				assets[ name ] = loaded[ 0 ][ i ];
			} );
		} );
		// Let the next attempt start over after a network error.
		loading[ type ].catch( function () {
			loading[ type ] = null;
		} );
		return loading[ type ];
	}

	function bodyFont( size ) {
		return size + 'px "UF Carousel Body", "Courier New", monospace';
	}

	function headlineFont( size ) {
		return size + 'px "UF Carousel Headline", "UF Carousel Headline Ext", Impact, sans-serif';
	}

	/** Breaks text into lines that fit the width. Line breaks in the text are kept. */
	function wrap( ctx, text, width ) {
		var lines = [];
		String( text || '' ).split( '\n' ).forEach( function ( paragraph ) {
			var line = '';
			paragraph.split( /\s+/ ).filter( Boolean ).forEach( function ( word ) {
				var next = line ? line + ' ' + word : word;
				if ( line && ctx.measureText( next ).width > width ) {
					lines.push( line );
					line = word;
				} else {
					line = next;
				}
			} );
			lines.push( line );
		} );
		while ( lines.length && ! lines[ lines.length - 1 ] ) {
			lines.pop();
		}
		return lines;
	}

	function widest( ctx, lines ) {
		return lines.reduce( function ( max, line ) {
			return Math.max( max, ctx.measureText( line ).width );
		}, 0 );
	}

	/** Largest size, from max down to min, at which the text fits the width and the number of lines. */
	function fitText( ctx, font, text, width, max, min, maxLines ) {
		var size = max;
		var lines;
		for ( ;; ) {
			ctx.font = font( size );
			lines = wrap( ctx, text, width );
			if ( size <= min || ( lines.length <= maxLines && widest( ctx, lines ) <= width ) ) {
				return { size: size, lines: lines, fits: lines.length <= maxLines && widest( ctx, lines ) <= width + 1 };
			}
			size -= 1;
		}
	}

	/**
	 * Headline text, centred on x, with the letters a little closer together than the font has them.
	 * Drawn letter by letter: older Safari has no letterSpacing on canvas.
	 */
	function headline( ctx, text, x, baseline, size ) {
		text = text.toLocaleUpperCase( 'pt-BR' );
		ctx.font = headlineFont( size );
		ctx.textAlign = 'left';
		ctx.fillStyle = WHITE;
		var letters = Array.from( text );
		var tracking = size * HEADLINE_TRACKING;
		var left = x - ( ctx.measureText( text ).width + tracking * ( letters.length - 1 ) ) / 2;
		var before = '';
		letters.forEach( function ( letter, i ) {
			before += letter;
			// Measuring the text so far, and not each letter, keeps the font's kerning.
			ctx.fillText( letter, left + ctx.measureText( before ).width - ctx.measureText( letter ).width + tracking * i, baseline );
		} );
	}

	/** The art's fixed labels, in the headline font. */
	function labels( ctx, name ) {
		LABELS[ name ].forEach( function ( label ) {
			headline( ctx, label[ 0 ], label[ 1 ], label[ 2 ], label[ 3 ] );
		} );
	}

	/** Cached black and white copy of a photo. Not ctx.filter: older Safari ignores it. */
	function grey( img ) {
		if ( img.ufGrey ) {
			return img.ufGrey;
		}
		var scale = Math.min( 1, 1400 / Math.max( img.naturalWidth, img.naturalHeight ) );
		var c = document.createElement( 'canvas' );
		c.width = Math.max( 1, Math.round( img.naturalWidth * scale ) );
		c.height = Math.max( 1, Math.round( img.naturalHeight * scale ) );
		var g = c.getContext( '2d' );
		g.drawImage( img, 0, 0, c.width, c.height );
		var data = g.getImageData( 0, 0, c.width, c.height );
		var p = data.data;
		for ( var i = 0; i < p.length; i += 4 ) {
			p[ i ] = p[ i + 1 ] = p[ i + 2 ] = 0.299 * p[ i ] + 0.587 * p[ i + 1 ] + 0.114 * p[ i + 2 ];
		}
		g.putImageData( data, 0, 0 );
		img.ufGrey = c;
		return c;
	}

	/** Size of a photo that covers the frame, and how far it can move. */
	function photoBox( photo ) {
		var w = photo.img.naturalWidth;
		var h = photo.img.naturalHeight;
		var scale = Math.max( PHOTO_W / w, PHOTO_H / h ) * ( photo.zoom || 1 );
		return {
			w: w * scale,
			h: h * scale,
			slackX: ( w * scale - PHOTO_W ) / 2,
			slackY: ( h * scale - PHOTO_H ) / 2
		};
	}

	/** photo: { img, zoom (1 to 3), x and y (-1 to 1, 0 is centred) } */
	function polaroid( ctx, place, photo, isGrey ) {
		ctx.save();
		ctx.translate( place[ 0 ], place[ 1 ] );
		ctx.rotate( place[ 2 ] * Math.PI / 180 );
		ctx.scale( place[ 3 ] || 1, place[ 3 ] || 1 );
		ctx.save();
		ctx.beginPath();
		ctx.rect( -PHOTO_W / 2, -PHOTO_H / 2, PHOTO_W, PHOTO_H );
		ctx.clip();
		if ( photo && photo.img ) {
			var box = photoBox( photo );
			ctx.drawImage(
				isGrey ? grey( photo.img ) : photo.img,
				-box.w / 2 + box.slackX * ( photo.x || 0 ),
				-box.h / 2 + box.slackY * ( photo.y || 0 ),
				box.w,
				box.h
			);
		} else {
			ctx.fillStyle = '#8c8f94';
			ctx.fillRect( -PHOTO_W / 2, -PHOTO_H / 2, PHOTO_W, PHOTO_H );
		}
		ctx.restore();
		ctx.drawImage(
			assets.polaroid,
			-FRAME_W / 2,
			-FRAME_H / 2 - POLAROID_TOP,
			FRAME_W,
			assets.polaroid.naturalHeight * POLAROID_SCALE
		);
		ctx.restore();
	}

	function bodyLines( ctx, fit, x, baseline, lineHeight ) {
		ctx.font = bodyFont( fit.size );
		ctx.textAlign = 'center';
		ctx.fillStyle = WHITE;
		fit.lines.forEach( function ( line, i ) {
			ctx.fillText( line, x, baseline + i * lineHeight );
		} );
	}

	function drawCover( ctx, slide ) {
		ctx.drawImage( assets.cover, 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'cover' );
		var fit = fitText( ctx, bodyFont, slide.subtitle, 860, 44, 30, 3 );
		var lineHeight = Math.round( fit.size * 1.36 );
		bodyLines( ctx, fit, 541, 797 - ( fit.lines.length - 1 ) * lineHeight / 2, lineHeight );
		if ( slide.number ) {
			var number = '#' + slide.number;
			var size = fitText( ctx, headlineFont, number, 260, 87, 40, 1 ).size;
			headline( ctx, number, 540, 1072, size );
		}
		return fit.fits ? [] : [ 'subtitle' ];
	}

	function drawSingle( ctx, slide, index ) {
		var problems = [];
		var layout = LAYOUTS[ index % LAYOUTS.length ];
		ctx.drawImage( assets.single, 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'single' );
		polaroid( ctx, layout.cover, slide.cover, false );
		polaroid( ctx, layout.band, slide.band, true );

		// Artist: one line over the pink stroke, or the first line over it and the rest below.
		var max = 84;
		var artist = String( slide.artist || '' ).toLocaleUpperCase( 'pt-BR' );
		var fit = fitText( ctx, headlineFont, artist, COL_W, max, Math.round( max * 0.72 ), 1 );
		if ( ! fit.fits ) {
			fit = fitText( ctx, headlineFont, artist, COL_W, max, Math.round( max * 0.66 ), 2 );
		}
		if ( ! fit.fits ) {
			fit = fitText( ctx, headlineFont, artist, COL_W, Math.round( max * 0.76 ), Math.round( max * 0.35 ), 3 );
		}
		if ( ! fit.fits ) {
			problems.push( 'artist' );
		}
		var several = fit.lines.length > 1;
		var step = Math.round( fit.size * 1.12 );
		var y = 299;
		fit.lines.forEach( function ( line, i ) {
			if ( i > 0 ) {
				y += step + ( 1 === i ? 30 : 0 );
			}
			headline( ctx, line, COL_X, y, fit.size );
		} );
		ctx.drawImage( assets.underline, 557, several ? 307 : 298 );

		// Song.
		var song = fitText( ctx, bodyFont, slide.song, COL_W, 66, 56, 1 );
		if ( ! song.fits ) {
			song = fitText( ctx, bodyFont, slide.song, COL_W, 66, 46, 2 );
		}
		if ( ! song.fits ) {
			song = fitText( ctx, bodyFont, slide.song, COL_W, 46, 30, 3 );
		}
		if ( ! song.fits ) {
			problems.push( 'song' );
		}
		var songStep = Math.round( song.size * 1.12 );
		y = several ? y + 26 + song.size * 0.8 : 328 + song.size * 0.8;
		bodyLines( ctx, song, COL_X, y, songStep );
		y += ( song.lines.length - 1 ) * songStep;

		// Text: as large as the space above the logo allows.
		var top = y + 40;
		var bottom = 1172;
		var size = 44;
		var text;
		var lineHeight;
		for ( ;; ) {
			ctx.font = bodyFont( size );
			lineHeight = Math.round( size * 1.34 );
			text = { size: size, lines: wrap( ctx, slide.text, COL_W + 8 ) };
			if ( size <= 28 || ( text.lines.length * lineHeight <= bottom - top && widest( ctx, text.lines ) <= COL_W + 8 ) ) {
				break;
			}
			size -= 1;
		}
		var spare = bottom - top - text.lines.length * lineHeight;
		if ( spare < 0 ) {
			problems.push( 'text' );
		}
		bodyLines( ctx, text, COL_X, top + Math.min( 40, Math.max( 0, spare ) / 2 ) + size * 0.8, lineHeight );
		return problems;
	}

	function drawReviewCover( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'review-cover' ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'review-cover' );
		polaroid( ctx, REVIEW_COVER, slide.cover, false );

		// Artist: one line, or two smaller ones in the same space.
		var max = 105;
		var artist = String( slide.artist || '' ).toLocaleUpperCase( 'pt-BR' );
		var fit = fitText( ctx, headlineFont, artist, 900, max, Math.round( max * 0.62 ), 1 );
		if ( ! fit.fits ) {
			fit = fitText( ctx, headlineFont, artist, 900, Math.round( max * 0.62 ), Math.round( max * 0.3 ), 2 );
		}
		if ( ! fit.fits ) {
			problems.push( 'artist' );
		}
		// A cedilla would touch the album's name.
		var baseline = /Ç/.test( fit.lines[ fit.lines.length - 1 ] ) ? 1048 : 1060;
		fit.lines.forEach( function ( line, i ) {
			headline( ctx, line, 540, baseline - ( fit.lines.length - 1 - i ) * fit.size * 1.08, fit.size );
		} );

		// Album, on the pink stroke.
		var albumMax = 56;
		var album = String( slide.album || '' ).toLocaleUpperCase( 'pt-BR' );
		fit = fitText( ctx, headlineFont, album, 500, albumMax, Math.round( albumMax * 0.7 ), 1 );
		if ( ! fit.fits ) {
			fit = fitText( ctx, headlineFont, album, 860, Math.round( albumMax * 0.7 ), Math.round( albumMax * 0.4 ), 1 );
		}
		if ( ! fit.fits ) {
			problems.push( 'album' );
		}
		headline( ctx, fit.lines.join( ' ' ), 540, 1104 + fit.size * 0.43, fit.size );

		fit = fitText( ctx, bodyFont, slide.details, 860, 50, 30, 1 );
		if ( ! fit.fits ) {
			problems.push( 'details' );
		}
		bodyLines( ctx, fit, 530, 1222, Math.round( fit.size * 1.2 ) );
		return problems;
	}

	function drawReviewText( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'review-text' ], 0, 0, WIDTH, HEIGHT );
		polaroid( ctx, REVIEW_BANDS.band, slide.band, true );
		polaroid( ctx, REVIEW_BANDS.band2, slide.band2, true );

		var max = 60;
		var title = String( slide.headline || '' ).toLocaleUpperCase( 'pt-BR' );
		var fit = fitText( ctx, headlineFont, title, 850, max, Math.round( max * 0.6 ), 1 );
		if ( ! fit.fits ) {
			problems.push( 'headline' );
		}
		headline( ctx, fit.lines.join( ' ' ), 540, 146 + fit.size * 0.43, fit.size );

		// Text: as large as the space above the photos allows, in the middle of it when short.
		var top = 228;
		var bottom = 650;
		var size = 46;
		var lines;
		var lineHeight;
		for ( ;; ) {
			ctx.font = bodyFont( size );
			lineHeight = Math.round( size * 1.17 );
			lines = wrap( ctx, slide.text, 884 );
			if ( size <= 30 || ( lines.length * lineHeight <= bottom - top && widest( ctx, lines ) <= 884 ) ) {
				break;
			}
			size -= 1;
		}
		var spare = bottom - top - lines.length * lineHeight;
		if ( spare < 0 ) {
			problems.push( 'text' );
		}
		bodyLines( ctx, { size: size, lines: lines }, 540, top + Math.max( 0, spare ) / 2 + size * 0.95, lineHeight );
		return problems;
	}

	function drawReviewClosing( ctx, slide ) {
		ctx.drawImage( assets[ 'review-closing' ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'review-closing' );
		var lines = String( slide.names || '' ).split( '\n' ).filter( function ( line ) {
			return line.trim();
		} );
		var size = 56;
		for ( ; size > 34; size -= 1 ) {
			ctx.font = bodyFont( size );
			if ( widest( ctx, lines ) <= 580 ) {
				break;
			}
		}
		ctx.font = bodyFont( size );
		var fits = widest( ctx, lines ) <= 600 && lines.length <= 5;
		bodyLines( ctx, { size: size, lines: lines }, 555, 420 - ( lines.length - 1 ) * 28, 56 );
		return fits ? [] : [ 'names' ];
	}

	/** Where each photo of a slide goes. */
	function frames( slide, index ) {
		if ( 'single' === slide.type ) {
			return LAYOUTS[ ( index || 0 ) % LAYOUTS.length ];
		}
		return { 'review-cover': { cover: REVIEW_COVER }, 'review-text': REVIEW_BANDS }[ slide.type ] || {};
	}

	/**
	 * Draws one slide. load() must have finished.
	 *
	 * @param {HTMLCanvasElement} canvas Canvas; its size is set here.
	 * @param {Object}            slide  type (cover, single, closing, review-cover, review-text or review-closing), plus its texts and photos.
	 * @param {number}            index  Position among the singles, for the polaroids' tilt.
	 * @return {string[]} Fields whose text does not fit.
	 */
	function draw( canvas, slide, index ) {
		if ( canvas.width !== WIDTH || canvas.height !== HEIGHT ) {
			canvas.width = WIDTH;
			canvas.height = HEIGHT;
		}
		var ctx = canvas.getContext( '2d' );
		ctx.imageSmoothingQuality = 'high';
		ctx.textBaseline = 'alphabetic';
		if ( 'cover' === slide.type ) {
			return drawCover( ctx, slide );
		}
		if ( 'single' === slide.type ) {
			return drawSingle( ctx, slide, index || 0 );
		}
		if ( 'review-cover' === slide.type ) {
			return drawReviewCover( ctx, slide );
		}
		if ( 'review-text' === slide.type ) {
			return drawReviewText( ctx, slide );
		}
		if ( 'review-closing' === slide.type ) {
			return drawReviewClosing( ctx, slide );
		}
		ctx.drawImage( assets.closing, 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'closing' );
		return [];
	}

	/** Name of the photo at a point of a slide, or ''. */
	function photoAt( slide, index, x, y ) {
		var layout = frames( slide, index );
		var found = '';
		Object.keys( layout ).forEach( function ( name ) {
			var scale = layout[ name ][ 3 ] || 1;
			if ( Math.abs( x - layout[ name ][ 0 ] ) <= scale * FRAME_W / 2 && Math.abs( y - layout[ name ][ 1 ] ) <= scale * FRAME_H / 2 ) {
				found = name;
			}
		} );
		return found;
	}

	/** Position of a photo after dragging it by dx, dy slide pixels. */
	function move( slide, index, name, dx, dy ) {
		var photo = slide[ name ];
		var box = photoBox( photo );
		var scale = frames( slide, index )[ name ][ 3 ] || 1;
		function clamp( value, slack, delta ) {
			return slack < 1 ? 0 : Math.max( -1, Math.min( 1, ( value || 0 ) + delta / slack ) );
		}
		return { x: clamp( photo.x, box.slackX, dx / scale ), y: clamp( photo.y, box.slackY, dy / scale ) };
	}

	window.ufCarouselRender = {
		WIDTH: WIDTH,
		HEIGHT: HEIGHT,
		load: load,
		loadImage: loadImage,
		draw: draw,
		photoAt: photoAt,
		move: move
	};
} )( window );
