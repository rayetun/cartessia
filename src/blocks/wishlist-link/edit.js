/**
 * Wishlist Link — editor component.
 *
 * Shows a representative link (the live count is filled in on the site) plus a
 * page picker and design controls.
 */

import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';

const PRESETS = [
	{ label: __( 'Heart and count', 'cartessia' ), value: 'icon-count' },
	{ label: __( 'Heart only', 'cartessia' ), value: 'icon' },
	{ label: __( 'Text and count', 'cartessia' ), value: 'text' },
];

const HEART = (
	<svg viewBox="0 0 24 24" width="22" height="22" focusable="false" aria-hidden="true">
		<path d="M12 20.7 4.1 12.9a4.6 4.6 0 0 1 0-6.5 4.6 4.6 0 0 1 6.5 0l1.4 1.4 1.4-1.4a4.6 4.6 0 0 1 6.5 0 4.6 4.6 0 0 1 0 6.5Z" />
	</svg>
);

export default function Edit( { attributes, setAttributes } ) {
	const { pageId, preset, label } = attributes;

	const pages = useSelect(
		( select ) =>
			select( coreStore ).getEntityRecords( 'postType', 'page', {
				per_page: 100,
				status: 'publish',
				orderby: 'title',
				order: 'asc',
				_fields: 'id,title',
			} ),
		[]
	);

	const pageOptions = [
		{
			label: __( 'Find the page with the Wishlist block', 'cartessia' ),
			value: 0,
		},
		...( pages || [] ).map( ( page ) => ( {
			label: page.title.rendered || __( '(no title)', 'cartessia' ),
			value: page.id,
		} ) ),
	];

	const blockProps = useBlockProps( {
		className: `cartessia-wll is-preset-${ preset }`,
	} );
	const text = label || __( 'Wishlist', 'cartessia' );
	const showIcon = 'text' !== preset;
	const showCount = 'icon' !== preset;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Link', 'cartessia' ) }>
					<SelectControl
						label={ __( 'Wishlist page', 'cartessia' ) }
						help={ __(
							'The page that shows the Wishlist block. Left on automatic, the link finds it for you.',
							'cartessia'
						) }
						value={ pageId || 0 }
						options={ pageOptions }
						onChange={ ( value ) =>
							setAttributes( { pageId: parseInt( value, 10 ) || 0 } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
				<PanelBody title={ __( 'Design', 'cartessia' ) }>
					<SelectControl
						label={ __( 'Preset', 'cartessia' ) }
						value={ preset }
						options={ PRESETS }
						onChange={ ( value ) => setAttributes( { preset: value } ) }
						__nextHasNoMarginBottom
					/>
					<TextControl
						label={ __( 'Label', 'cartessia' ) }
						help={ __(
							'Shown with the Text preset; read by screen readers with every preset.',
							'cartessia'
						) }
						value={ label }
						placeholder={ __( 'Wishlist', 'cartessia' ) }
						onChange={ ( value ) => setAttributes( { label: value } ) }
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<span className="cartessia-wll__link">
					{ showIcon && <span className="cartessia-wll__icon">{ HEART }</span> }
					{ ! showIcon && <span className="cartessia-wll__label">{ text }</span> }
					{ showCount && <span className="cartessia-wll__count">2</span> }
				</span>
			</div>
		</>
	);
}
