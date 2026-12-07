<?php
/**
 * Booking AJAX + calendar widget markup.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue calendar assets when needed.
 */
function waj_calendar_enqueue_assets(): void {
	if ( is_admin() ) {
		return;
	}

	$on_calendar_surface = is_front_page() || is_page( 'thank-you' );
	if ( ! $on_calendar_surface ) {
		return;
	}

	wp_enqueue_script(
		'waj-portfolio-calendar',
		WAJ_PORTFOLIO_URI . '/assets/js/calendar.js',
		array(),
		WAJ_PORTFOLIO_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'waj-portfolio-calendar',
		'wajPortfolioCalendar',
		array(
			'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
			'nonce'     => wp_create_nonce( 'waj_calendar' ),
			'providers' => waj_calendar_available_providers(),
			'defaultProvider' => waj_calendar_default_provider(),
			'timezone'  => waj_calendar_timezone_string(),
			'i18n'      => array(
				'loading'     => __( 'Loading times…', 'waj-portfolio' ),
				'noSlots'     => __( 'No open times in this window. Try another day or call.', 'waj-portfolio' ),
				'booking'     => __( 'Booking…', 'waj-portfolio' ),
				'booked'      => __( 'Booked — check your email for the join link.', 'waj-portfolio' ),
				'error'       => __( 'Could not book that slot. Try another time.', 'waj-portfolio' ),
				'pickSlot'    => __( 'Pick a time', 'waj-portfolio' ),
				'pickProvider'=> __( 'How should we meet?', 'waj-portfolio' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'waj_calendar_enqueue_assets', 30 );

/**
 * Render the native calendar booking widget.
 *
 * @param array{context?:string,show_lead_fields?:bool} $args Args.
 */
function waj_calendar_render_booking_widget( array $args = array() ): void {
	$context = sanitize_key( (string) ( $args['context'] ?? 'standalone' ) );
	$show_lead = ! empty( $args['show_lead_fields'] );
	$providers = waj_calendar_available_providers();
	?>
	<div
		class="waj-calendar"
		data-waj-calendar
		data-waj-calendar-context="<?php echo esc_attr( $context ); ?>"
		data-waj-show-lead="<?php echo $show_lead ? '1' : '0'; ?>"
	>
		<p class="waj-calendar__label"><?php esc_html_e( 'Book a live slot', 'waj-portfolio' ); ?></p>
		<p class="waj-calendar__lead">
			<?php esc_html_e( 'Choose an open time. You’ll get a Meet, Zoom, or WAJ Room link — and the booking syncs into SureContact.', 'waj-portfolio' ); ?>
		</p>

		<?php if ( $show_lead ) : ?>
			<div class="waj-calendar__lead-fields">
				<label>
					<?php esc_html_e( 'Name', 'waj-portfolio' ); ?>
					<input type="text" data-waj-cal-name required autocomplete="name" placeholder="<?php echo esc_attr__( 'Your name', 'waj-portfolio' ); ?>" />
				</label>
				<label>
					<?php esc_html_e( 'Email', 'waj-portfolio' ); ?>
					<input type="email" data-waj-cal-email required autocomplete="email" placeholder="you@company.com" />
				</label>
				<label>
					<?php esc_html_e( 'Phone (optional)', 'waj-portfolio' ); ?>
					<input type="tel" data-waj-cal-phone autocomplete="tel" />
				</label>
				<label>
					<?php esc_html_e( 'Company (optional)', 'waj-portfolio' ); ?>
					<input type="text" data-waj-cal-company autocomplete="organization" />
				</label>
			</div>
		<?php endif; ?>

		<label class="waj-calendar__date">
			<?php esc_html_e( 'Date', 'waj-portfolio' ); ?>
			<input type="date" data-waj-cal-date min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" />
		</label>

		<label class="waj-calendar__provider">
			<?php esc_html_e( 'How should we meet?', 'waj-portfolio' ); ?>
			<select data-waj-cal-provider>
				<?php foreach ( $providers as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( waj_calendar_default_provider(), $value ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</label>

		<div class="waj-calendar__slots" data-waj-cal-slots role="listbox" aria-label="<?php echo esc_attr__( 'Available times', 'waj-portfolio' ); ?>">
			<p class="waj-calendar__slots-status" data-waj-cal-status><?php esc_html_e( 'Loading times…', 'waj-portfolio' ); ?></p>
		</div>

		<button type="button" class="waj-calendar__submit" data-waj-cal-submit disabled>
			<?php esc_html_e( 'Confirm booking', 'waj-portfolio' ); ?>
		</button>
		<p class="waj-calendar__status" data-waj-cal-result role="status" aria-live="polite" hidden></p>
	</div>
	<?php
}

/**
 * Shortcode: [waj_calendar]
 *
 * @param array<string, string>|string $atts Atts.
 */
function waj_calendar_shortcode( $atts = array() ): string {
	$atts = shortcode_atts(
		array(
			'lead' => '1',
		),
		is_array( $atts ) ? $atts : array(),
		'waj_calendar'
	);
	ob_start();
	waj_calendar_render_booking_widget(
		array(
			'context'          => 'shortcode',
			'show_lead_fields' => '0' !== (string) $atts['lead'],
		)
	);
	return (string) ob_get_clean();
}
add_shortcode( 'waj_calendar', 'waj_calendar_shortcode' );

/**
 * AJAX: list open slots (optionally filtered by date).
 */
function waj_calendar_ajax_slots(): void {
	check_ajax_referer( 'waj_calendar', 'nonce' );

	$date  = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['date'] ) ) : '';
	$slots = waj_calendar_open_slots( $date !== '' ? $date : null );

	if ( $date !== '' ) {
		$slots = array_values(
			array_filter(
				$slots,
				static function ( array $slot ) use ( $date ): bool {
					return ( $slot['date'] ?? '' ) === $date;
				}
			)
		);
	}

	// Cap payload.
	$slots = array_slice( $slots, 0, 80 );

	wp_send_json_success(
		array(
			'slots'    => $slots,
			'timezone' => waj_calendar_timezone_string(),
		)
	);
}
add_action( 'wp_ajax_waj_calendar_slots', 'waj_calendar_ajax_slots' );
add_action( 'wp_ajax_nopriv_waj_calendar_slots', 'waj_calendar_ajax_slots' );

/**
 * AJAX: create a booking + meeting link + SureContact sync.
 */
function waj_calendar_ajax_book(): void {
	check_ajax_referer( 'waj_calendar', 'nonce' );

	$name     = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name'] ) ) : '';
	$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
	$phone    = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['phone'] ) ) : '';
	$company  = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['company'] ) ) : '';
	$interest = isset( $_POST['service_interest'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['service_interest'] ) ) : '';
	$notes    = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['notes'] ) ) : '';
	$start    = isset( $_POST['starts_at'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['starts_at'] ) ) : '';
	$end      = isset( $_POST['ends_at'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ends_at'] ) ) : '';
	$provider = isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( (string) $_POST['provider'] ) ) : waj_calendar_default_provider();

	if ( ! is_email( $email ) || $name === '' || $start === '' || $end === '' ) {
		wp_send_json_error( array( 'message' => __( 'Name, email, and a time slot are required.', 'waj-portfolio' ) ), 400 );
	}

	if ( ! in_array( $provider, array( 'meet', 'zoom', 'waj_room' ), true ) ) {
		$provider = waj_calendar_default_provider();
	}

	// Re-validate slot is still free.
	$open = waj_calendar_open_slots();
	$ok   = false;
	$label = $start;
	foreach ( $open as $slot ) {
		if ( ( $slot['start'] ?? '' ) === $start && ( $slot['end'] ?? '' ) === $end ) {
			$ok    = true;
			$label = (string) ( $slot['label'] ?? $start );
			break;
		}
	}
	if ( ! $ok ) {
		wp_send_json_error( array( 'message' => __( 'That slot was just taken. Pick another.', 'waj-portfolio' ) ), 409 );
	}

	$parts = preg_split( '/\s+/', $name, 2 );
	$first = $parts[0] ?? $name;
	$last  = $parts[1] ?? '';

	$booking_id = wp_insert_post(
		array(
			'post_type'   => 'waj_booking',
			'post_status' => 'publish',
			'post_title'  => sprintf( '%s — %s', $name, $label ),
		),
		true
	);

	if ( is_wp_error( $booking_id ) || ! $booking_id ) {
		wp_send_json_error( array( 'message' => __( 'Could not save booking.', 'waj-portfolio' ) ), 500 );
	}

	$booking_id = (int) $booking_id;
	$tz         = waj_calendar_timezone_string();

	update_post_meta( $booking_id, '_waj_guest_name', $name );
	update_post_meta( $booking_id, '_waj_guest_email', $email );
	update_post_meta( $booking_id, '_waj_guest_phone', $phone );
	update_post_meta( $booking_id, '_waj_guest_company', $company );
	update_post_meta( $booking_id, '_waj_starts_at', $start );
	update_post_meta( $booking_id, '_waj_ends_at', $end );
	update_post_meta( $booking_id, '_waj_timezone', $tz );
	update_post_meta( $booking_id, '_waj_provider', $provider );
	update_post_meta( $booking_id, '_waj_status', 'confirmed' );
	update_post_meta( $booking_id, '_waj_service_interest', $interest );
	update_post_meta( $booking_id, '_waj_notes', $notes );

	$duration = max( 15, (int) round( ( strtotime( $end ) - strtotime( $start ) ) / 60 ) );
	$meet_args = array(
		'title'          => sprintf( 'WAJ call with %s', $name ),
		'description'    => trim( $interest . "\n" . $notes ),
		'starts_at'      => $start,
		'ends_at'        => $end,
		'duration'       => $duration,
		'timezone'       => $tz,
		'attendee_email' => $email,
		'attendee_name'  => $name,
		'agenda'         => $notes,
		'room_name'      => 'waj-meet-' . $booking_id,
		'booking_id'     => $booking_id,
	);

	$created = waj_calendar_create_meeting( $provider, $meet_args );
	$join    = '';
	$host    = '';
	$room    = '';

	if ( is_wp_error( $created ) ) {
		// Soft-fail: keep booking; fall back to Google Appointment URL or thank-you messaging.
		$fallback = function_exists( 'waj_portfolio_calendar_booking_url' ) ? waj_portfolio_calendar_booking_url() : '';
		$join     = $fallback;
		update_post_meta( $booking_id, '_waj_provider_error', $created->get_error_message() );
	} else {
		$join = (string) ( $created['join_url'] ?? '' );
		$host = (string) ( $created['host_url'] ?? $join );
		$room = (string) ( $created['room_name'] ?? '' );
		update_post_meta( $booking_id, '_waj_join_url', $join );
		update_post_meta( $booking_id, '_waj_host_url', $host );
		update_post_meta( $booking_id, '_waj_provider_id', (string) ( $created['provider_id'] ?? '' ) );
		if ( $room !== '' ) {
			update_post_meta( $booking_id, '_waj_room_name', $room );
		}
	}

	$sc_payload = array(
		'email'            => $email,
		'first_name'       => $first,
		'last_name'        => $last,
		'name'             => $name,
		'phone'            => $phone,
		'company'          => $company,
		'service_interest' => $interest,
		'starts_at'        => $start,
		'ends_at'          => $end,
		'slot_label'       => $label,
		'provider'         => $provider,
		'join_url'         => $join,
		'booking_id'       => $booking_id,
	);
	$synced = waj_calendar_sync_booking_confirmed( $sc_payload );
	update_post_meta( $booking_id, '_waj_surecontact_synced', $synced ? '1' : '0' );

	// Notify site owner.
	$body = "New calendar booking\n\n"
		. "Name: {$name}\n"
		. "Email: {$email}\n"
		. "Phone: {$phone}\n"
		. "Company: {$company}\n"
		. "When: {$label}\n"
		. "Provider: {$provider}\n"
		. "Join: {$join}\n"
		. "Host: {$host}\n";
	if ( function_exists( 'waj_portfolio_form_recipient' ) ) {
		wp_mail(
			waj_portfolio_form_recipient(),
			sprintf( '[WAJ Booking] %s — %s', $name, $label ),
			$body,
			array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $email )
		);
	}

	// Guest confirmation.
	if ( $join !== '' ) {
		wp_mail(
			$email,
			__( 'Your meeting with William is booked', 'waj-portfolio' ),
			"Hi {$first},\n\nYou're booked for {$label}.\n\nJoin: {$join}\n\n— William Antwine Johnson\n",
			array( 'Content-Type: text/plain; charset=UTF-8' )
		);
	}

	wp_send_json_success(
		array(
			'booking_id' => $booking_id,
			'join_url'   => $join,
			'host_url'   => $host,
			'provider'   => $provider,
			'label'      => $label,
			'synced'     => $synced,
			'message'    => __( 'Booked — check your email for the join link.', 'waj-portfolio' ),
		)
	);
}
add_action( 'wp_ajax_waj_calendar_book', 'waj_calendar_ajax_book' );
add_action( 'wp_ajax_nopriv_waj_calendar_book', 'waj_calendar_ajax_book' );
