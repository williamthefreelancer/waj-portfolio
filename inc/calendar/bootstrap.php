<?php
/**
 * WAJ Calendar + Webinar stack bootstrap.
 *
 * @package Waj_Portfolio
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/cpt.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/availability.php';
require_once __DIR__ . '/providers.php';
require_once __DIR__ . '/surecontact.php';
require_once __DIR__ . '/booking-api.php';
require_once __DIR__ . '/webinar.php';
