<?php
/**
 * Webinar registration, lobby/room UI, LiveKit tokens, replay feed.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rewrite rules for /room/ (1:1 WAJ Room + webinar overflow).
 */
function waj_calendar_room_rewrites(): void {
	add_rewrite_rule( '^room/?$', 'index.php?waj_room=1', 'top' );
}
add_action( 'init', 'waj_calendar_room_rewrites' );

/**
 * @param array<string, string> $vars Vars.
 * @return array<string, string>
 */
function waj_calendar_query_vars( array $vars ): array {
	$vars[] = 'waj_room';
	return $vars;
}
add_filter( 'query_vars', 'waj_calendar_query_vars' );

/**
 * Load a minimal room template for /room/.
 *
 * @param string $template Template.
 */
function waj_calendar_room_template( string $template ): string {
	if ( ! get_query_var( 'waj_room' ) ) {
		return $template;
	}
	$custom = WAJ_PORTFOLIO_DIR . '/templates/room.php';
	return is_readable( $custom ) ? $custom : $template;
}
add_filter( 'template_include', 'waj_calendar_room_template' );

/**
 * Enqueue LiveKit + webinar client on room / single webinar.
 */
function waj_calendar_enqueue_webinar_assets(): void {
	$is_room    = (bool) get_query_var( 'waj_room' );
	$is_webinar = is_singular( 'waj_webinar' );
	if ( ! $is_room && ! $is_webinar ) {
		return;
	}

	wp_enqueue_script(
		'livekit-client',
		'https://cdn.jsdelivr.net/npm/livekit-client@2.9.1/dist/livekit-client.umd.min.js',
		array(),
		'2.9.1',
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_enqueue_script(
		'waj-portfolio-webinar',
		WAJ_PORTFOLIO_URI . '/assets/js/webinar.js',
		array( 'livekit-client' ),
		WAJ_PORTFOLIO_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'waj-portfolio-webinar',
		'wajPortfolioWebinar',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'waj_webinar' ),
			'livekitUrl' => waj_calendar_setting( 'livekit_url' ),
			'i18n'    => array(
				'connecting' => __( 'Connecting…', 'waj-portfolio' ),
				'live'       => __( 'You are in the room', 'waj-portfolio' ),
				'error'      => __( 'Could not join the room. Check credentials or try again.', 'waj-portfolio' ),
				'muted'      => __( 'Mic off', 'waj-portfolio' ),
				'cameraOff'  => __( 'Camera off', 'waj-portfolio' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'waj_calendar_enqueue_webinar_assets', 35 );

/**
 * Attendee count for a webinar.
 */
function waj_calendar_webinar_attendee_count( int $webinar_id ): int {
	$raw = get_post_meta( $webinar_id, '_waj_attendees', true );
	if ( ! is_array( $raw ) ) {
		return 0;
	}
	return count( $raw );
}

/**
 * @return array<int, array<string, string>>
 */
function waj_calendar_webinar_attendees( int $webinar_id ): array {
	$raw = get_post_meta( $webinar_id, '_waj_attendees', true );
	return is_array( $raw ) ? $raw : array();
}

/**
 * AJAX: register for a webinar.
 */
function waj_calendar_ajax_webinar_register(): void {
	check_ajax_referer( 'waj_webinar', 'nonce' );

	$webinar_id = isset( $_POST['webinar_id'] ) ? (int) $_POST['webinar_id'] : 0;
	$name       = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name'] ) ) : '';
	$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
	$company    = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['company'] ) ) : '';

	if ( $webinar_id <= 0 || get_post_type( $webinar_id ) !== 'waj_webinar' || get_post_status( $webinar_id ) !== 'publish' ) {
		wp_send_json_error( array( 'message' => __( 'Webinar not found.', 'waj-portfolio' ) ), 404 );
	}
	if ( ! is_email( $email ) || $name === '' ) {
		wp_send_json_error( array( 'message' => __( 'Name and email are required.', 'waj-portfolio' ) ), 400 );
	}

	$capacity = (int) get_post_meta( $webinar_id, '_waj_capacity', true );
	$count    = waj_calendar_webinar_attendee_count( $webinar_id );
	if ( $capacity > 0 && $count >= $capacity ) {
		wp_send_json_error( array( 'message' => __( 'This webinar is full.', 'waj-portfolio' ) ), 409 );
	}

	$attendees = waj_calendar_webinar_attendees( $webinar_id );
	foreach ( $attendees as $row ) {
		if ( isset( $row['email'] ) && strtolower( (string) $row['email'] ) === strtolower( $email ) ) {
			wp_send_json_success(
				array(
					'message'  => __( 'You are already registered.', 'waj-portfolio' ),
					'join_url' => get_permalink( $webinar_id ),
					'already'  => true,
				)
			);
		}
	}

	$token = wp_generate_password( 20, false, false );
	$attendees[] = array(
		'name'       => $name,
		'email'      => $email,
		'company'    => $company,
		'token'      => $token,
		'registered' => gmdate( 'c' ),
	);
	update_post_meta( $webinar_id, '_waj_attendees', $attendees );

	$join_url = add_query_arg( 'reg', $token, (string) get_permalink( $webinar_id ) );
	$starts   = (string) get_post_meta( $webinar_id, '_waj_starts_at', true );
	$title    = get_the_title( $webinar_id );

	$parts = preg_split( '/\s+/', $name, 2 );
	waj_calendar_sync_webinar_registration(
		array(
			'email'         => $email,
			'first_name'    => $parts[0] ?? $name,
			'last_name'     => $parts[1] ?? '',
			'name'          => $name,
			'company'       => $company,
			'webinar_id'    => $webinar_id,
			'webinar_title' => $title,
			'starts_at'     => $starts,
			'join_url'      => $join_url,
			'page_url'      => get_permalink( $webinar_id ),
		)
	);

	wp_mail(
		$email,
		sprintf( __( 'Registered: %s', 'waj-portfolio' ), $title ),
		"Hi {$name},\n\nYou're registered for {$title}.\nWhen: {$starts}\nJoin: {$join_url}\n\n— William\n",
		array( 'Content-Type: text/plain; charset=UTF-8' )
	);

	if ( function_exists( 'waj_portfolio_form_recipient' ) ) {
		wp_mail(
			waj_portfolio_form_recipient(),
			sprintf( '[WAJ Webinar] %s registered for %s', $name, $title ),
			"Name: {$name}\nEmail: {$email}\nCompany: {$company}\nWebinar: {$title}\n",
			array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $email )
		);
	}

	wp_send_json_success(
		array(
			'message'  => __( 'Registered — check your email for the join link.', 'waj-portfolio' ),
			'join_url' => $join_url,
		)
	);
}
add_action( 'wp_ajax_waj_webinar_register', 'waj_calendar_ajax_webinar_register' );
add_action( 'wp_ajax_nopriv_waj_webinar_register', 'waj_calendar_ajax_webinar_register' );

/**
 * AJAX: mint LiveKit token for room or webinar.
 */
function waj_calendar_ajax_livekit_token(): void {
	check_ajax_referer( 'waj_webinar', 'nonce' );

	if ( ! waj_calendar_livekit_ready() ) {
		wp_send_json_error( array( 'message' => __( 'LiveKit is not configured.', 'waj-portfolio' ) ), 503 );
	}

	$room       = isset( $_POST['room'] ) ? sanitize_title( wp_unslash( (string) $_POST['room'] ) ) : '';
	$identity   = isset( $_POST['identity'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['identity'] ) ) : '';
	$name       = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name'] ) ) : 'Guest';
	$webinar_id = isset( $_POST['webinar_id'] ) ? (int) $_POST['webinar_id'] : 0;
	$booking_id = isset( $_POST['booking_id'] ) ? (int) $_POST['booking_id'] : 0;
	$host_pin   = isset( $_POST['host_pin'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['host_pin'] ) ) : '';
	$want_host  = ! empty( $_POST['host'] );

	if ( $room === '' ) {
		wp_send_json_error( array( 'message' => __( 'Room required.', 'waj-portfolio' ) ), 400 );
	}
	if ( $identity === '' ) {
		$identity = 'guest-' . wp_generate_password( 8, false, false );
	}

	$can_publish = false;
	$can_admin   = false;

	if ( $webinar_id > 0 && get_post_type( $webinar_id ) === 'waj_webinar' ) {
		$expected_room = (string) get_post_meta( $webinar_id, '_waj_room_name', true );
		if ( $expected_room !== '' && $expected_room !== $room ) {
			wp_send_json_error( array( 'message' => __( 'Room mismatch.', 'waj-portfolio' ) ), 403 );
		}
		$pin = (string) get_post_meta( $webinar_id, '_waj_host_pin', true );
		if ( $want_host && $pin !== '' && hash_equals( $pin, $host_pin ) ) {
			$can_publish = true;
			$can_admin   = true;
		} elseif ( current_user_can( 'edit_post', $webinar_id ) ) {
			$can_publish = true;
			$can_admin   = true;
		}
	} elseif ( $booking_id > 0 && get_post_type( $booking_id ) === 'waj_booking' ) {
		$expected_room = (string) get_post_meta( $booking_id, '_waj_room_name', true );
		if ( $expected_room !== '' && $expected_room !== $room ) {
			wp_send_json_error( array( 'message' => __( 'Room mismatch.', 'waj-portfolio' ) ), 403 );
		}
		// 1:1: both parties can publish.
		$can_publish = true;
		if ( $want_host || current_user_can( 'edit_posts' ) ) {
			$can_admin = true;
		}
	} elseif ( current_user_can( 'edit_posts' ) ) {
		$can_publish = true;
		$can_admin   = true;
	}

	$grant = array(
		'roomJoin'     => true,
		'room'         => $room,
		'canPublish'   => $can_publish,
		'canSubscribe' => true,
		'canPublishData' => true,
	);
	if ( $can_admin ) {
		$grant['roomAdmin'] = true;
	}

	$token = waj_calendar_livekit_token( $identity, $name, $grant );
	if ( is_wp_error( $token ) ) {
		wp_send_json_error( array( 'message' => $token->get_error_message() ), 500 );
	}

	wp_send_json_success(
		array(
			'token'      => $token,
			'url'        => waj_calendar_setting( 'livekit_url' ),
			'room'       => $room,
			'canPublish' => $can_publish,
		)
	);
}
add_action( 'wp_ajax_waj_livekit_token', 'waj_calendar_ajax_livekit_token' );
add_action( 'wp_ajax_nopriv_waj_livekit_token', 'waj_calendar_ajax_livekit_token' );

/**
 * Inject registration + room shell into single webinar content.
 *
 * @param string $content Content.
 */
function waj_calendar_webinar_content( string $content ): string {
	if ( ! is_singular( 'waj_webinar' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$post_id  = get_the_ID();
	$starts   = (string) get_post_meta( $post_id, '_waj_starts_at', true );
	$ends     = (string) get_post_meta( $post_id, '_waj_ends_at', true );
	$replay   = (string) get_post_meta( $post_id, '_waj_replay_url', true );
	$status   = (string) get_post_meta( $post_id, '_waj_status', true ) ?: 'scheduled';
	$room     = (string) get_post_meta( $post_id, '_waj_room_name', true ) ?: ( 'waj-webinar-' . $post_id );
	$capacity = (int) get_post_meta( $post_id, '_waj_capacity', true );
	$count    = waj_calendar_webinar_attendee_count( $post_id );

	ob_start();
	?>
	<section class="waj-webinar" data-waj-webinar data-webinar-id="<?php echo esc_attr( (string) $post_id ); ?>" data-room="<?php echo esc_attr( $room ); ?>">
		<div class="waj-webinar__meta">
			<p class="waj-section__label"><?php esc_html_e( 'Show', 'waj-portfolio' ); ?></p>
			<ul class="waj-webinar__facts">
				<?php if ( $starts !== '' ) : ?>
					<li><strong><?php esc_html_e( 'Starts', 'waj-portfolio' ); ?></strong> <?php echo esc_html( $starts ); ?></li>
				<?php endif; ?>
				<?php if ( $ends !== '' ) : ?>
					<li><strong><?php esc_html_e( 'Ends', 'waj-portfolio' ); ?></strong> <?php echo esc_html( $ends ); ?></li>
				<?php endif; ?>
				<li><strong><?php esc_html_e( 'Status', 'waj-portfolio' ); ?></strong> <?php echo esc_html( ucfirst( $status ) ); ?></li>
				<?php if ( $capacity > 0 ) : ?>
					<li><strong><?php esc_html_e( 'Seats', 'waj-portfolio' ); ?></strong> <?php echo esc_html( (string) $count . ' / ' . $capacity ); ?></li>
				<?php endif; ?>
			</ul>
		</div>

		<?php if ( $replay !== '' && in_array( $status, array( 'ended', 'scheduled' ), true ) ) : ?>
			<div class="waj-webinar__replay">
				<h2><?php esc_html_e( 'Replay', 'waj-portfolio' ); ?></h2>
				<p><a href="<?php echo esc_url( $replay ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Watch the recording', 'waj-portfolio' ); ?></a></p>
			</div>
		<?php endif; ?>

		<div class="waj-webinar__register" data-waj-webinar-register>
			<h2><?php esc_html_e( 'Register', 'waj-portfolio' ); ?></h2>
			<form class="waj-webinar-form" data-waj-webinar-form>
				<label><?php esc_html_e( 'Name', 'waj-portfolio' ); ?>
					<input type="text" name="name" required autocomplete="name" />
				</label>
				<label><?php esc_html_e( 'Email', 'waj-portfolio' ); ?>
					<input type="email" name="email" required autocomplete="email" />
				</label>
				<label><?php esc_html_e( 'Company (optional)', 'waj-portfolio' ); ?>
					<input type="text" name="company" autocomplete="organization" />
				</label>
				<button type="submit"><?php esc_html_e( 'Save my seat', 'waj-portfolio' ); ?></button>
				<p class="waj-form-status" data-waj-webinar-status hidden></p>
				<p class="waj-form-note"><?php esc_html_e( 'Registration syncs to SureContact.', 'waj-portfolio' ); ?></p>
			</form>
		</div>

		<div class="waj-webinar__room" data-waj-webinar-room>
			<h2><?php esc_html_e( 'Broadcast room', 'waj-portfolio' ); ?></h2>
			<p class="waj-webinar__room-lead"><?php esc_html_e( 'Enter your name to join. Hosts use the PIN.', 'waj-portfolio' ); ?></p>
			<div class="waj-room-join" data-waj-room-join>
				<label><?php esc_html_e( 'Display name', 'waj-portfolio' ); ?>
					<input type="text" data-waj-room-name autocomplete="nickname" />
				</label>
				<label><?php esc_html_e( 'Host PIN (presenters only)', 'waj-portfolio' ); ?>
					<input type="password" data-waj-room-pin autocomplete="off" />
				</label>
				<button type="button" data-waj-room-enter><?php esc_html_e( 'Enter room', 'waj-portfolio' ); ?></button>
			</div>
			<div class="waj-room-stage" data-waj-room-stage hidden>
				<div class="waj-room-videos" data-waj-room-videos></div>
				<div class="waj-room-controls" data-waj-room-controls>
					<button type="button" data-waj-room-mic><?php esc_html_e( 'Mic', 'waj-portfolio' ); ?></button>
					<button type="button" data-waj-room-cam><?php esc_html_e( 'Camera', 'waj-portfolio' ); ?></button>
					<button type="button" data-waj-room-share><?php esc_html_e( 'Share screen', 'waj-portfolio' ); ?></button>
					<button type="button" data-waj-room-leave><?php esc_html_e( 'Leave', 'waj-portfolio' ); ?></button>
				</div>
				<div class="waj-room-chat">
					<ul data-waj-room-chat-log></ul>
					<form data-waj-room-chat-form>
						<input type="text" data-waj-room-chat-input placeholder="<?php echo esc_attr__( 'Message the room…', 'waj-portfolio' ); ?>" />
						<button type="submit"><?php esc_html_e( 'Send', 'waj-portfolio' ); ?></button>
					</form>
				</div>
			</div>
			<p class="waj-form-status" data-waj-room-status hidden></p>
		</div>
	</section>
	<?php
	$extra = (string) ob_get_clean();
	return $content . $extra;
}
add_filter( 'the_content', 'waj_calendar_webinar_content' );

/**
 * Format a show datetime string for display.
 */
function waj_calendar_format_show_when( string $raw, string $timezone = '' ): string {
	$raw = trim( $raw );
	if ( $raw === '' ) {
		return '';
	}

	try {
		$tz  = $timezone !== '' ? new DateTimeZone( $timezone ) : wp_timezone();
		$dt  = new DateTimeImmutable( $raw, $tz );
		$fmt = $dt->format( 'D · g:i A' );
		return $fmt;
	} catch ( Exception $e ) {
		return $raw;
	}
}

/**
 * Upcoming shows for homepage grid + #live schedule merge.
 *
 * @return array<int, array{id:int,title:string,excerpt:string,when:string,when_raw:string,url:string,replay:string,status:string,thumb:string}>
 */
function waj_calendar_upcoming_webinars( int $limit = 5 ): array {
	$query = new WP_Query(
		array(
			'post_type'              => 'waj_webinar',
			'post_status'            => 'publish',
			'posts_per_page'         => max( 1, $limit * 3 ),
			'meta_key'               => '_waj_starts_at',
			'orderby'                => 'meta_value',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		)
	);

	$now = current_time( 'mysql' );
	$out = array();
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof WP_Post ) {
			continue;
		}
		$status = (string) get_post_meta( $post->ID, '_waj_status', true );
		if ( 'cancelled' === $status ) {
			continue;
		}
		$when_raw = (string) get_post_meta( $post->ID, '_waj_starts_at', true );
		$tz       = (string) get_post_meta( $post->ID, '_waj_timezone', true );
		// Skip past shows unless currently marked live.
		if ( $when_raw !== '' && $when_raw < $now && 'live' !== $status ) {
			continue;
		}
		$excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( (string) $post->post_content ), 18 );
		$thumb   = get_the_post_thumbnail_url( $post, 'medium_large' );
		$out[]   = array(
			'id'       => (int) $post->ID,
			'title'    => get_the_title( $post ),
			'excerpt'  => is_string( $excerpt ) ? $excerpt : '',
			'when'     => waj_calendar_format_show_when( $when_raw, $tz ),
			'when_raw' => $when_raw,
			'url'      => (string) get_permalink( $post ),
			'replay'   => (string) get_post_meta( $post->ID, '_waj_replay_url', true ),
			'status'   => $status ?: 'scheduled',
			'thumb'    => is_string( $thumb ) ? $thumb : '',
		);
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

/**
 * Homepage / pattern grid for upcoming shows.
 */
function waj_calendar_render_shows_grid( int $limit = 3 ): void {
	$shows      = waj_calendar_upcoming_webinars( $limit );
	$all        = get_post_type_archive_link( 'waj_webinar' ) ?: home_url( '/webinars/' );
	$on_archive = is_post_type_archive( 'waj_webinar' );
	?>
	<div class="waj-shows-grid alignwide" data-waj-shows-grid>
		<?php if ( $shows === array() ) : ?>
			<p class="waj-posts-empty"><?php esc_html_e( 'No shows yet.', 'waj-portfolio' ); ?></p>
		<?php else : ?>
			<ul class="waj-shows-grid__list">
				<?php foreach ( $shows as $show ) : ?>
					<li class="waj-show-card">
						<a class="waj-show-card__media" href="<?php echo esc_url( $show['url'] ); ?>">
							<?php if ( $show['thumb'] !== '' ) : ?>
								<img src="<?php echo esc_url( $show['thumb'] ); ?>" alt="" loading="lazy" width="640" height="360" />
							<?php else : ?>
								<span class="waj-show-card__placeholder" aria-hidden="true"></span>
							<?php endif; ?>
						</a>
						<?php if ( $show['when'] !== '' ) : ?>
							<p class="waj-show-card__when">
								<time datetime="<?php echo esc_attr( $show['when_raw'] ); ?>"><?php echo esc_html( $show['when'] ); ?></time>
							</p>
						<?php endif; ?>
						<h3 class="waj-show-card__title">
							<a href="<?php echo esc_url( $show['url'] ); ?>"><?php echo esc_html( $show['title'] ); ?></a>
						</h3>
						<?php if ( $show['excerpt'] !== '' ) : ?>
							<p class="waj-show-card__excerpt"><?php echo esc_html( wp_strip_all_tags( $show['excerpt'] ) ); ?></p>
						<?php endif; ?>
						<p class="waj-show-card__cta">
							<?php if ( 'ended' === $show['status'] && $show['replay'] !== '' ) : ?>
								<a href="<?php echo esc_url( $show['replay'] ); ?>"><?php esc_html_e( 'Watch replay', 'waj-portfolio' ); ?></a>
							<?php else : ?>
								<a href="<?php echo esc_url( $show['url'] ); ?>"><?php esc_html_e( 'Register / join', 'waj-portfolio' ); ?></a>
							<?php endif; ?>
						</p>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php if ( ! $on_archive ) : ?>
		<p class="alignwide waj-shows__all">
			<a href="<?php echo esc_url( $all ); ?>"><?php esc_html_e( 'All shows →', 'waj-portfolio' ); ?></a>
		</p>
	<?php endif; ?>
	<?php
}

/**
 * Swap pattern placeholder for the shows grid.
 *
 * @param string               $block_content Rendered block HTML.
 * @param array<string, mixed> $block         Parsed block.
 */
function waj_calendar_render_shows_slot( string $block_content, array $block ): string {
	if ( ( $block['blockName'] ?? '' ) !== 'core/html' ) {
		return $block_content;
	}
	if ( ! str_contains( $block_content, 'data-waj-shows-slot="grid"' ) ) {
		return $block_content;
	}
	$limit = 3;
	if ( preg_match( '/data-waj-shows-limit="(\d+)"/', $block_content, $m ) ) {
		$limit = max( 1, min( 24, (int) $m[1] ) );
	}
	ob_start();
	waj_calendar_render_shows_grid( $limit );
	return (string) ob_get_clean();
}
add_filter( 'render_block', 'waj_calendar_render_shows_slot', 10, 2 );
