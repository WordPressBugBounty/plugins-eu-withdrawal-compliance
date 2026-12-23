/**
 * Status box of a withdrawal request (edit screen).
 *
 * - A comment typed while the status stays the same is not sent or saved, so
 *   the box says so before the click.
 * - Accepting a request that matched no order shows what that does and does not
 *   do, only while "Accepted" is chosen.
 * - On a request linked to a verified order, a reminder that the order is not
 *   changed shows while "Accepted" is chosen, and while "Completed" is chosen
 *   if the saved status was not "Completed" already.
 *
 * Without JavaScript the save still keeps the comment and explains it.
 */
( function () {
	'use strict';

	var select = document.getElementById( 'ayudawp_euw_status_field' );

	if ( ! select ) {
		return;
	}

	var comment     = document.getElementById( 'ayudawp_euw_status_comment' );
	var current     = select.getAttribute( 'data-current' ) || '';
	var sameWarning = document.querySelector( '.ayudawp-euw-same-status-warning' );
	var unverified  = document.querySelector( '.ayudawp-euw-unverified-accept' );
	var reminder    = document.querySelector( '.ayudawp-euw-order-reminder' );

	function update() {
		var typed = !! comment && '' !== comment.value.trim();

		if ( sameWarning ) {
			sameWarning.hidden = ! ( typed && select.value === current );
		}

		if ( unverified ) {
			unverified.hidden = 'accepted' !== select.value;
		}

		if ( reminder ) {
			reminder.hidden = ! ( 'accepted' === select.value || ( 'completed' === select.value && 'completed' !== current ) );
		}
	}

	select.addEventListener( 'change', update );

	if ( comment ) {
		comment.addEventListener( 'input', update );
	}

	update();
}() );
