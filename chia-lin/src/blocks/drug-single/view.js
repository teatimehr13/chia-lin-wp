/**
 * 藥品內頁圖片（store「chln/drug-media」）：點左側縮圖只顯示對應的那張主圖（其餘的 hidden）。
 * 只有一張圖時 render.php 不輸出縮圖，也不啟用這個 store。
 * 伺服器端的初始畫面由 render.php 的 wp_interactivity_state() 以相同的 isCurrent 算出。
 * 放大用 WordPress 內建燈箱（core/image），與這個 store 無關。
 */
import { store, getContext } from '@wordpress/interactivity';

store( 'chln/drug-media', {
	state: {
		get isCurrent() {
			const context = getContext();
			return context.current === context.index;
		},
	},
	actions: {
		show() {
			const context = getContext();
			context.current = context.index;
		},
	},
} );
