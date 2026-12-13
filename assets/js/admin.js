/**
 * Kommercely Clinical Trials Sync settings page.
 */
( function () {
	'use strict';

	var config = window.kctsAdmin || {};

	/**
	 * Sends a POST request to admin-ajax.php.
	 *
	 * @param {string} action Ajax action name.
	 * @param {Object} fields Extra form fields.
	 * @return {Promise<Object>} Parsed JSON response.
	 */
	function request( action, fields ) {
		var body = new window.FormData();

		body.append( 'action', action );
		body.append( 'nonce', config.nonce );

		Object.keys( fields || {} ).forEach( function ( key ) {
			body.append( key, fields[ key ] );
		} );

		return window
			.fetch( config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: body,
			} )
			.then( function ( response ) {
				return response.json();
			} );
	}

	/**
	 * Shows a result message with an optional list of items.
	 *
	 * @param {Element}  target  Element to write into.
	 * @param {string}   message Message text.
	 * @param {string}   type    One of success, warning, error or info.
	 * @param {string[]} items   Optional list entries.
	 */
	function showResult( target, message, type, items ) {
		var notice = document.createElement( 'div' );
		var paragraph = document.createElement( 'p' );

		notice.className = 'notice inline notice-' + type;
		paragraph.textContent = message;
		notice.appendChild( paragraph );

		if ( items && items.length ) {
			var list = document.createElement( 'ul' );

			items.forEach( function ( item ) {
				var entry = document.createElement( 'li' );

				entry.textContent = item;
				list.appendChild( entry );
			} );

			notice.appendChild( list );
		}

		target.textContent = '';
		target.appendChild( notice );
	}

	/**
	 * Returns the element holding the current source value.
	 *
	 * @return {Element|null} Text field or trial ID box.
	 */
	function valueField() {
		var type = document.getElementById( 'kcts-source-type' );

		return document.getElementById( type && 'ids' === type.value ? 'kcts-source-ids' : 'kcts-source-value' );
	}

	/**
	 * Shows the fields that fit the chosen source type.
	 */
	function updateSourceFields() {
		var type = document.getElementById( 'kcts-source-type' );
		var registry = document.getElementById( 'kcts-registry' );
		var text = document.getElementById( 'kcts-source-value' );
		var ids = document.getElementById( 'kcts-source-ids' );
		var help = document.getElementById( 'kcts-source-help' );
		var location = document.getElementById( 'kcts-location-row' );
		var isIds;

		if ( ! type || ! text || ! ids ) {
			return;
		}

		isIds = 'ids' === type.value;

		// Only the visible field is submitted.
		text.hidden = isIds;
		text.disabled = isIds;
		ids.hidden = ! isIds;
		ids.disabled = ! isIds;

		if ( location ) {
			location.hidden = isIds;
		}

		if ( help && registry && config.help && config.help[ registry.value ] ) {
			help.textContent = config.help[ registry.value ][ type.value ] || '';
		}
	}

	/**
	 * Previews the trials matching the source typed into the form.
	 *
	 * @param {Event} event Click event.
	 */
	function testSource( event ) {
		var button = event.currentTarget;
		var target = document.getElementById( 'kcts-test-result' );
		var field = valueField();
		var statuses = [];

		document
			.querySelectorAll( '#kcts-form-source input[type="checkbox"]:checked' )
			.forEach( function ( box ) {
				statuses.push( box.value );
			} );

		button.disabled = true;
		showResult( target, config.i18n.testing, 'info' );

		request( 'kcts_test', {
			registry: document.getElementById( 'kcts-registry' ).value,
			type: document.getElementById( 'kcts-source-type' ).value,
			value: field ? field.value : '',
			location: document.getElementById( 'kcts-source-location' ).value,
			statuses: statuses.join( ',' ),
			max: document.getElementById( 'kcts-max-trials' ).value,
		} )
			.then( function ( response ) {
				var data = response.data || {};

				showResult( target, data.message || config.i18n.error, response.success ? data.type || 'success' : 'error', data.titles );
			} )
			.catch( function () {
				showResult( target, config.i18n.error, 'error' );
			} )
			.then( function () {
				button.disabled = false;
			} );
	}

	/**
	 * Reloads the sync status table so "Last sync" shows the run that just ended.
	 */
	function refreshStatus() {
		var table = document.querySelector( '.kcts-status' );

		if ( ! table ) {
			return;
		}

		window
			.fetch( window.location.href, { credentials: 'same-origin' } )
			.then( function ( response ) {
				return response.text();
			} )
			.then( function ( html ) {
				var fresh = new window.DOMParser().parseFromString( html, 'text/html' ).querySelector( '.kcts-status' );

				if ( fresh ) {
					table.replaceWith( fresh );
				}
			} )
			.catch( function () {} );
	}

	/**
	 * Runs sync passes until every source is complete.
	 *
	 * @param {Element} button    Sync button.
	 * @param {Element} target    Result element.
	 * @param {number}  remaining Passes left before giving up.
	 */
	function runSync( button, target, remaining ) {
		request( 'kcts_run', {} )
			.then( function ( response ) {
				var data = response.data || {};

				if ( response.success && false === data.complete && remaining > 0 ) {
					showResult( target, data.message, 'info' );
					runSync( button, target, remaining - 1 );
					return;
				}

				showResult( target, data.message || config.i18n.error, response.success ? 'success' : 'error' );
				button.disabled = false;
				refreshStatus();
			} )
			.catch( function () {
				showResult( target, config.i18n.error, 'error' );
				button.disabled = false;
			} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var type = document.getElementById( 'kcts-source-type' );
		var registry = document.getElementById( 'kcts-registry' );
		var test = document.getElementById( 'kcts-test' );
		var run = document.getElementById( 'kcts-run' );

		if ( type ) {
			type.addEventListener( 'change', updateSourceFields );
		}

		if ( registry ) {
			registry.addEventListener( 'change', updateSourceFields );
		}

		if ( test ) {
			test.addEventListener( 'click', testSource );
		}

		if ( run ) {
			run.addEventListener( 'click', function () {
				var target = document.getElementById( 'kcts-run-result' );

				run.disabled = true;
				showResult( target, config.i18n.syncing, 'info' );
				runSync( run, target, 60 );
			} );
		}
	} );
} )();
