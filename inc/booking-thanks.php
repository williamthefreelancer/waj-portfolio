<?php
/**
 * Booking thank-you: confirmation, questionnaire, Google Meet, broadcast CTA.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public Google Voice number.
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
 * Webinar / broadcast stack landing URL.
 */
function waj_portfolio_broadcast_stack_url(): string {
	$archive = get_post_type_archive_link( 'waj_webinar' );
	if ( is_string( $archive ) && $archive !== '' ) {
		return $archive;
	}
	return home_url( '/webinars/' );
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
			'description' => __( 'Optional fallback for the calendar stack.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_forms',
			'type'        => 'url',
			'priority'    => 90,
		)
	);
}
add_action( 'customize_register', 'waj_portfolio_customize_booking_thanks', 20 );

/**
 * Client context from contact → thank-you redirect.
 *
 * @return array{first:string,company:string,service:string,email:string}
 */
function waj_portfolio_thanks_client_context(): array {
	return array(
		'first'   => isset( $_GET['first'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['first'] ) ) : '',
		'company' => isset( $_GET['company'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['company'] ) ) : '',
		'service' => isset( $_GET['service'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['service'] ) ) : '',
		'email'   => isset( $_GET['email'] ) ? sanitize_email( wp_unslash( (string) $_GET['email'] ) ) : '',
	);
}

/**
 * @param array{first:string,company:string,service:string,email:string} $ctx Context.
 */
function waj_portfolio_thanks_client_label( array $ctx ): string {
	if ( $ctx['company'] !== '' ) {
		return $ctx['company'];
	}
	if ( $ctx['first'] !== '' ) {
		return $ctx['first'];
	}
	return __( 'your property', 'waj-portfolio' );
}

/**
 * Personalized questionnaire: select + textarea + dropdown.
 *
 * @param array{first:string,company:string,service:string,email:string} $ctx Context.
 */
function waj_portfolio_render_thanks_questionnaire( array $ctx ): void {
	$label   = waj_portfolio_thanks_client_label( $ctx );
	$first   = $ctx['first'] !== '' ? $ctx['first'] : __( 'there', 'waj-portfolio' );
	$service = $ctx['service'] !== '' ? $ctx['service'] : __( 'your booking path', 'waj-portfolio' );
	$action  = esc_url( admin_url( 'admin-ajax.php' ) );
	$nonce   = wp_create_nonce( 'waj_portfolio_form' );
	$done    = isset( $_GET['intake'] ) && '1' === (string) $_GET['intake'];

	if ( $done ) {
		?>
		<div class="waj-thanks-intake waj-thanks-intake--done">
			<h2 class="waj-booking-thanks__calendar-title"><?php esc_html_e( 'Questionnaire received', 'waj-portfolio' ); ?></h2>
			<p><?php esc_html_e( 'I’ll use your answers to shape the Google Meet — thanks for filling this in.', 'waj-portfolio' ); ?></p>
		</div>
		<?php
		return;
	}
	?>
	<div class="waj-thanks-intake">
		<h2 class="waj-booking-thanks__calendar-title">
			<?php
			printf(
				/* translators: %s: first name */
				esc_html__( '%s — three questions before we Meet', 'waj-portfolio' ),
				esc_html( $first )
			);
			?>
		</h2>
		<p class="waj-booking-thanks__lead">
			<?php
			printf(
				/* translators: 1: company label, 2: service interest */
				esc_html__( 'Personalized for %1$s. You asked about %2$s — answer so the call isn’t generic.', 'waj-portfolio' ),
				esc_html( $label ),
				esc_html( $service )
			);
			?>
		</p>

		<form
			class="waj-contact-form waj-thanks-intake-form"
			method="post"
			action="<?php echo $action; ?>"
			data-waj-form="intake"
			novalidate
		>
			<input type="hidden" name="action" value="waj_portfolio_submit" />
			<input type="hidden" name="form_type" value="intake" />
			<input type="hidden" name="waj_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
			<input type="hidden" name="waj_redirect" value="<?php echo esc_url( add_query_arg( array_filter( array(
				'first'   => $ctx['first'],
				'company' => $ctx['company'],
				'service' => $ctx['service'],
				'email'   => $ctx['email'],
				'intake'  => '1',
			) ), waj_portfolio_thank_you_url() ) ); ?>" />
			<input type="hidden" name="first_name" value="<?php echo esc_attr( $ctx['first'] ); ?>" />
			<input type="hidden" name="company" value="<?php echo esc_attr( $ctx['company'] ); ?>" />
			<input type="hidden" name="service_interest" value="<?php echo esc_attr( $ctx['service'] ); ?>" />
			<?php if ( $ctx['email'] !== '' ) : ?>
				<input type="hidden" name="email" value="<?php echo esc_attr( $ctx['email'] ); ?>" />
			<?php endif; ?>

			<div class="waj-hp" aria-hidden="true">
				<label for="waj-intake-hp"><?php esc_html_e( 'Leave blank', 'waj-portfolio' ); ?></label>
				<input id="waj-intake-hp" type="text" name="waj_website" value="" tabindex="-1" autocomplete="off" />
			</div>

			<?php if ( $ctx['email'] === '' ) : ?>
				<label>
					<?php esc_html_e( 'Work email', 'waj-portfolio' ); ?>
					<input type="email" name="email" required autocomplete="email" placeholder="you@company.com" />
				</label>
			<?php endif; ?>

			<label>
				<?php
				printf(
					/* translators: %s: company or property label */
					esc_html__( '1. Where does paid traffic stall most often for %s?', 'waj-portfolio' ),
					esc_html( $label )
				);
				?>
				<select name="traffic_stall" required>
					<option value=""><?php esc_html_e( 'Select one…', 'waj-portfolio' ); ?></option>
					<option value="Landing page / offer page"><?php esc_html_e( 'Landing page / offer page', 'waj-portfolio' ); ?></option>
					<option value="Booking engine or inquiry form"><?php esc_html_e( 'Booking engine or inquiry form', 'waj-portfolio' ); ?></option>
					<option value="CRM / follow-up after the lead arrives"><?php esc_html_e( 'CRM / follow-up after the lead arrives', 'waj-portfolio' ); ?></option>
					<option value="Ad targeting or creative"><?php esc_html_e( 'Ad targeting or creative', 'waj-portfolio' ); ?></option>
					<option value="Not sure yet — that’s why we’re talking"><?php esc_html_e( 'Not sure yet — that’s why we’re talking', 'waj-portfolio' ); ?></option>
				</select>
			</label>

			<label>
				<?php
				printf(
					/* translators: %s: company or property label */
					esc_html__( '2. In your own words: what does a strong week of inquiries or bookings look like for %s?', 'waj-portfolio' ),
					esc_html( $label )
				);
				?>
				<textarea
					name="strong_week"
					required
					rows="5"
					placeholder="<?php echo esc_attr__( 'Numbers, seasons, membership goals, what “full” means for you…', 'waj-portfolio' ); ?>"
				></textarea>
			</label>

			<label>
				<?php
				printf(
					/* translators: %s: service interest */
					esc_html__( '3. On our Google Meet, what should we prioritize first for %s?', 'waj-portfolio' ),
					esc_html( $service )
				);
				?>
				<select name="meet_priority" required>
					<option value=""><?php esc_html_e( 'Choose a priority…', 'waj-portfolio' ); ?></option>
					<option value="Fix the landing / booking page"><?php esc_html_e( 'Fix the landing / booking page', 'waj-portfolio' ); ?></option>
					<option value="Tighten paid ads (Google / YouTube / X)"><?php esc_html_e( 'Tighten paid ads (Google / YouTube / X)', 'waj-portfolio' ); ?></option>
					<option value="SureContact / CRM follow-up"><?php esc_html_e( 'SureContact / CRM follow-up', 'waj-portfolio' ); ?></option>
					<option value="WordPress / site build that matches the offer"><?php esc_html_e( 'WordPress / site build that matches the offer', 'waj-portfolio' ); ?></option>
					<option value="Map the full path from ad to booked stay / membership"><?php esc_html_e( 'Map the full path from ad to booked stay / membership', 'waj-portfolio' ); ?></option>
				</select>
			</label>

			<button type="submit"><?php esc_html_e( 'Send answers', 'waj-portfolio' ); ?></button>
			<p class="waj-form-status" role="status" aria-live="polite" hidden></p>
			<p class="waj-form-note"><?php esc_html_e( 'Answers sync into SureContact on your lead.', 'waj-portfolio' ); ?></p>
		</form>
	</div>
	<?php
}

/**
 * Broadcast CTA → webinar stack.
 */
function waj_portfolio_render_thanks_broadcast_cta(): void {
	$url = waj_portfolio_broadcast_stack_url();
	?>
	<div class="waj-thanks-broadcast">
		<h2 class="waj-booking-thanks__calendar-title"><?php esc_html_e( 'Live broadcast & webinars', 'waj-portfolio' ); ?></h2>
		<p class="waj-booking-thanks__lead">
			<?php esc_html_e( 'Join the webinar stack — register, enter the WAJ Room, and catch replays when you’re ready.', 'waj-portfolio' ); ?>
		</p>
		<a class="waj-thanks-broadcast__btn" href="<?php echo esc_url( $url ); ?>">
			<?php esc_html_e( 'Open broadcasting', 'waj-portfolio' ); ?>
		</a>
		<p class="waj-form-note">
			<a href="<?php echo esc_url( function_exists( 'waj_portfolio_home_hash' ) ? waj_portfolio_home_hash( 'live' ) : home_url( '/#live' ) ); ?>">
				<?php esc_html_e( 'Or tune the #live convoy on the home page', 'waj-portfolio' ); ?>
			</a>
		</p>
	</div>
	<?php
}

/**
 * Full thank-you composition.
 */
function waj_portfolio_render_booking_thanks(): void {
	$phone_display = waj_portfolio_booking_phone_display();
	$phone_tel     = waj_portfolio_booking_phone_tel();
	$home          = function_exists( 'waj_portfolio_home_hash' ) ? waj_portfolio_home_hash( 'top' ) : home_url( '/' );
	$ctx           = waj_portfolio_thanks_client_context();
	$first         = $ctx['first'];
	$label         = waj_portfolio_thanks_client_label( $ctx );
	?>
	<section class="waj-booking-thanks waj-reveal" aria-labelledby="waj-thanks-heading">
		<p class="waj-section__label"><?php esc_html_e( 'Booking received', 'waj-portfolio' ); ?></p>
		<h1 id="waj-thanks-heading">
			<?php
			if ( $first !== '' ) {
				printf(
					/* translators: %s: first name */
					esc_html__( 'Thanks, %s — you’re on the list.', 'waj-portfolio' ),
					esc_html( $first )
				);
			} else {
				esc_html_e( 'Thanks — you’re on the list.', 'waj-portfolio' );
			}
			?>
		</h1>
		<p class="waj-booking-thanks__lead">
			<?php
			printf(
				/* translators: %s: company/property label */
				esc_html__( 'Your request for %s is in SureContact. Answer the questionnaire, book a Google Meet, or jump into the live broadcast stack below.', 'waj-portfolio' ),
				esc_html( $label )
			);
			?>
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

		<?php waj_portfolio_render_thanks_questionnaire( $ctx ); ?>

		<div class="waj-booking-thanks__calendar">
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
		</div>

		<?php waj_portfolio_render_thanks_broadcast_cta(); ?>

		<p class="waj-booking-thanks__back">
			<a href="<?php echo esc_url( $home ); ?>"><?php esc_html_e( '← Back to portfolio', 'waj-portfolio' ); ?></a>
		</p>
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
