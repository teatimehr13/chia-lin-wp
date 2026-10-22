/**
 * 藥品（編輯器預覽）：與 inc/drug.php 相同的卡片、麵包屑結構；資料來自 /chln/v1 預覽 API。
 */
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { Icon } from './icons';
import { useEditingLang } from './lang';

/** 最新上架的藥品（含總篇數，供分頁預覽）；detail 為 true 時含內頁欄位與相關產品。 */
export function useDrugs( perPage, detail = false ) {
	const [ state, setState ] = useState( { items: [], total: 0 } );
	const lang = useEditingLang();
	useEffect( () => {
		let active = true;
		apiFetch( { path: `/chln/v1/drugs?per_page=${ perPage }${ detail ? '&detail=1' : '' }&lang=${ lang }`, parse: false } )
			.then( ( response ) => Promise.all( [ response.json(), Number( response.headers.get( 'X-Chln-Total' ) ) || 0 ] ) )
			.then( ( [ items, total ] ) => active && setState( { items, total } ) )
			.catch( () => active && setState( { items: [], total: 0 } ) );
		return () => {
			active = false;
		};
	}, [ perPage, detail, lang ] );
	return state;
}

/** 第一層分類與子分類（依名稱排序）。 */
export function useDrugCategories() {
	const [ tree, setTree ] = useState( [] );
	const lang = useEditingLang();
	useEffect( () => {
		let active = true;
		apiFetch( { path: `/chln/v1/drug-categories?lang=${ lang }` } )
			.then( ( value ) => active && setTree( value ) )
			.catch( () => active && setTree( [] ) );
		return () => {
			active = false;
		};
	}, [ lang ] );
	return tree;
}

/** 與 chln_drug_card() 相同（兩個文字都空時為精簡卡）；inquiryLabel 有值時在底部加「加入詢價」按鈕（列表頁）。 */
export function DrugCard( { drug, ingredientLabel, inquiryLabel = '' } ) {
	return (
		<article className="drug-card" data-title={ drug.title }>
			<a className="drug-card-media" href="/" tabIndex="-1" aria-hidden="true">
				{ drug.image && <img src={ drug.image.src } width={ drug.image.width } height={ drug.image.height } alt="" /> }
			</a>
			<div className="drug-card-body">
				<h3 className="drug-card-title">
					<a className="drug-card-title-link" href="/">{ drug.title }</a>
				</h3>
				<p className="drug-card-ingredient">{ ingredientLabel + ( drug.fields?.ingredient || '' ) }</p>
				{ inquiryLabel && (
					<button className="drug-card-add" type="button">
						{ inquiryLabel }
					</button>
				) }
			</div>
		</article>
	);
}

/** 與 chln_breadcrumbs() 相同。items：[ { label, url } ]，最後一項為目前頁面。 */
export function Breadcrumbs( { items } ) {
	return (
		<nav className="breadcrumbs" aria-label="麵包屑">
			<ol>
				{ items.map( ( item, index ) => {
					const icon = index === 0 ? <Icon name="home" className="breadcrumbs-home" /> : null;
					const isCurrent = index === items.length - 1 || ! item.url;
					return (
						<li key={ index }>
							{ isCurrent ? (
								<span aria-current="page">
									{ icon }
									{ item.label }
								</span>
							) : (
								<a href={ item.url }>
									{ icon }
									{ item.label }
								</a>
							) }
						</li>
					);
				} ) }
			</ol>
		</nav>
	);
}
