<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link
		rel="preload"
		href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Heebo:wght@100..900&display=swap"
		as="style"
		onload="this.onload=null;this.rel='stylesheet'"
	/>
	<noscript>
		<link
			href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Heebo:wght@100..900&display=swap"
			rel="stylesheet"
			type="text/css"
		/>
	</noscript>

	<?php // main.css itself is enqueued in functions.php with its file time as version, so browsers never keep an old copy. ?>
	<noscript>
		<link rel="stylesheet" href="<?php echo esc_url(add_query_arg('ver', filemtime(get_template_directory() . '/css/main.css'), get_template_directory_uri() . '/css/main.css')); ?>">
	</noscript>

	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

	<header id="site-header" role="banner">
		<div class="site-container top">
			<a class="header-left" href="<?php echo home_url(); ?>" target="_self">
				<?php if (is_front_page()) { ?>
					<h1 class="site-title">
						<span class="logo-svg" aria-hidden="true">
							<img src="<?php echo get_stylesheet_directory_uri(); ?>/assets/img/logo-underfloripa.svg" alt="Under Floripa Logo" role="presentation" />
						</span>
						<span class="visually-hidden">Under Floripa</span>
					</h1>
				<?php } else { ?>
					<p class="site-title">
						<span class="logo-svg" aria-hidden="true">
							<img src="<?php echo get_stylesheet_directory_uri(); ?>/assets/img/logo-underfloripa.svg" alt="Under Floripa Logo" role="presentation" />
						</span>
						<span class="visually-hidden">Under Floripa</span>
					</p>
				<?php } ?>
			</a>

			<div class="lazy-google-ad header-ad header-right"
				data-ad-client="ca-pub-2855642712528671"
				data-ad-slot="5367126541">
				<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2855642712528671"
					crossorigin="anonymous"></script>
				<!-- Under Floripa 2025 - Header -->
				<ins class="adsbygoogle"
					style="display:inline-block;width:728px;height:90px"
					data-ad-client="ca-pub-2855642712528671"
					data-ad-slot="5367126541"></ins>
				<script>
					(adsbygoogle = window.adsbygoogle || []).push({});
				</script>
			</div>
		</div>
		</div>
		<div class="<?php echo (wp_date('n') == 6) ? 'site-pride-bar' : 'site-accent-bar'; ?>"></div>
		<nav id="site-navigation" class="main-navigation" role="navigation" aria-label="Main Menu">
			<div class="nav-container site-container">
				<div class="nav-left">
					<a class="mini-logo" href="<?php echo home_url(); ?>" target="_self">
						<img src="<?php echo get_template_directory_uri(); ?>/assets/img/logo-uf.svg" alt="Underfloripa logo icon" />
					</a>
					<?php wp_nav_menu([
						'theme_location' => 'main_menu',
						'menu_id'        => 'primary-menu',
						'container'      => false,
						'walker'         => new Underfloripa_Walker_Nav_Menu()
					]); ?>
				</div>
				<div class="nav-right">
					<div class="header-socials">
						<a href="https://www.instagram.com/underfloripa/" aria-label="Instagram do Under Floripa (abre em nova aba)" target="_blank" rel="noopener noreferrer">
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true" focusable="false">
								<path d="M290.4 275.7C274 286 264.5 304.5 265.5 323.8C266.6 343.2 278.2 360.4 295.6 368.9C313.1 377.3 333.8 375.5 349.6 364.3C366 354 375.5 335.5 374.5 316.2C373.4 296.8 361.8 279.6 344.4 271.1C326.9 262.7 306.2 264.5 290.4 275.7zM432.7 207.3C427.5 202.1 421.2 198 414.3 195.3C396.2 188.2 356.7 188.5 331.2 188.8C327.1 188.8 323.3 188.9 320 188.9C316.7 188.9 312.8 188.9 308.6 188.8C283.1 188.5 243.8 188.1 225.7 195.3C218.8 198 212.6 202.1 207.3 207.3C202 212.5 198 218.8 195.3 225.7C188.2 243.8 188.6 283.4 188.8 308.9C188.8 313 188.9 316.8 188.9 320C188.9 323.2 188.9 327 188.8 331.1C188.6 356.6 188.2 396.2 195.3 414.3C198 421.2 202.1 427.4 207.3 432.7C212.5 438 218.8 442 225.7 444.7C243.8 451.8 283.3 451.5 308.8 451.2C312.9 451.2 316.7 451.1 320 451.1C323.3 451.1 327.2 451.1 331.4 451.2C356.9 451.5 396.2 451.9 414.3 444.7C421.2 442 427.4 437.9 432.7 432.7C438 427.5 442 421.2 444.7 414.3C451.9 396.3 451.5 356.9 451.2 331.3C451.2 327.1 451.1 323.2 451.1 319.9C451.1 316.6 451.1 312.8 451.2 308.5C451.5 283 451.9 243.6 444.7 225.5C442 218.6 437.9 212.4 432.7 207.1L432.7 207.3zM365.6 251.8C383.7 263.9 396.2 282.7 400.5 304C404.8 325.3 400.3 347.5 388.2 365.6C382.2 374.6 374.5 382.2 365.6 388.2C356.7 394.2 346.6 398.3 336 400.4C314.7 404.6 292.5 400.2 274.4 388.1C256.3 376 243.8 357.2 239.5 335.9C235.2 314.6 239.7 292.4 251.7 274.3C263.7 256.2 282.6 243.7 303.9 239.4C325.2 235.1 347.4 239.6 365.5 251.6L365.6 251.6zM394.8 250.5C391.7 248.4 389.2 245.4 387.7 241.9C386.2 238.4 385.9 234.6 386.6 230.8C387.3 227 389.2 223.7 391.8 221C394.4 218.3 397.9 216.5 401.6 215.8C405.3 215.1 409.2 215.4 412.7 216.9C416.2 218.4 419.2 220.8 421.3 223.9C423.4 227 424.5 230.7 424.5 234.5C424.5 237 424 239.5 423.1 241.8C422.2 244.1 420.7 246.2 419 248C417.3 249.8 415.1 251.2 412.8 252.2C410.5 253.2 408 253.7 405.5 253.7C401.7 253.7 398 252.6 394.9 250.5L394.8 250.5zM544 160C544 124.7 515.3 96 480 96L160 96C124.7 96 96 124.7 96 160L96 480C96 515.3 124.7 544 160 544L480 544C515.3 544 544 515.3 544 480L544 160zM453 453C434.3 471.7 411.6 477.6 386 478.9C359.6 480.4 280.4 480.4 254 478.9C228.4 477.6 205.7 471.7 187 453C168.3 434.3 162.4 411.6 161.2 386C159.7 359.6 159.7 280.4 161.2 254C162.5 228.4 168.3 205.7 187 187C205.7 168.3 228.5 162.4 254 161.2C280.4 159.7 359.6 159.7 386 161.2C411.6 162.5 434.3 168.3 453 187C471.7 205.7 477.6 228.4 478.8 254C480.3 280.3 480.3 359.4 478.8 385.9C477.5 411.5 471.7 434.2 453 452.9L453 453z" />
							</svg>
						</a>
						<a href="https://www.facebook.com/Underfloripa" aria-label="Facebook do Under Floripa (abre em nova aba)" target="_blank" rel="noopener noreferrer">
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true" focusable="false">
								<path d="M160 96C124.7 96 96 124.7 96 160L96 480C96 515.3 124.7 544 160 544L258.2 544L258.2 398.2L205.4 398.2L205.4 320L258.2 320L258.2 286.3C258.2 199.2 297.6 158.8 383.2 158.8C399.4 158.8 427.4 162 438.9 165.2L438.9 236C432.9 235.4 422.4 235 409.3 235C367.3 235 351.1 250.9 351.1 292.2L351.1 320L434.7 320L420.3 398.2L351 398.2L351 544L480 544C515.3 544 544 515.3 544 480L544 160C544 124.7 515.3 96 480 96L160 96z" />
							</svg>
						</a>
						<a href="https://x.com/underfloripa" aria-label="X (Twitter) do Under Floripa (abre em nova aba)" target="_blank" rel="noopener noreferrer">
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true" focusable="false">
								<path d="M160 96C124.7 96 96 124.7 96 160L96 480C96 515.3 124.7 544 160 544L480 544C515.3 544 544 515.3 544 480L544 160C544 124.7 515.3 96 480 96L160 96zM457.1 180L353.3 298.6L475.4 460L379.8 460L305 362.1L219.3 460L171.8 460L282.8 333.1L165.7 180L263.7 180L331.4 269.5L409.6 180L457.1 180zM419.3 431.6L249.4 206.9L221.1 206.9L392.9 431.6L419.3 431.6z" />
							</svg>
						</a>
						<a href="https://chat.whatsapp.com/CB1CGgIEaNLJiRMeeG9AHJ" aria-label="Grupo do Under Floripa no WhatsApp (abre em nova aba)" target="_blank" rel="noopener noreferrer">
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true" focusable="false">
								<path d="M188.1 318.6C188.1 343.5 195.1 367.8 208.3 388.7L211.4 393.7L198.1 442.3L248 429.2L252.8 432.1C273 444.1 296.2 450.5 319.9 450.5L320 450.5C392.6 450.5 453.3 391.4 453.3 318.7C453.3 283.5 438.1 250.4 413.2 225.5C388.2 200.5 355.2 186.8 320 186.8C247.3 186.8 188.2 245.9 188.1 318.6zM370.8 394C358.2 395.9 348.4 394.9 323.3 384.1C286.5 368.2 261.5 332.6 256.4 325.4C256 324.8 255.7 324.5 255.6 324.3C253.6 321.7 239.4 302.8 239.4 283.3C239.4 264.9 248.4 255.4 252.6 251C252.9 250.7 253.1 250.5 253.3 250.2C256.9 246.2 261.2 245.2 263.9 245.2C266.5 245.2 269.2 245.2 271.5 245.3L272.3 245.3C274.6 245.3 277.5 245.3 280.4 252.1C281.6 255 283.4 259.4 285.3 263.9C288.6 271.9 292 280.2 292.6 281.5C293.6 283.5 294.3 285.8 292.9 288.4C289.5 295.2 286 298.8 283.6 301.4C280.5 304.6 279.1 306.1 281.3 310C296.6 336.3 311.9 345.4 335.2 357.1C339.2 359.1 341.5 358.8 343.8 356.1C346.1 353.5 353.7 344.5 356.3 340.6C358.9 336.6 361.6 337.3 365.2 338.6C368.8 339.9 388.3 349.5 392.3 351.5C393.1 351.9 393.8 352.2 394.4 352.5C397.2 353.9 399.1 354.8 399.9 356.1C400.8 358 400.8 366 397.5 375.2C394.2 384.5 378.4 392.9 370.8 394zM544 160C544 124.7 515.3 96 480 96L160 96C124.7 96 96 124.7 96 160L96 480C96 515.3 124.7 544 160 544L480 544C515.3 544 544 515.3 544 480L544 160zM244.1 457.9L160 480L182.5 397.8C168.6 373.8 161.3 346.5 161.3 318.5C161.4 231.1 232.5 160 319.9 160C362.3 160 402.1 176.5 432.1 206.5C462 236.5 480 276.3 480 318.7C480 406.1 407.3 477.2 319.9 477.2C293.3 477.2 267.2 470.5 244.1 457.9z" />
							</svg>
						</a>
					</div>
					<button class="menu-toggle" aria-controls="primary-menu" aria-expanded="false">
						<span class="hamburger"></span>
						<span class="visually-hidden">Menu</span>
					</button>

					<button class="search-toggle" aria-controls="header-search" aria-expanded="false">
						<span class="search-icon">
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
								<path d="M505 442.7L405.3 343c28.4-34.9 45.7-79.5 45.7-128.1C451 95.3 355.7 0 236 0S21 95.3 21 214.9 116.3 429.8 236 429.8c48.6 0 93.2-17.3 128.1-45.7L442.7 505c4.5 4.5 10.6 7 17 7s12.5-2.5 17-7c9.4-9.4 9.4-24.6 0-33.9zM236 367.8c-84.2 0-152.9-68.7-152.9-152.9S151.8 62 236 62s152.9 68.7 152.9 152.9S320.2 367.8 236 367.8z"/>
							</svg>
						</span>
						<span class="visually-hidden">Search</span>
					</button>
				</div>
			</div>
		</nav>
		<div id="header-search" class="header-search-form">
			<div class="site-container">
				<?php get_search_form(); ?>
			</div>
		</div>

	</header>

	<body <?php body_class(); ?>>