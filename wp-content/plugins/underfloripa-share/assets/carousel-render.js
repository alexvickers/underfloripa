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

	// Tall frame of the interviews (art/frame.webp), also with tape. Its hole is in the middle of the frame.
	var TALL_W = 390;
	var TALL_H = 964;
	var TALL_PHOTO_W = 346;
	var TALL_PHOTO_H = 926;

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

	// Polaroids of the Indispensáveis: the guest on the cover, partly off the slide, and each album.
	var PICKS_GUEST = [ 312, 1191, 4, 1.5 ];
	var PICKS_DISC = [ 278, 549, -1.8, 535 / FRAME_W ];

	// Tall frames of the interview's slides. The slides of the lines take turns.
	var INTERVIEW_COVER = [ 836, 773, 1.7, 1.043, 'tall' ];
	var INTERVIEW_QUOTES = [
		{ art: 'interview-quote-a', photo: [ 822, 792, -3.7, 1.05, 'tall' ] },
		{ art: 'interview-quote-b', photo: [ 814, 761, -2.6, 1, 'tall' ] }
	];
	// Photo at the bottom of the news cover, under the torn paper, and the polaroid of the text, partly off the slide.
	var WIDE_W = 1080;
	var WIDE_H = 605;
	var NEWS_COVER = [ 540, 1047.5, 0, 1, 'wide' ];
	var NEWS_POSTER = [ 312, 1086, 2.1, 1.48 ];

	// Você Precisa Conhecer: the cover's two polaroids, the second one on top, the album beside the text and the tall photo.
	var DISCOVER_COVER = { band: [ 254, 511, 5, 1.18 ], band2: [ 785, 699, -3.95, 1.2 ] };
	var DISCOVER_DISC = [ 766, 1055, -5.8, 1.154 ];
	var DISCOVER_PHOTO = [ 817, 773, 3.1, 1.062, 'tall' ];
	var NUMBERS = [ '', 'um', 'dois', 'três', 'quatro', 'cinco', 'seis', 'sete', 'oito', 'nove', 'dez' ];

	// Art files each carousel needs.
	var ART = {
		singles: [ 'cover', 'single', 'closing', 'polaroid', 'underline' ],
		review: [ 'review-cover', 'review-text', 'review-closing', 'polaroid' ],
		picks: [ 'picks-cover', 'picks-disc', 'picks-closing', 'polaroid', 'underline' ],
		interview: [ 'interview-cover', 'interview-quote-a', 'interview-quote-b', 'interview-closing', 'frame' ],
		news: [ 'news-cover', 'news-text', 'news-details', 'polaroid' ],
		discover: [ 'discover-cover', 'discover-text', 'discover-more', 'discover-details', 'polaroid', 'frame' ]
	};

	// Fixed labels of each art file: text, centre, baseline and size.
	var LABELS = {
		cover: [ [ 'Coluna', 540, 140, 59 ], [ 'Singles', 540, 435, 159 ], [ 'Singulares', 540, 617, 159 ] ],
		single: [ [ 'Singles Singulares', 540, 140, 58 ] ],
		closing: [ [ 'Ouça. Descubra.', 540, 246, 83 ], [ 'Compartilhe.', 540, 354, 83 ], [ 'Link na bio!', 566, 1009, 85 ] ],
		'review-cover': [ [ 'Resenha', 540, 140, 59 ] ],
		'picks-cover': [ [ 'Indispensáveis', 540, 140, 59 ] ],
		'picks-closing': [ [ 'Ouça. Descubra.', 540, 246, 83 ], [ 'Compartilhe.', 540, 354, 83 ], [ 'Link na bio!', 566, 1009, 85 ] ],
		'interview-cover': [ [ 'Entrevista', 540, 141, 59 ] ],
		'interview-quote-a': [ [ 'Entrevista', 253, 176, 59 ] ],
		'interview-quote-b': [ [ 'Entrevista', 253, 176, 59 ] ],
		'interview-closing': [ [ 'Quer saber mais?', 540, 293, 59 ], [ 'Link na bio!', 566, 1009, 85 ] ],
		'news-cover': [ [ 'Notícias', 540, 140, 59 ] ],
		'news-details': [ [ 'Link na bio!', 570, 1009, 85 ] ],
		'discover-cover': [ [ 'Você precisa conhecer', 540, 140, 59 ] ],
		'discover-details': [ [ 'Link na bio!', 570, 1041, 85 ] ],
		'review-closing': [ [ 'Para quem curte:', 540, 172, 59 ], [ 'Link na bio!', 566, 1009, 85 ] ]
	};

	// Space between the headline font's letters, as a part of the size.
	var HEADLINE_TRACKING = -0.012;

	// Text column of the slides of a single and of an album.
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

	/** Size of the photo in a frame, which is a polaroid unless its place says 'tall' or, without a frame, 'wide'. */
	function photoSize( place ) {
		if ( 'wide' === place[ 4 ] ) {
			return [ WIDE_W, WIDE_H ];
		}
		return 'tall' === place[ 4 ] ? [ TALL_PHOTO_W, TALL_PHOTO_H ] : [ PHOTO_W, PHOTO_H ];
	}

	/** Size of a photo that covers its frame, and how far it can move. */
	function photoBox( photo, place ) {
		var size = photoSize( place );
		var w = photo.img.naturalWidth;
		var h = photo.img.naturalHeight;
		var scale = Math.max( size[ 0 ] / w, size[ 1 ] / h ) * ( photo.zoom || 1 );
		return {
			w: w * scale,
			h: h * scale,
			slackX: ( w * scale - size[ 0 ] ) / 2,
			slackY: ( h * scale - size[ 1 ] ) / 2
		};
	}

	/** photo: { img, zoom (1 to 3), x and y (-1 to 1, 0 is centred) } */
	function framed( ctx, place, photo, isGrey ) {
		var size = photoSize( place );
		ctx.save();
		ctx.translate( place[ 0 ], place[ 1 ] );
		ctx.rotate( place[ 2 ] * Math.PI / 180 );
		ctx.scale( place[ 3 ] || 1, place[ 3 ] || 1 );
		ctx.save();
		ctx.beginPath();
		ctx.rect( -size[ 0 ] / 2, -size[ 1 ] / 2, size[ 0 ], size[ 1 ] );
		ctx.clip();
		if ( photo && photo.img ) {
			var box = photoBox( photo, place );
			ctx.drawImage(
				isGrey ? grey( photo.img ) : photo.img,
				-box.w / 2 + box.slackX * ( photo.x || 0 ),
				-box.h / 2 + box.slackY * ( photo.y || 0 ),
				box.w,
				box.h
			);
		} else {
			ctx.fillStyle = '#8c8f94';
			ctx.fillRect( -size[ 0 ] / 2, -size[ 1 ] / 2, size[ 0 ], size[ 1 ] );
		}
		ctx.restore();
		if ( 'wide' === place[ 4 ] ) {
			// No frame: the slide's art goes over the photo.
			ctx.restore();
			return;
		}
		if ( 'tall' === place[ 4 ] ) {
			ctx.drawImage( assets.frame, -assets.frame.naturalWidth / 2, -540 );
		} else {
			ctx.drawImage(
				assets.polaroid,
				-FRAME_W / 2,
				-FRAME_H / 2 - POLAROID_TOP,
				FRAME_W,
				assets.polaroid.naturalHeight * POLAROID_SCALE
			);
		}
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

	/**
	 * Artist over the pink stroke, and the song or album under it.
	 *
	 * @param {number}   baseline Baseline of the artist's first line.
	 * @param {string}   field    Name of the title's field, for the problems.
	 * @param {string[]} problems Gets the fields whose text does not fit.
	 * @return {number} Baseline of the title's last line.
	 */
	function drawNames( ctx, artist, title, baseline, field, problems ) {
		// Artist: one line over the pink stroke, or the first line over it and the rest below.
		var max = 84;
		artist = String( artist || '' ).toLocaleUpperCase( 'pt-BR' );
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
		var y = baseline;
		fit.lines.forEach( function ( line, i ) {
			if ( i > 0 ) {
				y += step + ( 1 === i ? 30 : 0 );
			}
			headline( ctx, line, COL_X, y, fit.size );
		} );
		ctx.drawImage( assets.underline, 557, baseline + ( several ? 8 : -1 ) );

		var name = fitText( ctx, bodyFont, title, COL_W, 66, 56, 1 );
		if ( ! name.fits ) {
			name = fitText( ctx, bodyFont, title, COL_W, 66, 46, 2 );
		}
		if ( ! name.fits ) {
			name = fitText( ctx, bodyFont, title, COL_W, 46, 30, 3 );
		}
		if ( ! name.fits ) {
			problems.push( field );
		}
		var nameStep = Math.round( name.size * 1.12 );
		y = several ? y + 26 + name.size * 0.8 : baseline + 29 + name.size * 0.8;
		bodyLines( ctx, name, COL_X, y, nameStep );
		return y + ( name.lines.length - 1 ) * nameStep;
	}

	function drawSingle( ctx, slide, index ) {
		var problems = [];
		var layout = LAYOUTS[ index % LAYOUTS.length ];
		ctx.drawImage( assets.single, 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'single' );
		framed( ctx, layout.cover, slide.cover, false );
		framed( ctx, layout.band, slide.band, true );
		var y = drawNames( ctx, slide.artist, slide.song, 299, 'song', problems );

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
		framed( ctx, REVIEW_COVER, slide.cover, false );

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
		framed( ctx, REVIEW_BANDS.band, slide.band, true );
		framed( ctx, REVIEW_BANDS.band2, slide.band2, true );
		drawHeadlineAndText( ctx, slide, 146, 228, 650, problems );
		return problems;
	}

	/** One line on the pink line at the top. middle: middle of its letters. */
	function drawHeadline( ctx, text, middle, width, problems ) {
		var max = 60;
		var title = String( text || '' ).toLocaleUpperCase( 'pt-BR' );
		var fit = fitText( ctx, headlineFont, title, width, max, Math.round( max * 0.6 ), 1 );
		if ( ! fit.fits ) {
			problems.push( 'headline' );
		}
		headline( ctx, fit.lines.join( ' ' ), 540, middle + fit.size * 0.43, fit.size );
	}

	/**
	 * Headline on the pink line at the top, and the text above the photos.
	 *
	 * @param {number}   middle   Middle of the headline's letters.
	 * @param {number}   top      Top of the space for the text.
	 * @param {number}   bottom   End of it.
	 * @param {string[]} problems Gets the fields whose text does not fit.
	 */
	function drawHeadlineAndText( ctx, slide, middle, top, bottom, problems ) {
		drawHeadline( ctx, slide.headline, middle, 850, problems );

		// Text: as large as the space allows, in the middle of it when short.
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

	function drawPicksCover( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'picks-cover' ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'picks-cover' );
		framed( ctx, PICKS_GUEST, slide.photo, true );
		headline( ctx, ( NUMBERS[ slide.count ] || String( slide.count ) ) + ( 1 === slide.count ? ' disco com' : ' discos com' ), 540, 300, 85 );

		// Guest and, below, their band. Without a band the name takes the whole space.
		var group = String( slide.group || '' ).toLocaleUpperCase( 'pt-BR' );
		var guest = String( slide.guest || '' ).toLocaleUpperCase( 'pt-BR' );
		var fit = fitText( ctx, headlineFont, guest, 900, group ? 110 : 130, group ? 70 : 90, 1 );
		var baseline = group ? 432 : 456;
		if ( ! fit.fits ) {
			fit = fitText( ctx, headlineFont, guest, 900, group ? 62 : 84, 40, 2 );
			baseline = group ? 382 : 430;
		}
		if ( ! fit.fits ) {
			problems.push( 'guest' );
		}
		// A cedilla would touch the band's name.
		if ( group && /Ç/.test( fit.lines[ fit.lines.length - 1 ] ) ) {
			baseline -= 8;
		}
		fit.lines.forEach( function ( line, i ) {
			headline( ctx, line, 540, baseline + i * fit.size * 1.08, fit.size );
		} );
		if ( group ) {
			fit = fitText( ctx, headlineFont, '(' + group + ')', 860, 76, 40, 1 );
			if ( ! fit.fits ) {
				problems.push( 'group' );
			}
			headline( ctx, fit.lines.join( ' ' ), 540, 524, fit.size );
		}

		fit = fitText( ctx, bodyFont, slide.subtitle, 890, 44, 38, 2 );
		if ( ! fit.fits ) {
			fit = fitText( ctx, bodyFont, slide.subtitle, 890, 42, 32, 3 );
		}
		if ( ! fit.fits ) {
			problems.push( 'subtitle' );
		}
		var lineHeight = Math.round( fit.size * 1.18 );
		bodyLines( ctx, fit, 540, 659 - ( fit.lines.length - 1 ) * lineHeight / 2, lineHeight );
		return problems;
	}

	function drawPicksDisc( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'picks-disc' ], 0, 0, WIDTH, HEIGHT );
		framed( ctx, PICKS_DISC, slide.cover, false );

		var tag = fitText( ctx, headlineFont, String( slide.tag || '' ).toLocaleUpperCase( 'pt-BR' ), 780, 59, 36, 1 );
		if ( ! tag.fits ) {
			problems.push( 'tag' );
		}
		headline( ctx, tag.lines.join( ' ' ), 540, 115 + tag.size * 0.43, tag.size );

		// Year and label share what is left beside the cover. Either can be empty.
		var y = drawNames( ctx, slide.artist, slide.album, 402, 'album', problems );
		var details = [];
		if ( slide.year ) {
			details.push( fitText( ctx, bodyFont, '(' + slide.year + ')', COL_W, 46, 34, 1 ) );
		}
		if ( slide.label ) {
			var label = fitText( ctx, bodyFont, slide.label, COL_W, 42, 34, 1 );
			details.push( label.fits ? label : fitText( ctx, bodyFont, slide.label, COL_W, 38, 28, 2 ) );
		}
		function heightOf( list ) {
			return list.reduce( function ( sum, detail ) {
				return sum + detail.lines.length * detail.size * 1.15;
			}, 0 );
		}
		var bottom = 822;
		if ( y + heightOf( details ) + 16 > bottom ) {
			// Long names leave little space: both go on one line.
			details = [ fitText( ctx, bodyFont, [ slide.year, slide.label ].filter( Boolean ).join( ' • ' ), COL_W, 40, 26, 1 ) ];
		}
		var gap = details.length ? Math.min( 62, ( bottom - y - heightOf( details ) ) / details.length ) : 0;
		if ( gap < 0 || details.some( function ( detail ) { return ! detail.fits; } ) ) {
			problems.push( 'details' );
		}
		details.forEach( function ( detail ) {
			y += Math.max( 0, gap ) + detail.size;
			bodyLines( ctx, detail, COL_X, y, detail.size * 1.15 );
			y += ( detail.lines.length - 1 ) * detail.size * 1.15 + detail.size * 0.15;
		} );

		// The guest's words, beside the quotation mark and above the logo.
		var size = 46;
		var lines;
		var lineHeight;
		for ( ;; ) {
			ctx.font = bodyFont( size );
			lineHeight = Math.round( size * 1.24 );
			lines = wrap( ctx, slide.text, 836 );
			if ( size <= 32 || ( ( lines.length - 1 ) * lineHeight <= 290 && widest( ctx, lines ) <= 836 ) ) {
				break;
			}
			size -= 1;
		}
		var block = ( lines.length - 1 ) * lineHeight;
		if ( block > 290 ) {
			problems.push( 'text' );
		}
		// Starts at the same height on every slide, lower when very short and higher when long.
		bodyLines( ctx, { size: size, lines: lines }, 541, Math.min( lines.length < 3 ? 1007 : 950, 1180 - block ), lineHeight );
		return problems;
	}

	function drawPicksClosing( ctx, slide ) {
		ctx.fillStyle = '#262626';
		ctx.fillRect( 0, 0, WIDTH, HEIGHT );
		var photo = slide.photo;
		if ( photo && photo.img ) {
			var w = photo.img.naturalWidth;
			var h = photo.img.naturalHeight;
			var scale = Math.max( WIDTH / w, HEIGHT / h );
			ctx.drawImage(
				grey( photo.img ),
				( WIDTH - w * scale ) / 2 * ( 1 - ( photo.x || 0 ) ),
				( HEIGHT - h * scale ) / 2 * ( 1 - ( photo.y || 0 ) ),
				w * scale,
				h * scale
			);
			ctx.fillStyle = 'rgba(8, 8, 8, 0.76)';
			ctx.fillRect( 0, 0, WIDTH, HEIGHT );
		}
		ctx.drawImage( assets[ 'picks-closing' ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'picks-closing' );
		var question = 1 === slide.count
			? 'Qual é o disco que você levaria\npara uma ilha deserta?'
			: 'Quais são os ' + ( NUMBERS[ slide.count ] || slide.count ) + ' discos que levaria\npara uma ilha deserta?';
		bodyLines( ctx, { size: 43, lines: question.split( '\n' ) }, 540, 456, 51 );
		bodyLines( ctx, { size: 43, lines: [ 'Conta pra gente nos comentários.' ] }, 540, 609, 51 );
		bodyLines( ctx, { size: 59, lines: [ 'Leia a matéria completa em', 'UnderFloripa.com.br' ] }, 540, 752, 64 );
		return [];
	}

	/** Interviewee, above the pink stroke of the art: one line, or two smaller ones that grow upwards. */
	function drawInterviewee( ctx, name, x, baseline, max, problems ) {
		var artist = String( name || '' ).toLocaleUpperCase( 'pt-BR' );
		var fit = fitText( ctx, headlineFont, artist, 430, max, Math.round( max * 0.55 ), 1 );
		if ( ! fit.fits ) {
			fit = fitText( ctx, headlineFont, artist, 430, Math.round( max * 0.54 ), Math.round( max * 0.28 ), 2 );
		}
		if ( ! fit.fits ) {
			problems.push( 'artist' );
		}
		// A cedilla would touch the stroke.
		if ( /Ç/.test( fit.lines[ fit.lines.length - 1 ] || '' ) ) {
			baseline -= 10;
		}
		fit.lines.forEach( function ( line, i ) {
			headline( ctx, line, x, baseline - ( fit.lines.length - 1 - i ) * fit.size * 1.16, fit.size );
		} );
	}

	/**
	 * Paragraphs in the column beside the photo, as large as the space allows.
	 *
	 * @param {string[]} texts Paragraphs, with a gap between them.
	 * @param {number}   max   Largest size, 43 when left out.
	 * @return {boolean} Whether they fit.
	 */
	function drawColumn( ctx, texts, x, top, bottom, width, max ) {
		var size = max || 43;
		var step;
		var parts;
		var height;
		var wide;
		texts = texts.filter( Boolean );
		for ( ;; ) {
			ctx.font = bodyFont( size );
			step = Math.round( size * 1.18 );
			parts = texts.map( function ( text ) {
				return wrap( ctx, text, width );
			} );
			wide = Math.max.apply( null, [ 0 ].concat( parts.map( function ( lines ) { return widest( ctx, lines ); } ) ) );
			height = parts.reduce( function ( sum, lines ) {
				return sum + lines.length * step;
			}, Math.max( 0, parts.length - 1 ) * step * 0.8 );
			if ( size <= 30 || ( height <= bottom - top && wide <= width ) ) {
				break;
			}
			size -= 1;
		}
		// A little lower when there is space to spare.
		var y = top + size * 0.8 + Math.max( 0, Math.min( 10, ( bottom - top - height ) / 2 ) );
		parts.forEach( function ( lines ) {
			bodyLines( ctx, { size: size, lines: lines }, x, y, step );
			y += ( lines.length + 0.8 ) * step;
		} );
		return height <= bottom - top + 1 && wide <= width + 1;
	}

	function drawInterviewCover( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'interview-cover' ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'interview-cover' );
		framed( ctx, INTERVIEW_COVER, slide.photo, true );
		drawInterviewee( ctx, slide.artist, 326, 362, 120, problems );

		var title = String( slide.headline || '' ).toLocaleUpperCase( 'pt-BR' );
		var fit = fitText( ctx, headlineFont, title, 430, 58, 44, 2 );
		if ( ! fit.fits ) {
			fit = fitText( ctx, headlineFont, title, 430, 46, 34, 3 );
		}
		if ( ! fit.fits ) {
			problems.push( 'headline' );
		}
		// In the middle of the space between the pink stroke and the scribble.
		fit.lines.forEach( function ( line, i ) {
			headline( ctx, line, 326, 508 + fit.size * 0.43 + ( i - ( fit.lines.length - 1 ) / 2 ) * fit.size * 1.2, fit.size );
		} );
		if ( ! drawColumn( ctx, [ slide.intro ], 326, 656, 1150, 430 ) ) {
			problems.push( 'intro' );
		}
		return problems;
	}

	function drawInterviewQuote( ctx, slide, index ) {
		var problems = [];
		var layout = INTERVIEW_QUOTES[ index % INTERVIEW_QUOTES.length ];
		ctx.drawImage( assets[ layout.art ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, layout.art );
		framed( ctx, layout.photo, slide.photo, true );
		drawInterviewee( ctx, slide.artist, 291, 320, 112, problems );
		if ( ! drawColumn( ctx, [ slide.quote ? '“' + slide.quote + '”' : '', slide.text ], 291, 404, 1215, 430 ) ) {
			problems.push( 'text' );
		}
		return problems;
	}

	function drawInterviewClosing( ctx, slide ) {
		ctx.drawImage( assets[ 'interview-closing' ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'interview-closing' );
		var fit = fitText( ctx, bodyFont, slide.closing, 870, 43, 34, 6 );
		var lineHeight = Math.round( fit.size * 1.18 );
		bodyLines( ctx, fit, 540, 494 - ( fit.lines.length - 1 ) * lineHeight / 2, lineHeight );
		bodyLines( ctx, { size: 59, lines: [ 'Leia a entrevista completa em', 'UnderFloripa.com.br' ] }, 540, 752, 64 );
		return fit.fits ? [] : [ 'closing' ];
	}

	function drawNewsCover( ctx, slide ) {
		var problems = [];
		// The art is transparent below the torn paper.
		framed( ctx, NEWS_COVER, slide.photo, true );
		ctx.drawImage( assets[ 'news-cover' ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'news-cover' );

		var title = String( slide.headline || '' ).toLocaleUpperCase( 'pt-BR' );
		var fit = fitText( ctx, headlineFont, title, 930, 76, 56, 2 );
		if ( ! fit.fits ) {
			fit = fitText( ctx, headlineFont, title, 930, 56, 40, 2 );
		}
		if ( ! fit.fits ) {
			problems.push( 'headline' );
		}
		fit.lines.forEach( function ( line, i ) {
			// The first line is on the pink stroke. The second one stays clear of it, with its accents.
			headline( ctx, line, 540, 0 === i ? 270 : 304 + fit.size * 0.88 + ( i - 1 ) * fit.size * 1.2, fit.size );
		} );

		var top = fit.lines.length > 1 ? 412 : 340;
		var text = fitText( ctx, bodyFont, slide.intro, 880, 45, 40, 3 );
		if ( ! text.fits ) {
			text = fitText( ctx, bodyFont, slide.intro, 880, 40, 34, 5 );
		}
		var lineHeight = Math.round( text.size * 1.26 );
		if ( ! text.fits ) {
			problems.push( 'intro' );
		}
		// In the middle of the space above the arrow.
		bodyLines( ctx, text, 543, ( top + 640 ) / 2 + text.size * 0.3 - ( text.lines.length - 1 ) * lineHeight / 2, lineHeight );
		return problems;
	}

	function drawNewsText( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'news-text' ], 0, 0, WIDTH, HEIGHT );
		framed( ctx, NEWS_POSTER, slide.photo, false );
		drawHeadlineAndText( ctx, slide, 121, 198, 652, problems );
		return problems;
	}

	/**
	 * Groups of lines with a gap between them, as large as the space allows and in the middle of it.
	 *
	 * @param {string} text Lines, with an empty one between the groups.
	 * @return {boolean} Whether they fit.
	 */
	function drawGroups( ctx, text, x, top, bottom ) {
		var groups = String( text || '' ).split( /\n\s*\n/ );
		var size = 46;
		var lines;
		var step;
		var height;
		var count;
		function wrapped( group ) {
			return wrap( ctx, group, 880 );
		}
		function addLines( sum, group ) {
			return sum + group.length;
		}
		// Dates and addresses keep their own lines, down to a point. Running text breaks anywhere.
		ctx.font = bodyFont( 36 );
		var isList = widest( ctx, String( text || '' ).split( '\n' ) ) <= 880;
		var typed = groups.map( function ( group ) { return group.split( '\n' ); } ).reduce( addLines, 0 );
		for ( ;; ) {
			ctx.font = bodyFont( size );
			step = Math.round( size * 1.18 );
			lines = groups.map( wrapped );
			count = lines.reduce( addLines, 0 );
			height = ( count + ( groups.length - 1 ) * 0.8 ) * step;
			if ( size <= 30 || ( height <= bottom - top && ( ! isList || size <= 36 || count <= typed ) ) ) {
				break;
			}
			size -= 1;
		}
		var fits = height <= bottom - top + 1 && widest( ctx, [].concat.apply( [], lines ) ) <= 900;
		var y = top + Math.max( 0, bottom - top - height ) / 2 + size * 0.8;
		lines.forEach( function ( group ) {
			bodyLines( ctx, { size: size, lines: group }, x, y, step );
			y += ( group.length + 0.8 ) * step;
		} );
		return fits;
	}

	function drawNewsDetails( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'news-details' ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'news-details' );

		var name = String( slide.event || '' ).toLocaleUpperCase( 'pt-BR' );
		var fit = fitText( ctx, headlineFont, name, 580, 76, 40, 1 );
		if ( ! fit.fits ) {
			problems.push( 'event' );
		}
		headline( ctx, fit.lines.join( ' ' ), 545, 155 + fit.size * 0.43, fit.size );

		if ( ! drawGroups( ctx, slide.details, 555, 238, 686 ) ) {
			problems.push( 'details' );
		}
		bodyLines( ctx, { size: 59, lines: [ 'Leia a matéria completa em', 'UnderFloripa.com.br' ] }, 555, 776, 64 );
		return problems;
	}

	function drawDiscoverCover( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'discover-cover' ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'discover-cover' );
		framed( ctx, DISCOVER_COVER.band, slide.band, true );
		framed( ctx, DISCOVER_COVER.band2, slide.band2, true );

		// Artist: one line, or two smaller ones in the same space.
		var artist = String( slide.artist || '' ).toLocaleUpperCase( 'pt-BR' );
		var fit = fitText( ctx, headlineFont, artist, 940, 113, 70, 1 );
		if ( ! fit.fits ) {
			fit = fitText( ctx, headlineFont, artist, 940, 62, 38, 2 );
		}
		if ( ! fit.fits ) {
			problems.push( 'artist' );
		}
		// A cedilla would touch the place.
		var baseline = /Ç/.test( fit.lines[ fit.lines.length - 1 ] || '' ) ? 1128 : 1142;
		fit.lines.forEach( function ( line, i ) {
			headline( ctx, line, 540, baseline - ( fit.lines.length - 1 - i ) * fit.size * 1.08, fit.size );
		} );

		// Where they are from, on the pink stroke.
		var place = String( slide.place || '' ).toLocaleUpperCase( 'pt-BR' );
		fit = fitText( ctx, headlineFont, place, 400, 58, 30, 1 );
		if ( ! fit.fits ) {
			problems.push( 'place' );
		}
		headline( ctx, fit.lines.join( ' ' ), 548, 1186 + fit.size * 0.43, fit.size );
		return problems;
	}

	function drawDiscoverText( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'discover-text' ], 0, 0, WIDTH, HEIGHT );
		framed( ctx, DISCOVER_DISC, slide.cover, false );
		drawHeadlineAndText( ctx, slide, 147, 228, 700, problems );
		return problems;
	}

	function drawDiscoverMore( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'discover-more' ], 0, 0, WIDTH, HEIGHT );
		framed( ctx, DISCOVER_PHOTO, slide.photo, true );
		drawHeadline( ctx, slide.headline, 147, 850, problems );
		if ( ! drawColumn( ctx, [ slide.text ], 336, 222, 1090, 476, 47 ) ) {
			problems.push( 'text' );
		}
		return problems;
	}

	function drawDiscoverDetails( ctx, slide ) {
		var problems = [];
		ctx.drawImage( assets[ 'discover-details' ], 0, 0, WIDTH, HEIGHT );
		labels( ctx, 'discover-details' );
		drawHeadline( ctx, slide.event, 156, 600, problems );
		if ( ! drawGroups( ctx, slide.details, 540, 240, 720 ) ) {
			problems.push( 'details' );
		}
		bodyLines( ctx, { size: 52, lines: [ 'Leia a matéria completa em', 'UnderFloripa.com.br' ] }, 555, 825, 56 );
		return problems;
	}

	/** Where each photo of a slide goes. */
	function frames( slide, index ) {
		if ( 'single' === slide.type ) {
			return LAYOUTS[ ( index || 0 ) % LAYOUTS.length ];
		}
		if ( 'interview-quote' === slide.type ) {
			return { photo: INTERVIEW_QUOTES[ ( index || 0 ) % INTERVIEW_QUOTES.length ].photo };
		}
		return {
			'review-cover': { cover: REVIEW_COVER },
			'review-text': REVIEW_BANDS,
			'picks-cover': { photo: PICKS_GUEST },
			'picks-disc': { cover: PICKS_DISC },
			'interview-cover': { photo: INTERVIEW_COVER },
			'news-cover': { photo: NEWS_COVER },
			'news-text': { photo: NEWS_POSTER },
			'discover-cover': DISCOVER_COVER,
			'discover-text': { cover: DISCOVER_DISC },
			'discover-more': { photo: DISCOVER_PHOTO }
		}[ slide.type ] || {};
	}

	/**
	 * Draws one slide. load() must have finished.
	 *
	 * @param {HTMLCanvasElement} canvas Canvas; its size is set here.
	 * @param {Object}            slide  type (cover, single, closing, or one with review-, picks-, interview-, news- or discover- in front), plus its texts and photos.
	 * @param {number}            index  Position among the singles or the interview's lines, for the frames' tilt.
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
		if ( 'picks-cover' === slide.type ) {
			return drawPicksCover( ctx, slide );
		}
		if ( 'picks-disc' === slide.type ) {
			return drawPicksDisc( ctx, slide );
		}
		if ( 'picks-closing' === slide.type ) {
			return drawPicksClosing( ctx, slide );
		}
		if ( 'interview-cover' === slide.type ) {
			return drawInterviewCover( ctx, slide );
		}
		if ( 'interview-quote' === slide.type ) {
			return drawInterviewQuote( ctx, slide, index || 0 );
		}
		if ( 'interview-closing' === slide.type ) {
			return drawInterviewClosing( ctx, slide );
		}
		if ( 'news-cover' === slide.type ) {
			return drawNewsCover( ctx, slide );
		}
		if ( 'news-text' === slide.type ) {
			return drawNewsText( ctx, slide );
		}
		if ( 'news-details' === slide.type ) {
			return drawNewsDetails( ctx, slide );
		}
		if ( 'discover-cover' === slide.type ) {
			return drawDiscoverCover( ctx, slide );
		}
		if ( 'discover-text' === slide.type ) {
			return drawDiscoverText( ctx, slide );
		}
		if ( 'discover-more' === slide.type ) {
			return drawDiscoverMore( ctx, slide );
		}
		if ( 'discover-details' === slide.type ) {
			return drawDiscoverDetails( ctx, slide );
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
			var size = { tall: [ TALL_W, TALL_H ], wide: [ WIDE_W, WIDE_H ] }[ layout[ name ][ 4 ] ] || [ FRAME_W, FRAME_H ];
			if ( Math.abs( x - layout[ name ][ 0 ] ) <= scale * size[ 0 ] / 2 && Math.abs( y - layout[ name ][ 1 ] ) <= scale * size[ 1 ] / 2 ) {
				found = name;
			}
		} );
		return found;
	}

	/** Position of a photo after dragging it by dx, dy slide pixels. */
	function move( slide, index, name, dx, dy ) {
		var photo = slide[ name ];
		var place = frames( slide, index )[ name ];
		var box = photoBox( photo, place );
		var scale = place[ 3 ] || 1;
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
