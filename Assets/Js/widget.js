/**
 * Modern Table of Content - sidebar widget behaviour.
 *
 * Ported from the supplied widget code. The only differences:
 * - settings come from the widget's data-config attribute (Settings > Modern TOC)
 *   instead of constants at the top of the script;
 * - it works for more than one widget on the page;
 * - the widget is hidden with display:none !important, so the Responsive Condition CSS cannot
 *   bring an empty widget back;
 * - headings inside the Modern Table of Content block are left out of the outline.
 */
( function () {
	'use strict';

	var DEFAULTS = {
		contentSelector: '.entry-content',
		maxHeight: 250,
		sticky: true,
		stickyTopGap: 80,
		stickyBottomGap: 24,
		stickyMinWidth: 922,
		activeLineOffset: 120,
		skipHeadingText: [ 'table of contents', 'toc' ],
	};

	function readConfig( widget ) {
		var config = {};
		try {
			config = JSON.parse( widget.getAttribute( 'data-config' ) || '{}' ) || {};
		} catch ( e ) {
			config = {};
		}
		return Object.assign( {}, DEFAULTS, config );
	}

	function hideWidget( widget ) {
		widget.style.setProperty( 'display', 'none', 'important' );
	}

	function initWidget( widget ) {
		var config = readConfig( widget );

		var CONTENT_SELECTOR = config.contentSelector;
		var MAX_TOC_HEIGHT = Number( config.maxHeight );
		var STICKY_TOP_GAP = Number( config.stickyTopGap );
		var STICKY_BOTTOM_GAP = Number( config.stickyBottomGap );
		var ACTIVE_LINE_OFFSET = Number( config.activeLineOffset );
		var STICKY_MIN_WIDTH = Number( config.stickyMinWidth );
		var SKIP_HEADING_TEXT = ( config.skipHeadingText || [] ).map( function ( text ) {
			return String( text ).toLowerCase();
		} );

		var container = null;
		try {
			container = document.querySelector( CONTENT_SELECTOR );
		} catch ( e ) {
			container = null; // invalid selector
		}
		var tocList = widget.querySelector( '.aiseo-toc-list' );

		if ( ! container || ! tocList ) {
			hideWidget( widget );
			return;
		}

		var headings = Array.from( container.querySelectorAll( 'h2, h3' ) ).filter( function ( h ) {
			if ( h.closest( '.wp-block-modern-toc-table-of-content' ) ) {
				return false;
			}
			return SKIP_HEADING_TEXT.indexOf( h.textContent.trim().toLowerCase() ) === -1;
		} );

		if ( headings.length === 0 ) {
			hideWidget( widget );
			return;
		}

		// ---- give every heading a stable id to link/scroll to ----
		var usedIds = new Set();
		function slugify( text ) {
			var base = text.toLowerCase().trim()
				.replace( /[^\p{L}\p{N}\s-]/gu, '' )
				.replace( /\s+/g, '-' )
				.replace( /-+/g, '-' ) || 'section';
			var slug = base;
			var i = 2;
			while ( usedIds.has( slug ) ) {
				slug = base + '-' + ( i++ );
			}
			usedIds.add( slug );
			return slug;
		}
		headings.forEach( function ( h ) {
			if ( h.id ) {
				usedIds.add( h.id );
			} else {
				h.id = slugify( h.textContent );
			}
		} );

		// ---- group each H2 with the H3s that follow it ----
		var groups = [];
		headings.forEach( function ( h ) {
			if ( h.tagName === 'H2' || groups.length === 0 ) {
				groups.push( { heading: h, children: [] } );
			} else {
				groups[ groups.length - 1 ].children.push( h );
			}
		} );

		// ---- expand/collapse a group; H3 children stay hidden until this runs ----
		// Accordion behaviour: only one H2 section is ever open at a time.
		function collapseGroup( groupLi ) {
			groupLi.classList.remove( 'aiseo-expanded' );
			var btn = groupLi.querySelector( ':scope > .aiseo-toc-row > .aiseo-toc-toggle' );
			if ( btn ) {
				btn.setAttribute( 'aria-expanded', 'false' );
			}
		}

		function toggleGroup( groupLi, expand ) {
			if ( groupLi.classList.contains( 'aiseo-expanded' ) === expand ) {
				return;
			}
			if ( expand ) {
				Array.prototype.forEach.call( tocList.querySelectorAll( '.aiseo-toc-group.aiseo-expanded' ), function ( openLi ) {
					if ( openLi !== groupLi ) {
						collapseGroup( openLi );
					}
				} );
			}
			groupLi.classList.toggle( 'aiseo-expanded', expand );
			var btn = groupLi.querySelector( ':scope > .aiseo-toc-row > .aiseo-toc-toggle' );
			if ( btn ) {
				btn.setAttribute( 'aria-expanded', expand ? 'true' : 'false' );
			}
			sizeTocList(); // box height depends on which groups are currently expanded
		}

		// ---- build the outline markup ----
		var entries = []; // { id, link, heading, isChild, groupLi, hasChildren } for every H2 + H3 in order
		groups.forEach( function ( group ) {
			var li = document.createElement( 'li' );
			li.className = 'aiseo-toc-group';

			var row = document.createElement( 'div' );
			row.className = 'aiseo-toc-row';

			var hasChildren = group.children.length > 0;
			var toggleBtn = null;
			if ( hasChildren ) {
				toggleBtn = document.createElement( 'button' );
				toggleBtn.type = 'button';
				toggleBtn.className = 'aiseo-toc-toggle';
				toggleBtn.setAttribute( 'aria-expanded', 'false' );
				toggleBtn.setAttribute( 'aria-label', 'Show/hide sub-sections' );
				toggleBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 6 15 12 9 18"></polyline></svg>';
				row.appendChild( toggleBtn );
			}

			var link = document.createElement( 'a' );
			link.className = 'aiseo-toc-h2-link';
			link.href = '#' + group.heading.id;
			link.textContent = group.heading.textContent;
			row.appendChild( link );

			li.appendChild( row );
			entries.push( { id: group.heading.id, link: link, heading: group.heading, isChild: false, groupLi: li, hasChildren: hasChildren } );

			if ( hasChildren ) {
				var childUl = document.createElement( 'ul' );
				childUl.className = 'aiseo-toc-children';
				group.children.forEach( function ( child ) {
					var childLi = document.createElement( 'li' );
					var a = document.createElement( 'a' );
					a.href = '#' + child.id;
					a.textContent = child.textContent;
					childLi.appendChild( a );
					childUl.appendChild( childLi );
					entries.push( { id: child.id, link: a, heading: child, isChild: true, groupLi: li, hasChildren: false } );
				} );
				li.appendChild( childUl );

				toggleBtn.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					e.stopPropagation();
					toggleGroup( li, ! li.classList.contains( 'aiseo-expanded' ) );
				} );
			}
			tocList.appendChild( li );
		} );

		// smooth-scroll to a heading when its TOC link is clicked
		entries.forEach( function ( entry ) {
			entry.link.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				entry.heading.scrollIntoView( { behavior: 'smooth', block: 'start' } );
				if ( history.pushState ) {
					history.pushState( null, '', '#' + entry.id );
				}
			} );
		} );

		// ---- "hide table of contents" toggle ----
		var hideToggle = widget.querySelector( '.aiseo-hide-toc' );
		if ( hideToggle ) {
			hideToggle.addEventListener( 'click', function () {
				var hidden = tocList.style.display === 'none';
				tocList.style.display = hidden ? '' : 'none';
				this.textContent = hidden ? 'Hide table of contents' : 'Show table of contents';
			} );
		}

		// Cap the box's total height at MAX_TOC_HEIGHT; scroll inside it for the rest
		function sizeTocList() {
			tocList.style.maxHeight = MAX_TOC_HEIGHT + 'px';
			tocList.style.overflowY = tocList.scrollHeight > MAX_TOC_HEIGHT ? 'auto' : 'hidden';
		}

		// Scrollspy - highlight whichever heading the reader is currently at
		function updateActive() {
			var currentId = null;
			for ( var i = 0; i < entries.length; i++ ) {
				if ( entries[ i ].heading.getBoundingClientRect().top - ACTIVE_LINE_OFFSET <= 0 ) {
					currentId = entries[ i ].id;
				} else {
					break;
				}
			}
			// force the last heading active once the reader hits the bottom of the page
			if ( ( window.innerHeight + window.scrollY ) >= document.documentElement.scrollHeight - 2 ) {
				currentId = entries[ entries.length - 1 ].id;
			}

			// Accordion state is driven by scroll position: a group opens only while the reader
			// is inside one of its otherwise-hidden H3s; everywhere else every group collapses.
			var currentEntry = entries.find( function ( e ) {
				return e.id === currentId;
			} );
			var activeGroupLi = ( currentEntry && currentEntry.isChild ) ? currentEntry.groupLi : null;
			var groupsChanged = false;
			Array.prototype.forEach.call( tocList.querySelectorAll( '.aiseo-toc-group' ), function ( li ) {
				var shouldBeOpen = li === activeGroupLi;
				var isOpen = li.classList.contains( 'aiseo-expanded' );
				if ( shouldBeOpen && ! isOpen ) {
					li.classList.add( 'aiseo-expanded' );
					var btn = li.querySelector( ':scope > .aiseo-toc-row > .aiseo-toc-toggle' );
					if ( btn ) {
						btn.setAttribute( 'aria-expanded', 'true' );
					}
					groupsChanged = true;
				} else if ( ! shouldBeOpen && isOpen ) {
					collapseGroup( li );
					groupsChanged = true;
				}
			} );
			if ( groupsChanged ) {
				sizeTocList();
			}

			entries.forEach( function ( entry ) {
				var isActive = entry.id === currentId;
				entry.link.classList.toggle( 'aiseo-active', isActive );
				if ( isActive ) {
					// keep the active row in view inside the scrollable box
					var listRect = tocList.getBoundingClientRect();
					var linkRect = entry.link.getBoundingClientRect();
					if ( linkRect.top < listRect.top ) {
						tocList.scrollTop -= ( listRect.top - linkRect.top ) + 10;
					} else if ( linkRect.bottom > listRect.bottom ) {
						tocList.scrollTop += ( linkRect.bottom - listRect.bottom ) + 10;
					}
				}
			} );
		}

		// Sticky sidebar, done in JS so it works even if the theme's markup would break CSS
		// `position: sticky`. The placeholder must never use display:none (a hidden element
		// reports an all-zero position, which would make the widget flicker between pinned and
		// un-pinned), so its height is toggled between 0 and the widget's height instead.
		var placeholder = null;
		function ensurePlaceholder() {
			if ( ! placeholder ) {
				placeholder = document.createElement( 'div' );
				placeholder.setAttribute( 'aria-hidden', 'true' );
				placeholder.style.height = '0px';
				placeholder.style.margin = '0';
				placeholder.style.padding = '0';
				widget.parentNode.insertBefore( placeholder, widget );
			}
		}

		function resetPosition() {
			widget.style.position = '';
			widget.style.top = '';
			widget.style.left = '';
			widget.style.width = '';
			widget.classList.remove( 'aiseo-pinned' );
			if ( placeholder ) {
				placeholder.style.height = '0px';
			}
		}

		function isDesktop() {
			return window.matchMedia( '(min-width: ' + STICKY_MIN_WIDTH + 'px)' ).matches;
		}

		function updateSticky() {
			if ( ! config.sticky || ! isDesktop() ) {
				resetPosition();
				return;
			}
			ensurePlaceholder();

			var scrollY = window.scrollY || window.pageYOffset;
			var placeholderRect = placeholder.getBoundingClientRect();
			var placeholderTopAbs = placeholderRect.top + scrollY;
			var contentBottomAbs = container.getBoundingClientRect().bottom + scrollY;
			var widgetHeight = widget.offsetHeight;

			var stickyStartAbs = placeholderTopAbs - STICKY_TOP_GAP;
			if ( scrollY <= stickyStartAbs ) {
				resetPosition();
				return;
			}

			placeholder.style.height = widgetHeight + 'px';

			var maxTopAbs = contentBottomAbs - STICKY_BOTTOM_GAP - widgetHeight;
			var top = STICKY_TOP_GAP;
			var desiredTopAbs = scrollY + STICKY_TOP_GAP;
			if ( desiredTopAbs > maxTopAbs ) {
				top = maxTopAbs - scrollY;
			}

			widget.style.position = 'fixed';
			widget.style.top = top + 'px';
			widget.style.left = placeholderRect.left + 'px';
			widget.style.width = placeholderRect.width + 'px';
			widget.classList.add( 'aiseo-pinned' );
		}

		// ---- run sticky + scrollspy together, throttled to one check per frame ----
		var ticking = false;
		function onScrollOrResize() {
			if ( ticking ) {
				return;
			}
			ticking = true;
			requestAnimationFrame( function () {
				updateSticky();
				updateActive();
				ticking = false;
			} );
		}

		sizeTocList();
		window.addEventListener( 'load', function () {
			sizeTocList();
			onScrollOrResize();
		} );
		window.addEventListener( 'resize', function () {
			sizeTocList();
			onScrollOrResize();
		} );
		window.addEventListener( 'scroll', onScrollOrResize, { passive: true } );
		onScrollOrResize();
	}

	function init() {
		document.querySelectorAll( '.aiseo-toc-widget' ).forEach( initWidget );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
