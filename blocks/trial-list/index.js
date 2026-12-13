/**
 * Clinical Trials: Trial List block (editor).
 *
 * Written without a build step so the source is the file that ships.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var RangeControl = wp.components.RangeControl;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var Disabled = wp.components.Disabled;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'kommercely/trial-list', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			var controls = [
				el( RangeControl, {
					key: 'perPage',
					label: __( 'Trials per page', 'kommercely-clinical-trials-sync' ),
					min: 1,
					max: 100,
					value: attributes.perPage,
					onChange: function ( value ) {
						setAttributes( { perPage: value || 20 } );
					},
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} ),
				el( SelectControl, {
					key: 'orderBy',
					label: __( 'Order', 'kommercely-clinical-trials-sync' ),
					value: attributes.orderBy,
					options: [
						{ label: __( 'Newest first', 'kommercely-clinical-trials-sync' ), value: 'date' },
						{ label: __( 'Recently updated', 'kommercely-clinical-trials-sync' ), value: 'updated' },
						{ label: __( 'Title (A to Z)', 'kommercely-clinical-trials-sync' ), value: 'title' },
					],
					onChange: function ( value ) {
						setAttributes( { orderBy: value } );
					},
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} ),
				el( ToggleControl, {
					key: 'showFilters',
					label: __( 'Show search and filters', 'kommercely-clinical-trials-sync' ),
					checked: attributes.showFilters,
					onChange: function ( value ) {
						setAttributes( { showFilters: value } );
					},
					__nextHasNoMarginBottom: true,
				} ),
				el( ToggleControl, {
					key: 'showFacts',
					label: __( 'Show status, phase, conditions and locations', 'kommercely-clinical-trials-sync' ),
					checked: attributes.showFacts,
					onChange: function ( value ) {
						setAttributes( { showFacts: value } );
					},
					__nextHasNoMarginBottom: true,
				} ),
			];

			// Add-ons can append controls, for example a source picker.
			controls = wp.hooks.applyFilters( 'kcts.trialListControls', controls, props );

			return el(
				wp.element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el( PanelBody, { title: __( 'Trial list', 'kommercely-clinical-trials-sync' ), initialOpen: true }, controls )
				),
				el(
					'div',
					useBlockProps(),
					el(
						Disabled,
						null,
						el( ServerSideRender, {
							block: 'kommercely/trial-list',
							attributes: attributes,
						} )
					)
				)
			);
		},

		save: function () {
			return null;
		},
	} );
} )( window.wp );
