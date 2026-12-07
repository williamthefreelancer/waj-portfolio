<?php
/**
 * Standalone WAJ Room (LiveKit) for 1:1 bookings and ad-hoc sessions.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$room = isset( $_GET['room'] ) ? sanitize_title( wp_unslash( (string) $_GET['room'] ) ) : '';
$bid  = isset( $_GET['bid'] ) ? (int) $_GET['bid'] : 0;
$host = ! empty( $_GET['host'] );

if ( $room === '' && $bid > 0 ) {
	$room = (string) get_post_meta( $bid, '_waj_room_name', true );
}
if ( $room === '' ) {
	$room = 'waj-lobby';
}

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<title><?php echo esc_html( sprintf( __( 'WAJ Room — %s', 'waj-portfolio' ), $room ) ); ?></title>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'waj-room-page' ); ?>>
	<main class="waj-room-page__main">
		<header class="waj-room-page__header">
			<p class="waj-section__label"><?php esc_html_e( 'WAJ Room', 'waj-portfolio' ); ?></p>
			<h1><?php esc_html_e( 'Live broadcast room', 'waj-portfolio' ); ?></h1>
			<p><?php echo esc_html( sprintf( __( 'Room: %s', 'waj-portfolio' ), $room ) ); ?></p>
		</header>

		<section
			class="waj-webinar__room"
			data-waj-webinar-room
			data-room="<?php echo esc_attr( $room ); ?>"
			data-booking-id="<?php echo esc_attr( (string) $bid ); ?>"
			data-want-host="<?php echo $host ? '1' : '0'; ?>"
		>
			<div class="waj-room-join" data-waj-room-join>
				<label><?php esc_html_e( 'Display name', 'waj-portfolio' ); ?>
					<input type="text" data-waj-room-name autocomplete="nickname" />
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
						<input type="text" data-waj-room-chat-input placeholder="<?php echo esc_attr__( 'Message…', 'waj-portfolio' ); ?>" />
						<button type="submit"><?php esc_html_e( 'Send', 'waj-portfolio' ); ?></button>
					</form>
				</div>
			</div>
			<p class="waj-form-status" data-waj-room-status hidden></p>
			<?php if ( ! waj_calendar_livekit_ready() ) : ?>
				<p class="waj-form-note">
					<?php esc_html_e( 'Configure LiveKit under Appearance → Customize → WAJ Calendar & Rooms (or wp-config constants) to go live.', 'waj-portfolio' ); ?>
				</p>
			<?php endif; ?>
		</section>

		<p class="waj-room-page__back">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( '← Back to site', 'waj-portfolio' ); ?></a>
		</p>
	</main>
	<?php wp_footer(); ?>
</body>
</html>
