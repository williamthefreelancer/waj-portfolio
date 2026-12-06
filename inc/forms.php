<?php
/**
 * Newsletter + contact form handling for the one-pager.
 *
 * Native forms email the site owner and optionally POST to a CRM webhook.
 * Optional Customizer shortcodes swap in SureContact (or any form plugin) embeds.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Private CPT so submissions work even when local mail is unavailable.
 */
function waj_portfolio_register_leads_cpt(): void {
	register_post_type(
		'waj_lead',
		array(
			'labels'              => array(
				'name'          => __( 'Form leads', 'waj-portfolio' ),
				'singular_name' => __( 'Form lead', 'waj-portfolio' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-email-alt',
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'supports'            => array( 'title', 'editor' ),
			'exclude_from_search' => true,
		)
	);
}
add_action( 'init', 'waj_portfolio_register_leads_cpt' );

/**
 * Persist a submission for the dashboard (and local XAMPP without SMTP).
 *
 * @param array<string, mixed> $payload Submission data.
 * @param string               $subject Mail subject / post title.
 * @param string               $body    Plain-text body.
 * @return bool
 */
function waj_portfolio_store_lead( array $payload, string $subject, string $body ): bool {
	$post_id = wp_insert_post(
		array(
			'post_type'    => 'waj_lead',
			'post_status'  => 'private',
			'post_title'   => $subject,
			'post_content' => $body,
			'meta_input'   => array(
				'_waj_form'  => (string) ( $payload['form'] ?? '' ),
				'_waj_email' => (string) ( $payload['email'] ?? '' ),
			),
		),
		true
	);

	return ! is_wp_error( $post_id ) && $post_id > 0;
}

/**
 * Register Customizer settings for form delivery and optional embeds.
 */
function waj_portfolio_customize_forms( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'waj_portfolio_forms',
		array(
			'title'       => __( 'WAJ Forms', 'waj-portfolio' ),
			'description' => __( 'Wire newsletter and contact submissions. Leave shortcodes empty to use the built-in forms.', 'waj-portfolio' ),
			'priority'    => 160,
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_form_email',
		array(
			'default'           => get_option( 'admin_email' ),
			'sanitize_callback' => 'sanitize_email',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_form_email',
		array(
			'label'       => __( 'Notification email', 'waj-portfolio' ),
			'description' => __( 'Where built-in form submissions are sent.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_forms',
			'type'        => 'email',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_webhook_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_webhook_url',
		array(
			'label'       => __( 'CRM / SureContact webhook URL', 'waj-portfolio' ),
			'description' => __( 'Optional. Each submission is also POSTed as JSON to this endpoint.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_forms',
			'type'        => 'url',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_newsletter_shortcode',
		array(
			'default'           => '',
			'sanitize_callback' => 'waj_portfolio_sanitize_shortcode',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_newsletter_shortcode',
		array(
			'label'       => __( 'Newsletter embed shortcode', 'waj-portfolio' ),
			'description' => __( 'Paste a SureContact / SureForms shortcode to replace the built-in newsletter form.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_forms',
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'waj_portfolio_contact_shortcode',
		array(
			'default'           => '',
			'sanitize_callback' => 'waj_portfolio_sanitize_shortcode',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'waj_portfolio_contact_shortcode',
		array(
			'label'       => __( 'Contact embed shortcode', 'waj-portfolio' ),
			'description' => __( 'Paste a SureContact / SureForms shortcode to replace the built-in contact form.', 'waj-portfolio' ),
			'section'     => 'waj_portfolio_forms',
			'type'        => 'textarea',
		)
	);
}
add_action( 'customize_register', 'waj_portfolio_customize_forms' );

/**
 * Allow shortcode text only (no HTML).
 */
function waj_portfolio_sanitize_shortcode( string $value ): string {
	$value = trim( wp_unslash( $value ) );
	if ( '' === $value ) {
		return '';
	}

	return trim( wp_strip_all_tags( $value ) );
}

/**
 * Recipient for built-in form mail.
 */
function waj_portfolio_form_recipient(): string {
	$email = sanitize_email( (string) get_theme_mod( 'waj_portfolio_form_email', get_option( 'admin_email' ) ) );
	return $email !== '' ? $email : (string) get_option( 'admin_email' );
}

/**
 * Shortcode: [waj_form type="newsletter"] or [waj_form type="contact"].
 *
 * @param array<string, string>|string $atts Shortcode attributes.
 */
function waj_portfolio_form_shortcode( $atts ): string {
	$atts = shortcode_atts(
		array(
			'type' => 'contact',
		),
		$atts,
		'waj_form'
	);

	$type = sanitize_key( (string) $atts['type'] );
	if ( ! in_array( $type, array( 'newsletter', 'contact' ), true ) ) {
		$type = 'contact';
	}

	ob_start();
	if ( 'newsletter' === $type ) {
		waj_portfolio_render_newsletter_form();
	} else {
		waj_portfolio_render_contact_form();
	}
	return (string) ob_get_clean();
}
add_shortcode( 'waj_form', 'waj_portfolio_form_shortcode' );

/**
 * Swap pattern placeholders for live forms (fresh nonces each request).
 * Patterns keep a stable HTML slot so FSE does not bake form markup at register time.
 *
 * @param string               $block_content Rendered block HTML.
 * @param array<string, mixed> $block         Parsed block.
 */
function waj_portfolio_render_form_slots( string $block_content, array $block ): string {
	if ( ( $block['blockName'] ?? '' ) !== 'core/html' ) {
		return $block_content;
	}

	if ( str_contains( $block_content, 'data-waj-form-slot="newsletter"' ) ) {
		ob_start();
		waj_portfolio_render_newsletter_form();
		return (string) ob_get_clean();
	}

	if ( str_contains( $block_content, 'data-waj-form-slot="contact"' ) ) {
		ob_start();
		waj_portfolio_render_contact_form();
		return (string) ob_get_clean();
	}

	return $block_content;
}
add_filter( 'render_block', 'waj_portfolio_render_form_slots', 10, 2 );

/**
 * Render newsletter form markup (or shortcode override).
 */
function waj_portfolio_render_newsletter_form(): void {
	$shortcode = trim( (string) get_theme_mod( 'waj_portfolio_newsletter_shortcode', '' ) );
	if ( $shortcode !== '' ) {
		echo '<div class="waj-newsletter-form alignwide waj-form-embed">';
		echo do_shortcode( $shortcode );
		echo '</div>';
		return;
	}

	$action = esc_url( admin_url( 'admin-ajax.php' ) );
	$nonce  = wp_create_nonce( 'waj_portfolio_form' );
	?>
	<form
		class="waj-newsletter-form alignwide"
		method="post"
		action="<?php echo $action; ?>"
		data-waj-form="newsletter"
		novalidate
	>
		<input type="hidden" name="action" value="waj_portfolio_submit" />
		<input type="hidden" name="form_type" value="newsletter" />
		<input type="hidden" name="waj_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
		<input type="hidden" name="waj_redirect" value="<?php echo esc_url( home_url( '/#newsletter' ) ); ?>" />
		<p class="waj-hp" aria-hidden="true">
			<label>
				<?php esc_html_e( 'Leave blank', 'waj-portfolio' ); ?>
				<input type="text" name="waj_website" value="" tabindex="-1" autocomplete="off" />
			</label>
		</p>
		<label>
			<?php esc_html_e( 'Email', 'waj-portfolio' ); ?>
			<input type="email" name="email" required placeholder="you@company.com" autocomplete="email" />
		</label>
		<label>
			<?php esc_html_e( 'Your industry', 'waj-portfolio' ); ?>
			<input type="text" name="industry" required placeholder="e.g. home services, SaaS, hospitality" autocomplete="organization-title" />
		</label>
		<label>
			<?php esc_html_e( 'Specific service or business', 'waj-portfolio' ); ?>
			<input type="text" name="service" required placeholder="e.g. roofing leads, demo bookings" />
		</label>
		<button type="submit"><?php esc_html_e( 'Send me the tips', 'waj-portfolio' ); ?></button>
		<p class="waj-form-status" role="status" aria-live="polite" hidden></p>
		<p class="waj-form-note"><?php esc_html_e( 'Submissions email you directly. Add a SureContact shortcode or webhook under Appearance → Customize → WAJ Forms when ready.', 'waj-portfolio' ); ?></p>
	</form>
	<?php
}

/**
 * Render contact form markup (or shortcode override).
 */
function waj_portfolio_render_contact_form(): void {
	$shortcode = trim( (string) get_theme_mod( 'waj_portfolio_contact_shortcode', '' ) );
	if ( $shortcode !== '' ) {
		echo '<div class="waj-contact-form alignwide waj-form-embed">';
		echo do_shortcode( $shortcode );
		echo '</div>';
		return;
	}

	$action = esc_url( admin_url( 'admin-ajax.php' ) );
	$nonce  = wp_create_nonce( 'waj_portfolio_form' );
	?>
	<form
		class="waj-contact-form alignwide"
		method="post"
		action="<?php echo $action; ?>"
		data-waj-form="contact"
		novalidate
	>
		<input type="hidden" name="action" value="waj_portfolio_submit" />
		<input type="hidden" name="form_type" value="contact" />
		<input type="hidden" name="waj_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
		<input type="hidden" name="waj_redirect" value="<?php echo esc_url( home_url( '/#contact' ) ); ?>" />
		<p class="waj-hp" aria-hidden="true">
			<label>
				<?php esc_html_e( 'Leave blank', 'waj-portfolio' ); ?>
				<input type="text" name="waj_website" value="" tabindex="-1" autocomplete="off" />
			</label>
		</p>
		<label>
			<?php esc_html_e( 'Name', 'waj-portfolio' ); ?>
			<input type="text" name="name" required autocomplete="name" placeholder="Your name" />
		</label>
		<label>
			<?php esc_html_e( 'Work email', 'waj-portfolio' ); ?>
			<input type="email" name="email" required autocomplete="email" placeholder="you@company.com" />
		</label>
		<label>
			<?php esc_html_e( 'Company / role', 'waj-portfolio' ); ?>
			<input type="text" name="company" placeholder="Decision maker at…" autocomplete="organization" />
		</label>
		<label>
			<?php esc_html_e( 'How can I help?', 'waj-portfolio' ); ?>
			<textarea name="message" required placeholder="Ads, landing page, leads, WordPress — what’s the goal?"></textarea>
		</label>
		<button type="submit"><?php esc_html_e( 'Send message', 'waj-portfolio' ); ?></button>
		<p class="waj-form-status" role="status" aria-live="polite" hidden></p>
		<p class="waj-form-note"><?php esc_html_e( 'Submissions email you directly. Add a SureContact shortcode or webhook under Appearance → Customize → WAJ Forms when ready.', 'waj-portfolio' ); ?></p>
	</form>
	<?php
}

/**
 * AJAX + non-JS fallback submit handler.
 */
function waj_portfolio_handle_form_submit(): void {
	$is_ajax = defined( 'DOING_AJAX' ) && DOING_AJAX;

	$respond = static function ( bool $ok, string $message, string $redirect = '' ) use ( $is_ajax ): void {
		if ( $is_ajax ) {
			if ( $ok ) {
				wp_send_json_success( array( 'message' => $message ) );
			}
			wp_send_json_error( array( 'message' => $message ), 400 );
		}

		$target = $redirect !== '' ? $redirect : home_url( '/' );
		$flag   = $ok ? 'waj_ok' : 'waj_err';
		$url    = add_query_arg(
			array(
				$flag      => rawurlencode( $message ),
				'waj_form' => sanitize_key( (string) ( $_POST['form_type'] ?? '' ) ),
			),
			$target
		);
		wp_safe_redirect( $url );
		exit;
	};

	if ( ! isset( $_POST['waj_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['waj_nonce'] ) ), 'waj_portfolio_form' ) ) {
		$respond( false, __( 'Security check failed. Please refresh and try again.', 'waj-portfolio' ) );
	}

	// Honeypot — treat as success so bots get nothing useful.
	if ( ! empty( $_POST['waj_website'] ) ) {
		$respond( true, __( 'Thanks — you’re on the list.', 'waj-portfolio' ), esc_url_raw( (string) ( $_POST['waj_redirect'] ?? home_url( '/' ) ) ) );
	}

	$form_type = sanitize_key( (string) ( $_POST['form_type'] ?? '' ) );
	if ( ! in_array( $form_type, array( 'newsletter', 'contact' ), true ) ) {
		$respond( false, __( 'Unknown form.', 'waj-portfolio' ) );
	}

	$ip_key = 'waj_form_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'cli' ) );
	if ( get_transient( $ip_key ) ) {
		$respond( false, __( 'Please wait a moment before sending again.', 'waj-portfolio' ) );
	}
	set_transient( $ip_key, 1, 45 );

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
	if ( ! is_email( $email ) ) {
		$respond( false, __( 'Enter a valid work email.', 'waj-portfolio' ) );
	}

	$payload = array(
		'form'      => $form_type,
		'email'     => $email,
		'site'      => home_url( '/' ),
		'submitted' => gmdate( 'c' ),
	);

	if ( 'newsletter' === $form_type ) {
		$industry = isset( $_POST['industry'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['industry'] ) ) : '';
		$service  = isset( $_POST['service'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['service'] ) ) : '';

		if ( $industry === '' || $service === '' ) {
			$respond( false, __( 'Industry and service are required.', 'waj-portfolio' ), esc_url_raw( (string) ( $_POST['waj_redirect'] ?? home_url( '/#newsletter' ) ) ) );
		}

		$payload['industry'] = $industry;
		$payload['service']  = $service;

		$subject = sprintf(
			/* translators: %s: industry */
			__( '[WAJ Newsletter] Tips request — %s', 'waj-portfolio' ),
			$industry
		);
		$body = "New newsletter tip request\n\n"
			. "Email: {$email}\n"
			. "Industry: {$industry}\n"
			. "Service: {$service}\n"
			. 'Site: ' . home_url( '/' ) . "\n";

		$ok_msg = __( 'Got it — focused tips are on the way.', 'waj-portfolio' );
	} else {
		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name'] ) ) : '';
		$company = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['company'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['message'] ) ) : '';

		if ( $name === '' || $message === '' ) {
			$respond( false, __( 'Name and message are required.', 'waj-portfolio' ), esc_url_raw( (string) ( $_POST['waj_redirect'] ?? home_url( '/#contact' ) ) ) );
		}

		$payload['name']    = $name;
		$payload['company'] = $company;
		$payload['message'] = $message;

		$subject = sprintf(
			/* translators: %s: sender name */
			__( '[WAJ Contact] Message from %s', 'waj-portfolio' ),
			$name
		);
		$body = "New contact request\n\n"
			. "Name: {$name}\n"
			. "Email: {$email}\n"
			. "Company / role: {$company}\n\n"
			. "Message:\n{$message}\n\n"
			. 'Site: ' . home_url( '/' ) . "\n";

		$ok_msg = __( 'Message sent — I’ll reply soon.', 'waj-portfolio' );
	}

	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . $email,
	);

	$stored   = waj_portfolio_store_lead( $payload, $subject, $body );
	$mailed   = wp_mail( waj_portfolio_form_recipient(), $subject, $body, $headers );
	$hooked   = waj_portfolio_forward_webhook( $payload );
	$redirect = isset( $_POST['waj_redirect'] ) ? esc_url_raw( wp_unslash( (string) $_POST['waj_redirect'] ) ) : home_url( '/' );

	/**
	 * Filter whether a submission counts as delivered.
	 *
	 * @param bool                 $delivered Stored, mailed, or webhook succeeded.
	 * @param bool                 $stored    Lead CPT save result.
	 * @param bool                 $mailed    wp_mail result.
	 * @param bool                 $hooked    Webhook accepted.
	 * @param array<string, mixed> $payload   Submission data.
	 */
	$delivered = (bool) apply_filters(
		'waj_portfolio_form_delivered',
		( $stored || $mailed || $hooked ),
		$stored,
		$mailed,
		$hooked,
		$payload
	);

	if ( ! $delivered ) {
		$respond(
			false,
			__( 'Could not send just now. Email hello@williamantwinejohnson.com directly.', 'waj-portfolio' ),
			$redirect
		);
	}

	$respond( true, $ok_msg, $redirect );
}
add_action( 'wp_ajax_waj_portfolio_submit', 'waj_portfolio_handle_form_submit' );
add_action( 'wp_ajax_nopriv_waj_portfolio_submit', 'waj_portfolio_handle_form_submit' );

/**
 * Optional JSON POST to CRM / SureContact webhook.
 *
 * @param array<string, mixed> $payload Submission data.
 * @return bool True when a webhook URL is set and the request did not hard-fail.
 */
function waj_portfolio_forward_webhook( array $payload ): bool {
	$url = esc_url_raw( (string) get_theme_mod( 'waj_portfolio_webhook_url', '' ) );
	if ( $url === '' ) {
		return false;
	}

	/**
	 * Filter webhook payload before send.
	 *
	 * @param array<string, mixed> $payload Submission data.
	 */
	$payload = apply_filters( 'waj_portfolio_webhook_payload', $payload );

	$response = wp_remote_post(
		$url,
		array(
			'timeout' => 8,
			'headers' => array(
				'Content-Type' => 'application/json; charset=utf-8',
			),
			'body'    => wp_json_encode( $payload ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return false;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	return $code >= 200 && $code < 300;
}

/**
 * Enqueue front-end form script + localize AJAX URL.
 */
function waj_portfolio_enqueue_forms_script(): void {
	if ( is_admin() ) {
		return;
	}

	wp_enqueue_script(
		'waj-portfolio-forms',
		WAJ_PORTFOLIO_URI . '/assets/js/forms.js',
		array(),
		WAJ_PORTFOLIO_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'waj-portfolio-forms',
		'wajPortfolioForms',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'i18n'    => array(
				'sending' => __( 'Sending…', 'waj-portfolio' ),
				'error'   => __( 'Something went wrong. Please try again.', 'waj-portfolio' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'waj_portfolio_enqueue_forms_script', 20 );
