/**
 * Global Weather Pro - Gutenberg block editor registration.
 *
 * Registers the editor behaviour for two server-side rendered blocks:
 *   - gwpro/header-widget  ("Global Weather Pro Header")
 *   - gwpro/sidebar-widget ("Global Weather Pro Sidebar")
 *
 * Block settings (title, category, icon, keywords, attributes) come from each
 * block's block.json on the server. This script only supplies the `edit` view
 * and a null `save`, since both blocks are dynamic (rendered in PHP via
 * render_callback), so front-end output is identical to the classic widgets
 * and shortcodes.
 *
 * The widget templates are empty containers populated by front-end JS, which
 * does not run in the editor, so the edit view shows a labeled placeholder
 * rather than a ServerSideRender preview (which would render blank).
 *
 * No JSX/build step: uses wp.element.createElement directly.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	if ( ! blocks || typeof blocks.registerBlockType !== 'function' ) {
		return;
	}

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = ( i18n && i18n.__ ) ? i18n.__ : function ( text ) { return text; };
	var useBlockProps = blockEditor && blockEditor.useBlockProps;
	var InspectorControls = blockEditor && blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var SelectControl = components.SelectControl;
	var Placeholder = components.Placeholder;
	var ServerSideRender = window.wp && window.wp.serverSideRender;

	/**
	 * Builds the edit component for one block.
	 *
	 * @param {string} label Human-readable block label.
	 * @return {Function} The edit component.
	 */
	function makeEdit( label, blockName ) {
		return function Edit( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps ? useBlockProps() : {};

			var themeLabel = attributes.themeMode === 'light-mode'
				? __( 'Light', 'global-weather-pro' )
				: attributes.themeMode === 'dark-mode'
					? __( 'Dark', 'global-weather-pro' )
					: __( 'Plugin default', 'global-weather-pro' );

			var summary = __( 'Location:', 'global-weather-pro' ) + ' ' +
				( attributes.location || __( 'Plugin default', 'global-weather-pro' ) ) +
				'  |  ' + __( 'Theme:', 'global-weather-pro' ) + ' ' + themeLabel;

			var inspector = InspectorControls ? el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Weather Settings', 'global-weather-pro' ), initialOpen: true },
					el( TextControl, {
						label: __( 'Location override', 'global-weather-pro' ),
						help: __( 'Leave blank to use the location from the plugin settings.', 'global-weather-pro' ),
						placeholder: __( 'e.g., Truth or Consequences, New Mexico, USA', 'global-weather-pro' ),
						value: attributes.location,
						onChange: function ( value ) {
							setAttributes( { location: value } );
						},
					} ),
					el( SelectControl, {
						label: __( 'Color theme override', 'global-weather-pro' ),
						value: attributes.themeMode,
						options: [
							{ label: __( 'Plugin default', 'global-weather-pro' ), value: '' },
							{ label: __( 'Dark', 'global-weather-pro' ), value: 'dark-mode' },
							{ label: __( 'Light', 'global-weather-pro' ), value: 'light-mode' },
						],
						onChange: function ( value ) {
							setAttributes( { themeMode: value } );
						},
					} )
				)
			) : null;

			// Until a location is set (or if rendering fails) the block shows
			// the old placeholder, with the reason.
			var placeholder = function ( instructions ) {
				return function () {
					return el(
						Placeholder,
						{ icon: 'cloud', label: label, instructions: instructions },
						el( 'p', { style: { margin: 0 } }, summary )
					);
				};
			};

			// Server-rendered preview: the same forecast summary visitors
			// without JavaScript see, for this block's location and theme.
			var preview = ServerSideRender ? el(
				'div',
				null,
				el( ServerSideRender, {
					block: blockName,
					attributes: attributes,
					EmptyResponsePlaceholder: placeholder( __( 'Set a location in Settings > Global Weather Pro (or in this block\'s settings) to see a preview.', 'global-weather-pro' ) ),
					ErrorResponsePlaceholder: placeholder( __( 'The preview could not be loaded. Live weather still appears on the published page.', 'global-weather-pro' ) ),
				} ),
				el( 'p', { className: 'gwpro-editor-note' }, __( 'Preview: the full interactive widget appears on the published page.', 'global-weather-pro' ) )
			) : placeholder( __( 'Live weather appears on the published page.', 'global-weather-pro' ) )();

			return el(
				Fragment,
				null,
				inspector,
				el( 'div', blockProps, preview )
			);
		};
	}

	function save() {
		return null; // Dynamic block: markup is produced by PHP.
	}

	// Header block. Settings are inherited from blocks/header/block.json.
	blocks.registerBlockType( 'gwpro/header-widget', {
		edit: makeEdit( __( 'Global Weather Pro Header', 'global-weather-pro' ), 'gwpro/header-widget' ),
		save: save,
	} );

	// Sidebar block. Settings are inherited from blocks/sidebar/block.json.
	blocks.registerBlockType( 'gwpro/sidebar-widget', {
		edit: makeEdit( __( 'Global Weather Pro Sidebar', 'global-weather-pro' ), 'gwpro/sidebar-widget' ),
		save: save,
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);
