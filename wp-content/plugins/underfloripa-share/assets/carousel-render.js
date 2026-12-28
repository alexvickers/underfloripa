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

	// Text column of a single's slide.
	var COL_X = 781;
	var COL_W = 424;

	var assets = null;
	var loading = null;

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
	 * Loads the art and the fonts once.
	 *
	 * config.art: URLs of cover, single, closing, polaroid, underline and worn.
	 * config.fonts: URLs of body, and either headline (Zuume Rough) or fallback and fallbackExt (Anton).
	 */
	function load( config ) {
		if ( loading ) {
			return loading;
		}
		var names = [ 'cover', 'single', 'closing', 'polaroid', 'underline', 'worn' ];
		var fonts = [ loadFont( 'UF Carousel Body', config.fonts.body ) ];
		if ( config.fonts.headline ) {
			fonts.push( loadFont( 'UF Carousel Headline', config.fonts.headline ) );
		} else {
			fonts.push( loadFont( 'UF Carousel Headline', config.fonts.fallback ) );
			fonts.push( loadFont( 'UF Carousel Headline Ext', config.fonts.fallbackExt ) );
		}
		loading = Promise.all( [
			Promise.all( names.map( function ( name ) {
				return loadImage( config.art[ name ] );
			} ) ),
			Promise.all( fonts )
		] ).then( function ( loaded ) {
			assets = { ownFont: !! config.fonts.headline };
			names.forEach( function ( name, i ) {
				assets[ name ] = loaded[ 0 ][ i ];
			} );
		} );
		// Let the next attempt start over after a network error.
		loading.catch( function () {
			loading = null;
		} );
		return loading;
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

	/** Headline text. The free fallback font is drawn with worn ink; Zuume Rough already has it. */
	function headline( ctx, text, x, baseline, size, seed ) {
		text = text.toLocaleUpperCase( 'pt-BR' );
		if ( assets.ownFont ) {
			ctx.font = headlineFont( size );
			ctx.textAlign = 'center';
			ctx.fillStyle = WHITE;
			ctx.fillText( text, x, baseline );
			return;
		}
		var layer = document.createElement( 'canvas' );
		layer.width = WIDTH;
		layer.height = Math.ceil( size * 1.7 );
		var l = layer.getContext( '2d' );
		l.font = headlineFont( size );
		l.textAlign = 'center';
		l.fillStyle = WHITE;
		l.fillText( text, x, size * 1.35 );
		// Only the letters' body: wear on an accent can turn it into another one.
		l.beginPath();
		l.rect( 0, size * 0.5, WIDTH, size * 0.85 );
		l.clip();
		l.globalCompositeOperation = 'destination-out';
		l.drawImage( assets.worn, -( ( seed * 137 ) % 400 ), -( ( seed * 71 ) % 300 ), 1536, 768 );
		ctx.drawImage( layer, 0, baseline - size * 1.35 );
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
		var fit = fitText( ctx, bodyFont, slide.subtitle, 860, 44, 30, 3 );
		var lineHeight = Math.round( fit.size * 1.36 );
		bodyLines( ctx, fit, 541, 797 - ( fit.lines.length - 1 ) * lineHeight / 2, lineHeight );
		if ( slide.number ) {
			var number = '#' + slide.number;
			var size = fitText( ctx, headlineFont, number, 260, assets.ownFont ? 104 : 87, 40, 1 ).size;
			headline( ctx, number, 540, 1072, size, 3 );
		}
		return fit.fits ? [] : [ 'subtitle' ];
	}

	function drawSingle( ctx, slide, index ) {
		var problems = [];
		var layout = LAYOUTS[ index % LAYOUTS.length ];
		ctx.drawImage( assets.single, 0, 0, WIDTH, HEIGHT );
		polaroid( ctx, layout.cover, slide.cover, false );
		polaroid( ctx, layout.band, slide.band, true );

		// Artist: one line over the pink stroke, or the first line over it and the rest below.
		var max = assets.ownFont ? 100 : 84;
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
			headline( ctx, line, COL_X, y, fit.size, index * 5 + i + 1 );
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

	/**
	 * Draws one slide. load() must have finished.
	 *
	 * @param {HTMLCanvasElement} canvas Canvas; its size is set here.
	 * @param {Object}            slide  type: cover, single or closing, plus its texts and photos.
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
		ctx.drawImage( assets.closing, 0, 0, WIDTH, HEIGHT );
		return [];
	}

	/** Which photo is at a point of a single's slide: 'cover', 'band' or ''. */
	function photoAt( index, x, y ) {
		var layout = LAYOUTS[ index % LAYOUTS.length ];
		var found = '';
		[ 'cover', 'band' ].forEach( function ( name ) {
			if ( Math.abs( x - layout[ name ][ 0 ] ) <= FRAME_W / 2 && Math.abs( y - layout[ name ][ 1 ] ) <= FRAME_H / 2 ) {
				found = name;
			}
		} );
		return found;
	}

	/** Position of a photo after dragging it by dx, dy slide pixels. */
	function move( photo, dx, dy ) {
		var box = photoBox( photo );
		function clamp( value, slack, delta ) {
			return slack < 1 ? 0 : Math.max( -1, Math.min( 1, ( value || 0 ) + delta / slack ) );
		}
		return { x: clamp( photo.x, box.slackX, dx ), y: clamp( photo.y, box.slackY, dy ) };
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
