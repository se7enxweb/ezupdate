<?php
/**
 * PHPUnit bootstrap for the ezupdate unit tests: loads the plain PHP classes under test from this checkout. Nothing
 * of Exponential is booted (no database, no INI, no session).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

date_default_timezone_set( 'UTC' );
require_once dirname( __DIR__ ) . '/classes/ezupdatesnapshot.php';
