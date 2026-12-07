<?php
/**
 * Live convoy / radio broadcast — Customizer settings + front-end slots.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Customizer settings for stream, on-air state, and schedule.
 */
function waj_portfolio_customize_broadcast( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'waj_portfolio_broadcast',
		array(
			'title'       => __( 'WAJ Broadcast', 'waj-portfolio' ),
			'description' => __( 'Convoy radio: stream URLs, on-air state, schedule, and replays for the #live section.', 'waj-portfolio' ),
			'priority'    => 165,
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_mode',
		array(
			'default'           => 'auto',
			'sanitize_callback' => 'waj_portfolio_sanitize_broadcast_mode',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_mode',
		array(
			'label'       => __( 'Player mode', 'waj-portfolio' ),
			'description' => __( 'Auto uses YouTube video when on air (if a video URL is set), otherwise the audio stream.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'select',
			'choices'     => array(
				'auto'  => __( 'Auto (video when live, else audio)', 'waj-portfolio' ),
				'video' => __( 'Video only (YouTube / embed URL)', 'waj-portfolio' ),
				'audio' => __( 'Audio only (radio stream)', 'waj-portfolio' ),
			),
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_video_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_video_url',
		array(
			'label'       => __( 'Video / YouTube Live URL', 'waj-portfolio' ),
			'description' => __( 'Full watch or live URL. Converted to an embed when rendered.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'url',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_audio_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_audio_url',
		array(
			'label'       => __( 'Audio stream URL', 'waj-portfolio' ),
			'description' => __( 'Icecast, Shoutcast, Mux, Cloudflare Stream, or direct .mp3 / .m3u8 URL.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'url',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_on_air',
		array(
			'default'           => false,
			'sanitize_callback' => 'waj_portfolio_sanitize_checkbox',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_on_air',
		array(
			'label'       => __( 'On air (manual)', 'waj-portfolio' ),
			'description' => __( 'Flip this when you go live. Used when on-air source is Manual, or as a force-on override.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_on_air_source',
		array(
			'default'           => 'manual',
			'sanitize_callback' => 'waj_portfolio_sanitize_on_air_source',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_on_air_source',
		array(
			'label'       => __( 'On-air source', 'waj-portfolio' ),
			'description' => __( 'Schedule uses next show + weekly slots. YouTube API needs an API key and video ID.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'select',
			'choices'     => array(
				'manual'      => __( 'Manual toggle', 'waj-portfolio' ),
				'schedule'    => __( 'Schedule (next show / weekly slots)', 'waj-portfolio' ),
				'youtube_api' => __( 'YouTube livestream status API', 'waj-portfolio' ),
			),
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_youtube_api_key',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_youtube_api_key',
		array(
			'label'       => __( 'YouTube Data API key', 'waj-portfolio' ),
			'description' => __( 'Optional. Required only for YouTube API on-air checks. Prefer a restricted browser/server key.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_youtube_video_id',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_youtube_video_id',
		array(
			'label'       => __( 'YouTube video / live ID', 'waj-portfolio' ),
			'description' => __( 'Video ID for API status checks. Leave blank to extract from the video URL.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_next_show',
		array(
			'default'           => '',
			'sanitize_callback' => 'waj_portfolio_sanitize_datetime_local',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_next_show',
		array(
			'label'       => __( 'Next show (local datetime)', 'waj-portfolio' ),
			'description' => __( 'Format: YYYY-MM-DDTHH:MM (e.g. 2026-12-09T19:00). Interpreted in the timezone below.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_timezone',
		array(
			'default'           => 'America/New_York',
			'sanitize_callback' => 'waj_portfolio_sanitize_timezone',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_timezone',
		array(
			'label'       => __( 'Show timezone', 'waj-portfolio' ),
			'description' => __( 'IANA timezone, e.g. America/New_York.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_show_duration',
		array(
			'default'           => 60,
			'sanitize_callback' => 'waj_portfolio_sanitize_positive_int',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_show_duration',
		array(
			'label'       => __( 'Show length (minutes)', 'waj-portfolio' ),
			'description' => __( 'Used for schedule-based on-air windows.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => 15,
				'max'  => 480,
				'step' => 5,
			),
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_weekly_slots',
		array(
			'default'           => '',
			'sanitize_callback' => 'waj_portfolio_sanitize_multiline_text',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_weekly_slots',
		array(
			'label'       => __( 'Recurring weekly slots', 'waj-portfolio' ),
			'description' => __( 'One per line: Day HH:MM — e.g. Tue 19:00 or Thursday 18:30.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_schedule_note',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_schedule_note',
		array(
			'label'       => __( 'Schedule note', 'waj-portfolio' ),
			'description' => __( 'Optional blurb under the next-show time.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_broadcast_replays',
		array(
			'default'           => '',
			'sanitize_callback' => 'waj_portfolio_sanitize_multiline_text',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_broadcast_replays',
		array(
			'label'       => __( 'Archive / replay links', 'waj-portfolio' ),
			'description' => __( 'One per line: Title | https://url — shown under the player.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_broadcast',
			'type'        => 'textarea',
		)
	);
}
add_action( 'customize_register', 'waj_portfolio_customize_broadcast' );

/**
 * @param mixed $value Raw checkbox.
 */
function waj_portfolio_sanitize_checkbox( $value ): bool {
	return (bool) $value;
}

/**
 * @param mixed $value Mode string.
 */
function waj_portfolio_sanitize_broadcast_mode( $value ): string {
	$value = sanitize_key( (string) $value );
	return in_array( $value, array( 'auto', 'video', 'audio' ), true ) ? $value : 'auto';
}

/**
 * @param mixed $value Source string.
 */
function waj_portfolio_sanitize_on_air_source( $value ): string {
	$value = sanitize_key( (string) $value );
	return in_array( $value, array( 'manual', 'schedule', 'youtube_api' ), true ) ? $value : 'manual';
}

/**
 * @param mixed $value Datetime-local string.
 */
function waj_portfolio_sanitize_datetime_local( $value ): string {
	$value = trim( (string) $value );
	if ( $value === '' ) {
		return '';
	}
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) ) {
		return '';
	}
	return $value;
}

/**
 * @param mixed $value Timezone string.
 */
function waj_portfolio_sanitize_timezone( $value ): string {
	$value = trim( (string) $value );
	if ( $value === '' ) {
		return 'America/New_York';
	}
	try {
		new DateTimeZone( $value );
	} catch ( Exception $e ) {
		return 'America/New_York';
	}
	return $value;
}

/**
 * @param mixed $value Positive integer-ish.
 */
function waj_portfolio_sanitize_positive_int( $value ): int {
	$n = absint( $value );
	return max( 15, min( 480, $n > 0 ? $n : 60 ) );
}

/**
 * @param mixed $value Multiline text.
 */
function waj_portfolio_sanitize_multiline_text( $value ): string {
	$value = (string) wp_unslash( $value );
	$value = sanitize_textarea_field( $value );
	return trim( $value );
}

/**
 * Broadcast timezone object.
 */
function waj_portfolio_broadcast_timezone(): DateTimeZone {
	$tz = (string) get_theme_mod( 'waj_portfolio_broadcast_timezone', 'America/New_York' );
	try {
		return new DateTimeZone( $tz );
	} catch ( Exception $e ) {
		return new DateTimeZone( 'America/New_York' );
	}
}

/**
 * Extract a YouTube video ID from a URL or bare ID.
 */
function waj_portfolio_youtube_video_id( string $url_or_id = '' ): string {
	$explicit = trim( (string) get_theme_mod( 'waj_portfolio_broadcast_youtube_video_id', '' ) );
	if ( $explicit !== '' && preg_match( '/^[a-zA-Z0-9_-]{6,}$/', $explicit ) ) {
		return $explicit;
	}

	$input = trim( $url_or_id );
	if ( $input === '' ) {
		$input = trim( (string) get_theme_mod( 'waj_portfolio_broadcast_video_url', '' ) );
	}
	if ( $input === '' ) {
		return '';
	}
	if ( preg_match( '/^[a-zA-Z0-9_-]{6,}$/', $input ) ) {
		return $input;
	}

	$patterns = array(
		'~(?:youtube\.com/watch\?[^#]*v=|youtu\.be/|youtube\.com/live/|youtube\.com/embed/)([a-zA-Z0-9_-]{6,})~i',
	);
	foreach ( $patterns as $pattern ) {
		if ( preg_match( $pattern, $input, $m ) ) {
			return $m[1];
		}
	}

	return '';
}

/**
 * Build a privacy-enhanced YouTube embed URL.
 */
function waj_portfolio_youtube_embed_url( string $video_url = '' ): string {
	$id = waj_portfolio_youtube_video_id( $video_url );
	if ( $id === '' ) {
		$raw = trim( $video_url !== '' ? $video_url : (string) get_theme_mod( 'waj_portfolio_broadcast_video_url', '' ) );
		return $raw !== '' ? esc_url_raw( $raw ) : '';
	}
	return 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $id ) . '?rel=0&modestbranding=1';
}

/**
 * Whether the audio URL looks like HLS.
 */
function waj_portfolio_is_hls_url( string $url ): bool {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	return (bool) preg_match( '/\.m3u8$/i', $path );
}

/**
 * Parse weekly slots into structured rows.
 *
 * @return array<int, array{dow:int, hour:int, minute:int, label:string}>
 */
function waj_portfolio_parse_weekly_slots( string $raw = '' ): array {
	if ( $raw === '' ) {
		$raw = (string) get_theme_mod( 'waj_portfolio_broadcast_weekly_slots', '' );
	}
	$raw = trim( $raw );
	if ( $raw === '' ) {
		return array();
	}

	$map = array(
		'sun'       => 0,
		'sunday'    => 0,
		'mon'       => 1,
		'monday'    => 1,
		'tue'       => 2,
		'tues'      => 2,
		'tuesday'   => 2,
		'wed'       => 3,
		'wednesday' => 3,
		'thu'       => 4,
		'thur'      => 4,
		'thurs'     => 4,
		'thursday'  => 4,
		'fri'       => 5,
		'friday'    => 5,
		'sat'       => 6,
		'saturday'  => 6,
	);

	$slots = array();
	foreach ( preg_split( '/\R+/', $raw ) as $line ) {
		$line = trim( (string) $line );
		if ( $line === '' ) {
			continue;
		}
		if ( ! preg_match( '/^([A-Za-z]+)\s+(\d{1,2}):(\d{2})$/', $line, $m ) ) {
			continue;
		}
		$key = strtolower( $m[1] );
		if ( ! isset( $map[ $key ] ) ) {
			continue;
		}
		$hour   = (int) $m[2];
		$minute = (int) $m[3];
		if ( $hour > 23 || $minute > 59 ) {
			continue;
		}
		$slots[] = array(
			'dow'    => $map[ $key ],
			'hour'   => $hour,
			'minute' => $minute,
			'label'  => $line,
		);
	}

	return $slots;
}

/**
 * Parse replay lines: Title | URL.
 *
 * @return array<int, array{title:string, url:string}>
 */
function waj_portfolio_parse_replays( string $raw = '' ): array {
	if ( $raw === '' ) {
		$raw = (string) get_theme_mod( 'waj_portfolio_broadcast_replays', '' );
	}
	$raw = trim( $raw );
	if ( $raw === '' ) {
		return array();
	}

	$items = array();
	foreach ( preg_split( '/\R+/', $raw ) as $line ) {
		$line = trim( (string) $line );
		if ( $line === '' ) {
			continue;
		}
		if ( str_contains( $line, '|' ) ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			$title = $parts[0] ?? '';
			$url   = $parts[1] ?? '';
		} else {
			$url   = $line;
			$title = __( 'Replay', 'waj-portfolio' );
		}
		$url = esc_url_raw( $url );
		if ( $url === '' ) {
			continue;
		}
		if ( $title === '' ) {
			$title = __( 'Replay', 'waj-portfolio' );
		}
		$items[] = array(
			'title' => $title,
			'url'   => $url,
		);
	}

	return $items;
}

/**
 * Next DateTime for a one-off next-show setting (future only).
 */
function waj_portfolio_broadcast_next_show_datetime(): ?DateTimeImmutable {
	$raw = trim( (string) get_theme_mod( 'waj_portfolio_broadcast_next_show', '' ) );
	if ( $raw === '' ) {
		return null;
	}

	$tz = waj_portfolio_broadcast_timezone();
	try {
		$dt = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $raw, $tz );
	} catch ( Exception $e ) {
		return null;
	}
	if ( ! $dt instanceof DateTimeImmutable ) {
		return null;
	}
	return $dt;
}

/**
 * Soonest upcoming occurrence from weekly slots (including currently airing).
 */
function waj_portfolio_broadcast_next_weekly_occurrence( ?DateTimeImmutable $now = null ): ?DateTimeImmutable {
	$slots = waj_portfolio_parse_weekly_slots();
	if ( $slots === array() ) {
		return null;
	}

	$tz  = waj_portfolio_broadcast_timezone();
	$now = $now ?? new DateTimeImmutable( 'now', $tz );
	$duration = (int) get_theme_mod( 'waj_portfolio_broadcast_show_duration', 60 );
	$best = null;

	for ( $offset = 0; $offset < 8; $offset++ ) {
		$day = $now->modify( '+' . $offset . ' days' );
		$dow = (int) $day->format( 'w' );
		foreach ( $slots as $slot ) {
			if ( (int) $slot['dow'] !== $dow ) {
				continue;
			}
			$candidate = $day->setTime( (int) $slot['hour'], (int) $slot['minute'], 0 );
			$end       = $candidate->modify( '+' . $duration . ' minutes' );
			// Include currently airing shows as "next" for schedule UI context.
			if ( $end < $now ) {
				continue;
			}
			if ( null === $best || $candidate < $best ) {
				$best = $candidate;
			}
		}
	}

	return $best;
}

/**
 * Effective next show (one-off wins if still upcoming / airing; else weekly).
 */
function waj_portfolio_broadcast_effective_next_show( ?DateTimeImmutable $now = null ): ?DateTimeImmutable {
	$tz  = waj_portfolio_broadcast_timezone();
	$now = $now ?? new DateTimeImmutable( 'now', $tz );
	$duration = (int) get_theme_mod( 'waj_portfolio_broadcast_show_duration', 60 );

	$one_off = waj_portfolio_broadcast_next_show_datetime();
	if ( $one_off instanceof DateTimeImmutable ) {
		$end = $one_off->modify( '+' . $duration . ' minutes' );
		if ( $end >= $now ) {
			return $one_off;
		}
	}

	return waj_portfolio_broadcast_next_weekly_occurrence( $now );
}

/**
 * Whether "now" falls inside a scheduled show window.
 */
function waj_portfolio_broadcast_is_within_schedule( ?DateTimeImmutable $now = null ): bool {
	$tz  = waj_portfolio_broadcast_timezone();
	$now = $now ?? new DateTimeImmutable( 'now', $tz );
	$duration = (int) get_theme_mod( 'waj_portfolio_broadcast_show_duration', 60 );

	$one_off = waj_portfolio_broadcast_next_show_datetime();
	if ( $one_off instanceof DateTimeImmutable ) {
		$end = $one_off->modify( '+' . $duration . ' minutes' );
		if ( $now >= $one_off && $now <= $end ) {
			return true;
		}
	}

	$slots = waj_portfolio_parse_weekly_slots();
	$dow   = (int) $now->format( 'w' );
	foreach ( $slots as $slot ) {
		if ( (int) $slot['dow'] !== $dow ) {
			continue;
		}
		$start = $now->setTime( (int) $slot['hour'], (int) $slot['minute'], 0 );
		$end   = $start->modify( '+' . $duration . ' minutes' );
		if ( $now >= $start && $now <= $end ) {
			return true;
		}
	}

	return false;
}

/**
 * Query YouTube Data API for livestream status (cached).
 */
function waj_portfolio_broadcast_youtube_is_live(): bool {
	$api_key = trim( (string) get_theme_mod( 'waj_portfolio_broadcast_youtube_api_key', '' ) );
	$video_id = waj_portfolio_youtube_video_id();
	if ( $api_key === '' || $video_id === '' ) {
		return false;
	}

	$cache_key = 'waj_yt_live_' . md5( $video_id );
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) && array_key_exists( 'live', $cached ) ) {
		return (bool) $cached['live'];
	}

	$url = add_query_arg(
		array(
			'part' => 'snippet',
			'id'   => $video_id,
			'key'  => $api_key,
		),
		'https://www.googleapis.com/youtube/v3/videos'
	);

	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 6,
		)
	);

	$is_live = false;
	if ( ! is_wp_error( $response ) ) {
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 === $code && is_array( $body ) ) {
			$items = $body['items'] ?? array();
			if ( is_array( $items ) && isset( $items[0]['snippet']['liveBroadcastContent'] ) ) {
				$state   = (string) $items[0]['snippet']['liveBroadcastContent'];
				$is_live = in_array( $state, array( 'live', 'upcoming' ), true ) ? ( 'live' === $state ) : false;
			}
		}
	}

	set_transient( $cache_key, array( 'live' => $is_live ), 120 );

	return $is_live;
}

/**
 * Resolved on-air boolean for the front end.
 */
function waj_portfolio_broadcast_is_on_air(): bool {
	$manual = (bool) get_theme_mod( 'waj_portfolio_broadcast_on_air', false );
	$source = (string) get_theme_mod( 'waj_portfolio_broadcast_on_air_source', 'manual' );

	if ( 'manual' === $source ) {
		$on_air = $manual;
	} elseif ( 'schedule' === $source ) {
		$on_air = waj_portfolio_broadcast_is_within_schedule();
	} else {
		$on_air = waj_portfolio_broadcast_youtube_is_live();
		// Manual toggle still forces on when API says off (handy for radio-only hours).
		if ( ! $on_air && $manual ) {
			$on_air = true;
		}
	}

	/**
	 * Filter the resolved on-air state.
	 *
	 * @param bool   $on_air Resolved state.
	 * @param string $source Source mode.
	 */
	return (bool) apply_filters( 'waj_portfolio_broadcast_is_on_air', $on_air, $source );
}

/**
 * Which player surface to render.
 *
 * @return 'video'|'audio'|'none'
 */
function waj_portfolio_broadcast_player_kind( bool $on_air ): string {
	$mode  = (string) get_theme_mod( 'waj_portfolio_broadcast_mode', 'auto' );
	$video = trim( (string) get_theme_mod( 'waj_portfolio_broadcast_video_url', '' ) );
	$audio = trim( (string) get_theme_mod( 'waj_portfolio_broadcast_audio_url', '' ) );

	if ( 'video' === $mode ) {
		return $video !== '' ? 'video' : ( $audio !== '' ? 'audio' : 'none' );
	}
	if ( 'audio' === $mode ) {
		return $audio !== '' ? 'audio' : ( $video !== '' ? 'video' : 'none' );
	}

	// Auto: prefer video while on air; otherwise audio radio mode.
	if ( $on_air && $video !== '' ) {
		return 'video';
	}
	if ( $audio !== '' ) {
		return 'audio';
	}
	if ( $video !== '' ) {
		return 'video';
	}
	return 'none';
}

/**
 * Swap pattern placeholders for live broadcast markup.
 *
 * @param string               $block_content Rendered block HTML.
 * @param array<string, mixed> $block         Parsed block.
 */
function waj_portfolio_render_broadcast_slots( string $block_content, array $block ): string {
	if ( ( $block['blockName'] ?? '' ) !== 'core/html' ) {
		return $block_content;
	}

	if ( str_contains( $block_content, 'data-waj-broadcast-slot="status"' ) ) {
		ob_start();
		waj_portfolio_render_broadcast_status();
		return (string) ob_get_clean();
	}

	if ( str_contains( $block_content, 'data-waj-broadcast-slot="player"' ) ) {
		ob_start();
		waj_portfolio_render_broadcast_player();
		return (string) ob_get_clean();
	}

	if ( str_contains( $block_content, 'data-waj-broadcast-slot="schedule"' ) ) {
		ob_start();
		waj_portfolio_render_broadcast_schedule();
		return (string) ob_get_clean();
	}

	return $block_content;
}
add_filter( 'render_block', 'waj_portfolio_render_broadcast_slots', 10, 2 );

/**
 * On-air / off-air badge.
 */
function waj_portfolio_render_broadcast_status(): void {
	$on_air = waj_portfolio_broadcast_is_on_air();
	$label  = $on_air
		? __( 'On air · Convoy radio', 'waj-portfolio' )
		: __( 'Off air · Convoy radio', 'waj-portfolio' );
	$class  = $on_air ? 'waj-on-air is-on-air' : 'waj-on-air is-off-air';
	?>
	<div class="<?php echo esc_attr( $class ); ?> alignwide" aria-live="polite" data-waj-broadcast-status="<?php echo $on_air ? 'on' : 'off'; ?>">
		<span class="waj-on-air__dot" aria-hidden="true"></span>
		<?php echo esc_html( $label ); ?>
	</div>
	<?php
}

/**
 * Video embed, audio player, or placeholder.
 */
function waj_portfolio_render_broadcast_player(): void {
	$on_air = waj_portfolio_broadcast_is_on_air();
	$kind   = waj_portfolio_broadcast_player_kind( $on_air );
	$video  = trim( (string) get_theme_mod( 'waj_portfolio_broadcast_video_url', '' ) );
	$audio  = trim( (string) get_theme_mod( 'waj_portfolio_broadcast_audio_url', '' ) );
	$replays = waj_portfolio_parse_replays();

	if ( 'video' === $kind ) {
		$embed = waj_portfolio_youtube_embed_url( $video );
		$frame_class = 'waj-embed-frame waj-broadcast-player waj-broadcast-player--video';
		?>
		<div class="<?php echo esc_attr( $frame_class ); ?>">
			<iframe
				src="<?php echo esc_url( $embed ); ?>"
				title="<?php echo esc_attr__( 'Convoy radio live video', 'waj-portfolio' ); ?>"
				loading="lazy"
				allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
				allowfullscreen
				referrerpolicy="strict-origin-when-cross-origin"
			></iframe>
		</div>
		<?php
	} elseif ( 'audio' === $kind ) {
		$is_hls = waj_portfolio_is_hls_url( $audio );
		?>
		<div class="waj-broadcast-player waj-broadcast-player--audio" data-waj-audio-player <?php echo $is_hls ? 'data-waj-hls="1"' : ''; ?>>
			<p class="waj-broadcast-player__label"><?php echo $on_air ? esc_html__( 'Live audio', 'waj-portfolio' ) : esc_html__( 'Radio stream', 'waj-portfolio' ); ?></p>
			<audio
				controls
				preload="none"
				src="<?php echo $is_hls ? '' : esc_url( $audio ); ?>"
				data-waj-audio-src="<?php echo esc_url( $audio ); ?>"
			>
				<?php esc_html_e( 'Your browser does not support the audio element.', 'waj-portfolio' ); ?>
			</audio>
			<?php if ( $is_hls ) : ?>
				<p class="waj-broadcast-player__hint"><?php esc_html_e( 'HLS stream — playback uses a lightweight player when needed.', 'waj-portfolio' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	} else {
		?>
		<div class="waj-embed-frame waj-broadcast-player waj-broadcast-player--empty">
			<div class="waj-media-placeholder">
				<p><?php esc_html_e( 'Add a video or audio stream URL under Appearance → Customize → WAJ Broadcast.', 'waj-portfolio' ); ?></p>
			</div>
		</div>
		<?php
	}

	if ( $replays !== array() ) {
		?>
		<div class="waj-broadcast-replays">
			<h3 class="waj-broadcast-replays__title"><?php esc_html_e( 'Archive / replays', 'waj-portfolio' ); ?></h3>
			<ul class="waj-broadcast-replays__list">
				<?php foreach ( $replays as $item ) : ?>
					<li>
						<a href="<?php echo esc_url( $item['url'] ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo esc_html( $item['title'] ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}

/**
 * Schedule panel: next show, weekly slots, note.
 */
function waj_portfolio_render_broadcast_schedule(): void {
	$tz        = waj_portfolio_broadcast_timezone();
	$next      = waj_portfolio_broadcast_effective_next_show();
	$slots     = waj_portfolio_parse_weekly_slots();
	$note      = trim( (string) get_theme_mod( 'waj_portfolio_broadcast_schedule_note', '' ) );
	$on_air    = waj_portfolio_broadcast_is_on_air();
	$tz_label  = $tz->getName();

	$dow_labels = array(
		0 => __( 'Sun', 'waj-portfolio' ),
		1 => __( 'Mon', 'waj-portfolio' ),
		2 => __( 'Tue', 'waj-portfolio' ),
		3 => __( 'Wed', 'waj-portfolio' ),
		4 => __( 'Thu', 'waj-portfolio' ),
		5 => __( 'Fri', 'waj-portfolio' ),
		6 => __( 'Sat', 'waj-portfolio' ),
	);
	?>
	<div class="waj-broadcast-schedule">
		<h3 class="waj-broadcast-schedule__title"><?php esc_html_e( 'Schedule', 'waj-portfolio' ); ?></h3>

		<?php if ( $on_air ) : ?>
			<p class="waj-broadcast-schedule__now"><?php esc_html_e( 'Live now — tune in above.', 'waj-portfolio' ); ?></p>
		<?php elseif ( $next instanceof DateTimeImmutable ) : ?>
			<p class="waj-broadcast-schedule__next">
				<span class="waj-broadcast-schedule__label"><?php esc_html_e( 'Next show', 'waj-portfolio' ); ?></span>
				<time datetime="<?php echo esc_attr( $next->format( DATE_ATOM ) ); ?>">
					<?php
					echo esc_html(
						wp_date(
							'l, M j · g:i A',
							$next->getTimestamp(),
							$tz
						)
					);
					?>
				</time>
				<span class="waj-broadcast-schedule__tz"><?php echo esc_html( $tz_label ); ?></span>
			</p>
		<?php else : ?>
			<p class="waj-broadcast-schedule__next waj-broadcast-schedule__next--empty">
				<?php esc_html_e( 'Show times appear here once you set a next show or weekly slots in the Customizer.', 'waj-portfolio' ); ?>
			</p>
		<?php endif; ?>

		<?php if ( $slots !== array() ) : ?>
			<ul class="waj-broadcast-schedule__slots">
				<?php foreach ( $slots as $slot ) : ?>
					<li>
						<?php
						printf(
							/* translators: 1: weekday short, 2: time HH:MM */
							esc_html__( '%1$s %2$s', 'waj-portfolio' ),
							esc_html( $dow_labels[ (int) $slot['dow'] ] ?? '' ),
							esc_html( sprintf( '%02d:%02d', (int) $slot['hour'], (int) $slot['minute'] ) )
						);
						?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $note !== '' ) : ?>
			<p class="waj-broadcast-schedule__note"><?php echo esc_html( $note ); ?></p>
		<?php endif; ?>

		<?php
		$webinars = function_exists( 'waj_calendar_upcoming_webinars' ) ? waj_calendar_upcoming_webinars( 4 ) : array();
		if ( $webinars !== array() ) :
			?>
			<div class="waj-broadcast-schedule__webinars">
				<h4 class="waj-broadcast-schedule__webinars-title"><?php esc_html_e( 'Upcoming webinars', 'waj-portfolio' ); ?></h4>
				<ul class="waj-broadcast-schedule__webinar-list">
					<?php foreach ( $webinars as $webinar ) : ?>
						<li>
							<a href="<?php echo esc_url( $webinar['url'] ); ?>">
								<?php echo esc_html( $webinar['title'] ); ?>
							</a>
							<?php if ( $webinar['when'] !== '' ) : ?>
								<span class="waj-broadcast-schedule__when"><?php echo esc_html( $webinar['when'] ); ?></span>
							<?php endif; ?>
							<?php if ( $webinar['replay'] !== '' && 'ended' === $webinar['status'] ) : ?>
								<a class="waj-broadcast-schedule__replay" href="<?php echo esc_url( $webinar['replay'] ); ?>">
									<?php esc_html_e( 'Replay', 'waj-portfolio' ); ?>
								</a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="waj-form-note">
					<a href="<?php echo esc_url( get_post_type_archive_link( 'waj_webinar' ) ?: home_url( '/webinars/' ) ); ?>">
						<?php esc_html_e( 'All webinars →', 'waj-portfolio' ); ?>
					</a>
				</p>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Hourly cron: refresh schedule-derived on-air transient (keeps caches warm).
 */
function waj_portfolio_broadcast_cron_tick(): void {
	$on_air = waj_portfolio_broadcast_is_on_air();
	set_transient( 'waj_broadcast_on_air_state', $on_air ? 1 : 0, HOUR_IN_SECONDS );
}
add_action( 'waj_portfolio_broadcast_cron', 'waj_portfolio_broadcast_cron_tick' );

/**
 * Schedule the broadcast cron on init if missing.
 */
function waj_portfolio_broadcast_ensure_cron(): void {
	if ( ! wp_next_scheduled( 'waj_portfolio_broadcast_cron' ) ) {
		wp_schedule_event( time() + 60, 'hourly', 'waj_portfolio_broadcast_cron' );
	}
}
add_action( 'init', 'waj_portfolio_broadcast_ensure_cron' );

/**
 * Clear cron on theme switch away.
 */
function waj_portfolio_broadcast_clear_cron(): void {
	$timestamp = wp_next_scheduled( 'waj_portfolio_broadcast_cron' );
	if ( $timestamp ) {
		wp_unschedule_event( $timestamp, 'waj_portfolio_broadcast_cron' );
	}
}
add_action( 'switch_theme', 'waj_portfolio_broadcast_clear_cron' );

/**
 * Enqueue audio player helper (and HLS.js when the stream is .m3u8).
 */
function waj_portfolio_enqueue_broadcast_assets(): void {
	if ( is_admin() ) {
		return;
	}

	$on_air = waj_portfolio_broadcast_is_on_air();
	$kind   = waj_portfolio_broadcast_player_kind( $on_air );
	if ( 'audio' !== $kind ) {
		return;
	}

	$audio     = trim( (string) get_theme_mod( 'waj_portfolio_broadcast_audio_url', '' ) );
	$needs_hls = $audio !== '' && waj_portfolio_is_hls_url( $audio );
	$deps      = array();

	if ( $needs_hls ) {
		wp_enqueue_script(
			'hls-js',
			'https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js',
			array(),
			'1.5.17',
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		$deps[] = 'hls-js';
	}

	wp_enqueue_script(
		'waj-portfolio-broadcast',
		WAJ_PORTFOLIO_URI . '/assets/js/broadcast.js',
		$deps,
		WAJ_PORTFOLIO_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'waj_portfolio_enqueue_broadcast_assets', 25 );
