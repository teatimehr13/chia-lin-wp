import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl, Notice } from '@wordpress/components';
import { useEntityRecords } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import { Breadcrumbs } from '../../shared/drug';
import { preventNavigation } from '../../shared/menu';
import { Icon } from '../../shared/icons';
import { editorData, useEditingLang } from '../../shared/lang';

/**
 * 與 render.php 相同的結構，以最新一則消息預覽。
 */
export default function Edit( { attributes, setAttributes } ) {
	const { homeLabel, prevLabel, nextLabel, backLabel } = attributes;
	const lang = useEditingLang();
	const { records } = useEntityRecords( 'postType', 'post', { per_page: 2, status: 'publish', chln_lang: lang, _fields: 'id,date,title,content' } );
	const post = records?.[ 0 ];
	const older = records?.[ 1 ];
	const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
	const title = decodeEntities( post?.title?.rendered || '' );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '固定文字', 'chia-lin' ) }>
					<Notice status="info" isDismissible={ false }>
						{ __( '以最新一則消息預覽；消息內容請到「文章」修改。', 'chia-lin' ) }
					</Notice>
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '麵包屑：首頁', 'chia-lin' ) } value={ homeLabel } onChange={ set( 'homeLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '上一則', 'chia-lin' ) } value={ prevLabel } onChange={ set( 'prevLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '下一則', 'chia-lin' ) } value={ nextLabel } onChange={ set( 'nextLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '回列表', 'chia-lin' ) } value={ backLabel } onChange={ set( 'backLabel' ) } />
				</PanelBody>
			</InspectorControls>
			<article { ...useBlockProps( { className: 'news-single' } ) } onClickCapture={ preventNavigation }>
				<div className="news-single-inner">
					<Breadcrumbs items={ [ { label: homeLabel, url: '/' }, { label: editorData().newsTitles?.[ lang ] || __( '最新消息', 'chia-lin' ), url: '/' }, { label: title, url: '' } ] } />
					<header className="news-single-header">
						<time className="news-date has-en-font-family">{ ( post?.date || '' ).slice( 0, 10 ).replaceAll( '-', '.' ) }</time>
						<h1 className="news-single-title">{ title }</h1>
					</header>
					<div className="news-single-content chln-entry-content" dangerouslySetInnerHTML={ { __html: post?.content?.rendered || '' } } />
					<nav className="news-nav">
						{ older ? (
							<a className="news-nav-item is-prev" href="/">
								<Icon name="arrow-back" className="news-nav-icon" />
								<span className="news-nav-text">
									<span className="news-nav-label">{ prevLabel }</span>
									<span className="news-nav-title">{ decodeEntities( older.title?.rendered || '' ) }</span>
								</span>
							</a>
						) : (
							<span className="news-nav-item is-prev" />
						) }
						<a className="button button-outline news-nav-back" href="/">{ backLabel }</a>
						<span className="news-nav-item is-next">
							<span className="news-nav-text">
								<span className="news-nav-label">{ nextLabel }</span>
							</span>
						</span>
					</nav>
				</div>
			</article>
		</>
	);
}
