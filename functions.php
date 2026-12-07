<?php
/**
 * WAJ Portfolio — one-pager block theme.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WAJ_PORTFOLIO_VERSION', '1.4.5' );
define( 'WAJ_PORTFOLIO_DIR', get_template_directory() );
define( 'WAJ_PORTFOLIO_URI', get_template_directory_uri() );

require_once WAJ_PORTFOLIO_DIR . '/inc/forms.php';
require_once WAJ_PORTFOLIO_DIR . '/inc/booking-thanks.php';
require_once WAJ_PORTFOLIO_DIR . '/inc/broadcast.php';
require_once WAJ_PORTFOLIO_DIR . '/inc/calendar/bootstrap.php';

/**
 * One-pager section anchors used by nav, CTAs, and footer links.
 *
 * @return string[]
 */
function waj_portfolio_onepager_sections(): array {
	return array( 'top', 'work', 'x', 'posts', 'live', 'shows', 'newsletter', 'about', 'contact' );
}

/**
 * Absolute front-page URL for a section hash (subdirectory-safe).
 */
function waj_portfolio_home_hash( string $section ): string {
	$section = sanitize_title( ltrim( $section, '#' ) );
	return rtrim( home_url( '/' ), '/' ) . '/#' . $section;
}

/**
 * Rewrite root-relative or bare one-pager hashes to the real home URL.
 * Keeps menus working from satellite pages and subdirectory installs.
 */
function waj_portfolio_normalize_onepager_url( string $url ): string {
	$sections = implode( '|', array_map( 'preg_quote', waj_portfolio_onepager_sections() ) );
	if ( preg_match( '~^(?:https?://[^/#]+)?/?#(' . $sections . ')$~i', $url, $matches ) ) {
		return waj_portfolio_home_hash( $matches[1] );
	}
	return $url;
}

/**
 * Fix navigation-link URLs before the block renders.
 *
 * @param array<string, mixed> $parsed_block Parsed block.
 * @return array<string, mixed>
 */
function waj_portfolio_navigation_link_home_hashes( array $parsed_block ): array {
	if ( ( $parsed_block['blockName'] ?? '' ) !== 'core/navigation-link' ) {
		return $parsed_block;
	}

	$url = (string) ( $parsed_block['attrs']['url'] ?? '' );
	if ( $url === '' ) {
		return $parsed_block;
	}

	$normalized = waj_portfolio_normalize_onepager_url( $url );
	if ( $normalized !== $url ) {
		$parsed_block['attrs']['url'] = $normalized;
	}

	return $parsed_block;
}
add_filter( 'render_block_data', 'waj_portfolio_navigation_link_home_hashes' );

/**
 * Rewrite leftover /#section and #section hrefs in rendered markup
 * (brand, footer, buttons, satellite “back” links).
 *
 * @param string               $content Block HTML.
 * @param array<string, mixed> $block   Block data.
 */
function waj_portfolio_rewrite_onepager_hrefs( string $content, array $block ): string {
	unset( $block );

	if ( $content === '' || ! str_contains( $content, '#' ) ) {
		return $content;
	}

	$sections = implode( '|', array_map( 'preg_quote', waj_portfolio_onepager_sections() ) );

	return (string) preg_replace_callback(
		'~href=(["\'])(?:https?://[^/#]+)?/?#(' . $sections . ')\1~i',
		static function ( array $matches ): string {
			return 'href=' . $matches[1] . esc_url( waj_portfolio_home_hash( $matches[2] ) ) . $matches[1];
		},
		$content
	);
}
add_filter( 'render_block', 'waj_portfolio_rewrite_onepager_hrefs', 20, 2 );

/**
 * Theme setup.
 */
function waj_portfolio_setup(): void {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'post-thumbnails' );
	add_editor_style( 'assets/css/theme.css' );

	register_block_pattern_category(
		'waj-portfolio',
		array(
			'label'       => __( 'WAJ Portfolio', 'waj-portfolio' ),
			'description' => __( 'One-pager sections for the home composition.', 'waj-portfolio' ),
		)
	);
}
add_action( 'after_setup_theme', 'waj_portfolio_setup' );

/**
 * On activate: prefer a static front page so front-page.html (the one-pager) is used.
 * Re-runs whenever the front page setting drifts back to posts.
 */
function waj_portfolio_activate_one_pager(): void {
	$front_id = (int) get_option( 'page_on_front' );
	$needs_front = ( 'page' !== get_option( 'show_on_front' ) ) || ! $front_id;

	if ( $needs_front ) {
		$existing = get_page_by_path( 'home' );
		if ( $existing instanceof WP_Post ) {
			$front_id = (int) $existing->ID;
		} else {
			$inserted = wp_insert_post(
				array(
					'post_title'   => 'Home',
					'post_name'    => 'home',
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => '',
				),
				true
			);
			$front_id = is_wp_error( $inserted ) ? 0 : (int) $inserted;
		}

		if ( $front_id > 0 ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $front_id );
		}
	}

	update_option( 'waj_portfolio_one_pager_configured', 1 );
}
add_action( 'after_switch_theme', 'waj_portfolio_activate_one_pager' );

/**
 * Mark the front page body for one-pager CSS / JS.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function waj_portfolio_body_class( array $classes ): array {
	if ( is_front_page() ) {
		$classes[] = 'waj-is-onepager';
	}
	return $classes;
}
add_filter( 'body_class', 'waj_portfolio_body_class' );

/**
 * Enqueue front-end assets.
 */
function waj_portfolio_enqueue_assets(): void {
	wp_enqueue_style(
		'waj-portfolio-fonts',
		'https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600&family=Syne:wght@500;600;700;800&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'waj-portfolio-theme',
		WAJ_PORTFOLIO_URI . '/assets/css/theme.css',
		array( 'waj-portfolio-fonts' ),
		WAJ_PORTFOLIO_VERSION
	);

	wp_enqueue_script(
		'waj-portfolio-motion',
		WAJ_PORTFOLIO_URI . '/assets/js/motion.js',
		array(),
		WAJ_PORTFOLIO_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'waj_portfolio_enqueue_assets' );

/**
 * Enqueue editor assets so fonts match the front end.
 */
function waj_portfolio_enqueue_editor_assets(): void {
	wp_enqueue_style(
		'waj-portfolio-fonts',
		'https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600&family=Syne:wght@500;600;700;800&display=swap',
		array(),
		null
	);
}
add_action( 'enqueue_block_editor_assets', 'waj_portfolio_enqueue_editor_assets' );

/**
 * Floating jump-to-top control (site-wide).
 */
function waj_portfolio_jump_top_button(): void {
	$href = esc_url( waj_portfolio_home_hash( 'top' ) );
	?>
	<a
		class="waj-jump-top"
		href="<?php echo $href; ?>"
		aria-label="<?php echo esc_attr__( 'Back to top', 'waj-portfolio' ); ?>"
		data-waj-jump-top
		hidden
	>
		<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<path fill="currentColor" d="M12 5.5 5.8 11.7l1.4 1.4L11 9.3V19h2V9.3l3.8 3.8 1.4-1.4z"/>
		</svg>
	</a>
	<?php
}
add_action( 'wp_footer', 'waj_portfolio_jump_top_button' );

/**
 * Theme image URI helper for patterns.
 */
function waj_portfolio_image_uri( string $filename ): string {
	return esc_url( WAJ_PORTFOLIO_URI . '/assets/images/' . ltrim( $filename, '/' ) );
}
