<?php
/**
 * Calendar + webinar custom post types.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register booking and webinar CPTs.
 */
function waj_calendar_register_cpts(): void {
	register_post_type(
		'waj_booking',
		array(
			'labels'              => array(
				'name'          => __( 'Bookings', 'waj-portfolio' ),
				'singular_name' => __( 'Booking', 'waj-portfolio' ),
				'add_new_item'  => __( 'Add booking', 'waj-portfolio' ),
				'edit_item'     => __( 'Edit booking', 'waj-portfolio' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-calendar-alt',
			'menu_position'       => 26,
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'supports'            => array( 'title' ),
			'exclude_from_search' => true,
		)
	);

	register_post_type(
		'waj_webinar',
		array(
			'labels'              => array(
				'name'          => __( 'Webinars', 'waj-portfolio' ),
				'singular_name' => __( 'Webinar', 'waj-portfolio' ),
				'add_new_item'  => __( 'Add webinar', 'waj-portfolio' ),
				'edit_item'     => __( 'Edit webinar', 'waj-portfolio' ),
				'view_item'     => __( 'View webinar', 'waj-portfolio' ),
			),
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => true,
			'menu_icon'           => 'dashicons-video-alt3',
			'menu_position'       => 27,
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
			'has_archive'         => true,
			'rewrite'             => array(
				'slug'       => 'webinars',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'waj_calendar_register_cpts' );

/**
 * Booking meta keys.
 *
 * @return string[]
 */
function waj_calendar_booking_meta_keys(): array {
	return array(
		'_waj_guest_name',
		'_waj_guest_email',
		'_waj_guest_phone',
		'_waj_guest_company',
		'_waj_starts_at',
		'_waj_ends_at',
		'_waj_timezone',
		'_waj_provider',
		'_waj_join_url',
		'_waj_host_url',
		'_waj_room_name',
		'_waj_provider_id',
		'_waj_status',
		'_waj_service_interest',
		'_waj_notes',
		'_waj_surecontact_synced',
	);
}

/**
 * Webinar meta keys.
 *
 * @return string[]
 */
function waj_calendar_webinar_meta_keys(): array {
	return array(
		'_waj_starts_at',
		'_waj_ends_at',
		'_waj_timezone',
		'_waj_room_name',
		'_waj_capacity',
		'_waj_replay_url',
		'_waj_status',
		'_waj_host_pin',
	);
}

/**
 * Meta boxes for bookings.
 */
function waj_calendar_booking_meta_box(): void {
	add_meta_box(
		'waj_booking_details',
		__( 'Booking details', 'waj-portfolio' ),
		'waj_calendar_render_booking_meta_box',
		'waj_booking',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'waj_calendar_booking_meta_box' );

/**
 * Meta boxes for webinars.
 */
function waj_calendar_webinar_meta_box(): void {
	add_meta_box(
		'waj_webinar_details',
		__( 'Webinar schedule & room', 'waj-portfolio' ),
		'waj_calendar_render_webinar_meta_box',
		'waj_webinar',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'waj_calendar_webinar_meta_box' );

/**
 * @param WP_Post $post Post.
 */
function waj_calendar_render_booking_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'waj_booking_meta', 'waj_booking_meta_nonce' );
	$get = static function ( string $key ) use ( $post ): string {
		return (string) get_post_meta( $post->ID, $key, true );
	};
	?>
	<p><label><?php esc_html_e( 'Guest name', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_guest_name" value="<?php echo esc_attr( $get( '_waj_guest_name' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Guest email', 'waj-portfolio' ); ?><br>
		<input type="email" class="widefat" name="waj_guest_email" value="<?php echo esc_attr( $get( '_waj_guest_email' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Phone', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_guest_phone" value="<?php echo esc_attr( $get( '_waj_guest_phone' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Company', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_guest_company" value="<?php echo esc_attr( $get( '_waj_guest_company' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Starts at (ISO 8601 / MySQL datetime)', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_starts_at" value="<?php echo esc_attr( $get( '_waj_starts_at' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Ends at', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_ends_at" value="<?php echo esc_attr( $get( '_waj_ends_at' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Timezone', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_timezone" value="<?php echo esc_attr( $get( '_waj_timezone' ) ?: 'America/New_York' ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Provider', 'waj-portfolio' ); ?><br>
		<select name="waj_provider">
			<?php
			foreach ( array( 'meet' => 'Google Meet', 'zoom' => 'Zoom', 'waj_room' => 'WAJ Room (LiveKit)' ) as $value => $label ) {
				printf(
					'<option value="%s"%s>%s</option>',
					esc_attr( $value ),
					selected( $get( '_waj_provider' ), $value, false ),
					esc_html( $label )
				);
			}
			?>
		</select>
	</label></p>
	<p><label><?php esc_html_e( 'Join URL', 'waj-portfolio' ); ?><br>
		<input type="url" class="widefat" name="waj_join_url" value="<?php echo esc_attr( $get( '_waj_join_url' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Host URL', 'waj-portfolio' ); ?><br>
		<input type="url" class="widefat" name="waj_host_url" value="<?php echo esc_attr( $get( '_waj_host_url' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Room name', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_room_name" value="<?php echo esc_attr( $get( '_waj_room_name' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Status', 'waj-portfolio' ); ?><br>
		<select name="waj_status">
			<?php
			foreach ( array( 'confirmed', 'cancelled', 'completed' ) as $status ) {
				printf(
					'<option value="%s"%s>%s</option>',
					esc_attr( $status ),
					selected( $get( '_waj_status' ), $status, false ),
					esc_html( ucfirst( $status ) )
				);
			}
			?>
		</select>
	</label></p>
	<p><label><?php esc_html_e( 'Notes', 'waj-portfolio' ); ?><br>
		<textarea class="widefat" rows="4" name="waj_notes"><?php echo esc_textarea( $get( '_waj_notes' ) ); ?></textarea></label></p>
	<?php
}

/**
 * @param WP_Post $post Post.
 */
function waj_calendar_render_webinar_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'waj_webinar_meta', 'waj_webinar_meta_nonce' );
	$get = static function ( string $key ) use ( $post ): string {
		return (string) get_post_meta( $post->ID, $key, true );
	};
	$room = $get( '_waj_room_name' );
	if ( $room === '' ) {
		$room = 'waj-webinar-' . $post->ID;
	}
	$host_pin = $get( '_waj_host_pin' );
	if ( $host_pin === '' ) {
		$host_pin = wp_generate_password( 8, false, false );
	}
	?>
	<p><label><?php esc_html_e( 'Starts at (Y-m-d H:i:s, site timezone or ISO)', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_starts_at" value="<?php echo esc_attr( $get( '_waj_starts_at' ) ); ?>" placeholder="2026-12-15 14:00:00" /></label></p>
	<p><label><?php esc_html_e( 'Ends at', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_ends_at" value="<?php echo esc_attr( $get( '_waj_ends_at' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Timezone', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_timezone" value="<?php echo esc_attr( $get( '_waj_timezone' ) ?: wp_timezone_string() ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'LiveKit room name', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_room_name" value="<?php echo esc_attr( $room ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Capacity (0 = unlimited)', 'waj-portfolio' ); ?><br>
		<input type="number" class="small-text" min="0" name="waj_capacity" value="<?php echo esc_attr( $get( '_waj_capacity' ) !== '' ? $get( '_waj_capacity' ) : '100' ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Replay / recording URL', 'waj-portfolio' ); ?><br>
		<input type="url" class="widefat" name="waj_replay_url" value="<?php echo esc_attr( $get( '_waj_replay_url' ) ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Host PIN (append ?host=PIN to join as presenter)', 'waj-portfolio' ); ?><br>
		<input type="text" class="widefat" name="waj_host_pin" value="<?php echo esc_attr( $host_pin ); ?>" /></label></p>
	<p><label><?php esc_html_e( 'Status', 'waj-portfolio' ); ?><br>
		<select name="waj_status">
			<?php
			foreach ( array( 'scheduled', 'live', 'ended', 'cancelled' ) as $status ) {
				printf(
					'<option value="%s"%s>%s</option>',
					esc_attr( $status ),
					selected( $get( '_waj_status' ) ?: 'scheduled', $status, false ),
					esc_html( ucfirst( $status ) )
				);
			}
			?>
		</select>
	</label></p>
	<p>
		<strong><?php esc_html_e( 'Public join URL:', 'waj-portfolio' ); ?></strong>
		<code><?php echo esc_html( get_permalink( $post ) ?: '' ); ?></code>
	</p>
	<?php
}

/**
 * Save booking meta.
 *
 * @param int $post_id Post ID.
 */
function waj_calendar_save_booking_meta( int $post_id ): void {
	if ( ! isset( $_POST['waj_booking_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['waj_booking_meta_nonce'] ) ), 'waj_booking_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$map = array(
		'_waj_guest_name'    => 'waj_guest_name',
		'_waj_guest_email'   => 'waj_guest_email',
		'_waj_guest_phone'   => 'waj_guest_phone',
		'_waj_guest_company' => 'waj_guest_company',
		'_waj_starts_at'     => 'waj_starts_at',
		'_waj_ends_at'       => 'waj_ends_at',
		'_waj_timezone'      => 'waj_timezone',
		'_waj_provider'      => 'waj_provider',
		'_waj_join_url'      => 'waj_join_url',
		'_waj_host_url'      => 'waj_host_url',
		'_waj_room_name'     => 'waj_room_name',
		'_waj_status'        => 'waj_status',
		'_waj_notes'         => 'waj_notes',
	);

	foreach ( $map as $meta_key => $field ) {
		if ( ! isset( $_POST[ $field ] ) ) {
			continue;
		}
		$value = wp_unslash( (string) $_POST[ $field ] );
		if ( in_array( $meta_key, array( '_waj_join_url', '_waj_host_url' ), true ) ) {
			$value = esc_url_raw( $value );
		} elseif ( '_waj_guest_email' === $meta_key ) {
			$value = sanitize_email( $value );
		} elseif ( '_waj_notes' === $meta_key ) {
			$value = sanitize_textarea_field( $value );
		} else {
			$value = sanitize_text_field( $value );
		}
		update_post_meta( $post_id, $meta_key, $value );
	}
}
add_action( 'save_post_waj_booking', 'waj_calendar_save_booking_meta' );

/**
 * Save webinar meta.
 *
 * @param int $post_id Post ID.
 */
function waj_calendar_save_webinar_meta( int $post_id ): void {
	if ( ! isset( $_POST['waj_webinar_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['waj_webinar_meta_nonce'] ) ), 'waj_webinar_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$map = array(
		'_waj_starts_at'  => 'waj_starts_at',
		'_waj_ends_at'    => 'waj_ends_at',
		'_waj_timezone'   => 'waj_timezone',
		'_waj_room_name'  => 'waj_room_name',
		'_waj_capacity'   => 'waj_capacity',
		'_waj_replay_url' => 'waj_replay_url',
		'_waj_host_pin'   => 'waj_host_pin',
		'_waj_status'     => 'waj_status',
	);

	foreach ( $map as $meta_key => $field ) {
		if ( ! isset( $_POST[ $field ] ) ) {
			continue;
		}
		$value = wp_unslash( (string) $_POST[ $field ] );
		if ( '_waj_replay_url' === $meta_key ) {
			$value = esc_url_raw( $value );
		} elseif ( '_waj_capacity' === $meta_key ) {
			$value = (string) max( 0, (int) $value );
		} else {
			$value = sanitize_text_field( $value );
		}
		update_post_meta( $post_id, $meta_key, $value );
	}

	if ( get_post_meta( $post_id, '_waj_room_name', true ) === '' ) {
		update_post_meta( $post_id, '_waj_room_name', 'waj-webinar-' . $post_id );
	}
}
add_action( 'save_post_waj_webinar', 'waj_calendar_save_webinar_meta' );

/**
 * Flush rewrites when calendar stack version changes.
 */
function waj_calendar_maybe_flush_rewrites(): void {
	$version = defined( 'WAJ_PORTFOLIO_VERSION' ) ? WAJ_PORTFOLIO_VERSION : '1';
	if ( get_option( 'waj_calendar_rewrite_flushed' ) === $version ) {
		return;
	}
	flush_rewrite_rules( false );
	update_option( 'waj_calendar_rewrite_flushed', $version, false );
}
add_action( 'init', 'waj_calendar_maybe_flush_rewrites', 99 );
