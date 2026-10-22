/**
 * 藥品內頁圖片（store「chln/drug-media」）：點左側縮圖切換主圖（src、srcset、alt）與放大連結。
 * 只有一張圖時 render.php 不輸出縮圖，也不啟用這個 store。
 * 伺服器端的初始畫面由 render.php 的 wp_interactivity_state() 以相同的 image、isCurrent 算出。
 */
import { store, getContext } from '@wordpress/interactivity';

store( 'chln/drug-media', {
	state: {
		get image() {
			const context = getContext();
			return context.images[ context.current ];
		},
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
