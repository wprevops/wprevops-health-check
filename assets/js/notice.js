/**
 * WPRevOps Health Check: remember when the activation notice is dismissed.
 *
 * @package WPRevOps\HealthCheck
 */

/* global wp, wprhcNotice */
( function () {
	'use strict';

	if ( ! window.wp || ! wp.apiFetch || ! window.wprhcNotice ) {
		return;
	}

	document.addEventListener( 'click', function ( event ) {
		if ( event.target.closest( '#wprhc-activation-notice .notice-dismiss' ) ) {
			wp.apiFetch( { path: window.wprhcNotice.path, method: 'POST' } ).catch( function () {} );
		}
	} );
}() );
