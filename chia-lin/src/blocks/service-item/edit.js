import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import { plainText } from '../../shared/text';

const ICONS = [
	{ value: '', label: __( '不顯示', 'chia-lin' ) },
	{ value: 'distribution', label: __( '藥品（泡殼、膠囊）', 'chia-lin' ) },
	{ value: 'supplement', label: __( '保健食品（瓶罐）', 'chia-lin' ) },
	{ value: 'weight', label: __( '體重計', 'chia-lin' ) },
	{ value: 'oem', label: __( '工廠', 'chia-lin' ) },
];

/** 與 render.php 相同的結構。 */
export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { eyebrow, title, summary, icon } = attributes;
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '插圖', 'chia-lin' ) }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( '右上角插圖', 'chia-lin' ) }
						value={ icon }
						options={ ICONS }
						onChange={ ( value ) => setAttributes( { icon: value } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<li { ...useBlockProps( { className: 'service-item' } ) }>
				<div className="service-card">
					{ icon && <img className="service-icon" src={ `${ window.chlnEditor?.imagesUrl || '' }services/${ icon }.svg` } alt="" width="160" height="120" /> }
					{ ( eyebrow || isSelected ) && (
						<RichText
							{ ...plainText }
							tagName="p"
							className="service-eyebrow has-en-font-family"
							value={ eyebrow }
							onChange={ ( value ) => setAttributes( { eyebrow: value } ) }
							placeholder={ __( '英文小標（留空不顯示）', 'chia-lin' ) }
						/>
					) }
					<RichText
						{ ...plainText }
						tagName="h3"
						className="service-title"
						value={ title }
						onChange={ ( value ) => setAttributes( { title: value } ) }
						placeholder={ __( '服務名稱', 'chia-lin' ) }
					/>
					{ ( summary || isSelected ) && (
						<RichText
							{ ...plainText }
							tagName="p"
							className="service-summary"
							value={ summary }
							onChange={ ( value ) => setAttributes( { summary: value } ) }
							placeholder={ __( '說明（留空不顯示）', 'chia-lin' ) }
						/>
					) }
				</div>
			</li>
		</>
	);
}
