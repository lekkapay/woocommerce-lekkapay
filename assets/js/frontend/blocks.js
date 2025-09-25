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
		const featureTexts = settings.feature_texts || [];

		return createElement( 'div', {
			className: 'wc-lekkapay-payment-description',
			style: {
				marginTop: '8px',
				fontSize: '14px',
				color: '#666',
				lineHeight: '1.4'
			}
		}, [
			createElement( 'p', {
				key: 'description',
				style: { margin: '0 0 8px 0' }
			}, description ),
			// Only show feature texts if they exist
			featureTexts.length > 0 && createElement( 'div', {
				key: 'features',
				style: {
					display: 'flex',
					gap: '12px',
					fontSize: '12px',
					color: '#888',
					flexWrap: 'wrap'
				}
			}, featureTexts.map( ( text, index ) =>
				createElement( 'span', { key: `feature-${index}` }, text )
			) )
		].filter( Boolean ) ); // Remove falsy elements
	};

	/**
	 * Label component
	 */
	const Label = () => {
		const showLogo = settings.show_logo === 'yes';
		const showPaymentIcons = settings.show_payment_icons === 'yes';
		const paymentIcons = settings.payment_icons || [];

		// Build label elements based on settings
		const labelElements = [];

		// Logo and text section
		if ( showLogo ) {
			labelElements.push(
				createElement( 'div', {
					key: 'logo-section',
					className: 'wc-lekkapay-logo-section',
					style: {
						display: 'flex',
						alignItems: 'center',
						gap: '8px'
					}
				}, [
					createElement( 'img', {
						key: 'logo',
						src: settings.logo_url,
						alt: 'LekkaPay',
						className: 'wc-lekkapay-logo',
						style: {
							height: '24px',
							width: 'auto',
							maxWidth: '120px'
						}
					} ),
					createElement( 'span', {
						key: 'brand-text',
						className: 'wc-lekkapay-brand-text',
						style: {
							fontWeight: '500',
							color: '#333',
							fontSize: '16px'
						}
					}, 'LekkaPay' )
				] )
			);
		} else {
			// Show just the brand text if logo is disabled
			labelElements.push(
				createElement( 'span', {
					key: 'brand-text-only',
					className: 'wc-lekkapay-brand-text',
					style: {
						fontWeight: '500',
						color: '#333',
						fontSize: '16px'
					}
				}, 'LekkaPay' )
			);
		}

		// Payment method icons section
		if ( showPaymentIcons && paymentIcons.length > 0 ) {
			labelElements.push(
				createElement( 'div', {
					key: 'payment-icons',
					className: 'wc-lekkapay-payment-icons',
					style: {
						display: 'flex',
						gap: '4px',
						marginLeft: 'auto',
						alignItems: 'center'
					}
				}, paymentIcons.map( ( icon, index ) =>
					createElement( 'img', {
						key: `icon-${index}`,
						src: icon.url,
						alt: icon.alt,
						title: icon.title,
						className: 'wc-lekkapay-payment-icon',
						style: {
							height: '20px',
							width: 'auto',
							opacity: '0.8'
						}
					} )
				) )
			);
		}

		return createElement( 'div', {
			className: 'wc-block-components-payment-method-label wc-lekkapay-label',
			style: {
				width: '100%',
				display: 'flex',
				alignItems: 'center',
				gap: '8px'
			}
		}, labelElements );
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