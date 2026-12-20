/**
 * Settings page behaviour:
 * - Tabs switch without reloading, so unsaved changes are kept. The Info tab hides the Reset / Save buttons.
 * - Switches with data-mtoc-toggle show their extra fields only while they are on; data-mtoc-dim greys fields out.
 * - "Select / Deselect All" for the exclude-headings checkboxes.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		/* Tabs */
		var tabs = document.querySelectorAll( '.mtoc-tabs .nav-tab' );
		var panels = document.querySelectorAll( '.mtoc-tab-panel' );
		var referer = document.querySelector( 'input[name="_wp_http_referer"]' );
		var footer = document.querySelector( '.mtoc-settings__footer' );

		function activate( name ) {
			Array.prototype.forEach.call( tabs, function ( tab ) {
				var on = tab.getAttribute( 'data-tab' ) === name;
				tab.classList.toggle( 'nav-tab-active', on );
				if ( on ) {
					tab.setAttribute( 'aria-current', 'page' );
				} else {
					tab.removeAttribute( 'aria-current' );
				}
			} );

			Array.prototype.forEach.call( panels, function ( panel ) {
				panel.hidden = panel.getAttribute( 'data-panel' ) !== name;
			} );

			// Tabs without settings (Info) do not need the Reset / Save buttons.
			if ( footer ) {
				var active = document.querySelector( '.mtoc-tab-panel:not([hidden])' );
				footer.hidden = !! ( active && active.hasAttribute( 'data-no-save' ) );
			}

			// Keep the active tab after Save / Reset (options.php redirects back to the referer).
			try {
				var url = new URL( window.location.href );
				url.searchParams.set( 'tab', name );
				window.history.replaceState( null, '', url.toString() );

				if ( referer && referer.value ) {
					var ref = new URL( referer.value, window.location.origin );
					ref.searchParams.set( 'tab', name );
					referer.value = ref.pathname + ref.search;
				}
			} catch ( e ) {
				// Old browser: the tab simply resets to General after saving.
			}
		}

		Array.prototype.forEach.call( tabs, function ( tab ) {
			tab.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				activate( tab.getAttribute( 'data-tab' ) );
			} );
		} );

		/* data-mtoc-toggle="id id": show those elements only while the switch is on.
		   data-mtoc-dim="id id": grey those elements out while the switch is on. */
		function elementsFor( attribute, input ) {
			return ( input.getAttribute( attribute ) || '' )
				.split( /\s+/ )
				.filter( Boolean )
				.map( function ( id ) {
					return document.getElementById( id );
				} )
				.filter( Boolean );
		}

		Array.prototype.forEach.call( document.querySelectorAll( '[data-mtoc-toggle], [data-mtoc-dim]' ), function ( input ) {
			var shown = elementsFor( 'data-mtoc-toggle', input );
			var dimmed = elementsFor( 'data-mtoc-dim', input );

			input.addEventListener( 'change', function () {
				shown.forEach( function ( target ) {
					target.classList.toggle( 'mtoc-hidden', ! input.checked );
				} );
				dimmed.forEach( function ( target ) {
					target.classList.toggle( 'mtoc-dimmed', input.checked );
				} );
			} );
		} );

		/* Select / Deselect All */
		var button = document.getElementById( 'mtoc-select-all' );
		var list = document.getElementById( 'mtoc-exclude-list' );

		if ( button && list ) {
			button.addEventListener( 'click', function () {
				var boxes = list.querySelectorAll( 'input[type="checkbox"]' );
				var allChecked = Array.prototype.every.call( boxes, function ( box ) {
					return box.checked;
				} );

				Array.prototype.forEach.call( boxes, function ( box ) {
					box.checked = ! allChecked;
				} );
			} );
		}
	} );
}() );
