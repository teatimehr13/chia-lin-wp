/**
 * 詢價清單（Interactivity API store「chln/inquiry」）：Header（件數、滑過的清單預覽、加入後右下角通知）、
 * 產品頁（加入詢價）、詢價表單（清單列：數量、移除）共用同一份 state.items。
 *
 * 清單存在瀏覽器（localStorage，不需登入、不經過伺服器，頁面快取不受影響）；伺服器輸出時清單一律為空
 * （inc/interactivity.php 的初始 state），載入後由 callbacks.init 讀出。送出成功（?inquiry=sent）後清空。
 * 名稱、圖片只用來顯示；表單送出 items[產品 ID]=數量，伺服器以 ID 重新取得名稱（inc/site-info.php）。
 * 每個品項記錄加入時的語言（state.lang）；在其他語言的頁面開啟時，向 state.itemsUrl（inc/interactivity.php）
 * 取得該語言的產品 ID、名稱、網址與縮圖後換掉，再存回瀏覽器。
 */
import { store, getContext } from '@wordpress/interactivity';

const KEY = 'chln-inquiry-list';
const MAX_ITEMS = 50;
const MAX_QTY = 9999;
const PREVIEW = 5; // Header 預覽最多幾項
const FORM_LIMIT = 3; // 詢價表單超過幾項時收合其餘
const TOAST_MS = 4000;
const POPOVER_CLOSE_MS = 200; // 滑鼠移出後延遲關閉，經過空隙時不會閃一下

const clampQty = ( value ) => Math.min( MAX_QTY, Math.max( 1, parseInt( value, 10 ) || 1 ) );

const load = () => {
	try {
		const list = JSON.parse( window.localStorage.getItem( KEY ) || '[]' );
		return Array.isArray( list )
			? list
					.filter( ( item ) => item && Number.isInteger( item.id ) && item.id > 0 )
					.slice( 0, MAX_ITEMS )
					.map( ( item ) => ( {
						id: item.id,
						title: String( item.title || '' ),
						url: String( item.url || '' ),
						image: String( item.image || '' ),
						lang: String( item.lang || '' ),
						qty: clampQty( item.qty ),
					} ) )
			: [];
	} catch {
		return [];
	}
};

let popoverTimer = 0;
let toastTimer = 0;
let initialized = false;

const { state, actions } = store( 'chln/inquiry', {
	state: {
		get count() {
			return state.items.length;
		},
		get hasItems() {
			return state.items.length > 0;
		},
		// Header 連結的無障礙名稱：「詢價清單（3）」
		get linkLabel() {
			return state.labelFormat.replace( '%1$s', getContext().label ).replace( '%2$d', String( state.items.length ) );
		},
		get previewItems() {
			return state.items.slice( 0, PREVIEW );
		},
		// 「還有 N 項」，沒有更多時為空字串
		get moreText() {
			const more = state.items.length - PREVIEW;
			return more > 0 ? getContext().moreLabel.replace( '%d', String( more ) ) : '';
		},
		// 產品頁：這個產品是否已在清單中
		get isInList() {
			const { item } = getContext();
			return state.items.some( ( entry ) => entry.id === item.id );
		},
		// 詢價表單每一列
		get qtyName() {
			return `items[${ getContext().item.id }]`;
		},
		get removeText() {
			const { item, removeLabel } = getContext();
			return `${ removeLabel } ${ item.title }`;
		},
		// 詢價表單：超過 FORM_LIMIT 項時預設只顯示前幾項
		get hasMore() {
			return state.items.length > FORM_LIMIT;
		},
		get isCollapsedItem() {
			const { item, expanded } = getContext();
			return ! expanded && state.items.findIndex( ( entry ) => entry.id === item.id ) >= FORM_LIMIT;
		},
		get toggleText() {
			const { expanded, showAllLabel, collapseLabel } = getContext();
			return expanded ? collapseLabel : showAllLabel.replace( '%d', String( state.items.length ) );
		},
	},
	actions: {
		save() {
			try {
				window.localStorage.setItem( KEY, JSON.stringify( state.items ) );
			} catch {
				// 無痕模式等無法儲存時，清單只在這一頁有效
			}
		},
		add() {
			const { item } = getContext();
			if ( ! state.items.some( ( entry ) => entry.id === item.id ) ) {
				state.items.push( { ...item, lang: state.lang, qty: 1 } );
				actions.save();
			}
			state.toast.title = item.title;
			state.toast.image = item.image;
			state.toast.visible = true;
			actions.resumeToast();
		},
		toggleItems() {
			const context = getContext();
			context.expanded = ! context.expanded;
		},
		remove() {
			const { item } = getContext();
			state.items = state.items.filter( ( entry ) => entry.id !== item.id );
			actions.save();
		},
		setQty( event ) {
			const { item } = getContext();
			const qty = clampQty( event.target.value );
			event.target.value = String( qty );
			const found = state.items.find( ( entry ) => entry.id === item.id );
			if ( found ) {
				found.qty = qty;
				actions.save();
			}
		},
		// Header 清單預覽（只在可滑過的裝置顯示，見 header.css）
		openPopover() {
			clearTimeout( popoverTimer );
			state.popoverOpen = true;
		},
		closePopover() {
			clearTimeout( popoverTimer );
			popoverTimer = setTimeout( () => {
				state.popoverOpen = false;
			}, POPOVER_CLOSE_MS );
		},
		closeOnEscape( event ) {
			if ( event.key === 'Escape' ) {
				state.popoverOpen = false;
			}
		},
		// 加入後的通知：4 秒後消失，滑鼠移上去時暫停
		pauseToast() {
			clearTimeout( toastTimer );
		},
		resumeToast() {
			clearTimeout( toastTimer );
			toastTimer = setTimeout( () => {
				state.toast.visible = false;
			}, TOAST_MS );
		},
		dismissToast() {
			clearTimeout( toastTimer );
			state.toast.visible = false;
		},
		// 清單中有其他語言加入的品項時，換成目前語言的版本（相同產品合併數量）
		*localize() {
			const others = state.items.filter( ( item ) => item.lang !== state.lang );
			if ( ! others.length || ! state.itemsUrl ) {
				return;
			}
			const url = new URL( state.itemsUrl );
			url.searchParams.set( 'ids', others.map( ( item ) => item.id ).join( ',' ) );
			url.searchParams.set( 'lang', state.lang );
			let found;
			try {
				const response = yield window.fetch( url );
				found = response.ok ? yield response.json() : [];
			} catch {
				return;
			}
			const bySource = new Map( found.map( ( entry ) => [ entry.source, entry ] ) );
			const merged = [];
			for ( const item of state.items ) {
				const entry = item.lang === state.lang ? null : bySource.get( item.id );
				const next = entry ? { ...item, id: entry.id, title: entry.title, url: entry.url, image: entry.image, lang: state.lang } : item;
				const same = merged.find( ( other ) => other.id === next.id );
				if ( same ) {
					same.qty = clampQty( same.qty + next.qty );
				} else {
					merged.push( next );
				}
			}
			state.items = merged;
			actions.save();
		},
	},
	callbacks: {
		// 頁面上第一個使用這個 store 的區塊執行一次
		init() {
			if ( initialized ) {
				return;
			}
			initialized = true;
			state.items = load();
			if ( new URLSearchParams( window.location.search ).get( 'inquiry' ) === 'sent' ) {
				state.items = [];
				actions.save();
			}
			actions.localize();
			// 其他分頁加入或移除時同步
			window.addEventListener( 'storage', ( event ) => {
				if ( event.key === KEY ) {
					state.items = load();
				}
			} );
		},
	},
} );
