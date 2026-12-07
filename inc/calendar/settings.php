<?php
/**
 * Calendar / provider Customizer settings.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default weekly availability (America/New_York).
 *
 * @return array<string, array{enabled:bool,start:string,end:string}>
 */
function waj_calendar_default_availability(): array {
	$days = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );
	$out  = array();
	foreach ( $days as $day ) {
		$weekday = ! in_array( $day, array( 'sat', 'sun' ), true );
		$out[ $day ] = array(
			'enabled' => $weekday,
			'start'   => '09:00',
			'end'     => '17:00',
		);
	}
	return $out;
}

/**
 * @return array<string, array{enabled:bool,start:string,end:string}>
 */
function waj_calendar_get_availability(): array {
	$raw = get_theme_mod( 'waj_calendar_availability_json', '' );
	if ( is_string( $raw ) && $raw !== '' ) {
		$decoded = json_decode( $raw, true );
		if ( is_array( $decoded ) ) {
			return array_replace_recursive( waj_calendar_default_availability(), $decoded );
		}
	}
	return waj_calendar_default_availability();
}

/**
 * Slot length in minutes.
 */
function waj_calendar_slot_minutes(): int {
	$mins = (int) get_theme_mod( 'waj_calendar_slot_minutes', 30 );
	return max( 15, min( 120, $mins ) );
}

/**
 * Buffer between bookings (minutes).
 */
function waj_calendar_buffer_minutes(): int {
	return max( 0, (int) get_theme_mod( 'waj_calendar_buffer_minutes', 0 ) );
}

/**
 * How many days ahead guests can book.
 */
function waj_calendar_horizon_days(): int {
	return max( 1, min( 90, (int) get_theme_mod( 'waj_calendar_horizon_days', 21 ) ) );
}

/**
 * Default meeting provider.
 */
function waj_calendar_default_provider(): string {
	$provider = (string) get_theme_mod( 'waj_calendar_default_provider', 'meet' );
	$allowed  = array( 'meet', 'zoom', 'waj_room' );
	return in_array( $provider, $allowed, true ) ? $provider : 'meet';
}

/**
 * Provider credential helpers (Customizer + optional wp-config constants).
 */
function waj_calendar_setting( string $key, string $default = '' ): string {
	$const_map = array(
		'google_client_id'     => 'WAJ_GOOGLE_CLIENT_ID',
		'google_client_secret' => 'WAJ_GOOGLE_CLIENT_SECRET',
		'google_refresh_token' => 'WAJ_GOOGLE_REFRESH_TOKEN',
		'google_calendar_id'   => 'WAJ_GOOGLE_CALENDAR_ID',
		'zoom_account_id'      => 'WAJ_ZOOM_ACCOUNT_ID',
		'zoom_client_id'       => 'WAJ_ZOOM_CLIENT_ID',
		'zoom_client_secret'   => 'WAJ_ZOOM_CLIENT_SECRET',
		'livekit_url'          => 'WAJ_LIVEKIT_URL',
		'livekit_api_key'      => 'WAJ_LIVEKIT_API_KEY',
		'livekit_api_secret'   => 'WAJ_LIVEKIT_API_SECRET',
	);

	if ( isset( $const_map[ $key ] ) && defined( $const_map[ $key ] ) ) {
		$val = constant( $const_map[ $key ] );
		if ( is_string( $val ) && $val !== '' ) {
			return $val;
		}
	}

	return trim( (string) get_theme_mod( 'waj_calendar_' . $key, $default ) );
}

/**
 * Register Customizer controls.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function waj_calendar_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'waj_calendar',
		array(
			'title'       => __( 'WAJ Calendar & Rooms', 'waj-portfolio' ),
			'description' => __( 'Native booking slots, Meet / Zoom / LiveKit credentials, and default meeting provider. Constants in wp-config.php override these fields.', 'waj-portfolio' ),
			'priority'    => 166,
		)
	);

	$wp_customize->add_setting(
		'waj_calendar_timezone',
		array(
			'default'           => 'America/New_York',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'waj_calendar_timezone',
		array(
			'label'   => __( 'Booking timezone', 'waj-portfolio' ),
			'section' => 'waj_calendar',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'waj_calendar_slot_minutes',
		array(
			'default'           => 30,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'waj_calendar_slot_minutes',
		array(
			'label'   => __( 'Slot length (minutes)', 'waj-portfolio' ),
			'section' => 'waj_calendar',
			'type'    => 'number',
			'input_attrs' => array(
				'min' => 15,
				'max' => 120,
			),
		)
	);

	$wp_customize->add_setting(
		'waj_calendar_buffer_minutes',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'waj_calendar_buffer_minutes',
		array(
			'label'   => __( 'Buffer between bookings (minutes)', 'waj-portfolio' ),
			'section' => 'waj_calendar',
			'type'    => 'number',
		)
	);

	$wp_customize->add_setting(
		'waj_calendar_horizon_days',
		array(
			'default'           => 21,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'waj_calendar_horizon_days',
		array(
			'label'   => __( 'Bookable days ahead', 'waj-portfolio' ),
			'section' => 'waj_calendar',
			'type'    => 'number',
		)
	);

	$wp_customize->add_setting(
		'waj_calendar_default_provider',
		array(
			'default'           => 'meet',
			'sanitize_callback' => static function ( $value ): string {
				$value = sanitize_text_field( (string) $value );
				return in_array( $value, array( 'meet', 'zoom', 'waj_room' ), true ) ? $value : 'meet';
			},
		)
	);
	$wp_customize->add_control(
		'waj_calendar_default_provider',
		array(
			'label'   => __( 'Default meeting provider', 'waj-portfolio' ),
			'section' => 'waj_calendar',
			'type'    => 'select',
			'choices' => array(
				'meet'     => __( 'Google Meet', 'waj-portfolio' ),
				'zoom'     => __( 'Zoom', 'waj-portfolio' ),
				'waj_room' => __( 'WAJ Room (LiveKit)', 'waj-portfolio' ),
			),
		)
	);

	$wp_customize->add_setting(
		'waj_calendar_availability_json',
		array(
			'default'           => wp_json_encode( waj_calendar_default_availability() ),
			'sanitize_callback' => static function ( $value ): string {
				$value = (string) $value;
				$decoded = json_decode( $value, true );
				if ( ! is_array( $decoded ) ) {
					return (string) wp_json_encode( waj_calendar_default_availability() );
				}
				return (string) wp_json_encode( $decoded );
			},
		)
	);
	$wp_customize->add_control(
		'waj_calendar_availability_json',
		array(
			'label'       => __( 'Weekly availability JSON', 'waj-portfolio' ),
			'description' => __( 'Keys: mon–sun with enabled/start/end (24h HH:MM).', 'waj-portfolio' ),
			'section'     => 'waj_calendar',
			'type'        => 'textarea',
		)
	);

	$secrets = array(
		'google_client_id'     => __( 'Google OAuth client ID', 'waj-portfolio' ),
		'google_client_secret' => __( 'Google OAuth client secret', 'waj-portfolio' ),
		'google_refresh_token' => __( 'Google OAuth refresh token', 'waj-portfolio' ),
		'google_calendar_id'   => __( 'Google Calendar ID (primary or email)', 'waj-portfolio' ),
		'zoom_account_id'      => __( 'Zoom account ID (S2S)', 'waj-portfolio' ),
		'zoom_client_id'       => __( 'Zoom client ID', 'waj-portfolio' ),
		'zoom_client_secret'   => __( 'Zoom client secret', 'waj-portfolio' ),
		'livekit_url'          => __( 'LiveKit WebSocket URL (wss://…)', 'waj-portfolio' ),
		'livekit_api_key'      => __( 'LiveKit API key', 'waj-portfolio' ),
		'livekit_api_secret'   => __( 'LiveKit API secret', 'waj-portfolio' ),
	);

	foreach ( $secrets as $key => $label ) {
		$setting = 'waj_calendar_' . $key;
		$wp_customize->add_setting(
			$setting,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$setting,
			array(
				'label'   => $label,
				'section' => 'waj_calendar',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'waj_calendar_customize_register' );

/**
 * Booking timezone string.
 */
function waj_calendar_timezone_string(): string {
	$tz = trim( (string) get_theme_mod( 'waj_calendar_timezone', 'America/New_York' ) );
	try {
		new DateTimeZone( $tz );
		return $tz;
	} catch ( Exception $e ) {
		return 'America/New_York';
	}
}
