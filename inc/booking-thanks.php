<?php
/**
 * Booking thank-you page: Google Meet calendar only.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public Google Voice number (kept for other surfaces / callouts).
 */
function waj_portfolio_booking_phone_display(): string {
	return '(704) 412-1256';
}

/**
 * E.164 Google Voice number for tel: links.
 */
function waj_portfolio_booking_phone_tel(): string {
	return '+17044121256';
}

/**
 * Linked personal / forwarding number.
 */
function waj_portfolio_booking_phone_personal_display(): string {
	return '(980) 461-9980';
}

/**
 * Thank-you page slug.
 */
function waj_portfolio_thank_you_slug(): string {
	return 'thank-you';
}

/**
 * Published thank-you page URL (creates the page if missing).
 */
function waj_portfolio_thank_you_url(): string {
	$page = waj_portfolio_ensure_thank_you_page();
	if ( $page instanceof WP_Post ) {
		return get_permalink( $page ) ?: home_url( '/' . waj_portfolio_thank_you_slug() . '/' );
	}
	return home_url( '/' . waj_portfolio_thank_you_slug() . '/' );
}

/**
 * Google Calendar Appointment Schedule URL (calendar-stack fallback).
 */
function waj_portfolio_calendar_booking_url(): string {
	$url = trim( (string) get_theme_mod( 'waj_portfolio_calendar_booking_url', '' ) );
	return esc_url_raw( $url );
}

/**
 * Ensure a published Thank you page exists for booking redirects.
 */
function waj_portfolio_ensure_thank_you_page(): ?WP_Post {
	$slug = waj_portfolio_thank_you_slug();

	$found = get_posts(
		array(
			'name'             => $slug,
			'post_type'        => 'page',
			'post_status'      => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page'   => 1,
			'suppress_filters' => true,
		)
	);
	$existing = ( isset( $found[0] ) && $found[0] instanceof WP_Post ) ? $found[0] : null;

	if ( $existing instanceof WP_Post ) {
		if ( 'publish' !== $existing->post_status ) {
			wp_update_post(
				array(
					'ID'          => $existing->ID,
					'post_status' => 'publish',
				)
			);
			$existing = get_post( $existing->ID );
		}
		return $existing instanceof WP_Post ? $existing : null;
	}

	$inserted = wp_insert_post(
		array(
			'post_title'   => __( 'Thank you', 'waj-portfolio' ),
			'post_name'    => $slug,
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_content' => '',
		),
		true
	);

	if ( is_wp_error( $inserted ) || ! $inserted ) {
		return null;
	}

	$post = get_post( (int) $inserted );
	return $post instanceof WP_Post ? $post : null;
}
add_action( 'after_switch_theme', 'waj_portfolio_ensure_thank_you_page' );
add_action( 'admin_init', 'waj_portfolio_ensure_thank_you_page' );
add_action( 'init', static function (): void {
	$page = waj_portfolio_ensure_thank_you_page();
	if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
		update_option( 'waj_portfolio_thank_you_ready', 1, false );
	}
}, 30 );

/**
 * Customizer: optional Google Calendar URL for calendar-stack fallback.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function waj_portfolio_customize_booking_thanks( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_setting(
		'waj_portfolio_calendar_booking_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_calendar_booking_url',
		array(
			'label'       => __( 'Google Calendar / Meet booking URL', 'waj-portfolio' ),
			'description' => __( 'Optional fallback for the calendar stack. Thank-you page uses the native Google Meet slot picker.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_forms',
			'type'        => 'url',
			'priority'    => 90,
		)
	);
}
add_action( 'customize_register', 'waj_portfolio_customize_booking_thanks', 20 );

/**
 * Thank-you page: Google Meet booking widget only.
 */
function waj_portfolio_render_booking_thanks(): void {
	?>
	<section class="waj-booking-thanks waj-reveal" aria-labelledby="waj-thanks-heading">
		<h1 id="waj-thanks-heading" class="screen-reader-text"><?php esc_html_e( 'Book a Google Meet', 'waj-portfolio' ); ?></h1>
		<?php
		if ( function_exists( 'waj_calendar_render_booking_widget' ) ) {
			waj_calendar_render_booking_widget(
				array(
					'context'          => 'thank-you',
					'show_lead_fields' => true,
				)
			);
		}
		?>
	</section>
	<?php
}

/**
 * Shortcode for the thank-you page body.
 */
function waj_portfolio_booking_thanks_shortcode(): string {
	ob_start();
	waj_portfolio_render_booking_thanks();
	return (string) ob_get_clean();
}
add_shortcode( 'waj_booking_thanks', 'waj_portfolio_booking_thanks_shortcode' );
