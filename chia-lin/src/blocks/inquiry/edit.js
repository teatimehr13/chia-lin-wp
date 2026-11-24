import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl, TextareaControl, Notice } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { plainText } from '../../shared/text';
import { useContact, useInquirySettings, translatedFieldHelp } from '../../shared/site';
import { LineIcon } from '../../shared/icons';

// 與外掛「詢價表單」的 site_inquiry_fields() 相同的順序（外掛預設欄位）。
const FIELDS = [
	{ name: 'company', labelKey: 'companyLabel', type: 'text', required: false },
	{ name: 'name', labelKey: 'nameLabel', type: 'text', required: true },
	{ name: 'phone', labelKey: 'phoneLabel', type: 'tel', required: true },
	{ name: 'email', labelKey: 'emailLabel', type: 'email', required: true },
	{ name: 'message', labelKey: 'messageLabel', type: 'textarea', required: true },
];

// 左欄聯絡資訊：內容是網站設定（與 Footer 共用），可直接在畫面上修改。
const INFOS = [
	{ key: 'phone', labelKey: 'infoPhoneLabel', name: __( '電話', 'chia-lin' ) },
	{ key: 'fax', labelKey: 'infoFaxLabel', name: __( '傳真', 'chia-lin' ) },
	{ key: 'email', labelKey: 'infoEmailLabel', name: 'Email' },
	{ key: 'address', labelKey: 'infoAddressLabel', name: __( '地址', 'chia-lin' ) },
];

/**
 * 與 render.php 相同的結構。成功訊息與通知信收件人是網站設定（側欄）；詢價清單在前台依訪客加入的產品列出，
 * 編輯器只顯示標題列。
 */
export default function Edit( { attributes, setAttributes } ) {
	const { submitLabel, invalidMessage, errorMessage, requiredLabel } = attributes;
	const [ contact, setContact, lockedContact ] = useContact();
	const [ settings, setSettings, lockedSettings ] = useInquirySettings();
	const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
	// 網站設定已載入但沒有 site_inquiry：外掛「詢價表單」沒有啟用，前台不會輸出這個區塊。
	const pluginMissing = useSelect( ( select ) => {
		const site = select( coreStore ).getEntityRecord( 'root', 'site' );
		return !! site && ! ( 'site_inquiry' in site );
	}, [] );

	return (
		<>
			<InspectorControls>
				{ pluginMissing && (
					<Notice status="warning" isDismissible={ false }>
						{ __( '外掛「詢價表單」沒有啟用：前台不會顯示這個區塊，表單也無法送出。', 'chia-lin' ) }
					</Notice>
				) }
				<PanelBody title={ __( '表單', 'chia-lin' ) }>
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '必填標記', 'chia-lin' ) } value={ requiredLabel } onChange={ set( 'requiredLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '必填未填的提示', 'chia-lin' ) } help={ __( '送出時必填欄位是空的，框線變紅並在欄位下方顯示這段文字。', 'chia-lin' ) } value={ attributes.requiredError } onChange={ set( 'requiredError' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( 'Email 格式錯誤的提示', 'chia-lin' ) } value={ attributes.emailError } onChange={ set( 'emailError' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '地圖連結文字', 'chia-lin' ) } help={ __( '接在地址下方，以 Google 地圖開啟地址；留空時不顯示。', 'chia-lin' ) } value={ attributes.mapLinkLabel } onChange={ set( 'mapLinkLabel' ) } />
				</PanelBody>
				<PanelBody title={ __( '聯絡資訊的標籤', 'chia-lin' ) } initialOpen={ false }>
					<p>{ __( '畫面上只顯示圖示，標籤給螢幕閱讀器唸出。', 'chia-lin' ) }</p>
					{ INFOS.map( ( info ) => (
						<TextControl key={ info.key } __nextHasNoMarginBottom __next40pxDefaultSize label={ info.name } value={ attributes[ info.labelKey ] } onChange={ set( info.labelKey ) } />
					) ) }
				</PanelBody>
				<PanelBody title={ __( '詢價清單', 'chia-lin' ) }>
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '數量欄位名稱', 'chia-lin' ) } value={ attributes.qtyLabel } onChange={ set( 'qtyLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '移除按鈕文字', 'chia-lin' ) } value={ attributes.removeLabel } onChange={ set( 'removeLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '超過 3 項時：顯示全部', 'chia-lin' ) } help={ __( '%d 會換成總項數。', 'chia-lin' ) } value={ attributes.showAllLabel } onChange={ set( 'showAllLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '收合', 'chia-lin' ) } value={ attributes.collapseLabel } onChange={ set( 'collapseLabel' ) } />
				</PanelBody>
				<PanelBody title={ __( '送出後', 'chia-lin' ) }>
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '完成標題', 'chia-lin' ) } help={ __( '送出成功時，表單改為完成區塊：標題、成功訊息、按鈕與「再填寫」連結。', 'chia-lin' ) } value={ attributes.doneTitle } onChange={ set( 'doneTitle' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '完成區塊按鈕文字', 'chia-lin' ) } value={ attributes.doneLinkLabel } onChange={ set( 'doneLinkLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '完成區塊按鈕連結', 'chia-lin' ) } value={ attributes.doneLinkUrl } onChange={ set( 'doneLinkUrl' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '再填寫連結文字', 'chia-lin' ) } value={ attributes.againLabel } onChange={ set( 'againLabel' ) } />
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="email"
						label={ __( '通知信收件人', 'chia-lin' ) }
						help={ __( '每筆詢價會寄一封通知信到這個信箱，直接回覆即可回給客戶。', 'chia-lin' ) }
						value={ settings.recipient }
						onChange={ ( value ) => setSettings( 'recipient', value ) }
					/>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( '成功訊息', 'chia-lin' ) }
						help={ lockedSettings.includes( 'success' ) ? translatedFieldHelp() : undefined }
						readOnly={ lockedSettings.includes( 'success' ) }
						value={ settings.success }
						onChange={ ( value ) => setSettings( 'success', value ) }
						rows={ 2 }
					/>
					<TextareaControl __nextHasNoMarginBottom label={ __( '欄位未填完整時的訊息', 'chia-lin' ) } value={ invalidMessage } onChange={ set( 'invalidMessage' ) } rows={ 2 } />
					<TextareaControl __nextHasNoMarginBottom label={ __( '送出失敗時的訊息', 'chia-lin' ) } value={ errorMessage } onChange={ set( 'errorMessage' ) } rows={ 2 } />
					<TextareaControl __nextHasNoMarginBottom label={ __( '安全驗證未通過的訊息', 'chia-lin' ) } help={ __( '有設定 Cloudflare Turnstile 時才會用到。', 'chia-lin' ) } value={ attributes.captchaMessage } onChange={ set( 'captchaMessage' ) } rows={ 2 } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '還沒完成安全驗證的提示', 'chia-lin' ) } help={ __( '驗證還沒完成就按送出時，顯示在驗證框下方。', 'chia-lin' ) } value={ attributes.captchaPending } onChange={ set( 'captchaPending' ) } />
				</PanelBody>
			</InspectorControls>
			<section { ...useBlockProps( { className: 'inquiry' } ) } id="inquiry" aria-labelledby="inquiry-title">
				<div className="inquiry-inner">
					<div className="inquiry-side">
						<RichText { ...plainText } tagName="h2" className="inquiry-side-title" id="inquiry-title" value={ attributes.sideHeading } onChange={ set( 'sideHeading' ) } placeholder={ __( '標題', 'chia-lin' ) } />
						<RichText { ...plainText } tagName="p" className="inquiry-side-intro" value={ attributes.sideIntro } onChange={ set( 'sideIntro' ) } placeholder={ __( '說明（留空不顯示）', 'chia-lin' ) } />
						<ul className="inquiry-contact">
							{ INFOS.map( ( info ) => (
								<li key={ info.key }>
									<LineIcon name={ info.key } className="inquiry-contact-icon" />
									<span className="screen-reader-text">{ attributes[ info.labelKey ] + __( '：', 'chia-lin' ) }</span>
									<span className="inquiry-contact-value">
										{ lockedContact.includes( info.key ) ? (
											<span title={ translatedFieldHelp() }>{ contact[ info.key ] }</span>
										) : (
											<RichText { ...plainText } tagName="span" value={ contact[ info.key ] } onChange={ ( value ) => setContact( info.key, value ) } placeholder={ __( '內容（留空不顯示）', 'chia-lin' ) } />
										) }
										{ info.key === 'address' && attributes.mapLinkLabel && (
											<a className="inquiry-map-link" href="/">
												{ attributes.mapLinkLabel } →
											</a>
										) }
									</span>
								</li>
							) ) }
						</ul>
					</div>
					<form className="inquiry-form" onSubmit={ ( event ) => event.preventDefault() }>
						<div className="inquiry-trap" aria-hidden="true">
							<label htmlFor="inquiry-website">{ __( '網站（請留空）', 'chia-lin' ) }</label>
							<input type="text" id="inquiry-website" tabIndex="-1" readOnly />
						</div>
						<div className="inquiry-field inquiry-items">
							<RichText { ...plainText } tagName="p" className="inquiry-label" value={ attributes.itemsLabel } onChange={ set( 'itemsLabel' ) } placeholder={ __( '清單標題', 'chia-lin' ) } />
							<p className="inquiry-items-note">{ __( '（前台列出訪客加入的產品，清單空時不顯示）', 'chia-lin' ) }</p>
						</div>
						{ FIELDS.map( ( field ) => (
							<div className="inquiry-field" key={ field.name }>
								{ /* 編輯器用 div：label 會把點擊轉給唯讀的 input，欄位名稱就點不進去. */ }
								<div className="inquiry-label">
									<RichText { ...plainText } tagName="span" value={ attributes[ field.labelKey ] } onChange={ set( field.labelKey ) } placeholder={ __( '欄位名稱', 'chia-lin' ) } />
									{ field.required && requiredLabel && (
										<span className="inquiry-required" aria-hidden="true">
											{ requiredLabel }
										</span>
									) }
								</div>
								<div className="inquiry-control">
									{ field.type === 'textarea' ? (
										<textarea className="inquiry-input inquiry-textarea" id={ `inquiry-${ field.name }` } readOnly></textarea>
									) : (
										<input className="inquiry-input" type={ field.type } id={ `inquiry-${ field.name }` } readOnly />
									) }
								</div>
							</div>
						) ) }
						<RichText { ...plainText } tagName="button" className="button inquiry-submit" value={ submitLabel } onChange={ set( 'submitLabel' ) } placeholder={ __( '按鈕文字', 'chia-lin' ) } />
						<RichText { ...plainText } tagName="p" className="inquiry-privacy" value={ attributes.privacyNote } onChange={ set( 'privacyNote' ) } placeholder={ __( '隱私權說明（文字中的「隱私權政策」會連到隱私權政策頁；留空不顯示）', 'chia-lin' ) } />
					</form>
				</div>
			</section>
		</>
	);
}
