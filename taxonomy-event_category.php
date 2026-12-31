<?php
/**
 * Taxonomy Template: Event Category
 *
 * Event category pages use the events archive layout (archive-events.php).
 * Without this file WordPress falls back to index.php, which includes the
 * archive template once per post. The events templates run their own main
 * loop, so the index.php loop never ends (memory exhaustion, HTTP 500).
 *
 * @package Codeweber
 */

defined( 'ABSPATH' ) || exit;

locate_template( 'archive-events.php', true );
