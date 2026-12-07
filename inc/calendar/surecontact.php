<?php
/**
 * SureContact sync for confirmed bookings and webinar registrations.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Meeting Booked tag UUID. */
function waj_calendar_sc_tag_meeting_booked(): string {
	return 'ed8891b9-0bf5-44e5-b840-95cabef81104';
}

/** Webinar Registrant tag UUID. */
function waj_calendar_sc_tag_webinar(): string {
	return '0407aed9-1207-4c22-be10-2d8409a4bfdf';
}

/** Booking lead tag (existing). */
function waj_calendar_sc_tag_booking_lead(): string {
	return '81e482c9-8ecc-4f3b-9600-8b6b5bd105bb';
}

/**
 * Upsert a confirmed calendar booking into SureContact.
 *
 * @param array<string, mixed> $payload Booking payload.
 */
function waj_calendar_sync_booking_confirmed( array $payload ): bool {
	if ( ! class_exists( '\SureContact\Contact_Service' ) ) {
		return false;
	}

	$email = (string) ( $payload['email'] ?? '' );
	if ( ! is_email( $email ) ) {
		return false;
	}

	$contact_data = array(
		'primary_fields' => array(
			'email'      => $email,
			'first_name' => (string) ( $payload['first_name'] ?? $payload['name'] ?? '' ),
			'last_name'  => (string) ( $payload['last_name'] ?? '' ),
			'phone'      => (string) ( $payload['phone'] ?? '' ),
			'company'    => (string) ( $payload['company'] ?? '' ),
		),
		'custom_fields'  => array_filter(
			array(
				'f0feb054-bc48-479a-88aa-84f6d2d894d2' => (string) ( $payload['service_interest'] ?? '' ),
				'1708b5d7-df2c-4683-9fcf-c09968e3d8ee' => (string) ( $payload['slot_label'] ?? $payload['starts_at'] ?? '' ),
				'28aa64c9-e20d-4dd1-a64d-70de50a02066' => (string) ( $payload['company'] ?? '' ),
			)
		),
		'tag_uuids'      => array(
			waj_calendar_sc_tag_booking_lead(),
			waj_calendar_sc_tag_meeting_booked(),
		),
		'list_uuids'     => array(
			function_exists( 'waj_portfolio_surecontact_booking_list_uuid' )
				? waj_portfolio_surecontact_booking_list_uuid()
				: 'b82421b3-07b6-4e88-b98b-cc5633373593',
		),
		'metadata'       => array(
			'source'      => 'waj_calendar_booking',
			'provider'    => (string) ( $payload['provider'] ?? '' ),
			'starts_at'   => (string) ( $payload['starts_at'] ?? '' ),
			'ends_at'     => (string) ( $payload['ends_at'] ?? '' ),
			'join_url'    => (string) ( $payload['join_url'] ?? '' ),
			'booking_id'  => (string) ( $payload['booking_id'] ?? '' ),
			'page_url'    => home_url( '/#contact' ),
		),
	);

	try {
		$service = new \SureContact\Contact_Service();
		$result  = $service->create_contact( $contact_data, 0, array( 'source' => 'waj_calendar' ) );
	} catch ( Throwable $e ) {
		return false;
	}

	return ! is_wp_error( $result );
}

/**
 * Upsert a webinar registrant into SureContact.
 *
 * @param array<string, mixed> $payload Registrant payload.
 */
function waj_calendar_sync_webinar_registration( array $payload ): bool {
	if ( ! class_exists( '\SureContact\Contact_Service' ) ) {
		return false;
	}

	$email = (string) ( $payload['email'] ?? '' );
	if ( ! is_email( $email ) ) {
		return false;
	}

	$contact_data = array(
		'primary_fields' => array(
			'email'      => $email,
			'first_name' => (string) ( $payload['first_name'] ?? $payload['name'] ?? '' ),
			'last_name'  => (string) ( $payload['last_name'] ?? '' ),
			'phone'      => (string) ( $payload['phone'] ?? '' ),
			'company'    => (string) ( $payload['company'] ?? '' ),
		),
		'tag_uuids'      => array( waj_calendar_sc_tag_webinar() ),
		'list_uuids'     => array(
			function_exists( 'waj_portfolio_surecontact_booking_list_uuid' )
				? waj_portfolio_surecontact_booking_list_uuid()
				: 'b82421b3-07b6-4e88-b98b-cc5633373593',
		),
		'metadata'       => array(
			'source'       => 'waj_webinar_registration',
			'webinar_id'   => (string) ( $payload['webinar_id'] ?? '' ),
			'webinar_title'=> (string) ( $payload['webinar_title'] ?? '' ),
			'starts_at'    => (string) ( $payload['starts_at'] ?? '' ),
			'join_url'     => (string) ( $payload['join_url'] ?? '' ),
			'page_url'     => (string) ( $payload['page_url'] ?? home_url( '/webinars/' ) ),
		),
	);

	try {
		$service = new \SureContact\Contact_Service();
		$result  = $service->create_contact( $contact_data, 0, array( 'source' => 'waj_webinar' ) );
	} catch ( Throwable $e ) {
		return false;
	}

	return ! is_wp_error( $result );
}
