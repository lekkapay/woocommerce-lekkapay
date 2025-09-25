( function() {
	'use strict';

	const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
	const { getSetting } = window.wc.wcSettings;
	const { decodeEntities } = window.wp.htmlEntities;
	const { createElement } = window.wp.element;

	const settings = getSetting( 'lekkapay_data', {} );
	const defaultLabel = 'LekkaPay';
	const label = decodeEntities( settings.title ) || defaultLabel;

	/**
	 * Content component
	 */
	const Content = () => {
		const description = decodeEntities( settings.description || '' );
		return createElement( 'div', {}, description );
	};

	/**
	 * Label component
	 */
	const Label = () => {
		return createElement( 'span', { style: { width: '100%' } }, label );
	};

	/**
	 * LekkaPay payment method configuration object.
	 */
	const LekkaPay = {
		name: 'lekkapay',
		label: createElement( Label, null ),
		content: createElement( Content, null ),
		edit: createElement( Content, null ),
		canMakePayment: () => true,
		ariaLabel: label,
		supports: {
			features: settings.supports || [],
		},
	};

	registerPaymentMethod( LekkaPay );

} )();