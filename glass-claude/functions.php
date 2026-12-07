<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function glass_setup() {
	add_theme_support( 'wp-block-template-part' );
}
add_action( 'after_setup_theme', 'glass_setup' );

// Flash prevention + active nav detection — runs before any rendering
function glass_theme_init_script() {
	echo '<script>(function(){' .
		// Theme flash prevention — respect system preference as default
		'var t=localStorage.getItem("glass-theme");' .
		'if(!t){t=window.matchMedia&&window.matchMedia("(prefers-color-scheme:dark)").matches?"dark":"light";}' .
		'document.documentElement.setAttribute("data-theme",t);' .
		// Active nav link detection
		'var p=location.pathname.replace(/\/$/,"")||"/";' .
		'document.addEventListener("DOMContentLoaded",function(){' .
			'document.querySelectorAll(".main-nav .wp-block-navigation-item__content").forEach(function(a){' .
				'var h=new URL(a.href).pathname.replace(/\/$/,"")||"/";' .
				'if(h===p)a.closest(".wp-block-navigation-item").classList.add("is-active-item");' .
			'});' .
		'});' .
	'})();</script>';
}
add_action( 'wp_head', 'glass_theme_init_script', 1 );

// Preload critical font files — browser discovers them immediately, no chain
function glass_preload_fonts() {
	$fonts_dir = get_template_directory_uri() . '/assets/fonts';
	// Preload only the 2 fonts needed for initial render (light mode default)
	echo '<link rel="preload" href="' . $fonts_dir . '/manrope-latin.woff2" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<link rel="preload" href="' . $fonts_dir . '/space-grotesk-latin.woff2" as="font" type="font/woff2" crossorigin>' . "\n";
}
add_action( 'wp_head', 'glass_preload_fonts', 2 );

// Frontend assets
function glass_enqueue_assets() {
	wp_enqueue_style(
		'glass-custom',
		get_template_directory_uri() . '/assets/css/custom.css',
		array(),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'glass_enqueue_assets' );


// Interactivity API module for theme toggle
function glass_enqueue_modules() {
	wp_enqueue_script_module(
		'@glass/theme-toggle',
		get_template_directory_uri() . '/assets/js/theme-toggle.js',
		array( '@wordpress/interactivity' ),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'glass_enqueue_modules' );

// Editor assets — load same styles for preview consistency
function glass_block_assets() {
	if ( ! is_admin() ) {
		return;
	}

	wp_enqueue_style(
		'glass-custom-editor',
		get_template_directory_uri() . '/assets/css/custom.css',
		array(),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'enqueue_block_assets', 'glass_block_assets' );

// Dynamic footer year — replaces hardcoded year in footer-copyright
function glass_dynamic_footer_year( $block_content, $block ) {
	if ( is_admin() ) {
		return $block_content;
	}
	if (
		isset( $block['attrs']['className'] ) &&
		str_contains( $block['attrs']['className'], 'footer-copyright' )
	) {
		$block_content = preg_replace( '/© \d{4}/', '© ' . date( 'Y' ), $block_content );
	}
	return $block_content;
}
add_filter( 'render_block_core/paragraph', 'glass_dynamic_footer_year', 10, 2 );

// Correct the sizes attribute on post featured images.
// WordPress defaults to the image's intrinsic width, but our card layouts
// display them much smaller. This tells the browser to pick a smaller srcset candidate.
function glass_responsive_featured_image( $block_content, $block ) {
	if ( is_admin() ) {
		return $block_content;
	}
	$class = $block['attrs']['className'] ?? '';

	// Post cards (~400px), blog listing cards (~256px)
	if ( str_contains( $class, 'post-card-image' ) || str_contains( $class, 'blog-card-image' ) ) {
		$block_content = preg_replace(
			'/sizes="[^"]*"/',
			'sizes="(max-width: 768px) 100vw, 400px"',
			$block_content
		);
	}
	// Featured post card (~640px = half of 1280px container)
	if ( str_contains( $class, 'featured-post-image' ) ) {
		$block_content = preg_replace(
			'/sizes="[^"]*"/',
			'sizes="(max-width: 768px) 100vw, 640px"',
			$block_content
		);
	}
	// Single post hero — leave as-is (full width, needs large image)

	return $block_content;
}
add_filter( 'render_block_core/post-featured-image', 'glass_responsive_featured_image', 10, 2 );

/*
 * Motion
 *
 * Three pieces: a stylesheet and a script module for everything that can load
 * late, a small inline style for the hero entrance, and a filter that wraps
 * the words of the hero title so they can be animated one by one.
 */

// Front end only: in the editor, blocks should sit still.
function glass_enqueue_motion() {
	$version = wp_get_theme()->get( 'Version' );

	wp_enqueue_style(
		'glass-motion',
		get_template_directory_uri() . '/assets/css/motion.css',
		array( 'glass-custom' ),
		$version
	);

	wp_enqueue_script_module(
		'@glass/motion',
		get_template_directory_uri() . '/assets/js/motion.js',
		array(),
		$version
	);
}
add_action( 'wp_enqueue_scripts', 'glass_enqueue_motion' );

// The hero entrance has to be in the document itself. Stylesheets can arrive
// after the first paint (Jetpack Boost defers them), and an entrance that
// starts then would hide content the visitor is already reading.
function glass_motion_critical_css() {
	if ( ! is_front_page() ) {
		return;
	}

	$ease = 'cubic-bezier(.2,.7,.2,1)';

	// Arriving through a page-to-page view transition, the transition is the
	// motion. Playing the entrance underneath it makes the header and hero
	// blink, so mark the document before its first frame and skip it.
	echo '<script>addEventListener("pagereveal",function(e){' .
		'if(e.viewTransition)document.documentElement.classList.add("via-transition")' .
	'})</script>';

	$fresh = 'html:not(.via-transition) ';

	echo '<style id="glass-motion-critical">' .
		// Each word of the title sits in a clipping box and swings up into it.
		'.glass-word{display:inline-block;clip-path:inset(-.2em -.1em -.18em -.1em)}' .
		'.glass-word-inner{display:inline-block}' .
		// The gradient ran along the whole phrase. Wrapped words are painted
		// separately, so each one carries its own slice: --a and --b are how
		// far along the phrase the word starts and ends.
		'.gradient-text:has(.glass-word){background:none}' .
		'.gradient-text .glass-word-inner{-webkit-text-fill-color:var(--glass-primary)}' .
		'@supports (color:color-mix(in srgb,red,blue)){.gradient-text .glass-word-inner{' .
			'background-image:linear-gradient(to right,' .
				'color-mix(in srgb,var(--glass-secondary) calc(var(--a)*100%),var(--glass-primary)),' .
				'color-mix(in srgb,var(--glass-secondary) calc(var(--b)*100%),var(--glass-primary)));' .
			'-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}}' .
		'@media (prefers-reduced-motion:no-preference){' .
			'@keyframes glass-rise{from{opacity:0;transform:translateY(18px)}}' .
			'@keyframes glass-slide{from{transform:translateY(18px)}}' .
			'@keyframes glass-drop{from{opacity:0;transform:translateY(-14px)}}' .
			'@keyframes glass-word{from{transform:translateY(130%) rotate(7deg)}}' .
			$fresh . '.site-header-pill{animation:glass-drop .6s ' . $ease . ' backwards}' .
			$fresh . '.hero-badge,' . $fresh . '.hero-buttons{animation:glass-rise .7s ' . $ease . ' backwards}' .
			$fresh . '.hero-buttons{animation-delay:.24s}' .
			// The title's words start out of sight, so the browser needs other
			// real content at first paint to count as the largest element.
			// The paragraph therefore slides in but never starts transparent:
			// fading it in cost 0.86s of Largest Contentful Paint on a phone.
			$fresh . '.hero-subtitle{animation:glass-slide .7s ' . $ease . ' .12s backwards}' .
			$fresh . '.glass-word-inner{transform-origin:0 100%;' .
				'animation:glass-word .9s cubic-bezier(.16,.9,.2,1) backwards;' .
				'animation-delay:calc(var(--i,0)*60ms)}' .
		'}' .
	'</style>' . "\n";
}
add_action( 'wp_head', 'glass_motion_critical_css', 3 );

// Wrap every word of the hero title:
// <span class="glass-word"><span class="glass-word-inner" style="--i:0">Hi,</span></span>
// Done here rather than in script so the title never waits for JavaScript.
function glass_split_hero_title( $block_content, $block ) {
	$class = $block['attrs']['className'] ?? '';
	if ( is_admin() || is_feed() || ! str_contains( $class, 'hero-title' ) ) {
		return $block_content;
	}

	$parts = preg_split( '/(<[^>]+>)/', $block_content, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
	if ( ! $parts ) {
		return $block_content;
	}

	$is_tag            = static fn( $part ) => '<' === $part[0];
	$opens_gradient    = static fn( $part ) => (bool) preg_match( '/^<span\b[^>]*\bgradient-text\b/', $part );
	$length_of         = static fn( $word ) => mb_strlen( html_entity_decode( $word, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$words_of          = static fn( $text ) => preg_split( '/(\s+)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );

	// First pass: how long is the gradient phrase, counting one space between words?
	$gradient_length = 0;
	$in_gradient     = false;
	foreach ( $parts as $part ) {
		if ( $is_tag( $part ) ) {
			$in_gradient = $opens_gradient( $part ) || ( $in_gradient && '</span>' !== $part );
			continue;
		}
		if ( $in_gradient ) {
			foreach ( $words_of( $part ) as $word ) {
				$gradient_length += '' === trim( $word ) ? 0 : $length_of( $word ) + 1;
			}
		}
	}
	$gradient_length = max( 1, $gradient_length - 1 );

	// Second pass: wrap.
	$output      = '';
	$index       = 0;
	$position    = 0;
	$in_gradient = false;
	foreach ( $parts as $part ) {
		if ( $is_tag( $part ) ) {
			$in_gradient = $opens_gradient( $part ) || ( $in_gradient && '</span>' !== $part );
			$output     .= $part;
			continue;
		}
		foreach ( $words_of( $part ) as $word ) {
			if ( '' === trim( $word ) ) {
				$output .= $word;
				continue;
			}
			$style = '--i:' . $index++;
			if ( $in_gradient ) {
				$length   = $length_of( $word );
				$style   .= sprintf( ';--a:%.3F;--b:%.3F', $position / $gradient_length, ( $position + $length ) / $gradient_length );
				$position += $length + 1;
			}
			$output .= '<span class="glass-word"><span class="glass-word-inner" style="' . $style . '">' . $word . '</span></span>';
		}
	}

	return $output;
}
add_filter( 'render_block_core/heading', 'glass_split_hero_title', 10, 2 );
