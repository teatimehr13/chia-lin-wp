import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls, URLInput } from '@wordpress/block-editor';
import { PanelBody, BaseControl, RangeControl } from '@wordpress/components';
import { plainText } from '../../shared/text';
import { SectionIntro } from '../../shared/site';
import { NewsItem, useNews } from '../../shared/news';

/**
 * 與 render.php 相同的結構。前台沒有消息時不顯示整個區段，編輯器改為顯示提示。
 */
export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { eyebrow, heading, ctaLabel, ctaUrl, postsToShow } = attributes;
	const count = Math.max( 1, Math.min( 10, postsToShow ) );
	const posts = useNews( count );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '消息', 'chia-lin' ) }>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( '顯示則數', 'chia-lin' ) }
						help={ __( '顯示最新發布的文章；沒有文章時前台不顯示這個區段。', 'chia-lin' ) }
						value={ count }
						min={ 1 }
						max={ 10 }
						onChange={ ( value ) => setAttributes( { postsToShow: value } ) }
					/>
				</PanelBody>
				<PanelBody title={ __( '按鈕', 'chia-lin' ) }>
					<BaseControl
						__nextHasNoMarginBottom
						label={ __( '按鈕連結', 'chia-lin' ) }
						help={ __( '站內頁面可填 /news/ 這類路徑。按鈕文字或連結留空時不顯示按鈕。', 'chia-lin' ) }
					>
						<URLInput __nextHasNoMarginBottom value={ ctaUrl } onChange={ ( value ) => setAttributes( { ctaUrl: value } ) } />
					</BaseControl>
				</PanelBody>
			</InspectorControls>
			<section { ...useBlockProps( { className: 'recent-news' } ) } id="news" aria-labelledby="news-title">
				<div className="recent-news-inner">
					<div className="recent-news-grid">
						<div className="recent-news-intro">
							<SectionIntro eyebrow={ eyebrow } heading={ heading } id="news-title" onChange={ setAttributes } isSelected={ isSelected } />
							{ ( ctaLabel || isSelected ) && (
								<RichText
									{ ...plainText }
									tagName="span"
									className="button button-arrow recent-news-cta"
									value={ ctaLabel }
									onChange={ ( value ) => setAttributes( { ctaLabel: value } ) }
									placeholder={ __( '按鈕文字（留空不顯示）', 'chia-lin' ) }
								/>
							) }
						</div>
						{ posts.length > 0 ? (
							<ul className="news-list">
								{ posts.map( ( post ) => (
									<NewsItem key={ post.id } post={ post } />
								) ) }
							</ul>
						) : (
							<p className="news-empty">{ __( '目前沒有已發布的文章，前台不會顯示這個區段。', 'chia-lin' ) }</p>
						) }
					</div>
				</div>
			</section>
		</>
	);
}
