<?php
/**
 * Booking thank-you page: phone + Google Calendar / Meet scheduling.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public Google Voice number shown after booking.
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
 * Linked personal / forwarding number (optional note on thank-you).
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
 * Google Calendar Appointment Schedule / booking page URL from Customizer.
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
 * Customizer: Google Calendar / Meet booking URL.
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
			'description' => __( 'Paste your Google Calendar Appointment schedule link (creates a Meet when booked). Appears on the thank-you page after the booking form.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_forms',
			'type'        => 'url',
			'priority'    => 90,
		)
	);
}
add_action( 'customize_register', 'waj_portfolio_customize_booking_thanks', 20 );

/**
 * Render thank-you markup (calendar embed + phone).
 */
function waj_portfolio_render_booking_thanks(): void {
	$phone_display = waj_portfolio_booking_phone_display();
	$phone_tel     = waj_portfolio_booking_phone_tel();
	$calendar_url  = waj_portfolio_calendar_booking_url();
	$home          = waj_portfolio_home_hash( 'top' );
	?>
	<section class="waj-booking-thanks waj-reveal" aria-labelledby="waj-thanks-heading">
		<p class="waj-section__label"><?php esc_html_e( 'Booking received', 'waj-portfolio' ); ?></p>
		<h1 id="waj-thanks-heading"><?php esc_html_e( 'Thanks — pick a time so we can talk on Google Meet.', 'waj-portfolio' ); ?></h1>
		<p class="waj-booking-thanks__lead">
			<?php esc_html_e( 'Your request is in. Choose a slot below (or call/text) and we’ll use Google Meet when we’re ready to get on the stream.', 'waj-portfolio' ); ?>
		</p>

		<div class="waj-booking-thanks__phone">
			<p class="waj-booking-thanks__phone-label"><?php esc_html_e( 'Call or text — Google Voice', 'waj-portfolio' ); ?></p>
			<p class="waj-booking-thanks__phone-number">
				<a href="<?php echo esc_url( 'tel:' . $phone_tel ); ?>"><?php echo esc_html( $phone_display ); ?></a>
			</p>
			<p class="waj-booking-thanks__phone-note">
				<?php
				printf(
					/* translators: %s: personal phone number */
					esc_html__( 'Forwards with personal line %s.', 'waj-portfolio' ),
					esc_html( waj_portfolio_booking_phone_personal_display() )
				);
				?>
			</p>
		</div>

		<?php if ( $calendar_url !== '' ) : ?>
			<div class="waj-booking-thanks__calendar">
				<h2 class="waj-booking-thanks__calendar-title"><?php esc_html_e( 'Schedule on Google Calendar', 'waj-portfolio' ); ?></h2>
				<p><?php esc_html_e( 'Pick an open time. You’ll get a Google Meet link for the call.', 'waj-portfolio' ); ?></p>
				<div class="waj-booking-thanks__embed">
					<iframe
						src="<?php echo esc_url( $calendar_url ); ?>"
						title="<?php echo esc_attr__( 'Google Calendar appointment booking', 'waj-portfolio' ); ?>"
						loading="lazy"
						referrerpolicy="no-referrer-when-downgrade"
						allow="camera; microphone; fullscreen"
					></iframe>
				</div>
				<p class="waj-form-note">
					<a href="<?php echo esc_url( $calendar_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Open scheduler in a new tab', 'waj-portfolio' ); ?>
					</a>
				</p>
			</div>
		<?php else : ?>
			<div class="waj-booking-thanks__calendar waj-booking-thanks__calendar--pending">
				<h2 class="waj-booking-thanks__calendar-title"><?php esc_html_e( 'Google Meet scheduling', 'waj-portfolio' ); ?></h2>
				<p>
					<?php
					esc_html_e(
						'The live calendar embed will appear here once the Google Calendar Appointment schedule URL is set under Appearance → Customize → WAJ Forms.',
						'waj-portfolio'
					);
					?>
				</p>
				<p>
					<?php
					printf(
						/* translators: %s: phone number */
						esc_html__( 'Meanwhile, call or text %s to lock a time.', 'waj-portfolio' ),
						esc_html( $phone_display )
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<p class="waj-booking-thanks__back">
			<a href="<?php echo esc_url( $home ); ?>"><?php esc_html_e( '← Back to portfolio', 'waj-portfolio' ); ?></a>
		</p>
	</section>
	<?php
}

/**
 * Shortcode for the thank-you page body.
 *
 * @return string
 */
function waj_portfolio_booking_thanks_shortcode(): string {
	ob_start();
	waj_portfolio_render_booking_thanks();
	return (string) ob_get_clean();
}
add_shortcode( 'waj_booking_thanks', 'waj_portfolio_booking_thanks_shortcode' );
