import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls, URLInput } from '@wordpress/block-editor';
import { PanelBody, BaseControl, RangeControl, TextControl } from '@wordpress/components';
import { plainText } from '../../shared/text';
import { SectionIntro } from '../../shared/site';
import { DrugCard, useDrugs } from '../../shared/drug';

/**
 * 與 render.php 相同的結構。輪播在編輯器不捲動，顯示前幾張（與前台初始畫面相同）。
 */
export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { eyebrow, heading, summary, ctaLabel, ctaUrl, postsToShow, ingredientLabel } = attributes;
	const count = Math.max( 1, Math.min( 12, postsToShow ) );
	const { items } = useDrugs( count );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '品項', 'chia-lin' ) }>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( '顯示篇數', 'chia-lin' ) }
						help={ __( '顯示最新上架的藥品。', 'chia-lin' ) }
						value={ count }
						min={ 1 }
						max={ 12 }
						onChange={ ( value ) => setAttributes( { postsToShow: value } ) }
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( '主成分前綴', 'chia-lin' ) }
						value={ ingredientLabel }
						onChange={ ( value ) => setAttributes( { ingredientLabel: value } ) }
					/>
				</PanelBody>
				<PanelBody title={ __( '按鈕', 'chia-lin' ) }>
					<BaseControl
						__nextHasNoMarginBottom
						label={ __( '按鈕連結', 'chia-lin' ) }
						help={ __( '站內頁面可填 /products/ 這類路徑。按鈕文字或連結留空時不顯示按鈕。', 'chia-lin' ) }
					>
						<URLInput __nextHasNoMarginBottom value={ ctaUrl } onChange={ ( value ) => setAttributes( { ctaUrl: value } ) } />
					</BaseControl>
				</PanelBody>
			</InspectorControls>
			<section { ...useBlockProps( { className: 'recent-products' } ) } id="products" aria-labelledby="products-title">
				<div className="recent-products-inner" data-motion>
					<div className="recent-products-head">
						<div className="recent-products-intro">
							<SectionIntro eyebrow={ eyebrow } heading={ heading } id="products-title" onChange={ setAttributes } isSelected={ isSelected } />
							{ ( summary || isSelected ) && (
								<RichText
									{ ...plainText }
									tagName="p"
									className="recent-products-summary"
									value={ summary }
									onChange={ ( value ) => setAttributes( { summary: value } ) }
									placeholder={ __( '說明（留空不顯示）', 'chia-lin' ) }
								/>
							) }
						</div>
						<div className="recent-products-actions">
							{ ( ( ctaLabel && ctaUrl ) || isSelected ) && (
								<RichText
									{ ...plainText }
									tagName="a"
									className="button button-arrow"
									value={ ctaLabel }
									onChange={ ( value ) => setAttributes( { ctaLabel: value } ) }
									placeholder={ __( '按鈕文字', 'chia-lin' ) }
								/>
							) }
						</div>
					</div>
					<div className="product-slider">
						<ul className="product-slider-track">
							{ items.map( ( drug ) => (
								<li className="product-slider-slide" key={ drug.id }>
									<DrugCard drug={ drug } ingredientLabel={ ingredientLabel } />
								</li>
							) ) }
						</ul>
					</div>
				</div>
			</section>
		</>
	);
}
