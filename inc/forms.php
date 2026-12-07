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
			'description' => __( 'Optional. Leave empty for the built-in multi-step booking form. Paste a SureContact shortcode/iframe only when you have a working share link.', 'waj-portfolio' ),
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
			<input type="text" name="industry" required placeholder="e.g. hospitality, private club, tourism" autocomplete="organization-title" />
		</label>
		<label>
			<?php esc_html_e( 'Specific service or business', 'waj-portfolio' ); ?>
			<input type="text" name="service" required placeholder="e.g. boutique hotel stays, membership inquiries, tour bookings" />
		</label>
		<button type="submit"><?php esc_html_e( 'Send me the tips', 'waj-portfolio' ); ?></button>
		<p class="waj-form-status" role="status" aria-live="polite" hidden></p>
		<p class="waj-form-note"><?php esc_html_e( 'Submissions sync into SureContact (Booking Inquiries) and email you directly.', 'waj-portfolio' ); ?></p>
	</form>
	<?php
}

/**
 * Optional SureContact hosted embed URL. Empty by default — hosted /f/ URLs currently 404;
 * use Customizer shortcode or filter when SureContact returns a working share link.
 */
function waj_portfolio_surecontact_contact_embed_url(): string {
	/**
	 * Filter the SureContact contact / booking form embed URL.
	 *
	 * @param string $url Embed URL (empty disables iframe).
	 */
	return (string) apply_filters( 'waj_portfolio_surecontact_contact_embed_url', '' );
}

/**
 * Render contact form markup (shortcode, SureContact iframe, or multi-step booking form).
 */
function waj_portfolio_render_contact_form(): void {
	$shortcode = trim( (string) get_theme_mod( 'waj_portfolio_contact_shortcode', '' ) );
	if ( $shortcode !== '' ) {
		echo '<div class="waj-contact-form alignwide waj-form-embed">';
		echo do_shortcode( $shortcode );
		echo '</div>';
		return;
	}

	$embed_url = trim( waj_portfolio_surecontact_contact_embed_url() );
	if ( $embed_url !== '' ) {
		?>
		<div class="waj-contact-form alignwide waj-form-embed waj-form-embed--surecontact">
			<iframe
				class="waj-surecontact-embed"
				src="<?php echo esc_url( $embed_url ); ?>"
				title="<?php echo esc_attr__( 'Book a call', 'waj-portfolio' ); ?>"
				loading="lazy"
				referrerpolicy="no-referrer-when-downgrade"
			></iframe>
			<p class="waj-form-note">
				<?php esc_html_e( 'Prefer email?', 'waj-portfolio' ); ?>
				<a href="mailto:hello@williamantwinejohnson.com">hello@williamantwinejohnson.com</a>
			</p>
		</div>
		<?php
		return;
	}

	$action = esc_url( admin_url( 'admin-ajax.php' ) );
	$nonce  = wp_create_nonce( 'waj_portfolio_form' );
	?>
	<form
		class="waj-contact-form alignwide waj-booking-form"
		method="post"
		action="<?php echo $action; ?>"
		data-waj-form="contact"
		data-waj-multistep="1"
		novalidate
	>
		<input type="hidden" name="action" value="waj_portfolio_submit" />
		<input type="hidden" name="form_type" value="contact" />
		<input type="hidden" name="waj_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
		<input type="hidden" name="waj_redirect" value="<?php echo esc_url( function_exists( 'waj_portfolio_thank_you_url' ) ? waj_portfolio_thank_you_url() : home_url( '/thank-you/' ) ); ?>" />
		<p class="waj-hp" aria-hidden="true">
			<label>
				<?php esc_html_e( 'Leave blank', 'waj-portfolio' ); ?>
				<input type="text" name="waj_website" value="" tabindex="-1" autocomplete="off" />
			</label>
		</p>

		<p class="waj-step-progress" aria-live="polite">
			<span class="waj-step-progress__label"><?php esc_html_e( 'Step', 'waj-portfolio' ); ?></span>
			<span data-waj-step-current>1</span> / <span data-waj-step-total>3</span>
		</p>

		<fieldset class="waj-step is-active" data-waj-step="1">
			<legend><?php esc_html_e( 'About you', 'waj-portfolio' ); ?></legend>
			<label>
				<?php esc_html_e( 'First name', 'waj-portfolio' ); ?>
				<input type="text" name="first_name" required autocomplete="given-name" placeholder="<?php echo esc_attr__( 'First name', 'waj-portfolio' ); ?>" />
			</label>
			<label>
				<?php esc_html_e( 'Last name', 'waj-portfolio' ); ?>
				<input type="text" name="last_name" required autocomplete="family-name" placeholder="<?php echo esc_attr__( 'Last name', 'waj-portfolio' ); ?>" />
			</label>
			<label>
				<?php esc_html_e( 'Work email', 'waj-portfolio' ); ?>
				<input type="email" name="email" required autocomplete="email" placeholder="you@company.com" />
			</label>
			<label>
				<?php esc_html_e( 'Phone', 'waj-portfolio' ); ?>
				<input type="tel" name="phone" autocomplete="tel" placeholder="+1…" />
			</label>
		</fieldset>

		<fieldset class="waj-step" data-waj-step="2" hidden>
			<legend><?php esc_html_e( 'What you need', 'waj-portfolio' ); ?></legend>
			<label>
				<?php esc_html_e( 'Company or project', 'waj-portfolio' ); ?>
				<input type="text" name="company" autocomplete="organization" placeholder="<?php echo esc_attr__( 'Company or project', 'waj-portfolio' ); ?>" />
			</label>
			<label>
				<?php esc_html_e( 'What do you need help with?', 'waj-portfolio' ); ?>
				<select name="service_interest" required>
					<option value=""><?php esc_html_e( 'Select one…', 'waj-portfolio' ); ?></option>
					<option value="Landing page optimization"><?php esc_html_e( 'Landing page optimization', 'waj-portfolio' ); ?></option>
					<option value="Lead generation"><?php esc_html_e( 'Lead generation', 'waj-portfolio' ); ?></option>
					<option value="WordPress / block themes"><?php esc_html_e( 'WordPress / block themes', 'waj-portfolio' ); ?></option>
					<option value="SureContact setup"><?php esc_html_e( 'SureContact setup', 'waj-portfolio' ); ?></option>
					<option value="Paid ads (Google / YouTube / X)"><?php esc_html_e( 'Paid ads (Google / YouTube / X)', 'waj-portfolio' ); ?></option>
					<option value="Other / not sure"><?php esc_html_e( 'Other / not sure', 'waj-portfolio' ); ?></option>
				</select>
			</label>
			<label>
				<?php esc_html_e( 'Project timeline', 'waj-portfolio' ); ?>
				<select name="project_timeline" required>
					<option value=""><?php esc_html_e( 'Select one…', 'waj-portfolio' ); ?></option>
					<option value="ASAP (this week)"><?php esc_html_e( 'ASAP (this week)', 'waj-portfolio' ); ?></option>
					<option value="Within 2 weeks"><?php esc_html_e( 'Within 2 weeks', 'waj-portfolio' ); ?></option>
					<option value="This month"><?php esc_html_e( 'This month', 'waj-portfolio' ); ?></option>
					<option value="Just exploring"><?php esc_html_e( 'Just exploring', 'waj-portfolio' ); ?></option>
				</select>
			</label>
			<label>
				<?php esc_html_e( 'Anything else I should know?', 'waj-portfolio' ); ?>
				<textarea name="message" placeholder="<?php echo esc_attr__( 'Goals, links, constraints…', 'waj-portfolio' ); ?>"></textarea>
			</label>
		</fieldset>

		<fieldset class="waj-step" data-waj-step="3" hidden>
			<legend><?php esc_html_e( 'Schedule preferences', 'waj-portfolio' ); ?></legend>
			<label>
				<?php esc_html_e( 'Preferred meeting window', 'waj-portfolio' ); ?>
				<select name="preferred_meeting_window" required>
					<option value=""><?php esc_html_e( 'Select one…', 'waj-portfolio' ); ?></option>
					<option value="Morning (before noon)"><?php esc_html_e( 'Morning (before noon)', 'waj-portfolio' ); ?></option>
					<option value="Afternoon"><?php esc_html_e( 'Afternoon', 'waj-portfolio' ); ?></option>
					<option value="Evening"><?php esc_html_e( 'Evening', 'waj-portfolio' ); ?></option>
					<option value="Flexible / anytime"><?php esc_html_e( 'Flexible / anytime', 'waj-portfolio' ); ?></option>
				</select>
			</label>
			<label>
				<?php esc_html_e( 'Preferred date (optional)', 'waj-portfolio' ); ?>
				<input type="date" name="preferred_date" />
			</label>
			<label class="waj-check">
				<input type="checkbox" name="consent" value="1" required />
				<span><?php esc_html_e( 'I agree to be contacted about this booking request.', 'waj-portfolio' ); ?></span>
			</label>
		</fieldset>

		<div class="waj-step-actions">
			<button type="button" class="waj-step-back" data-waj-step-back hidden><?php esc_html_e( 'Back', 'waj-portfolio' ); ?></button>
			<button type="button" class="waj-step-next" data-waj-step-next><?php esc_html_e( 'Continue', 'waj-portfolio' ); ?></button>
			<button type="submit" data-waj-step-submit hidden><?php esc_html_e( 'Request a call', 'waj-portfolio' ); ?></button>
		</div>
		<p class="waj-form-status" role="status" aria-live="polite" hidden></p>
		<p class="waj-form-note">
			<?php esc_html_e( 'Prefer email?', 'waj-portfolio' ); ?>
			<a href="mailto:hello@williamantwinejohnson.com">hello@williamantwinejohnson.com</a>
		</p>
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
			$payload = array( 'message' => $message );
			if ( $ok && $redirect !== '' ) {
				$payload['redirect'] = $redirect;
			}
			if ( $ok ) {
				wp_send_json_success( $payload );
			}
			wp_send_json_error( array( 'message' => $message ), 400 );
		}

		$target = $redirect !== '' ? $redirect : home_url( '/' );
		// Booking thank-you page already shows confirmation — skip flash query args.
		if ( $ok && $redirect !== '' && function_exists( 'waj_portfolio_thank_you_url' ) && untrailingslashit( $redirect ) === untrailingslashit( waj_portfolio_thank_you_url() ) ) {
			wp_safe_redirect( $redirect );
			exit;
		}
		$flag = $ok ? 'waj_ok' : 'waj_err';
		$url  = add_query_arg(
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
	if ( ! in_array( $form_type, array( 'newsletter', 'contact', 'intake' ), true ) ) {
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
	} elseif ( 'intake' === $form_type ) {
		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['first_name'] ) ) : '';
		$company    = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['company'] ) ) : '';
		$service    = isset( $_POST['service_interest'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['service_interest'] ) ) : '';
		$stall      = isset( $_POST['traffic_stall'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['traffic_stall'] ) ) : '';
		$week       = isset( $_POST['strong_week'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['strong_week'] ) ) : '';
		$priority   = isset( $_POST['meet_priority'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['meet_priority'] ) ) : '';

		if ( $stall === '' || $week === '' || $priority === '' ) {
			$respond( false, __( 'Please answer all three questions.', 'waj-portfolio' ), esc_url_raw( (string) ( $_POST['waj_redirect'] ?? home_url( '/thank-you/' ) ) ) );
		}

		$payload['first_name']       = $first_name;
		$payload['name']             = $first_name;
		$payload['company']          = $company;
		$payload['service_interest'] = $service;
		$payload['traffic_stall']    = $stall;
		$payload['strong_week']      = $week;
		$payload['meet_priority']    = $priority;

		$subject = sprintf(
			/* translators: %s: email or name */
			__( '[WAJ Intake] Questionnaire from %s', 'waj-portfolio' ),
			$first_name !== '' ? $first_name : $email
		);
		$body = "Thank-you questionnaire\n\n"
			. "Name: {$first_name}\n"
			. "Email: {$email}\n"
			. "Company: {$company}\n"
			. "Service interest: {$service}\n"
			. "Traffic stall: {$stall}\n"
			. "Meet priority: {$priority}\n\n"
			. "Strong week:\n{$week}\n\n"
			. 'Site: ' . home_url( '/' ) . "\n";

		$ok_msg = __( 'Answers saved — thanks.', 'waj-portfolio' );
	} else {
		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['first_name'] ) ) : '';
		$last_name  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['last_name'] ) ) : '';
		$name       = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name'] ) ) : '';
		if ( $name === '' ) {
			$name = trim( $first_name . ' ' . $last_name );
		}
		$company   = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['company'] ) ) : '';
		$phone     = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['phone'] ) ) : '';
		$message   = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['message'] ) ) : '';
		$service   = isset( $_POST['service_interest'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['service_interest'] ) ) : '';
		$timeline  = isset( $_POST['project_timeline'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['project_timeline'] ) ) : '';
		$window    = isset( $_POST['preferred_meeting_window'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['preferred_meeting_window'] ) ) : '';
		$pref_date = isset( $_POST['preferred_date'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['preferred_date'] ) ) : '';
		$consent   = ! empty( $_POST['consent'] );

		if ( $name === '' || $service === '' || $timeline === '' || $window === '' || ! $consent ) {
			$respond( false, __( 'Please complete all required booking fields.', 'waj-portfolio' ), esc_url_raw( (string) ( $_POST['waj_redirect'] ?? home_url( '/#contact' ) ) ) );
		}

		$payload['name']                     = $name;
		$payload['first_name']               = $first_name !== '' ? $first_name : $name;
		$payload['last_name']                = $last_name;
		$payload['company']                  = $company;
		$payload['phone']                    = $phone;
		$payload['message']                  = $message;
		$payload['service_interest']         = $service;
		$payload['project_timeline']         = $timeline;
		$payload['preferred_meeting_window'] = $window;
		$payload['preferred_date']           = $pref_date;
		$payload['consent']                  = true;

		$subject = sprintf(
			/* translators: %s: sender name */
			__( '[WAJ Booking] Call request from %s', 'waj-portfolio' ),
			$name
		);
		$body = "New booking request\n\n"
			. "Name: {$name}\n"
			. "Email: {$email}\n"
			. "Phone: {$phone}\n"
			. "Company / project: {$company}\n"
			. "Help with: {$service}\n"
			. "Timeline: {$timeline}\n"
			. "Meeting window: {$window}\n"
			. "Preferred date: {$pref_date}\n\n"
			. "Notes:\n{$message}\n\n"
			. 'Site: ' . home_url( '/' ) . "\n";

		$ok_msg = __( 'Request received — next, book your Google Meet.', 'waj-portfolio' );
	}

	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . $email,
	);

	$stored = waj_portfolio_store_lead( $payload, $subject, $body );
	$mailed = wp_mail( waj_portfolio_form_recipient(), $subject, $body, $headers );
	$hooked = waj_portfolio_forward_webhook( $payload );
	$synced = false;
	if ( 'contact' === $form_type ) {
		$synced = waj_portfolio_sync_booking_to_surecontact( $payload );
	} elseif ( 'newsletter' === $form_type ) {
		$synced = waj_portfolio_sync_newsletter_to_surecontact( $payload );
	} elseif ( 'intake' === $form_type ) {
		$synced = waj_portfolio_sync_intake_to_surecontact( $payload );
	}
	$redirect = isset( $_POST['waj_redirect'] ) ? esc_url_raw( wp_unslash( (string) $_POST['waj_redirect'] ) ) : home_url( '/' );
	if ( 'contact' === $form_type && function_exists( 'waj_portfolio_thank_you_url' ) ) {
		$redirect = add_query_arg(
			array_filter(
				array(
					'first'   => (string) ( $payload['first_name'] ?? '' ),
					'company' => (string) ( $payload['company'] ?? '' ),
					'service' => (string) ( $payload['service_interest'] ?? '' ),
					'email'   => (string) ( $payload['email'] ?? '' ),
				)
			),
			waj_portfolio_thank_you_url()
		);
	}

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
		( $stored || $mailed || $hooked || $synced ),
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
 * Booking Inquiries list UUID (SureContact).
 */
function waj_portfolio_surecontact_booking_list_uuid(): string {
	return 'b82421b3-07b6-4e88-b98b-cc5633373593';
}

/**
 * Upsert a booking lead into SureContact via the connected WordPress plugin.
 *
 * @param array<string, mixed> $payload Submission data.
 */
function waj_portfolio_sync_booking_to_surecontact( array $payload ): bool {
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
				'4c4a2a20-bd96-423a-96b0-b7f410d76d71' => (string) ( $payload['project_timeline'] ?? '' ),
				'1708b5d7-df2c-4683-9fcf-c09968e3d8ee' => (string) ( $payload['preferred_meeting_window'] ?? '' ),
				'28aa64c9-e20d-4dd1-a64d-70de50a02066' => (string) ( $payload['company'] ?? '' ),
			)
		),
		'tag_uuids'      => array( '81e482c9-8ecc-4f3b-9600-8b6b5bd105bb' ),
		'list_uuids'     => array( waj_portfolio_surecontact_booking_list_uuid() ),
		'metadata'       => array(
			'source'         => 'waj_portfolio_booking_form',
			'preferred_date' => (string) ( $payload['preferred_date'] ?? '' ),
			'message'        => (string) ( $payload['message'] ?? '' ),
			'page_url'       => home_url( '/#contact' ),
		),
	);

	try {
		$service = new \SureContact\Contact_Service();
		$result  = $service->create_contact( $contact_data, 0, array( 'source' => 'waj_portfolio' ) );
	} catch ( \Throwable $e ) {
		return false;
	}

	return ! is_wp_error( $result );
}

/**
 * Upsert thank-you questionnaire answers onto the SureContact lead.
 *
 * @param array<string, mixed> $payload Intake payload.
 */
function waj_portfolio_sync_intake_to_surecontact( array $payload ): bool {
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
			'company'    => (string) ( $payload['company'] ?? '' ),
		),
		'custom_fields'  => array_filter(
			array(
				'f0feb054-bc48-479a-88aa-84f6d2d894d2' => (string) ( $payload['service_interest'] ?? '' ),
				'1708b5d7-df2c-4683-9fcf-c09968e3d8ee' => (string) ( $payload['meet_priority'] ?? '' ),
				'28aa64c9-e20d-4dd1-a64d-70de50a02066' => (string) ( $payload['company'] ?? '' ),
			)
		),
		'tag_uuids'      => array( '81e482c9-8ecc-4f3b-9600-8b6b5bd105bb' ),
		'list_uuids'     => array( waj_portfolio_surecontact_booking_list_uuid() ),
		'metadata'       => array(
			'source'        => 'waj_portfolio_thanks_intake',
			'traffic_stall' => (string) ( $payload['traffic_stall'] ?? '' ),
			'strong_week'   => (string) ( $payload['strong_week'] ?? '' ),
			'meet_priority' => (string) ( $payload['meet_priority'] ?? '' ),
			'page_url'      => home_url( '/thank-you/' ),
		),
	);

	try {
		$service = new \SureContact\Contact_Service();
		$result  = $service->create_contact( $contact_data, 0, array( 'source' => 'waj_portfolio' ) );
	} catch ( \Throwable $e ) {
		return false;
	}

	return ! is_wp_error( $result );
}

/**
 * Upsert a newsletter tip request into SureContact (Booking Inquiries list).
 *
 * @param array<string, mixed> $payload Submission data.
 */
function waj_portfolio_sync_newsletter_to_surecontact( array $payload ): bool {
	if ( ! class_exists( '\SureContact\Contact_Service' ) ) {
		return false;
	}

	$email = (string) ( $payload['email'] ?? '' );
	if ( ! is_email( $email ) ) {
		return false;
	}

	$industry = (string) ( $payload['industry'] ?? '' );
	$service  = (string) ( $payload['service'] ?? '' );

	$contact_data = array(
		'primary_fields' => array(
			'email'   => $email,
			'company' => $service,
		),
		'custom_fields'  => array_filter(
			array(
				'0c4d2a1d-9b90-4e7c-89d4-b4eb04b7eda6' => $industry,
				'fd4f11b5-2f50-4609-acb3-7d8fd143d414' => $service,
			)
		),
		'tag_uuids'      => array( 'a6203d3a-3259-4bb7-a908-1940d2bdbb75' ), // Newsletter Tip Request.
		'list_uuids'     => array( waj_portfolio_surecontact_booking_list_uuid() ),
		'metadata'       => array(
			'source'   => 'waj_portfolio_newsletter_form',
			'industry' => $industry,
			'service'  => $service,
			'page_url' => home_url( '/#newsletter' ),
		),
	);

	try {
		$service = new \SureContact\Contact_Service();
		$result  = $service->create_contact( $contact_data, 0, array( 'source' => 'waj_portfolio' ) );
	} catch ( \Throwable $e ) {
		return false;
	}

	return ! is_wp_error( $result );
}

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
