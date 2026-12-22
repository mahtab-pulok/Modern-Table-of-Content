/**
 * Modern Table of Content - front-end behaviour.
 *
 * - The title (pill) opens / closes the list.
 * - Top-level items that have children get a chevron that opens / closes the sub-list.
 */
( function () {
	'use strict';

	function init() {
		document.querySelectorAll( '.wp-block-modern-toc-table-of-content' ).forEach( function ( block ) {
			var heading = block.querySelector( ':scope > .mtoc-title' );
			var nav = block.querySelector( ':scope > nav' );

			if ( ! heading || ! nav ) {
				return;
			}

			heading.setAttribute( 'aria-expanded', 'false' );

			heading.addEventListener( 'click', function () {
				var open = nav.classList.toggle( 'is-open' );
				heading.classList.toggle( 'is-active', open );
				heading.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );

			nav.querySelectorAll( ':scope > :is(ul, ol) > li' ).forEach( function ( li ) {
				var childUl = li.querySelector( ':scope > :is(ul, ol)' );
				if ( ! childUl ) {
					return;
				}

				var link = li.querySelector( ':scope > a' );
				if ( ! link ) {
					return;
				}

				var row = document.createElement( 'span' );
				row.className = 'mtoc-row';
				li.insertBefore( row, link );
				row.appendChild( link );

				var btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'mtoc-subtoggle';
				btn.setAttribute( 'aria-expanded', 'false' );
				btn.setAttribute( 'aria-label', 'Toggle subsections' );
				row.insertBefore( btn, row.firstChild );

				childUl.classList.add( 'mtoc-sub-collapsed' );

				btn.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					e.stopPropagation();

					var isOpen = childUl.classList.toggle( 'mtoc-sub-open' );
					childUl.classList.toggle( 'mtoc-sub-collapsed', ! isOpen );
					btn.classList.toggle( 'is-open', isOpen );
					btn.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
				} );
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
