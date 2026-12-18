/**
 * WPRevOps Health Check: runs checks one at a time so shared hosting doesn't time out.
 *
 * @package WPRevOps\HealthCheck
 */

/* global wp, wprhcAdmin */
( function () {
	'use strict';

	if ( ! window.wp || ! wp.apiFetch || ! window.wprhcAdmin ) {
		return;
	}

	var cfg = window.wprhcAdmin;
	var running = false;

	function format( template ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return template.replace( /%(\d+\$)?[sd]/g, function ( match, position ) {
			var index = position ? parseInt( position, 10 ) - 1 : i++;
			return String( args[ index ] );
		} );
	}

	function post( path, data ) {
		return wp.apiFetch( {
			path: cfg.namespace + path,
			method: 'POST',
			data: data || {}
		} );
	}

	function setProgress( container, percent, label ) {
		var bar = container.querySelector( '.wprhc-progress__bar' );
		var fill = container.querySelector( '.wprhc-progress__bar span' );
		var text = container.querySelector( '.wprhc-progress__label' );

		percent = Math.max( 0, Math.min( 100, Math.round( percent ) ) );
		fill.style.width = percent + '%';
		bar.setAttribute( 'aria-valuenow', String( percent ) );
		text.textContent = label;
	}

	function setButtons( disabled ) {
		document.querySelectorAll( '[data-wprhc-run]' ).forEach( function ( button ) {
			button.disabled = disabled;
		} );
	}

	async function run( button ) {
		if ( running ) {
			return;
		}
		running = true;

		var container = button.closest( '[data-wprhc-runner]' ) || document;
		var progress = container.querySelector( '.wprhc-progress' );
		progress.hidden = false;
		setButtons( true );
		setProgress( progress, 2, cfg.i18n.starting );

		var data = {};
		var wporg = document.getElementById( 'wprhc-consent-wporg' );
		var email = document.getElementById( 'wprhc-consent-email' );
		if ( wporg ) {
			data.wporg_check = wporg.checked;
		}
		if ( email ) {
			data.email_enabled = email.checked;
		}

		try {
			var start = await post( '/run/start', data );
			var checks = start.checks || [];
			var total = checks.length;

			for ( var i = 0; i < total; i++ ) {
				setProgress( progress, ( i / total ) * 95 + 2, format( cfg.i18n.checking, checks[ i ].label, i + 1, total ) );
				try {
					await post( '/run/check', { id: checks[ i ].id } );
				} catch ( e ) {
					// A single failed check is reported as "Couldn't run" by the server; keep going.
				}
			}

			setProgress( progress, 98, cfg.i18n.finishing );
			await post( '/run/finish' );
			setProgress( progress, 100, cfg.i18n.finishing );
			window.location.assign( cfg.resultsUrl );
		} catch ( e ) {
			setProgress( progress, 0, cfg.i18n.error );
			setButtons( false );
			running = false;
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var runButton = event.target.closest( '[data-wprhc-run]' );
		if ( runButton ) {
			event.preventDefault();
			run( runButton );
			return;
		}

		if ( event.target.closest( '[data-wprhc-print]' ) ) {
			event.preventDefault();
			window.print();
		}
	} );

	// Expand every check so the printed / PDF report is complete.
	var openedForPrint = [];
	window.addEventListener( 'beforeprint', function () {
		document.querySelectorAll( 'details.wprhc-check:not([open])' ).forEach( function ( details ) {
			details.open = true;
			openedForPrint.push( details );
		} );
	} );
	window.addEventListener( 'afterprint', function () {
		openedForPrint.forEach( function ( details ) {
			details.open = false;
		} );
		openedForPrint = [];
	} );
}() );
