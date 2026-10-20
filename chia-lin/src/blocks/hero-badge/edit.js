import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText } from '@wordpress/block-editor';
import { plainText } from '../../shared/text';
import { Icon } from '../../shared/icons';

/** 與 render.php 相同的結構。 */
export default function Edit( { attributes, setAttributes } ) {
	return (
		<li { ...useBlockProps( { className: 'hero-badge' } ) }>
			<RichText
				{ ...plainText }
				tagName="span"
				className="hero-badge-label"
				value={ attributes.label }
				onChange={ ( value ) => setAttributes( { label: value } ) }
				placeholder={ __( '標章文字', 'chia-lin' ) }
			/>
			<Icon name="check-circle" className="hero-badge-icon" />
		</li>
	);
}
