/**
 * 網站層級的資料（編輯器）：Logo、聯絡資訊、詢價設定，與前台讀同一個來源。
 * 聯絡資訊（inc/site-info.php）與詢價設定（外掛「詢價表單」）是網站設定，以 useEntityProp 讀寫：
 * 在 Footer 或聯絡頁任一處修改，存檔時一起儲存，兩邊同步。
 */
import { __ } from '@wordpress/i18n';
import { useSelect } from '@wordpress/data';
import { store as coreStore, useEntityProp } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import { RichText } from '@wordpress/block-editor';
import { plainText } from './text';
import { Icon } from './icons';
import { editorData, useEditingLang } from './lang';

export const CONTACT_DEFAULTS = {
	phone: '02-8511-0508',
	fax: '02-8511-0506',
	email: 'chialin50@kimo.com',
	address: '新北市三重區新北大道二段139巷29號',
};

// 外掛「詢價表單」的設定（site_inquiry）；實際值一律來自網站設定，這裡只在載入前暫用.
export const INQUIRY_DEFAULTS = {
	recipient: '',
	success: '已收到您的訊息，我們將於兩個工作日內回覆。',
};

/**
 * 網站設定中的物件欄位：回傳 [ 值, 更新單一欄位, 唯讀欄位 ]。
 * 編輯其他語言時，有翻譯的欄位（地址、成功訊息）顯示翻譯且唯讀：設定存的是預設語言的原文，
 * 翻譯在「語言 → 翻譯字串」修改。
 */
function useSiteObject( name, defaults ) {
	const [ value, setValue ] = useEntityProp( 'root', 'site', name );
	const lang = useEditingLang();
	const current = { ...defaults, ...( value || {} ) };
	const translated = editorData().translated?.[ lang ]?.[ name ] || {};
	const update = ( key, next ) => setValue( { ...current, [ key ]: next } );
	return [ { ...current, ...translated }, update, Object.keys( translated ) ];
}

/** 唯讀欄位的提示。 */
export const translatedFieldHelp = () => __( '這是翻譯後的文字，請到「語言 → 翻譯字串」修改。', 'chia-lin' );

export const useContact = () => useSiteObject( 'chln_contact', CONTACT_DEFAULTS );
export const useInquirySettings = () => useSiteObject( 'site_inquiry', INQUIRY_DEFAULTS );

/** 與 chln_tel_url() 相同。 */
export const telUrl = ( phone ) => {
	const number = ( phone || '' ).replace( /[^0-9+]/g, '' );
	return number ? `tel:${ number }` : '';
};

/**
 * 與 chln_site_logo() 相同：網站 Logo，未設定時顯示網站標題。
 */
export function SiteLogo( { className } ) {
	const { logo, title } = useSelect( ( select ) => {
		const { getEntityRecord } = select( coreStore );
		const site = getEntityRecord( 'root', 'site' );
		const id = site?.site_logo;
		return {
			title: decodeEntities( site?.title || '' ),
			logo: id ? getEntityRecord( 'postType', 'attachment', id, { context: 'view' } ) : null,
		};
	}, [] );
	return (
		<a className={ className } href="/" rel="home">
			{ logo ? (
				<img
					className="site-logo-image"
					src={ logo.source_url }
					width={ logo.media_details?.width }
					height={ logo.media_details?.height }
					alt={ title }
				/>
			) : (
				<span className="site-logo-text">{ title }</span>
			) }
		</a>
	);
}

/**
 * 與 chln_section_intro() 相同的區段標題組。
 */
export function SectionIntro( { eyebrow, heading, id, onChange, isSelected } ) {
	return (
		<div className="section-intro">
			{ ( eyebrow || isSelected ) && (
				<RichText
					{ ...plainText }
					tagName="p"
					className="section-eyebrow has-en-font-family"
					value={ eyebrow }
					onChange={ ( value ) => onChange( { eyebrow: value } ) }
					placeholder={ __( '英文眉標（留空不顯示）', 'chia-lin' ) }
				/>
			) }
			<RichText
				{ ...plainText }
				tagName="h2"
				className="section-title"
				id={ id }
				value={ heading }
				onChange={ ( value ) => onChange( { heading: value } ) }
				placeholder={ __( '標題', 'chia-lin' ) }
			/>
		</div>
	);
}

/**
 * 與 chln_search_form() 相同的搜尋表單（編輯器中不送出）。
 */
export function SearchForm( { className, placeholder, withButton = true } ) {
	return (
		<form className={ className } role="search" onSubmit={ ( event ) => event.preventDefault() }>
			<label className="screen-reader-text">{ __( '搜尋產品', 'chia-lin' ) }</label>
			<input className="search-input" type="search" placeholder={ placeholder } readOnly />
			{ withButton && (
				<button className="search-submit" type="submit" aria-label={ __( '搜尋', 'chia-lin' ) }>
					<Icon name="search" className="search-icon" />
				</button>
			) }
		</form>
	);
}
