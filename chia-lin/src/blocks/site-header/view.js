/**
 * Header 選單的互動（Script Module，跟著 site-header 區塊載入）。
 *
 * 手機選單是原生 popover（render.php 的 [data-nav-panel]），開關、Esc、點外面關閉與焦點由瀏覽器處理。這裡只補：
 * - 下拉：桌面寬度滑過展開、移出後延遲收合；點按鈕開關（手機選單裡也一樣）；↓ 鍵進入、Esc 收合並把焦點還給按鈕。
 * - 手機選單：點連結後關閉（同頁錨點不換頁時），切到桌面寬度時關閉。
 *
 * 依賴的屬性（不依賴 class）：
 *   [data-nav]                     Header 外框；data-nav-desktop 可改桌面寬度（預設 (min-width: 992px)，與 header.css 相同）
 *   [data-nav-panel]               手機選單（popover）
 *   [data-nav-item] > [data-nav-trigger]  有下拉的第一層項目與按鈕（aria-controls 指向下拉，選單 walker 輸出在對應的 <li> 內）
 * 下拉的狀態寫在 item、trigger、submenu 的 data-state="open|closed"，CSS 依此設計樣式。
 */

const root = document.querySelector( '[data-nav]' );

if ( root ) {
	const desktop = window.matchMedia( root.dataset.navDesktop || '(min-width: 992px)' );
	const panel = root.querySelector( '[data-nav-panel]' );
	const items = Array.from( root.querySelectorAll( '[data-nav-item]' ) );

	const isPanelOpen = () => !! panel && panel.matches( ':popover-open' );

	if ( panel ) {
		panel.addEventListener( 'click', ( event ) => {
			if ( event.target.closest( 'a' ) && isPanelOpen() ) {
				panel.hidePopover();
			}
		} );
		desktop.addEventListener( 'change', () => {
			if ( desktop.matches && isPanelOpen() ) {
				panel.hidePopover();
			}
		} );
	}

	const partsOf = ( item ) => {
		const trigger = item.querySelector( '[data-nav-trigger]' );
		const submenu = trigger ? document.getElementById( trigger.getAttribute( 'aria-controls' ) ) : null;
		return { trigger, submenu };
	};

	const setOpen = ( target, open ) => {
		items.forEach( ( item ) => {
			const isOpen = item === target && open;
			const state = isOpen ? 'open' : 'closed';
			const { trigger, submenu } = partsOf( item );
			item.dataset.state = state;
			trigger?.setAttribute( 'aria-expanded', String( isOpen ) );
			trigger?.setAttribute( 'data-state', state );
			if ( submenu ) {
				submenu.dataset.state = state;
				submenu.inert = ! isOpen;
			}
		} );
	};

	let closeTimer = 0;
	const cancelClose = () => window.clearTimeout( closeTimer );

	items.forEach( ( item ) => {
		const { trigger, submenu } = partsOf( item );
		if ( ! trigger || ! submenu ) {
			return;
		}
		item.addEventListener( 'pointerenter', () => {
			if ( desktop.matches ) {
				cancelClose();
				setOpen( item, true );
			}
		} );
		item.addEventListener( 'pointerleave', () => {
			if ( desktop.matches ) {
				cancelClose();
				closeTimer = window.setTimeout( () => setOpen( item, false ), 260 );
			}
		} );
		item.addEventListener( 'focusout', () => {
			window.setTimeout( () => {
				if ( ! item.contains( document.activeElement ) ) {
					setOpen( item, false );
				}
			} );
		} );
		trigger.addEventListener( 'click', () => setOpen( item, trigger.getAttribute( 'aria-expanded' ) !== 'true' ) );
		trigger.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'ArrowDown' ) {
				event.preventDefault();
				setOpen( item, true );
				submenu.querySelector( 'a' )?.focus();
			}
		} );
		submenu.addEventListener( 'click', ( event ) => {
			if ( event.target.closest( 'a' ) ) {
				setOpen( item, false );
			}
		} );
	} );

	document.addEventListener( 'pointerdown', ( event ) => {
		if ( ! event.target.closest( '[data-nav-item]' ) ) {
			setOpen( null, false );
		}
	} );

	// 下拉開著時 Esc 只收合下拉（不讓瀏覽器同時關掉手機選單）.
	document.addEventListener(
		'keydown',
		( event ) => {
			const openItem = event.key === 'Escape' && items.find( ( item ) => item.dataset.state === 'open' );
			if ( openItem ) {
				event.preventDefault();
				event.stopImmediatePropagation();
				setOpen( openItem, false );
				partsOf( openItem ).trigger?.focus();
			}
		},
		true
	);

	desktop.addEventListener( 'change', () => setOpen( null, false ) );
}
