import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { plainText } from '../../shared/text';
import { SearchForm } from '../../shared/site';

/** 與 render.php 相同的結構。 */
export default function Edit( { attributes, setAttributes } ) {
	const { heading, searchPlaceholder } = attributes;
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '搜尋框', 'chia-lin' ) }>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( '搜尋框提示文字', 'chia-lin' ) }
						value={ searchPlaceholder }
						onChange={ ( value ) => setAttributes( { searchPlaceholder: value } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps( { className: 'not-found' } ) }>
				<RichText
					{ ...plainText }
					tagName="h1"
					className="not-found-title"
					value={ heading }
					onChange={ ( value ) => setAttributes( { heading: value } ) }
					placeholder={ __( '標題', 'chia-lin' ) }
				/>
				<SearchForm className="not-found-search" placeholder={ searchPlaceholder } withButton={ false } />
			</div>
		</>
	);
}
