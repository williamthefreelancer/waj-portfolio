<?php
/**
 * Meeting providers: Google Meet, Zoom, LiveKit (WAJ Room).
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base64 URL-safe encode.
 */
function waj_calendar_b64url( string $data ): string {
	return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
}

/**
 * Mint a LiveKit access token (HS256 JWT).
 *
 * @param array<string, mixed> $video_grant Video grant payload.
 */
function waj_calendar_livekit_token( string $identity, string $name, array $video_grant, int $ttl = 21600 ): string|WP_Error {
	$api_key    = waj_calendar_setting( 'livekit_api_key' );
	$api_secret = waj_calendar_setting( 'livekit_api_secret' );
	if ( $api_key === '' || $api_secret === '' ) {
		return new WP_Error( 'livekit_missing', __( 'LiveKit API key/secret not configured.', 'waj-portfolio' ) );
	}

	$now     = time();
	$header  = array( 'alg' => 'HS256', 'typ' => 'JWT' );
	$payload = array(
		'iss'   => $api_key,
		'sub'   => $identity,
		'name'  => $name,
		'nbf'   => $now - 10,
		'exp'   => $now + max( 300, $ttl ),
		'video' => $video_grant,
	);

	$segments = waj_calendar_b64url( (string) wp_json_encode( $header ) ) . '.' . waj_calendar_b64url( (string) wp_json_encode( $payload ) );
	$sig      = hash_hmac( 'sha256', $segments, $api_secret, true );
	return $segments . '.' . waj_calendar_b64url( $sig );
}

/**
 * Whether LiveKit is configured.
 */
function waj_calendar_livekit_ready(): bool {
	return waj_calendar_setting( 'livekit_url' ) !== ''
		&& waj_calendar_setting( 'livekit_api_key' ) !== ''
		&& waj_calendar_setting( 'livekit_api_secret' ) !== '';
}

/**
 * Google OAuth access token from refresh token.
 */
function waj_calendar_google_access_token(): string|WP_Error {
	$client_id     = waj_calendar_setting( 'google_client_id' );
	$client_secret = waj_calendar_setting( 'google_client_secret' );
	$refresh       = waj_calendar_setting( 'google_refresh_token' );
	if ( $client_id === '' || $client_secret === '' || $refresh === '' ) {
		return new WP_Error( 'google_missing', __( 'Google OAuth credentials not configured.', 'waj-portfolio' ) );
	}

	$cached = get_transient( 'waj_google_access_token' );
	if ( is_string( $cached ) && $cached !== '' ) {
		return $cached;
	}

	$response = wp_remote_post(
		'https://oauth2.googleapis.com/token',
		array(
			'timeout' => 15,
			'body'    => array(
				'client_id'     => $client_id,
				'client_secret' => $client_secret,
				'refresh_token' => $refresh,
				'grant_type'    => 'refresh_token',
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $data ) || empty( $data['access_token'] ) ) {
		return new WP_Error( 'google_token', __( 'Could not refresh Google access token.', 'waj-portfolio' ) );
	}

	$token = (string) $data['access_token'];
	$ttl   = max( 60, (int) ( $data['expires_in'] ?? 3500 ) - 60 );
	set_transient( 'waj_google_access_token', $token, $ttl );
	return $token;
}

/**
 * Create a Google Calendar event with Meet conference.
 *
 * @param array{title:string,description?:string,starts_at:string,ends_at:string,attendee_email?:string,attendee_name?:string,timezone?:string} $args Args.
 * @return array{join_url:string,host_url:string,provider_id:string}|WP_Error
 */
function waj_calendar_create_google_meet( array $args ): array|WP_Error {
	$token = waj_calendar_google_access_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}

	$calendar_id = waj_calendar_setting( 'google_calendar_id', 'primary' ) ?: 'primary';
	$tz          = $args['timezone'] ?? waj_calendar_timezone_string();
	$request_id  = 'waj-' . wp_generate_password( 12, false, false );

	$body = array(
		'summary'        => $args['title'],
		'description'    => $args['description'] ?? '',
		'start'          => array(
			'dateTime' => $args['starts_at'],
			'timeZone' => $tz,
		),
		'end'            => array(
			'dateTime' => $args['ends_at'],
			'timeZone' => $tz,
		),
		'conferenceData' => array(
			'createRequest' => array(
				'requestId'             => $request_id,
				'conferenceSolutionKey' => array( 'type' => 'hangoutsMeet' ),
			),
		),
	);

	if ( ! empty( $args['attendee_email'] ) && is_email( $args['attendee_email'] ) ) {
		$body['attendees'] = array(
			array(
				'email' => $args['attendee_email'],
				'displayName' => $args['attendee_name'] ?? '',
			),
		);
	}

	$url = add_query_arg(
		array(
			'conferenceDataVersion' => 1,
			'sendUpdates'           => 'all',
		),
		'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode( $calendar_id ) . '/events'
	);

	$response = wp_remote_post(
		$url,
		array(
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
		return new WP_Error( 'google_meet_create', __( 'Google Meet event creation failed.', 'waj-portfolio' ) );
	}

	$join = '';
	if ( ! empty( $data['hangoutLink'] ) ) {
		$join = (string) $data['hangoutLink'];
	} elseif ( ! empty( $data['conferenceData']['entryPoints'] ) && is_array( $data['conferenceData']['entryPoints'] ) ) {
		foreach ( $data['conferenceData']['entryPoints'] as $entry ) {
			if ( ( $entry['entryPointType'] ?? '' ) === 'video' && ! empty( $entry['uri'] ) ) {
				$join = (string) $entry['uri'];
				break;
			}
		}
	}

	return array(
		'join_url'    => $join,
		'host_url'    => $join,
		'provider_id' => (string) ( $data['id'] ?? '' ),
	);
}

/**
 * Zoom S2S access token.
 */
function waj_calendar_zoom_access_token(): string|WP_Error {
	$account_id    = waj_calendar_setting( 'zoom_account_id' );
	$client_id     = waj_calendar_setting( 'zoom_client_id' );
	$client_secret = waj_calendar_setting( 'zoom_client_secret' );
	if ( $account_id === '' || $client_id === '' || $client_secret === '' ) {
		return new WP_Error( 'zoom_missing', __( 'Zoom S2S credentials not configured.', 'waj-portfolio' ) );
	}

	$cached = get_transient( 'waj_zoom_access_token' );
	if ( is_string( $cached ) && $cached !== '' ) {
		return $cached;
	}

	$response = wp_remote_post(
		add_query_arg(
			array(
				'grant_type' => 'account_credentials',
				'account_id' => $account_id,
			),
			'https://zoom.us/oauth/token'
		),
		array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( $client_id . ':' . $client_secret ),
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $data ) || empty( $data['access_token'] ) ) {
		return new WP_Error( 'zoom_token', __( 'Could not obtain Zoom access token.', 'waj-portfolio' ) );
	}

	$token = (string) $data['access_token'];
	$ttl   = max( 60, (int) ( $data['expires_in'] ?? 3500 ) - 60 );
	set_transient( 'waj_zoom_access_token', $token, $ttl );
	return $token;
}

/**
 * Create a Zoom meeting.
 *
 * @param array{title:string,starts_at:string,duration:int,timezone?:string,agenda?:string} $args Args.
 * @return array{join_url:string,host_url:string,provider_id:string}|WP_Error
 */
function waj_calendar_create_zoom_meeting( array $args ): array|WP_Error {
	$token = waj_calendar_zoom_access_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}

	$start = new DateTimeImmutable( $args['starts_at'] );
	$body  = array(
		'topic'      => $args['title'],
		'type'       => 2,
		'start_time' => $start->format( 'Y-m-d\TH:i:s' ),
		'duration'   => max( 15, (int) $args['duration'] ),
		'timezone'   => $args['timezone'] ?? waj_calendar_timezone_string(),
		'agenda'     => $args['agenda'] ?? '',
		'settings'   => array(
			'join_before_host' => true,
			'waiting_room'     => false,
		),
	);

	$response = wp_remote_post(
		'https://api.zoom.us/v2/users/me/meetings',
		array(
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
		return new WP_Error( 'zoom_create', __( 'Zoom meeting creation failed.', 'waj-portfolio' ) );
	}

	return array(
		'join_url'    => (string) ( $data['join_url'] ?? '' ),
		'host_url'    => (string) ( $data['start_url'] ?? $data['join_url'] ?? '' ),
		'provider_id' => (string) ( $data['id'] ?? '' ),
	);
}

/**
 * Create a WAJ LiveKit room booking (join URL on this site).
 *
 * @param array{room_name:string,booking_id:int} $args Args.
 * @return array{join_url:string,host_url:string,provider_id:string,room_name:string}|WP_Error
 */
function waj_calendar_create_waj_room( array $args ): array|WP_Error {
	if ( ! waj_calendar_livekit_ready() ) {
		return new WP_Error( 'livekit_missing', __( 'LiveKit is not configured for WAJ Room.', 'waj-portfolio' ) );
	}

	$room = sanitize_title( $args['room_name'] );
	if ( $room === '' ) {
		$room = 'waj-meet-' . (int) $args['booking_id'];
	}

	$join = add_query_arg(
		array(
			'room' => $room,
			'bid'  => (int) $args['booking_id'],
		),
		home_url( '/room/' )
	);

	$host = add_query_arg(
		array(
			'room' => $room,
			'bid'  => (int) $args['booking_id'],
			'host' => 1,
		),
		home_url( '/room/' )
	);

	return array(
		'join_url'    => $join,
		'host_url'    => $host,
		'provider_id' => $room,
		'room_name'   => $room,
	);
}

/**
 * Create meeting links for a provider.
 *
 * @param string               $provider meet|zoom|waj_room.
 * @param array<string, mixed> $args     Provider args.
 * @return array{join_url:string,host_url:string,provider_id:string,room_name?:string}|WP_Error
 */
function waj_calendar_create_meeting( string $provider, array $args ): array|WP_Error {
	switch ( $provider ) {
		case 'zoom':
			return waj_calendar_create_zoom_meeting( $args );
		case 'waj_room':
			return waj_calendar_create_waj_room( $args );
		case 'meet':
		default:
			return waj_calendar_create_google_meet( $args );
	}
}

/**
 * Providers that are configured enough to offer on the UI.
 *
 * @return array<string, string>
 */
function waj_calendar_available_providers(): array {
	$all = array(
		'meet'     => __( 'Google Meet', 'waj-portfolio' ),
		'zoom'     => __( 'Zoom', 'waj-portfolio' ),
		'waj_room' => __( 'WAJ Room', 'waj-portfolio' ),
	);

	$ready = array();
	$google_appt = function_exists( 'waj_portfolio_calendar_booking_url' ) ? waj_portfolio_calendar_booking_url() : '';
	if ( waj_calendar_setting( 'google_refresh_token' ) !== '' || $google_appt !== '' ) {
		$ready['meet'] = $all['meet'];
	}
	if ( waj_calendar_setting( 'zoom_account_id' ) !== '' && waj_calendar_setting( 'zoom_client_id' ) !== '' ) {
		$ready['zoom'] = $all['zoom'];
	}
	if ( waj_calendar_livekit_ready() ) {
		$ready['waj_room'] = $all['waj_room'];
	}

	// Always expose at least the default so booking UI works; provider create may fall back.
	if ( $ready === array() ) {
		$def = waj_calendar_default_provider();
		$ready[ $def ] = $all[ $def ] ?? $all['meet'];
	}

	return $ready;
}
