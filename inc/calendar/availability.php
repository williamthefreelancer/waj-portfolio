<?php
/**
 * Slot generation from weekly availability minus existing bookings.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Day key from DateTimeImmutable (mon–sun).
 */
function waj_calendar_day_key( DateTimeImmutable $dt ): string {
	$map = array( 'Mon' => 'mon', 'Tue' => 'tue', 'Wed' => 'wed', 'Thu' => 'thu', 'Fri' => 'fri', 'Sat' => 'sat', 'Sun' => 'sun' );
	$abbr = $dt->format( 'D' );
	return $map[ $abbr ] ?? 'mon';
}

/**
 * Confirmed bookings overlapping a window (UTC timestamps).
 *
 * @return array<int, array{start:int,end:int}>
 */
function waj_calendar_busy_intervals( int $range_start, int $range_end ): array {
	$query = new WP_Query(
		array(
			'post_type'              => 'waj_booking',
			'post_status'            => 'publish',
			'posts_per_page'         => 200,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
			'meta_query'             => array(
				array(
					'key'     => '_waj_status',
					'value'   => 'cancelled',
					'compare' => '!=',
				),
			),
		)
	);

	$busy   = array();
	$buffer = waj_calendar_buffer_minutes() * 60;

	foreach ( $query->posts as $post_id ) {
		$start_raw = (string) get_post_meta( (int) $post_id, '_waj_starts_at', true );
		$end_raw   = (string) get_post_meta( (int) $post_id, '_waj_ends_at', true );
		if ( $start_raw === '' || $end_raw === '' ) {
			continue;
		}
		$start = strtotime( $start_raw );
		$end   = strtotime( $end_raw );
		if ( ! $start || ! $end ) {
			continue;
		}
		$start -= $buffer;
		$end   += $buffer;
		if ( $end <= $range_start || $start >= $range_end ) {
			continue;
		}
		$busy[] = array(
			'start' => $start,
			'end'   => $end,
		);
	}

	return $busy;
}

/**
 * Whether a candidate slot collides with busy intervals.
 *
 * @param array<int, array{start:int,end:int}> $busy Busy list.
 */
function waj_calendar_slot_is_free( int $start, int $end, array $busy ): bool {
	foreach ( $busy as $block ) {
		if ( $end > $block['start'] && $start < $block['end'] ) {
			return false;
		}
	}
	return true;
}

/**
 * Open slots for the bookable horizon.
 *
 * @return array<int, array{start:string,end:string,label:string,date:string,time:string}>
 */
function waj_calendar_open_slots( ?string $from_date = null ): array {
	$tz_name = waj_calendar_timezone_string();
	try {
		$tz = new DateTimeZone( $tz_name );
	} catch ( Exception $e ) {
		$tz = new DateTimeZone( 'America/New_York' );
	}

	$now      = new DateTimeImmutable( 'now', $tz );
	$horizon  = waj_calendar_horizon_days();
	$slot_min = waj_calendar_slot_minutes();
	$avail    = waj_calendar_get_availability();

	$start_day = $now->setTime( 0, 0, 0 );
	if ( $from_date ) {
		try {
			$parsed = new DateTimeImmutable( $from_date, $tz );
			$start_day = $parsed->setTime( 0, 0, 0 );
		} catch ( Exception $e ) {
			// keep today
		}
	}

	$range_start = $start_day->getTimestamp();
	$range_end   = $start_day->modify( '+' . $horizon . ' days' )->getTimestamp();
	$busy        = waj_calendar_busy_intervals( $range_start, $range_end );

	$slots = array();
	$min_lead = $now->modify( '+15 minutes' );

	for ( $i = 0; $i < $horizon; $i++ ) {
		$day = $start_day->modify( '+' . $i . ' days' );
		$key = waj_calendar_day_key( $day );
		$cfg = $avail[ $key ] ?? null;
		if ( ! is_array( $cfg ) || empty( $cfg['enabled'] ) ) {
			continue;
		}

		$start_hm = (string) ( $cfg['start'] ?? '09:00' );
		$end_hm   = (string) ( $cfg['end'] ?? '17:00' );
		if ( ! preg_match( '/^\d{2}:\d{2}$/', $start_hm ) || ! preg_match( '/^\d{2}:\d{2}$/', $end_hm ) ) {
			continue;
		}

		[ $sh, $sm ] = array_map( 'intval', explode( ':', $start_hm ) );
		[ $eh, $em ] = array_map( 'intval', explode( ':', $end_hm ) );

		$cursor = $day->setTime( $sh, $sm, 0 );
		$close  = $day->setTime( $eh, $em, 0 );

		while ( $cursor < $close ) {
			$slot_end = $cursor->modify( '+' . $slot_min . ' minutes' );
			if ( $slot_end > $close ) {
				break;
			}
			if ( $cursor >= $min_lead && waj_calendar_slot_is_free( $cursor->getTimestamp(), $slot_end->getTimestamp(), $busy ) ) {
				$slots[] = array(
					'start' => $cursor->format( DateTimeInterface::ATOM ),
					'end'   => $slot_end->format( DateTimeInterface::ATOM ),
					'date'  => $cursor->format( 'Y-m-d' ),
					'time'  => $cursor->format( 'g:i A' ),
					'label' => $cursor->format( 'D, M j · g:i A T' ),
				);
			}
			$cursor = $slot_end;
		}
	}

	return $slots;
}
