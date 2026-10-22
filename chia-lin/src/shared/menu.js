/**
 * 編輯器中讀取「外觀 → 選單」指定位置的選單，整理成兩層樹狀結構，
 * 與前台 walker 輸出相同的資料。
 */
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import { editorData, editingLang } from './lang';

const hasLink = ( url ) => !! url && url.trim() !== '' && url.trim() !== '#';

/** 正在編輯的語言在該位置指定的選單（Polylang「選單」設定）。 */
function languageMenuId( select, location ) {
	return editorData().menus?.[ location ]?.[ editingLang( select ) ] || 0;
}

export function useMenuTree( location ) {
	return useSelect(
		( select ) => {
			const { getEntityRecords } = select( coreStore );
			const locations = getEntityRecords( 'root', 'menuLocation' );
			const menuId =
				languageMenuId( select, location ) || locations?.find( ( item ) => item.name === location )?.menu;
			if ( ! menuId ) {
				return [];
			}
			const records = getEntityRecords( 'root', 'menuItem', { menus: menuId, per_page: 100 } ) || [];
			const items = [ ...records ]
				.sort( ( a, b ) => a.menu_order - b.menu_order )
				.map( ( item ) => ( {
					id: item.id,
					parent: item.parent,
					title: decodeEntities( item.title?.rendered ?? item.title?.raw ?? '' ),
					description: item.description || '',
					url: hasLink( item.url ) ? item.url : '',
				} ) );
			return items
				.filter( ( item ) => ! item.parent )
				.map( ( item ) => ( {
					...item,
					children: items.filter( ( child ) => child.parent === item.id ),
				} ) );
		},
		[ location ]
	);
}

/** 編輯器中不跟隨連結。 */
export const preventNavigation = ( event ) => {
	if ( event.target.closest( 'a' ) ) {
		event.preventDefault();
	}
};
