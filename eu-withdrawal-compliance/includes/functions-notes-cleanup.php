<?php
/**
 * Clean-up of the order notes written up to 2.4.2 (CVE-2026-136900), in the background.
 *
 * Up to 2.4.2 the "request received" note carried the customer's details raw,
 * and the status note the admin comment, both from sanitize_textarea_field().
 * That sanitiser leaves exactly one shape that kses turns into a tag: a "<"
 * followed by whitespace, which strip_tags() reads as text and wp_kses_split2()
 * accepts as the start of an element (wp-includes/kses.php:1469 in 7.1.5).
 * WooCommerce prints notes through wp_kses_post(), so on a shop that received
 * such a request, "< div ...>" became a real element on the order screen.
 *
 * From 2.4.3 to 2.4.5 the pass over the notes ran inside the request that
 * updated the plugin, on `init`, and stored the new version only when it ended.
 * On a shop with millions of rows in the comments table that request took
 * minutes, and every request arriving meanwhile started its own pass from the
 * first comment, until no PHP worker was left (reported from a shop with 4.55
 * million rows). From 2.4.6 updating and activating only queue the pass, and it
 * runs here:
 * - in short steps on WP-Cron, never in a visitor's request: each step works for
 *   a few seconds, stores how far it got and schedules the next one;
 * - each query reads at most a fixed number of comments by ID, whatever their
 *   type, so neither a table full of other comments nor a gap in the IDs makes
 *   one query read more than that;
 * - behind a lock, so only one worker runs it at a time;
 * - with a watcher every hour that schedules the next step again if the event
 *   got lost (the cron option is one row that concurrent requests overwrite),
 *   and a check on every request, free of queries, that schedules both again if
 *   the watcher got lost too;
 * - and from WP-CLI in one go: `wp eu-withdrawal clean-order-notes`.
 *
 * A pass that gives up (24 failed attempts, a step that dies every time counted
 * among them) says so in the dashboard, with a button to start it again, as most
 * shops have no WP-CLI.
 *
 * Every order note is checked, not only those of a request that still exists:
 * deleting the request, by hand or through the personal data eraser, removes
 * the link but leaves the note on the order. Only that "<" is encoded, so the
 * note reads the same (in a note too long to grow it becomes a "[" instead),
 * any real HTML in it is left alone, and running this again changes nothing.
 *
 * @package AyudaWP_EU_Withdrawal
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Comments read by each query of the clean-up.
 *
 * Only order notes with a "<" come back with their text: for any other comment
 * the query returns its ID alone, so the memory a batch takes depends on the
 * notes that need a look, not on the size of the table.
 */
define( 'AYUDAWP_EUW_NOTES_BATCH', 1000 );

/**
 * Longest note, in bytes, that comes back inside the batch query.
 *
 * A longer one is read on its own, so a batch holds at most a thousand times
 * this, about 8 MB, and not a thousand notes of up to 64 KB.
 */
define( 'AYUDAWP_EUW_NOTES_INLINE_BYTES', 8192 );

/**
 * Seconds a WP-Cron step works before it stores its place and hands over.
 */
define( 'AYUDAWP_EUW_NOTES_STEP_SECONDS', 5 );

/**
 * Seconds the lock outlives a worker that died without releasing it.
 *
 * A WP-Cron step lasts a few seconds; WP-CLI renews the lock while it works.
 */
define( 'AYUDAWP_EUW_NOTES_LOCK_TTL', 10 * MINUTE_IN_SECONDS );

/**
 * Attempts after a failed pass before giving up, one an hour, as up to 2.4.5.
 */
define( 'AYUDAWP_EUW_NOTES_MAX_ATTEMPTS', 24 );

/**
 * Autoloaded flag: '1' while a pass is pending, 'failed' when it gave up, '0'
 * otherwise.
 *
 * Read on every request by ayudawp_euw_keep_notes_cleanup_alive(), and on admin
 * screens by ayudawp_euw_render_notes_cleanup_notice(), so it always exists and
 * is autoloaded: it costs no query. The state itself stays out of the autoload,
 * as workers read it fresh from the database.
 */
define( 'AYUDAWP_EUW_NOTES_PENDING_FLAG', 'ayudawp_euw_notes_cleanup_pending' );

/**
 * Neutralise the "< tag" sequences of one note and write it back.
 *
 * @param int    $comment_id ID of the note.
 * @param string $content    Its text, as read from the database.
 * @return int|false 1 when the note was rewritten, 0 when it had nothing to
 *                   change, false when it could not be written.
 */
function ayudawp_euw_escape_stored_note( $comment_id, $content ) {

	global $wpdb;

	// "&lt;" first, which reads as typed. It adds three bytes per "<", and
	// comment_content is a TEXT column (65535 bytes): when the note no longer
	// fits, wpdb writes nothing and returns false (wpdb::process_fields(),
	// wp-includes/class-wpdb.php:2828-2855 in 7.1.5). The details had no length
	// limit, so a note typed just under it would stay as it was for good. "["
	// takes the place of the "<" byte for byte, so it always fits, and it opens
	// no tag.
	foreach ( array( '&lt;', '[' ) as $replacement ) {

		$escaped = preg_replace( '/<(?=\s)/', $replacement, $content );

		if ( null === $escaped ) {
			return false;
		}

		if ( $escaped === $content ) {
			return 0;
		}

		$updated = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct write so no comment filter re-parses the note; cache cleared right after.
			$wpdb->comments,
			array( 'comment_content' => $escaped ),
			array( 'comment_ID' => $comment_id ),
			array( '%s' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			continue;
		}

		if ( $updated ) {
			clean_comment_cache( $comment_id );
			return 1;
		}

		// Matched and left as it was: somebody else wrote the same text first.
		return 0;
	}

	return false;
}

/**
 * Whether the last query of the clean-up ran and did not fail.
 *
 * A failed query comes back as an empty result and not as null, because query()
 * empties last_result and last_error before it runs (wp-includes/class-wpdb.php
 * :2269 in 7.2), so the error is the only thing that tells a failure from the end
 * of the table. And with the connection not ready, query() returns before that
 * (:2247-2249): last_error is still the one of the query before, often empty, and
 * last_result still holds whatever ran before, an UPDATE's empty one included,
 * which read as the end of the table and closed the pass with notes unchecked.
 *
 * @return bool
 */
function ayudawp_euw_notes_query_ran() {

	global $wpdb;

	return ! empty( $wpdb->ready ) && '' === $wpdb->last_error;
}

/**
 * Check the comments that follow one ID, a batch of them.
 *
 * @param int $after_id Last comment ID already checked.
 * @return array|false `last` (ID of the last comment read), `read` (comments
 *                     read), `rewritten` and `unwritten` (notes); false when
 *                     the query failed.
 */
function ayudawp_euw_escape_notes_batch( $after_id ) {

	global $wpdb;

	$after_id = absint( $after_id );

	// Every comment counts toward the limit, so the rows a query reads are
	// bounded; only the order notes with a "<" bring their text along, and of
	// those only the short ones: a longer note comes back as an empty string and
	// is read on its own below (a note with a "<" is never empty).
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- background scan over a core table, in batches by ID; no API lists notes across orders, and caches are cleared per note.
		$wpdb->prepare(
			"SELECT comment_ID, CASE WHEN comment_type = %s AND comment_content LIKE %s THEN CASE WHEN LENGTH(comment_content) <= %d THEN comment_content ELSE '' END ELSE NULL END AS note FROM {$wpdb->comments} WHERE comment_ID > %d ORDER BY comment_ID ASC LIMIT %d",
			'order_note',
			'%' . $wpdb->esc_like( '<' ) . '%',
			AYUDAWP_EUW_NOTES_INLINE_BYTES,
			$after_id,
			AYUDAWP_EUW_NOTES_BATCH
		)
	);

	if ( ! ayudawp_euw_notes_query_ran() || ! is_array( $rows ) ) {
		return false;
	}

	$result = array(
		'last'      => $after_id,
		'read'      => 0,
		'rewritten' => 0,
		'unwritten' => 0,
	);

	foreach ( $rows as $row ) {

		// Rows this query did not produce: with the connection not ready, query()
		// returns before emptying last_result (class-wpdb.php:2215), which still
		// holds whatever ran before. A row that does not move past the last ID
		// would also repeat the same batch for ever.
		if ( ! is_object( $row ) || ! isset( $row->comment_ID ) || ! property_exists( $row, 'note' ) || (int) $row->comment_ID <= $result['last'] ) {
			return false;
		}

		$result['last'] = (int) $row->comment_ID;
		++$result['read'];

		if ( null === $row->note ) {
			continue;
		}

		$note = (string) $row->note;

		if ( '' === $note ) {

			$note = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one long note of the scan above, read on its own to bound the memory of a batch.
				$wpdb->prepare(
					"SELECT comment_content FROM {$wpdb->comments} WHERE comment_ID = %d",
					$result['last']
				)
			);

			if ( ! ayudawp_euw_notes_query_ran() ) {
				return false;
			}

			// Deleted since the batch was read.
			if ( null === $note ) {
				continue;
			}
		}

		$written = ayudawp_euw_escape_stored_note( $result['last'], (string) $note );

		if ( false === $written ) {
			++$result['unwritten'];
		} else {
			$result['rewritten'] += $written;
		}
	}

	return $result;
}

/**
 * State of the clean-up, read from the database and not from the cache.
 *
 * Another worker may have moved it since this request loaded its options. The
 * option is never autoloaded, so only the clean-up pays for reading it.
 *
 * @return array `status` (pending, done, failed, unknown when the database could
 *               not be read, or an empty string when it never ran), `cursor`
 *               (last comment ID checked), `attempt`, `unwritten` (notes of this
 *               pass that could not be written), `rewritten` (notes rewritten
 *               since it was queued) and `open` (1 while a step is at work).
 */
function ayudawp_euw_notes_cleanup_state() {

	global $wpdb;

	ayudawp_euw_notes_forget_option( 'ayudawp_euw_notes_cleanup' );

	// The error of a query that failed earlier in this request would stay in
	// last_error if get_option() answered from a cache without a query of its own.
	$wpdb->flush();

	$stored = get_option( 'ayudawp_euw_notes_cleanup', array() );
	$state  = array(
		'status'    => '',
		'cursor'    => 0,
		'attempt'   => 0,
		'unwritten' => 0,
		'rewritten' => 0,
		'open'      => 0,
	);

	// get_option() gives its default when the query fails, the same as when the
	// option does not exist: "never ran" would make the step stop the pass and
	// remove its events.
	if ( ! ayudawp_euw_notes_query_ran() ) {
		$state['status'] = 'unknown';
		return $state;
	}

	$stored = is_array( $stored ) ? $stored : array();

	if ( isset( $stored['status'] ) && in_array( $stored['status'], array( 'pending', 'done', 'failed' ), true ) ) {
		$state['status'] = $stored['status'];
	}

	foreach ( array( 'cursor', 'attempt', 'unwritten', 'rewritten', 'open' ) as $key ) {
		if ( isset( $stored[ $key ] ) ) {
			$state[ $key ] = absint( $stored[ $key ] );
		}
	}

	return $state;
}

/**
 * Store the state of the clean-up, never autoloaded.
 *
 * @param array $state As returned by ayudawp_euw_notes_cleanup_state().
 */
function ayudawp_euw_save_notes_cleanup_state( $state ) {

	$state['updated'] = gmdate( 'Y-m-d H:i:s' );

	update_option( 'ayudawp_euw_notes_cleanup', $state, false );

	$status = isset( $state['status'] ) ? $state['status'] : '';

	ayudawp_euw_set_notes_pending_flag( 'pending' === $status, 'failed' === $status );
}

/**
 * Raise or lower the autoloaded flag that tells every request a pass is pending,
 * or the dashboard that it gave up.
 *
 * update_option() creates it autoloaded when it does not exist yet, and does
 * nothing when it already holds the value.
 *
 * @param bool $pending Whether a pass is pending.
 * @param bool $failed  Whether the pass gave up.
 */
function ayudawp_euw_set_notes_pending_flag( $pending, $failed = false ) {

	update_option( AYUDAWP_EUW_NOTES_PENDING_FLAG, $pending ? '1' : ( $failed ? 'failed' : '0' ), true );
}

/**
 * Drop what the options cache remembers about an option, so it is read again.
 *
 * @param string $name Option name.
 */
function ayudawp_euw_notes_forget_option( $name ) {

	wp_cache_delete( $name, 'options' );

	// Only this option leaves the list of options known not to exist: emptying
	// the whole list costs a query for each of the others on a persistent cache.
	$notoptions = wp_cache_get( 'notoptions', 'options' );

	if ( is_array( $notoptions ) && isset( $notoptions[ $name ] ) ) {
		unset( $notoptions[ $name ] );
		wp_cache_set( 'notoptions', $notoptions, 'options' );
	}
}

/**
 * Take the lock of the clean-up, or take over one whose worker died.
 *
 * A row of the options table whose value starts with the time it expires. Each
 * step is one SQL statement, because add_option() is not atomic: it reads the
 * option first and then writes with ON DUPLICATE KEY UPDATE
 * (wp-includes/option.php:1142 in 7.1.3), so two workers arriving within the
 * same milliseconds could both get it. Recipe of Contributor Résumé
 * (Cresume_Stats_Lock): INSERT IGNORE to take it, as core does
 * (wp-admin/includes/class-wp-upgrader.php:1065), and an UPDATE that only
 * succeeds while it still holds the expired value read, so of two workers that
 * saw it expired only one gets it.
 *
 * @return string|false Token to renew and release it with, or false when another
 *                      worker holds it.
 */
function ayudawp_euw_take_notes_lock() {

	global $wpdb;

	$now   = time();
	$token = ( $now + AYUDAWP_EUW_NOTES_LOCK_TTL ) . ':' . wp_generate_password( 12, false );

	$taken = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a lock needs one atomic statement, see the docblock.
		$wpdb->prepare(
			"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')",
			'ayudawp_euw_notes_cleanup_lock',
			$token
		)
	);

	if ( ! $taken ) {

		$held = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a lock is read where it is written, never from a cache that may be behind.
			$wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
				'ayudawp_euw_notes_cleanup_lock'
			)
		);

		// Alive, or released in between: the next attempt takes it.
		if ( null === $held || (int) $held > $now ) {
			return false;
		}

		$taken = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a lock needs one atomic statement, see the docblock.
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
				$token,
				'ayudawp_euw_notes_cleanup_lock',
				$held
			)
		);
	}

	ayudawp_euw_notes_forget_option( 'ayudawp_euw_notes_cleanup_lock' );

	return $taken ? $token : false;
}

/**
 * Push the expiry of the lock forward, if it is still this worker's.
 *
 * @param string $token Token returned by ayudawp_euw_take_notes_lock().
 * @return string|false The new token, or false when the lock is no longer this
 *                      worker's (it outlived it and somebody took it over).
 */
function ayudawp_euw_renew_notes_lock( $token ) {

	global $wpdb;

	$renewed = ( time() + AYUDAWP_EUW_NOTES_LOCK_TTL ) . ':' . wp_generate_password( 12, false );

	$changed = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a lock needs one atomic statement, see ayudawp_euw_take_notes_lock().
		$wpdb->prepare(
			"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
			$renewed,
			'ayudawp_euw_notes_cleanup_lock',
			$token
		)
	);

	ayudawp_euw_notes_forget_option( 'ayudawp_euw_notes_cleanup_lock' );

	return $changed ? $renewed : false;
}

/**
 * Release the lock, only while it still holds this worker's token.
 *
 * @param string|false $token Token returned by ayudawp_euw_take_notes_lock().
 */
function ayudawp_euw_release_notes_lock( $token ) {

	global $wpdb;

	if ( ! is_string( $token ) || '' === $token ) {
		return;
	}

	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a lock needs one atomic statement, see ayudawp_euw_take_notes_lock().
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
			'ayudawp_euw_notes_cleanup_lock',
			$token
		)
	);

	ayudawp_euw_notes_forget_option( 'ayudawp_euw_notes_cleanup_lock' );
}

/**
 * Queue a pass over the order notes, or let the one under way carry on.
 *
 * Costs one option write and two cron events, so it fits in the request that
 * updates or activates the plugin.
 *
 * @param bool $restart Start over from the first comment even if a pass is
 *                      under way (WP-CLI, --restart).
 */
function ayudawp_euw_queue_notes_cleanup( $restart = false ) {

	$state = ayudawp_euw_notes_cleanup_state();

	// A state that could not be read may hide a pass under way, and it is written
	// again from the first comment anyway: left unwritten, a site that never had
	// a pass would lose this one for good, because the step would then read no
	// state and stop. Checking notes a second time is safe; not checking them is
	// what the pass exists to avoid.
	if ( $restart || 'pending' !== $state['status'] ) {
		ayudawp_euw_save_notes_cleanup_state(
			array(
				'status'    => 'pending',
				'cursor'    => 0,
				'attempt'   => 0,
				'unwritten' => 0,
				'rewritten' => 0,
				'open'      => 0,
			)
		);
	}

	ayudawp_euw_schedule_notes_cleanup( 0 );
}

/**
 * Schedule the next step of the clean-up and the hourly watcher.
 *
 * The step is one single event that each step schedules again. The cron option
 * is a single row, and two requests that change it at the same time keep only
 * the last write, so a single event can get lost; the watcher is a recurring
 * event, which a stale copy of that row still carries, and it schedules the step
 * again while the pass is pending.
 *
 * @param int $delay Seconds from now.
 */
function ayudawp_euw_schedule_notes_cleanup( $delay ) {

	if ( ! wp_next_scheduled( 'ayudawp_euw_clean_order_notes' ) ) {
		wp_schedule_single_event( time() + absint( $delay ), 'ayudawp_euw_clean_order_notes' );
	}

	if ( ! wp_next_scheduled( 'ayudawp_euw_watch_order_notes' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'ayudawp_euw_watch_order_notes' );
	}
}

/**
 * Stop scheduling the clean-up: the pass ended, or gave up.
 */
function ayudawp_euw_unschedule_notes_cleanup() {

	wp_clear_scheduled_hook( 'ayudawp_euw_clean_order_notes' );
	wp_clear_scheduled_hook( 'ayudawp_euw_watch_order_notes' );
}

/**
 * Advance the pending pass over the order notes.
 *
 * @param int           $seconds  Seconds of work before storing the place and
 *                                stopping; 0 runs to the end.
 * @param callable|null $progress Called after each batch with the state.
 * @return string `done` (the pass ended with every note written), `more` (time
 *                ran out), `busy` (another worker holds the lock), `retry` (a
 *                query or a write failed: the next attempt is due in an hour),
 *                `failed` (it failed AYUDAWP_EUW_NOTES_MAX_ATTEMPTS times) or
 *                `idle` (no pass pending). A state the database did not give
 *                back is `retry` too, and leaves the stored one as it was.
 */
function ayudawp_euw_run_notes_cleanup( $seconds, $progress = null ) {

	$token = ayudawp_euw_take_notes_lock();

	if ( false === $token ) {
		return 'busy';
	}

	// Read once the lock is held: whoever held it before may have moved it.
	$state = ayudawp_euw_notes_cleanup_state();

	if ( 'unknown' === $state['status'] ) {
		ayudawp_euw_release_notes_lock( $token );
		return 'retry';
	}

	if ( 'pending' !== $state['status'] ) {
		// Lowered here too: with the flag up and nothing pending, every request
		// would schedule a step that only comes back idle. A pass that gave up
		// keeps it on "failed", for the dashboard notice.
		ayudawp_euw_set_notes_pending_flag( false, 'failed' === $state['status'] );
		ayudawp_euw_release_notes_lock( $token );
		return 'idle';
	}

	// A step that started and never stored its end died on the way: a fatal
	// error, the memory limit, a process killed. It counts as a failed attempt, or
	// a note that kills every step would have WP-Cron start one every hour for
	// ever. The mark is stored before any work, so the next step sees it.
	if ( $state['open'] ) {

		++$state['attempt'];

		if ( $state['attempt'] >= AYUDAWP_EUW_NOTES_MAX_ATTEMPTS ) {
			$state['status'] = 'failed';
			$state['open']   = 0;
			ayudawp_euw_save_notes_cleanup_state( $state );
			ayudawp_euw_release_notes_lock( $token );
			return 'failed';
		}
	}

	$state['open'] = 1;
	ayudawp_euw_save_notes_cleanup_state( $state );

	$start      = microtime( true );
	$saved_at   = $start;
	$renewed_at = $start;
	$outcome    = 'more';

	while ( true ) {

		$batch = ayudawp_euw_escape_notes_batch( $state['cursor'] );

		if ( false === $batch ) {
			$outcome = 'retry';
			break;
		}

		// The lock is renewed before the place is stored: a worker that outlived
		// it must not overwrite the place of the one that took it over. What it
		// rewrote in the meantime is harmless, as the pass changes nothing twice.
		// A WP-Cron step lasts seconds, but one slow batch is enough to outlive
		// the lock, so steps renew it too.
		if ( microtime( true ) - $renewed_at >= MINUTE_IN_SECONDS ) {

			$token = ayudawp_euw_renew_notes_lock( $token );

			if ( false === $token ) {
				return 'busy';
			}

			$renewed_at = microtime( true );
		}

		$state['cursor']     = $batch['last'];
		$state['rewritten'] += $batch['rewritten'];
		$state['unwritten'] += $batch['unwritten'];

		if ( $batch['read'] < AYUDAWP_EUW_NOTES_BATCH ) {
			$outcome = $state['unwritten'] ? 'retry' : 'done';
			break;
		}

		$now = microtime( true );

		if ( $now - $saved_at >= 1 ) {
			ayudawp_euw_save_notes_cleanup_state( $state );
			$saved_at = $now;
		}

		if ( is_callable( $progress ) ) {
			call_user_func( $progress, $state );
		}

		if ( $seconds > 0 && $now - $start >= $seconds ) {
			break;
		}
	}

	if ( 'done' === $outcome ) {

		$state['status'] = 'done';

	} elseif ( 'retry' === $outcome ) {

		++$state['attempt'];

		if ( $state['attempt'] >= AYUDAWP_EUW_NOTES_MAX_ATTEMPTS ) {
			$state['status'] = 'failed';
			$outcome         = 'failed';
		} elseif ( false !== $batch ) {
			// A write failed somewhere in this pass ("[" always fits, so the
			// database refused it): the next attempt checks every note again.
			$state['cursor']    = 0;
			$state['unwritten'] = 0;
		}
	}

	// Same reason as the renewal in the loop: only the worker that still holds the
	// lock stores where the pass is.
	$token = ayudawp_euw_renew_notes_lock( $token );

	if ( false === $token ) {
		return 'busy';
	}

	$state['open'] = 0;

	ayudawp_euw_save_notes_cleanup_state( $state );
	ayudawp_euw_release_notes_lock( $token );

	if ( is_callable( $progress ) ) {
		call_user_func( $progress, $state );
	}

	return $outcome;
}

/**
 * WP-Cron step: work a few seconds and schedule what comes next.
 */
function ayudawp_euw_clean_order_notes_event() {

	switch ( ayudawp_euw_run_notes_cleanup( AYUDAWP_EUW_NOTES_STEP_SECONDS ) ) {

		case 'more':
			ayudawp_euw_schedule_notes_cleanup( 0 );
			break;

		case 'busy':
			ayudawp_euw_schedule_notes_cleanup( MINUTE_IN_SECONDS );
			break;

		case 'retry':
			ayudawp_euw_schedule_notes_cleanup( HOUR_IN_SECONDS );
			break;

		default:
			ayudawp_euw_unschedule_notes_cleanup();
	}
}
add_action( 'ayudawp_euw_clean_order_notes', 'ayudawp_euw_clean_order_notes_event' );

/**
 * Hourly watcher: schedule the step again if the pass is pending and nothing
 * will run it; stop itself once it is not.
 */
function ayudawp_euw_watch_order_notes_event() {

	$state = ayudawp_euw_notes_cleanup_state();

	// Not read: keep watching, the next hour may read it.
	if ( 'unknown' === $state['status'] ) {
		return;
	}

	if ( 'pending' !== $state['status'] ) {
		ayudawp_euw_unschedule_notes_cleanup();
		return;
	}

	ayudawp_euw_schedule_notes_cleanup( 0 );
}
add_action( 'ayudawp_euw_watch_order_notes', 'ayudawp_euw_watch_order_notes_event' );

/**
 * Schedule the clean-up again when a pass is pending and its events got lost.
 *
 * The cron option is one row that requests read and write whole, so a request
 * that loaded it before the pass was queued and saves it afterwards drops both
 * events at once, the step and the hourly watcher, and nothing would run the
 * pass again. This runs on every request and costs no query: the flag and the
 * cron option are both autoloaded. It only writes when the watcher is missing,
 * and on `init` after the upgrade routine (priority 100) and before core spawns
 * WP-Cron (`wp_loaded`, wp-includes/cron.php:1038 in 7.2), so the step it adds
 * can run from this same request.
 */
function ayudawp_euw_keep_notes_cleanup_alive() {

	if ( '1' !== get_option( AYUDAWP_EUW_NOTES_PENDING_FLAG ) ) {
		return;
	}

	if ( wp_next_scheduled( 'ayudawp_euw_watch_order_notes' ) ) {
		return;
	}

	ayudawp_euw_schedule_notes_cleanup( 0 );
}
add_action( 'init', 'ayudawp_euw_keep_notes_cleanup_alive', 110 );

/**
 * Retry scheduled by 2.4.4 or 2.4.5 after a failed pass: queue a new one.
 *
 * Those versions scheduled `ayudawp_euw_retry_order_notes` with the number of
 * the attempt as its argument; an event left on a site that updates to this
 * version still has to lead somewhere.
 */
function ayudawp_euw_retry_order_notes() {

	ayudawp_euw_queue_notes_cleanup();
}
add_action( 'ayudawp_euw_retry_order_notes', 'ayudawp_euw_retry_order_notes' );

/**
 * Queue the order-note clean-up only for a site that comes from before 2.4.4.
 *
 * The notes that can need it are the ones written up to 2.4.2, so a site that
 * already went through the pass has nothing left to check, and a pass over every
 * comment of a large shop does not belong in each version change. The threshold
 * is 2.4.4 and not 2.4.3 on purpose: up to 2.4.3, activating the plugin stored
 * the new version without running the pass. That happened with the "Activate"
 * link after replacing the plugin by hand or updating it while it was
 * deactivated, and after deleting it and installing it again (uninstall.php
 * removes the version and leaves the order notes). A site that reached 2.4.3
 * that way is stored as 2.4.3 and was never cleaned.
 *
 * `$from_version` is what the site had stored before this run, so it has to be
 * read before the new version is written. A site that never stored one counts as
 * old, activation included: it can be a reinstall.
 *
 * Nothing heavy runs here: the pass is queued for WP-Cron. A site that comes
 * from 2.4.4 or later only gets its pending pass scheduled again, in case it was
 * left under way (a deactivation removes the events), and the flag that
 * ayudawp_euw_keep_notes_cleanup_alive() reads.
 *
 * @param mixed $from_version Version stored before this run, or false if none.
 * @return bool Whether a new pass was queued.
 */
function ayudawp_euw_maybe_escape_stored_order_notes( $from_version ) {

	$from_version = is_string( $from_version ) ? $from_version : '';

	if ( '' !== $from_version && version_compare( $from_version, '2.4.4', '>=' ) ) {

		$state = ayudawp_euw_notes_cleanup_state();

		if ( in_array( $state['status'], array( 'pending', 'unknown' ), true ) ) {
			ayudawp_euw_schedule_notes_cleanup( 0 );
		}

		// Every version change passes here, so the flag read on every request
		// exists from the first one on, also where no pass was ever queued.
		if ( 'unknown' !== $state['status'] ) {
			ayudawp_euw_set_notes_pending_flag( 'pending' === $state['status'], 'failed' === $state['status'] );
		}

		return false;
	}

	ayudawp_euw_queue_notes_cleanup();

	return true;
}

/**
 * Dashboard notice when the clean-up gave up, with a button to start it again.
 *
 * Reads the autoloaded flag only, so it costs no query on any admin screen.
 */
function ayudawp_euw_render_notes_cleanup_notice() {

	if ( 'failed' !== get_option( AYUDAWP_EUW_NOTES_PENDING_FLAG ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	?>
	<div class="notice notice-error">
		<p>
			<strong><?php esc_html_e( 'EU Withdrawal and Legal Guarantee Compliance:', 'eu-withdrawal-compliance' ); ?></strong>
			<?php esc_html_e( 'the security clean-up of stored order notes could not finish. It neutralises markup that notes written by version 2.4.2 or earlier can carry, and a database query or write kept failing, so it stopped after several attempts. Check your database error log, then try again.', 'eu-withdrawal-compliance' ); ?>
		</p>
		<p>
			<?php
			printf(
				/* translators: %s: WP-CLI command. */
				esc_html__( 'With WP-CLI you can also run it at once: %s', 'eu-withdrawal-compliance' ),
				'<code>wp eu-withdrawal clean-order-notes --restart</code>'
			);
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ayudawp_euw_retry_notes_cleanup">
			<?php // A bare hidden input: wp_nonce_field() prints id="_wpnonce", which repeats if another form on the screen has one. ?>
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'ayudawp_euw_retry_notes_cleanup' ) ); ?>">
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Try again', 'eu-withdrawal-compliance' ); ?></button></p>
		</form>
	</div>
	<?php
}
add_action( 'admin_notices', 'ayudawp_euw_render_notes_cleanup_notice' );

/**
 * Start the clean-up again from the dashboard notice.
 *
 * Only queues the pass from the first comment; WP-Cron runs it. It touches the
 * comments of this site only, so the site's own administrator can ask for it,
 * also on a network.
 */
function ayudawp_euw_handle_retry_notes_cleanup() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'eu-withdrawal-compliance' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'ayudawp_euw_retry_notes_cleanup' );

	// Only a pass that gave up is started again: the notice shows for that state
	// alone, and a stale form (a second tab, a pass already queued) must not
	// reset the place of a pass that is under way. The flag is the autoloaded one
	// the notice reads.
	if ( 'failed' === get_option( AYUDAWP_EUW_NOTES_PENDING_FLAG ) ) {
		ayudawp_euw_queue_notes_cleanup( true );
	}

	$back = wp_get_referer();

	wp_safe_redirect( $back ? $back : admin_url() );
	exit;
}
add_action( 'admin_post_ayudawp_euw_retry_notes_cleanup', 'ayudawp_euw_handle_retry_notes_cleanup' );

if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {

	/**
	 * Commands of EU Withdrawal and Legal Guarantee Compliance.
	 */
	class AyudaWP_EUW_CLI {

		/**
		 * Neutralise the order notes written up to 2.4.2, in one go.
		 *
		 * Updating from a version older than 2.4.4 queues this pass, and WP-Cron
		 * runs it a few seconds at a time. This command runs it to the end now,
		 * carrying on from where WP-Cron left it. It waits while a WP-Cron step
		 * holds the lock.
		 *
		 * ## OPTIONS
		 *
		 * [--restart]
		 * : Start over from the first comment, even if a pass is under way.
		 *
		 * ## EXAMPLES
		 *
		 *     wp eu-withdrawal clean-order-notes
		 *
		 * @subcommand clean-order-notes
		 *
		 * @param array $args       Positional arguments (none).
		 * @param array $assoc_args Flags.
		 */
		public function clean_order_notes( $args, $assoc_args ) {

			ayudawp_euw_queue_notes_cleanup( ! empty( $assoc_args['restart'] ) );

			$shown = 0;

			$progress = function ( $state ) use ( &$shown ) {
				if ( microtime( true ) - $shown >= 5 ) {
					WP_CLI::log( sprintf( 'Checked up to comment ID %d; %d notes rewritten so far.', $state['cursor'], $state['rewritten'] ) );
					$shown = microtime( true );
				}
			};

			// A WP-Cron step holds the lock for a few seconds: wait for it.
			for ( $tries = 0; $tries < 24; $tries++ ) {

				$outcome = ayudawp_euw_run_notes_cleanup( 0, $progress );

				if ( 'busy' !== $outcome ) {
					break;
				}

				sleep( 5 );
			}

			$state = ayudawp_euw_notes_cleanup_state();

			switch ( $outcome ) {

				case 'done':
					ayudawp_euw_unschedule_notes_cleanup();
					WP_CLI::success( sprintf( 'Order notes checked up to comment ID %d; %d rewritten.', $state['cursor'], $state['rewritten'] ) );
					break;

				case 'busy':
					WP_CLI::error( 'Another process holds the clean-up, or took it over from this one. Try again in a few minutes.' );
					break;

				case 'retry':
					ayudawp_euw_schedule_notes_cleanup( HOUR_IN_SECONDS );
					WP_CLI::error( 'The clean-up stopped: a database query or write failed. WP-Cron tries again in an hour, or run this command again.' );
					break;

				case 'failed':
					ayudawp_euw_unschedule_notes_cleanup();
					WP_CLI::error( 'The clean-up failed too many times and gave up. Check the database error log, then run this command with --restart.' );
					break;

				default:
					WP_CLI::success( 'No clean-up pending.' );
			}
		}
	}

	WP_CLI::add_command( 'eu-withdrawal', 'AyudaWP_EUW_CLI' );
}
