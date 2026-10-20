import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText } from '@wordpress/block-editor';
import { plainText } from '../../shared/text';

/** 與 render.php 相同的結構。 */
export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { eyebrow, heading } = attributes;
	return (
		<header { ...useBlockProps( { className: 'page-heading' } ) }>
			<div className="page-heading-inner">
				{ ( eyebrow || isSelected ) && (
					<RichText
						{ ...plainText }
						tagName="p"
						className="page-heading-eyebrow has-en-font-family"
						value={ eyebrow }
						onChange={ ( value ) => setAttributes( { eyebrow: value } ) }
						placeholder={ __( '英文眉標（留空不顯示）', 'chia-lin' ) }
					/>
				) }
				<RichText
					{ ...plainText }
					tagName="h1"
					className="page-heading-title"
					value={ heading }
					onChange={ ( value ) => setAttributes( { heading: value } ) }
					placeholder={ __( '頁面標題', 'chia-lin' ) }
				/>
				<span className="page-heading-rule" aria-hidden="true"></span>
			</div>
		</header>
	);
}
