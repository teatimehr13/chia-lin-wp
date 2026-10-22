import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { plainText } from '../../shared/text';
import { Breadcrumbs, DrugCard, useDrugCategories, useDrugs } from '../../shared/drug';
import { Icon } from '../../shared/icons';
import { preventNavigation } from '../../shared/menu';

// 與 inc/drug.php 的 CHLN_DRUG_PER_PAGE 相同。
const PER_PAGE = 24;

/**
 * 與 chln_pagination()（paginate_links() mid_size 2、end_size 1）第 1 頁相同的項目：上一頁停用。
 */
function pageItems( totalPages ) {
	const items = totalPages > 1 ? [ { type: 'prev' } ] : [];
	let dots = false;
	for ( let n = 1; n <= totalPages; n++ ) {
		if ( n === 1 ) {
			items.push( { type: 'current', n } );
			dots = true;
		} else if ( n <= 1 + 2 || n > totalPages - 1 ) {
			items.push( { type: 'page', n } );
			dots = true;
		} else if ( dots ) {
			items.push( { type: 'dots' } );
			dots = false;
		}
	}
	if ( totalPages > 1 ) {
		items.push( { type: 'next' } );
	}
	return items;
}

/** 文字欄位（側欄）。 */
function LabelControl( { label, value, onChange, help } ) {
	return <TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ label } value={ value } onChange={ onChange } help={ help } />;
}

/**
 * 與 render.php 相同的結構。編輯器以「全部產品」第 1 頁預覽（最新上架的 24 篇）；前台依網址顯示分類或搜尋結果。
 */
export default function Edit( { attributes, setAttributes } ) {
	const { sidebarTitle, eyebrow, heading, searchHeading, countLabel, inquiryLabel, sortPlaceholder, sortNewest, sortOldest, emptyText, homeLabel, allLabel, searchLabel, ingredientLabel, prevLabel, nextLabel } = attributes;
	const { items, total } = useDrugs( PER_PAGE );
	const tree = useDrugCategories();
	const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
	const pages = pageItems( Math.ceil( total / PER_PAGE ) );
	const [ countBefore, countAfter ] = countLabel.split( '%s' );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '固定文字', 'chia-lin' ) }>
					<LabelControl label={ __( '搜尋結果標題', 'chia-lin' ) } value={ searchHeading } onChange={ set( 'searchHeading' ) } help={ __( '%s 會換成搜尋的關鍵字。', 'chia-lin' ) } />
					<LabelControl label={ __( '件數', 'chia-lin' ) } value={ countLabel } onChange={ set( 'countLabel' ) } help={ __( '%s 會換成這一頁條件下的產品總數。', 'chia-lin' ) } />
					<LabelControl label={ __( '卡片「加入詢價」按鈕', 'chia-lin' ) } value={ inquiryLabel } onChange={ set( 'inquiryLabel' ) } help={ __( '留空時不顯示按鈕。', 'chia-lin' ) } />
					<LabelControl label={ __( '排序提示文字', 'chia-lin' ) } value={ sortPlaceholder } onChange={ set( 'sortPlaceholder' ) } />
					<LabelControl label={ __( '排序：新→舊', 'chia-lin' ) } value={ sortNewest } onChange={ set( 'sortNewest' ) } />
					<LabelControl label={ __( '排序：舊→新', 'chia-lin' ) } value={ sortOldest } onChange={ set( 'sortOldest' ) } />
					<LabelControl label={ __( '查無資料文字', 'chia-lin' ) } value={ emptyText } onChange={ set( 'emptyText' ) } />
					<LabelControl label={ __( '麵包屑：首頁', 'chia-lin' ) } value={ homeLabel } onChange={ set( 'homeLabel' ) } />
					<LabelControl label={ __( '麵包屑：全部產品', 'chia-lin' ) } value={ allLabel } onChange={ set( 'allLabel' ) } />
					<LabelControl label={ __( '麵包屑：搜尋結果', 'chia-lin' ) } value={ searchLabel } onChange={ set( 'searchLabel' ) } />
					<LabelControl label={ __( '主成分前綴', 'chia-lin' ) } value={ ingredientLabel } onChange={ set( 'ingredientLabel' ) } />
					<LabelControl label={ __( '分頁：上一頁', 'chia-lin' ) } value={ prevLabel } onChange={ set( 'prevLabel' ) } />
					<LabelControl label={ __( '分頁：下一頁', 'chia-lin' ) } value={ nextLabel } onChange={ set( 'nextLabel' ) } />
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps( { className: 'drug-archive' } ) } onClickCapture={ preventNavigation }>
				<header className="page-heading-inner drug-archive-heading">
					<Breadcrumbs items={ [ { label: homeLabel, url: '/' }, { label: allLabel, url: '' } ] } />
					<RichText { ...plainText } tagName="p" className="page-heading-eyebrow has-en-font-family" value={ eyebrow } onChange={ set( 'eyebrow' ) } placeholder={ __( '英文眉標（留空不顯示）', 'chia-lin' ) } />
					<RichText { ...plainText } tagName="h1" className="page-heading-title" value={ heading } onChange={ set( 'heading' ) } placeholder={ __( '標題', 'chia-lin' ) } />
				</header>
				<div className="drug-archive-inner">
					<aside className="drug-sidebar" aria-labelledby="drug-sidebar-title">
						<RichText
							{ ...plainText }
							tagName="p"
							className="drug-sidebar-title"
							id="drug-sidebar-title"
							value={ sidebarTitle }
							onChange={ set( 'sidebarTitle' ) }
							placeholder={ __( '側欄標題', 'chia-lin' ) }
						/>
						<ul className="drug-nav">
							{ allLabel && (
								<li className="drug-nav-item">
									<a className="drug-nav-parent is-active" href="/">
										<Icon name="chevron-right" className="drug-nav-icon" />
										{ allLabel }
									</a>
								</li>
							) }
							{ tree.map( ( node ) => (
								<li className="drug-nav-item" key={ node.id }>
									<a className="drug-nav-parent" href="/">
										<Icon name="chevron-right" className="drug-nav-icon" />
										{ node.name }
									</a>
								</li>
							) ) }
						</ul>
					</aside>
					<div className="drug-main">
						<div className="drug-main-head">
							<p className="drug-count">
								{ countBefore }
								{ countAfter !== undefined && (
									<>
										<strong>{ total }</strong>
										{ countAfter }
									</>
								) }
							</p>
							<form className="drug-sort" onSubmit={ ( event ) => event.preventDefault() }>
								<label className="screen-reader-text" htmlFor="drug-sort-select">
									{ sortPlaceholder }
								</label>
								<select className="drug-sort-select" id="drug-sort-select" value="" onChange={ () => {} }>
									<option value="">{ sortPlaceholder }</option>
									<option value="newest">{ sortNewest }</option>
									<option value="oldest">{ sortOldest }</option>
								</select>
								<button className="screen-reader-text" type="submit">
									{ __( '套用排序', 'chia-lin' ) }
								</button>
							</form>
						</div>
						<nav className="drug-pills" aria-label={ sidebarTitle }>
							<ul className="drug-pills-list">
								{ allLabel && (
									<li>
										<a className="drug-pill is-active" href="/">
											{ allLabel }
										</a>
									</li>
								) }
								{ tree.map( ( node ) => (
									<li key={ node.id }>
										<a className="drug-pill" href="/">
											{ node.name }
										</a>
									</li>
								) ) }
							</ul>
						</nav>
						{ items.length ? (
							<>
								<ul className="drug-grid">
									{ items.map( ( drug ) => (
										<li key={ drug.id }>
											<DrugCard drug={ drug } ingredientLabel={ ingredientLabel } inquiryLabel={ inquiryLabel } />
										</li>
									) ) }
								</ul>
								{ pages.length > 0 && (
									<nav className="pagination" aria-label={ __( '分頁', 'chia-lin' ) }>
										<ul className="pagination-list">
											{ pages.map( ( item, index ) => (
												<li key={ index }>
													{ item.type === 'prev' && (
														<span className="prev page-numbers is-disabled" aria-disabled="true">
															{ prevLabel }
														</span>
													) }
													{ item.type === 'current' && (
														<span aria-current="page" className="page-numbers current">
															{ item.n }
														</span>
													) }
													{ item.type === 'page' && (
														<a className="page-numbers" href="/">
															{ item.n }
														</a>
													) }
													{ item.type === 'dots' && <span className="page-numbers dots">…</span> }
													{ item.type === 'next' && (
														<a className="next page-numbers" href="/">
															{ nextLabel }
														</a>
													) }
												</li>
											) ) }
										</ul>
									</nav>
								) }
							</>
						) : (
							<RichText
								{ ...plainText }
								tagName="p"
								className="drug-empty"
								value={ emptyText }
								onChange={ set( 'emptyText' ) }
								placeholder={ __( '查無資料文字', 'chia-lin' ) }
							/>
						) }
					</div>
				</div>
			</div>
		</>
	);
}
