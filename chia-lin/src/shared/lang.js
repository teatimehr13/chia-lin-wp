/**
 * 編輯器中正在編輯的語言（Polylang）：
 * 文章、頁面用文章本身的語言（inc/i18n.php 的 chln_editor_post_lang()）；
 * 範本組件以 -{語言} 結尾（如 header-en）時為該語言，與前台 chln_template_part() 依語言挑範本組件的規則相同；
 * 其他情況為預設語言。
 */
import { useSelect } from '@wordpress/data';

export const editorData = () => window.chlnEditor || {};

export function editingLang( select ) {
	const { defaultLang = '', postLang = '', menus = {} } = editorData();
	const post = select( 'core/editor' )?.getCurrentPost?.() || {};
	if ( post.type !== 'wp_template_part' && post.type !== 'wp_template' ) {
		return postLang || defaultLang;
	}
	const languages = new Set( Object.values( menus ).flatMap( ( byLang ) => Object.keys( byLang ) ) );
	const slug = post.slug || '';
	return [ ...languages ].find( ( code ) => slug.endsWith( `-${ code }` ) ) || defaultLang;
}

export const useEditingLang = () => useSelect( ( select ) => editingLang( select ), [] );
