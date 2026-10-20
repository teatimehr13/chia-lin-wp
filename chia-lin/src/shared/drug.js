/**
 * 藥品（編輯器預覽）：與 inc/drug.php 相同的卡片、麵包屑結構；資料來自 /chln/v1 預覽 API。
 */
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { Icon } from './icons';

/** 最新上架的藥品（含總篇數，供分頁預覽）；detail 為 true 時含內頁欄位與相關產品。 */
export function useDrugs( perPage, detail = false ) {
	const [ state, setState ] = useState( { items: [], total: 0 } );
	useEffect( () => {
		let active = true;
		apiFetch( { path: `/chln/v1/drugs?per_page=${ perPage }${ detail ? '&detail=1' : '' }`, parse: false } )
			.then( ( response ) => Promise.all( [ response.json(), Number( response.headers.get( 'X-Chln-Total' ) ) || 0 ] ) )
			.then( ( [ items, total ] ) => active && setState( { items, total } ) )
			.catch( () => active && setState( { items: [], total: 0 } ) );
		return () => {
			active = false;
		};
	}, [ perPage, detail ] );
	return state;
}

/** 第一層分類與子分類（依名稱排序）。 */
export function useDrugCategories() {
	const [ tree, setTree ] = useState( [] );
	useEffect( () => {
		let active = true;
		apiFetch( { path: '/chln/v1/drug-categories' } )
			.then( ( value ) => active && setTree( value ) )
			.catch( () => active && setTree( [] ) );
		return () => {
			active = false;
		};
	}, [] );
	return tree;
}

/** 與 chln_drug_card() 相同（兩個文字都空時為精簡卡）。 */
export function DrugCard( { drug, moreLabel, ingredientLabel } ) {
	return (
		<article className="drug-card">
			<a className="drug-card-media" href="/" tabIndex="-1" aria-hidden="true">
				{ drug.image && <img src={ drug.image.src } width={ drug.image.width } height={ drug.image.height } alt="" /> }
			</a>
			<div className="drug-card-body">
				{ ! moreLabel && ! ingredientLabel ? (
					<h3 className="drug-card-title">
						<a className="drug-card-link" href="/">{ drug.title }</a>
					</h3>
				) : (
					<>
						<h3 className="drug-card-title">{ drug.title }</h3>
						<p className="drug-card-ingredient">{ ingredientLabel + ( drug.fields?.ingredient || '' ) }</p>
						<a className="drug-card-more arrow-link" href="/">
							{ moreLabel }
							<span className="screen-reader-text">{ drug.title }</span>
						</a>
					</>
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
