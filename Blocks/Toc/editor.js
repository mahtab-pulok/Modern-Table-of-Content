/**
 * Modern Table of Content - block editor script.
 *
 * Ported from the Rank Math TOC block (edit.js, utils.js, list.js, save.js,
 * inspectControls.js, toolbar.js). Written as plain JS on top of the WordPress
 * globals so no build step is needed.
 */
( function ( wp, win ) {
	'use strict';

	var el = wp.element.createElement;
	var useEffect = wp.element.useEffect;
	var useState = wp.element.useState;
	var useMemo = wp.element.useMemo;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var blockEditor = wp.blockEditor;
	var components = wp.components;
	var data = wp.data;

	var BLOCK_NAME = 'modern-toc/table-of-content';
	var TEXT_DOMAIN = 'modern-table-of-content';

	// Defaults come from Settings > Modern TOC (printed by PHP before this script).
	var SETTINGS = win.mtocSettings || {
		title: 'Table of Contents',
		listStyle: 'ul',
		excludeHeadings: [ 'h4', 'h5', 'h6' ],
		headingBlocks: {},
	};

	/* ------------------------------------------------------------------ *
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Strip HTML tags and decode entities without loading any resource.
	 *
	 * @param {string} html HTML string.
	 * @return {string} Plain text.
	 */
	function stripHTML( html ) {
		if ( typeof html !== 'string' || html === '' ) {
			return '';
		}
		var doc = new DOMParser().parseFromString( html, 'text/html' );
		return doc.body.textContent || '';
	}

	/**
	 * Convert a heading text to an anchor slug. Keeps non-Latin letters (e.g. Bengali).
	 *
	 * @param {string} text Heading text.
	 * @return {string} Slug.
	 */
	function slugify( text ) {
		var slug = stripHTML( text )
			.toLowerCase()
			.trim()
			.replace( /[^\p{L}\p{N}\p{M}]+/gu, '-' )
			.replace( /^-+|-+$/g, '' );
		return slug || 'section';
	}

	/**
	 * Read a RichText-ish attribute (string or RichTextData) as a string.
	 *
	 * @param {*} value Attribute value.
	 * @return {string} String value.
	 */
	function richToString( value ) {
		if ( value === null || value === undefined ) {
			return '';
		}
		if ( typeof value === 'string' ) {
			return value;
		}
		if ( typeof value.text === 'string' && value.text !== '' ) {
			return value.text;
		}
		return String( value );
	}

	function getGenericHeadingLevel( attrs, config ) {
		var raw = attrs[ config.levelAttr ];
		return config.levelType === 'tag'
			? parseInt( String( raw ).replace( /[^0-9]/g, '' ), 10 )
			: parseInt( raw, 10 );
	}

	function getGenericHeadingText( attrs, config ) {
		return richToString( attrs[ config.contentAttr ] );
	}

	function getGenericHeadingAnchor( attrs, config ) {
		if ( ! config.anchorAttr ) {
			return '';
		}
		var raw = attrs[ config.anchorAttr ];
		return typeof raw === 'string' ? raw : '';
	}

	/**
	 * Build the flat heading list from the editor content.
	 *
	 * Mirrors Rank Math's GetLatestHeadings(): headings are matched with the
	 * previously stored entries by position, so manual edits (custom text,
	 * custom link, hidden) survive a reload.
	 *
	 * @param {Function} select          Data registry select().
	 * @param {Array}    currentHeadings Headings currently saved in the block.
	 * @param {Array}    excludeHeadings Levels to skip, e.g. [ 'h5', 'h6' ].
	 * @return {string} JSON string: { changed, headings, missing }.
	 */
	function computeSnapshot( select, currentHeadings, excludeHeadings ) {
		var be = select( 'core/block-editor' );
		var ids = be.getClientIdsWithDescendants();
		var generic = SETTINGS.headingBlocks || {};
		var latest = [];
		var missing = [];
		var usedAnchors = {};

		// Anchors that already exist on the page.
		ids.forEach( function ( id ) {
			var name = be.getBlockName( id );
			var attrs;
			if ( name === 'core/heading' ) {
				attrs = be.getBlockAttributes( id );
				if ( attrs && attrs.anchor ) {
					usedAnchors[ attrs.anchor ] = true;
				}
			} else if ( generic[ name ] ) {
				attrs = be.getBlockAttributes( id );
				var existing = attrs ? getGenericHeadingAnchor( attrs, generic[ name ] ) : '';
				if ( existing ) {
					usedAnchors[ existing ] = true;
				}
			}
		} );

		function previousEntry() {
			var prev = currentHeadings && currentHeadings[ latest.length ];
			return prev && Object.keys( prev ).length
				? prev
				: { content: '', level: '', disable: false, isUpdated: false, isGeneratedLink: true };
		}

		// Build and push one entry (shared by core/heading and third-party heading blocks).
		function pushEntry( key, level, rawText, existingAnchor, canWriteAnchor, clientId ) {
			var prev = previousEntry();
			var isGeneratedLink = prev.isGeneratedLink !== undefined && prev.isGeneratedLink;
			var text = stripHTML( String( rawText ).replace( /(<br *\/?>)+/g, ' ' ) ).trim();
			var anchor = existingAnchor || '';

			if ( ! anchor && canWriteAnchor && text !== '' ) {
				var base = slugify( text );
				anchor = base;
				var n = 1;
				while ( usedAnchors[ anchor ] ) {
					n += 1;
					anchor = base + '-' + n;
				}
				usedAnchors[ anchor ] = true;
				missing.push( { clientId: clientId, anchor: anchor } );
			}

			var generatedLink = anchor ? '#' + anchor : '';
			var content = prev.isUpdated ? prev.content : text;

			latest.push( {
				key: key,
				content: stripHTML( content ),
				level: level,
				link: ! isGeneratedLink ? prev.link : generatedLink,
				disable: prev.disable ? prev.disable : false,
				isUpdated: prev.isUpdated !== undefined ? prev.isUpdated : false,
				isGeneratedLink: isGeneratedLink,
			} );
		}

		ids.forEach( function ( clientId ) {
			var name = be.getBlockName( clientId );
			var attrs;

			// Third-party heading blocks (filter: mtoc/heading_blocks).
			if ( generic[ name ] ) {
				attrs = be.getBlockAttributes( clientId );
				var config = generic[ name ];
				var level = getGenericHeadingLevel( attrs, config );
				if ( isNaN( level ) || level < 1 || level > 6 || excludeHeadings.indexOf( 'h' + level ) !== -1 ) {
					return;
				}
				pushEntry( clientId, level, getGenericHeadingText( attrs, config ), getGenericHeadingAnchor( attrs, config ), false, clientId );
				return;
			}

			// Rank Math FAQ / HowTo blocks: every question / step becomes an entry.
			if ( name === 'rank-math/faq-block' || name === 'rank-math/howto-block' ) {
				attrs = be.getBlockAttributes( clientId );
				var wrapper = attrs.titleWrapper;
				if ( ! wrapper || excludeHeadings.indexOf( wrapper ) !== -1 || [ 'div', 'p' ].indexOf( wrapper ) !== -1 ) {
					return;
				}
				var items = name === 'rank-math/howto-block' ? attrs.steps : attrs.questions;
				( items || [] ).forEach( function ( item ) {
					var prev = previousEntry();
					var isGeneratedLink = prev.isGeneratedLink !== undefined && prev.isGeneratedLink;
					var content = prev.isUpdated ? prev.content : item.title;
					latest.push( {
						key: item.id,
						content: stripHTML( content ),
						level: parseInt( wrapper.replace( 'h', '' ), 10 ),
						link: ! isGeneratedLink ? prev.link : '#' + item.id,
						disable: prev.disable ? prev.disable : false,
						isUpdated: prev.isUpdated !== undefined ? prev.isUpdated : false,
						isGeneratedLink: isGeneratedLink,
					} );
				} );
				return;
			}

			if ( name === 'core/heading' ) {
				attrs = be.getBlockAttributes( clientId );
				if ( excludeHeadings.indexOf( 'h' + attrs.level ) !== -1 ) {
					return;
				}
				pushEntry( clientId, attrs.level, richToString( attrs.content ), attrs.anchor, true, clientId );
			}
		} );

		var changed = JSON.stringify( latest ) !== JSON.stringify( currentHeadings || [] );

		return JSON.stringify( { changed: changed, headings: latest, missing: missing } );
	}

	/**
	 * Turn the flat heading list into a tree based on heading levels.
	 *
	 * Same output as Rank Math's linearToNestedHeadingList() for normal content,
	 * but never drops a heading when levels jump around (e.g. H3 before H2).
	 *
	 * @param {Array} list Flat headings.
	 * @return {Array} Tree: [ { heading, children } ].
	 */
	function linearToNested( list ) {
		var root = [];
		var stack = [];

		( list || [] ).forEach( function ( heading ) {
			if ( ! heading.content ) {
				return;
			}

			var node = { heading: heading, children: null };

			while ( stack.length && stack[ stack.length - 1 ].level >= heading.level ) {
				stack.pop();
			}

			if ( stack.length ) {
				var parent = stack[ stack.length - 1 ].node;
				parent.children = parent.children || [];
				parent.children.push( node );
			} else {
				root.push( node );
			}

			stack.push( { level: heading.level, node: node } );
		} );

		return root;
	}

	function listTag( listStyle ) {
		return listStyle === 'ol' ? 'ol' : 'ul';
	}

	function listClass( listStyle ) {
		return listStyle === 'div' ? 'mtoc-list--none' : undefined;
	}

	/**
	 * Render a (nested) list. Used by both edit() and save().
	 *
	 * @param {Array}  items Tree from linearToNested().
	 * @param {Object} ctx   Rendering context.
	 * @return {Array} React elements.
	 */
	function renderList( items, ctx ) {
		return items.map( function ( item ) {
			var heading = item.heading;

			// A hidden heading is removed from the front end together with its children.
			if ( ctx.isSave && heading.disable ) {
				return null;
			}

			var parts = [];

			if ( ctx.isSave ) {
				parts.push( el( 'a', { key: 'a', href: heading.link || undefined }, heading.content ) );
			} else {
				parts.push(
					el( blockEditor.RichText, {
						key: 'a',
						tagName: 'a',
						value: heading.content,
						allowedFormats: [],
						placeholder: __( 'Heading text', TEXT_DOMAIN ),
						onChange: function ( newContent ) {
							ctx.updateHeading( heading.key, { content: stripHTML( newContent ), isUpdated: true } );
						},
					} )
				);
			}

			if ( item.children && item.children.length ) {
				parts.push(
					el(
						ctx.ListTag,
						{ key: 'c', className: ctx.listClass },
						renderList( item.children, ctx )
					)
				);
			}

			if ( ! ctx.isSave && ctx.editKey === heading.key ) {
				parts.push(
					el( components.TextControl, {
						key: 'l',
						placeholder: __( 'Heading Link', TEXT_DOMAIN ),
						value: heading.link,
						onChange: function ( newLink ) {
							ctx.updateHeading( heading.key, { link: newLink, isGeneratedLink: false } );
						},
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} )
				);
			}

			if ( ! ctx.isSave ) {
				parts.push(
					el(
						'span',
						{ key: 'x', className: 'mtoc-block-actions' },
						el( components.Button, {
							icon: ctx.editKey === heading.key ? 'saved' : 'admin-links',
							className: 'mtoc-item-link',
							title: __( 'Edit Link', TEXT_DOMAIN ),
							onClick: function () {
								ctx.toggleEdit( ctx.editKey === heading.key ? false : heading.key );
							},
						} ),
						el( components.Button, {
							icon: ! heading.disable ? 'visibility' : 'hidden',
							className: 'mtoc-item-visibility',
							title: __( 'Hide', TEXT_DOMAIN ),
							onClick: function () {
								ctx.updateHeading( heading.key, { disable: ! heading.disable } );
							},
						} )
					)
				);
			}

			return el(
				'li',
				{ key: heading.key || heading.link || heading.content, className: heading.disable ? 'disabled' : undefined },
				parts
			);
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Inspector controls + toolbar
	 * ------------------------------------------------------------------ */

	function renderInspector( attributes, setAttributes, excludeHeadings, setExclude ) {
		var levels = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ];

		return el(
			blockEditor.InspectorControls,
			null,
			el(
				components.PanelBody,
				{ title: __( 'Settings', TEXT_DOMAIN ) },
				el( components.SelectControl, {
					label: __( 'Title Wrapper', TEXT_DOMAIN ),
					value: attributes.titleWrapper,
					options: [
						{ value: 'h2', label: 'H2' },
						{ value: 'h3', label: 'H3' },
						{ value: 'h4', label: 'H4' },
						{ value: 'h5', label: 'H5' },
						{ value: 'h6', label: 'H6' },
						{ value: 'p', label: 'P' },
						{ value: 'div', label: 'DIV' },
					],
					onChange: function ( titleWrapper ) {
						setAttributes( { titleWrapper: titleWrapper } );
					},
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( 'br' ),
				el( 'h3', null, __( 'Exclude Headings', TEXT_DOMAIN ) ),
				el(
					'div',
					{ className: 'mtoc-exclude-headings' },
					levels.map( function ( level ) {
						return el( components.CheckboxControl, {
							key: level,
							label: __( 'Heading ', TEXT_DOMAIN ) + level.toUpperCase(),
							checked: excludeHeadings.indexOf( level ) !== -1,
							onChange: function ( checked ) {
								setExclude( level, checked );
							},
							__nextHasNoMarginBottom: true,
						} );
					} )
				)
			)
		);
	}

	function renderToolbar( listStyle, setAttributes ) {
		function button( icon, label, style ) {
			return el( components.ToolbarButton, {
				icon: icon,
				label: label,
				isPressed: listStyle === style,
				onClick: function () {
					setAttributes( { listStyle: style } );
				},
			} );
		}

		return el(
			blockEditor.BlockControls,
			null,
			el(
				components.ToolbarGroup,
				{ label: __( 'Table of Content Options', TEXT_DOMAIN ) },
				button( 'editor-ul', __( 'Unordered List', TEXT_DOMAIN ), 'ul' ),
				button( 'editor-ol', __( 'Ordered List', TEXT_DOMAIN ), 'ol' ),
				button( 'editor-alignleft', __( 'None', TEXT_DOMAIN ), 'div' )
			)
		);
	}

	/* ------------------------------------------------------------------ *
	 * edit()
	 * ------------------------------------------------------------------ */

	function Edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var blockProps = blockEditor.useBlockProps();
		var dispatch = data.useDispatch( 'core/block-editor' );

		var editState = useState( false );
		var editKey = editState[ 0 ];
		var toggleEdit = editState[ 1 ];

		var listStyle = attributes.listStyle || SETTINGS.listStyle || 'ul';
		var title = attributes.title !== undefined ? attributes.title : SETTINGS.title;
		var excludeHeadings = attributes.excludeHeadings !== undefined ? attributes.excludeHeadings : SETTINGS.excludeHeadings || [];

		// Store the default list style once, like Rank Math does.
		useEffect( function () {
			if ( ! attributes.listStyle ) {
				setAttributes( { listStyle: SETTINGS.listStyle || 'ul' } );
			}
		}, [] );

		function setExclude( level, checked ) {
			var next = excludeHeadings.filter( function ( value ) {
				return value !== level;
			} );
			if ( checked ) {
				next.push( level );
			}
			setAttributes( { excludeHeadings: next } );
		}

		function updateHeading( key, patch ) {
			var headings = ( attributes.headings || [] ).map( function ( heading ) {
				return heading.key === key ? Object.assign( {}, heading, patch ) : heading;
			} );
			setAttributes( { headings: headings } );
		}

		// Latest headings from the page content (a JSON string, so it only re-renders on real changes).
		var snapshotJson = data.useSelect(
			function ( select ) {
				return computeSnapshot( select, attributes.headings, excludeHeadings );
			},
			[ attributes.headings, excludeHeadings ]
		);
		var snapshot = useMemo( function () {
			return JSON.parse( snapshotJson );
		}, [ snapshotJson ] );

		function markNotPersistent() {
			if ( typeof dispatch.__unstableMarkNextChangeAsNotPersistent === 'function' ) {
				dispatch.__unstableMarkNextChangeAsNotPersistent();
			}
		}

		// 1) Sync the stored heading list.
		useEffect( function () {
			if ( snapshot.changed ) {
				markNotPersistent();
				setAttributes( { headings: snapshot.headings } );
			}
		}, [ snapshotJson ] );

		// 2) Give headings without an anchor a real id, so the TOC links work on the front end.
		useEffect( function () {
			snapshot.missing.forEach( function ( item ) {
				markNotPersistent();
				dispatch.updateBlockAttributes( item.clientId, { anchor: item.anchor } );
			} );
		}, [ snapshotJson ] );

		var inspector = renderInspector( attributes, setAttributes, excludeHeadings, setExclude );

		if ( ! attributes.headings || attributes.headings.length === 0 ) {
			return el(
				'div',
				blockProps,
				el( components.Placeholder, {
					label: __( 'Table of Contents', TEXT_DOMAIN ),
					instructions: __( 'Add Heading blocks to this page to generate the Table of Contents.', TEXT_DOMAIN ),
				} ),
				inspector
			);
		}

		var ListTag = listTag( listStyle );
		var tree = linearToNested( attributes.headings );

		return el(
			'div',
			blockProps,
			el( blockEditor.RichText, {
				tagName: attributes.titleWrapper,
				value: title,
				placeholder: __( 'Enter a title', TEXT_DOMAIN ),
				onChange: function ( newTitle ) {
					setAttributes( { title: newTitle } );
				},
			} ),
			el(
				'nav',
				null,
				el(
					ListTag,
					{ className: listClass( listStyle ) },
					renderList( tree, {
						isSave: false,
						ListTag: ListTag,
						listClass: listClass( listStyle ),
						editKey: editKey,
						toggleEdit: toggleEdit,
						updateHeading: updateHeading,
					} )
				)
			),
			renderToolbar( listStyle, setAttributes ),
			inspector
		);
	}

	/* ------------------------------------------------------------------ *
	 * save()
	 * ------------------------------------------------------------------ */

	function save( props ) {
		var attributes = props.attributes;

		if ( ! attributes.headings || attributes.headings.length === 0 ) {
			return null;
		}

		var TitleWrapper = attributes.titleWrapper;
		var listStyle = attributes.listStyle;
		var ListTag = listTag( listStyle );
		var tree = linearToNested( attributes.headings );
		var children = [];

		// The title is the open / close button on the front end. If it is empty,
		// PHP injects the default title on render (see MTOC_Block::render_block).
		if ( attributes.title ) {
			children.push(
				el( TitleWrapper, {
					key: 'title',
					className: 'mtoc-title',
					dangerouslySetInnerHTML: { __html: attributes.title },
				} )
			);
		}

		children.push(
			el(
				'nav',
				{ key: 'nav' },
				el(
					ListTag,
					{ className: listClass( listStyle ) },
					renderList( tree, { isSave: true, ListTag: ListTag, listClass: listClass( listStyle ) } )
				)
			)
		);

		return el( 'div', blockEditor.useBlockProps.save( { id: 'modern-toc' } ), children );
	}

	registerBlockType( BLOCK_NAME, {
		edit: Edit,
		save: save,
	} );

	// Allow unit tests to reach the pure helpers (no effect in the browser).
	if ( typeof module === 'object' && module.exports ) {
		module.exports = {
			slugify: slugify,
			stripHTML: stripHTML,
			linearToNested: linearToNested,
			computeSnapshot: computeSnapshot,
			save: save,
		};
	}
}( window.wp, window ) );
