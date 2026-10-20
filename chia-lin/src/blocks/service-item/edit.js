import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText } from '@wordpress/block-editor';
import { plainText } from '../../shared/text';

/** 與 render.php 相同的結構。 */
export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { title, summary } = attributes;
	return (
		<>
			<li { ...useBlockProps( { className: 'service-item' } ) }>
				<div className="service-row">
					<RichText
						{ ...plainText }
						tagName="span"
						className="service-title"
						value={ title }
						onChange={ ( value ) => setAttributes( { title: value } ) }
						placeholder={ __( '服務名稱', 'chia-lin' ) }
					/>
					{ ( summary || isSelected ) && (
						<RichText
							{ ...plainText }
							tagName="span"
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
