/**
 * 藥品列表（store「chln/drug-archive」）：
 *   - 換頁不重新載入：側欄分類、手機分類列、分頁、排序改由 Interactivity Router 取得新頁面，
 *     只替換整個列表區塊（render.php 的 data-wp-router-region），網址、上一頁、分頁標題照常更新；
 *     新列表的開頭已捲出畫面上方時（例如在頁尾點分頁），捲回列表開頭；
 *     每次點擊都取得最新的頁面，滑鼠移過連結時先預載；等待時點的分類先變色、等久了列表變淡（見 go()）。
 *     沒有 JS 或載入失敗時，連結與排序表單照一般方式整頁載入。
 *   - 手機分類列（原生橫向捲動）：把目前的分類捲到可見位置；左右還有內容時加 is-more-start／is-more-end
 *     （CSS 邊緣淡出）；滑鼠可按住拖曳，拖曳後放開不會誤點到分類。
 * 換頁後新的分類列由 data-wp-init 重新套用。
 */
import { store, getElement } from '@wordpress/interactivity';

// 只攔截這些範圍內的連結；卡片（產品頁）、麵包屑照一般連結.
const NAV_LINKS = '.drug-nav a, .drug-pills a, .pagination a';

const isPlainClick = ( event ) => event.button === 0 && ! event.metaKey && ! event.ctrlKey && ! event.shiftKey && ! event.altKey;

// 列表開頭（件數與排序那一列）在固定 Header 底下被遮住或捲出畫面時，捲回來.
const revealList = () => {
	const main = document.querySelector( '.drug-main' );
	if ( ! main ) {
		return;
	}
	const header = document.querySelector( '.site-header' );
	const offset = ( header ? header.getBoundingClientRect().bottom : 0 ) + 24;
	const top = main.getBoundingClientRect().top;
	if ( top < offset ) {
		window.scrollTo( {
			top: window.scrollY + top - offset,
			behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth',
		} );
	}
};

// 資料一律是最新的：router 會快取看過的頁面，點擊時改為重新向伺服器取得（force）；
// 滑鼠移到連結上時先預載，5 秒內點下去就直接用預載的那份，不必再等一次. 上一頁、下一頁沿用快取.
const FRESH_MS = 5000;
const fetchedAt = new Map();
const isFresh = ( url ) => Date.now() - ( fetchedAt.get( url ) || 0 ) < FRESH_MS;
const loadRouter = () => import( '@wordpress/interactivity-router' );

// 載入中：點的連結立刻加 is-pending（分類先變成選取色）；等超過 LOADING_DELAY 才在列表區塊加 is-loading（drug.css：列表變淡），
// 快取的頁面通常不到這個時間就換好，不會一閃一閃. 換好後新列表的 class 由伺服器輸出，這裡加的一律拿掉.
const LOADING_DELAY = 200;

function* go( url, link = null ) {
	const region = document.querySelector( '[data-wp-router-region="chln/drug-archive"]' );
	link?.classList.add( 'is-pending' );
	const timer = window.setTimeout( () => region?.classList.add( 'is-loading' ), LOADING_DELAY );
	try {
		const { actions: router } = yield loadRouter();
		yield router.navigate( url, { force: ! isFresh( url ) } );
		fetchedAt.delete( url );
		revealList();
	} catch {
		window.location.assign( url );
	} finally {
		window.clearTimeout( timer );
		region?.classList.remove( 'is-loading' );
		link?.classList.remove( 'is-pending' );
	}
}

store( 'chln/drug-archive', {
	actions: {
		*navigate( event ) {
			const link = event.target.closest( 'a[href]' );
			if ( ! link || ! link.matches( NAV_LINKS ) || event.defaultPrevented || ! isPlainClick( event ) || link.target ) {
				return;
			}
			event.preventDefault();
			yield* go( link.href, link );
		},
		*prefetch( event ) {
			const link = event.target.closest( 'a[href]' );
			if ( ! link || ! link.matches( NAV_LINKS ) || link.target || isFresh( link.href ) ) {
				return;
			}
			fetchedAt.set( link.href, Date.now() );
			try {
				const { actions: router } = yield loadRouter();
				yield router.prefetch( link.href, { force: true } );
			} catch {
				fetchedAt.delete( link.href );
			}
		},
		// 排序：選了就換頁（沒有 JS 時用表單內的按鈕送出）；搜尋結果保留關鍵字 s.
		*sort( event ) {
			const { form } = event.target;
			const url = new URL( form.action );
			new FormData( form ).forEach( ( value, key ) => {
				if ( value ) {
					url.searchParams.set( key, value );
				}
			} );
			yield* go( url.href );
		},
	},
	callbacks: {
		initPills() {
			const { ref: pills } = getElement();
			const active = pills.querySelector( '.is-active' );
			if ( active && pills.scrollWidth > pills.clientWidth ) {
				pills.scrollLeft = active.offsetLeft - pills.offsetLeft;
			}

			const update = () => {
				const max = pills.scrollWidth - pills.clientWidth;
				pills.classList.toggle( 'is-more-start', pills.scrollLeft > 1 );
				pills.classList.toggle( 'is-more-end', pills.scrollLeft < max - 1 );
			};
			update();
			pills.addEventListener( 'scroll', update, { passive: true } );
			const observer = new ResizeObserver( update );
			observer.observe( pills );

			// 滑鼠拖曳：移動超過 5px 才算拖曳，之後的 click 取消一次（也不會觸發換頁）.
			let startX = 0;
			let startScroll = 0;
			let pressed = false;
			let dragged = false;

			pills.addEventListener( 'pointerdown', ( event ) => {
				if ( event.pointerType !== 'mouse' || event.button !== 0 ) {
					return;
				}
				pressed = true;
				dragged = false;
				startX = event.clientX;
				startScroll = pills.scrollLeft;
			} );
			pills.addEventListener( 'pointermove', ( event ) => {
				if ( ! pressed ) {
					return;
				}
				const dx = event.clientX - startX;
				if ( ! dragged && Math.abs( dx ) > 5 ) {
					dragged = true;
					pills.setPointerCapture( event.pointerId );
					pills.classList.add( 'is-dragging' );
				}
				if ( dragged ) {
					pills.scrollLeft = startScroll - dx;
				}
			} );
			const release = () => {
				pressed = false;
				pills.classList.remove( 'is-dragging' );
			};
			pills.addEventListener( 'pointerup', release );
			pills.addEventListener( 'pointercancel', release );
			pills.addEventListener(
				'click',
				( event ) => {
					if ( ! dragged ) {
						return;
					}
					event.preventDefault();
					event.stopPropagation();
					dragged = false;
				},
				true
			);
			// 避免瀏覽器把連結當成檔案拖走.
			pills.addEventListener( 'dragstart', ( event ) => event.preventDefault() );

			return () => observer.disconnect();
		},
	},
} );
