import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls, URLInput } from '@wordpress/block-editor';
import { PanelBody, BaseControl } from '@wordpress/components';
import { BlockImage, ImageSettings, ImageToolbar } from '../../shared/image';
import { plainText } from '../../shared/text';

/** 與 render.php 相同的結構。 */
export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { heading, summary, ctaLabel, ctaUrl, image } = attributes;

	return (
		<>
			<ImageToolbar image={ image } onChange={ ( value ) => setAttributes( { image: value } ) } />
			<InspectorControls>
				<PanelBody title={ __( '按鈕', 'chia-lin' ) }>
					<BaseControl
						__nextHasNoMarginBottom
						label={ __( '按鈕連結', 'chia-lin' ) }
						help={ __( '站內頁面可填 /contact/ 這類路徑。按鈕文字或連結留空時不顯示按鈕。', 'chia-lin' ) }
					>
						<URLInput __nextHasNoMarginBottom value={ ctaUrl } onChange={ ( value ) => setAttributes( { ctaUrl: value } ) } />
					</BaseControl>
				</PanelBody>
				<PanelBody title={ __( '背景圖', 'chia-lin' ) }>
					<ImageSettings label={ __( '背景圖', 'chia-lin' ) } image={ image } onChange={ ( value ) => setAttributes( { image: value } ) } help={ __( '裝飾用背景圖，替代文字可留空。', 'chia-lin' ) } />
				</PanelBody>
			</InspectorControls>
			<section { ...useBlockProps( { className: 'cta' } ) } aria-labelledby="cta-title">
				<div className="cta-inner">
					<div className="cta-panel" data-motion>
						<BlockImage image={ image } className="cta-image" />
						<div className="cta-content">
							<RichText
								{ ...plainText }
								tagName="h2"
								className="cta-title has-en-font-family"
								id="cta-title"
								value={ heading }
								onChange={ ( value ) => setAttributes( { heading: value } ) }
								placeholder={ __( '標題', 'chia-lin' ) }
							/>
							{ ( summary || isSelected ) && (
								<RichText
									{ ...plainText }
									tagName="p"
									className="cta-summary"
									value={ summary }
									onChange={ ( value ) => setAttributes( { summary: value } ) }
									placeholder={ __( '說明（留空不顯示）', 'chia-lin' ) }
								/>
							) }
							{ ( ( ctaLabel && ctaUrl ) || isSelected ) && (
								<RichText
									{ ...plainText }
									tagName="a"
									className="button button-light arrow-link"
									value={ ctaLabel }
									onChange={ ( value ) => setAttributes( { ctaLabel: value } ) }
									placeholder={ __( '按鈕文字', 'chia-lin' ) }
								/>
							) }
						</div>
					</div>
				</div>
			</section>
		</>
	);
}
