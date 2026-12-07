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
