import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl, Notice } from '@wordpress/components';
import { plainText } from '../../shared/text';
import { Breadcrumbs } from '../../shared/drug';
import { preventNavigation } from '../../shared/menu';
import { NewsItem, useNews } from '../../shared/news';

/**
 * 與 render.php 相同的結構，以最新 10 則預覽（分頁在編輯器不顯示）。
 */
export default function Edit( { attributes, setAttributes } ) {
	const { eyebrow, heading, homeLabel, emptyText, prevLabel, nextLabel } = attributes;
	const posts = useNews( 10 );
	const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '固定文字', 'chia-lin' ) }>
					<Notice status="info" isDismissible={ false }>
						{ __( '消息內容請到「文章」新增或修改；每頁則數在「設定 → 閱讀」。', 'chia-lin' ) }
					</Notice>
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '麵包屑：首頁', 'chia-lin' ) } value={ homeLabel } onChange={ set( 'homeLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '沒有消息時的文字', 'chia-lin' ) } value={ emptyText } onChange={ set( 'emptyText' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '分頁：上一頁', 'chia-lin' ) } value={ prevLabel } onChange={ set( 'prevLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '分頁：下一頁', 'chia-lin' ) } value={ nextLabel } onChange={ set( 'nextLabel' ) } />
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps( { className: 'news-archive' } ) } onClickCapture={ preventNavigation }>
				<header className="page-heading-inner news-archive-heading">
					<Breadcrumbs items={ [ { label: homeLabel, url: '/' }, { label: heading, url: '' } ] } />
					<RichText { ...plainText } tagName="p" className="page-heading-eyebrow has-en-font-family" value={ eyebrow } onChange={ set( 'eyebrow' ) } placeholder={ __( '眉標（留空不顯示）', 'chia-lin' ) } />
					<RichText { ...plainText } tagName="h1" className="page-heading-title" value={ heading } onChange={ set( 'heading' ) } placeholder={ __( '標題', 'chia-lin' ) } />
				</header>
				<div className="news-archive-inner">
					{ posts.length > 0 ? (
						<ul className="news-list">
							{ posts.map( ( post ) => (
								<NewsItem key={ post.id } post={ post } excerpt />
							) ) }
						</ul>
					) : (
						<p className="news-empty">{ emptyText }</p>
					) }
				</div>
			</div>
		</>
	);
}
