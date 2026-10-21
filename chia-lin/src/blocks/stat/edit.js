import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';
import { plainText } from '../../shared/text';
import { useDrugs } from '../../shared/drug';

/** 與 render.php 相同的結構。 */
export default function Edit( { attributes, setAttributes } ) {
	const { value, label, autoCount } = attributes;
	const { total } = useDrugs( 1 );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '數字', 'chia-lin' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( '自動顯示藥品數量', 'chia-lin' ) }
						help={ __( '開啟後顯示已發布的藥品數量加「+」，新增或刪除藥品時自動更新。', 'chia-lin' ) }
						checked={ autoCount }
						onChange={ ( checked ) => setAttributes( { autoCount: checked } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<li { ...useBlockProps( { className: 'stat' } ) } data-motion>
				{ autoCount ? (
					<p className="stat-value has-en-font-family">{ `${ total.toLocaleString() }+` }</p>
				) : (
					<RichText
						{ ...plainText }
						tagName="p"
						className="stat-value has-en-font-family"
						value={ value }
						onChange={ ( next ) => setAttributes( { value: next } ) }
						placeholder={ __( '數字', 'chia-lin' ) }
					/>
				) }
				<RichText
					{ ...plainText }
					tagName="p"
					className="stat-label"
					value={ label }
					onChange={ ( next ) => setAttributes( { label: next } ) }
					placeholder={ __( '說明', 'chia-lin' ) }
				/>
			</li>
		</>
	);
}
