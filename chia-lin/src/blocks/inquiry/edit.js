import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl, TextareaControl, Notice } from '@wordpress/components';
import { plainText } from '../../shared/text';
import { useContact, useInquirySettings } from '../../shared/site';

// 與 chln_inquiry_fields() 相同的順序。
const FIELDS = [
	{ name: 'company', labelKey: 'companyLabel', type: 'text', required: false },
	{ name: 'name', labelKey: 'nameLabel', type: 'text', required: true },
	{ name: 'phone', labelKey: 'phoneLabel', type: 'tel', required: true },
	{ name: 'email', labelKey: 'emailLabel', type: 'email', required: true },
	{ name: 'message', labelKey: 'messageLabel', type: 'textarea', required: true },
];

/**
 * 與 render.php 相同的結構。成功訊息與通知信收件人是網站設定（側欄）。
 */
export default function Edit( { attributes, setAttributes } ) {
	const { submitLabel, invalidMessage, errorMessage } = attributes;
	const [ contact ] = useContact();
	const [ settings, setSettings ] = useInquirySettings();

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '詢價清單', 'chia-lin' ) }>
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '數量欄位名稱', 'chia-lin' ) } value={ attributes.qtyLabel } onChange={ ( value ) => setAttributes( { qtyLabel: value } ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '移除按鈕文字', 'chia-lin' ) } value={ attributes.removeLabel } onChange={ ( value ) => setAttributes( { removeLabel: value } ) } />
				</PanelBody>
				<PanelBody title={ __( '送出後', 'chia-lin' ) }>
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
						value={ settings.success }
						onChange={ ( value ) => setSettings( 'success', value ) }
						rows={ 2 }
					/>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( '欄位未填完整時的訊息', 'chia-lin' ) }
						value={ invalidMessage }
						onChange={ ( value ) => setAttributes( { invalidMessage: value } ) }
						rows={ 2 }
					/>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( '送出失敗時的訊息', 'chia-lin' ) }
						value={ errorMessage }
						onChange={ ( value ) => setAttributes( { errorMessage: value } ) }
						rows={ 2 }
					/>
				</PanelBody>
				<PanelBody title={ __( '地圖', 'chia-lin' ) }>
					<Notice status="info" isDismissible={ false }>
						{ __( '地圖以聯絡資訊的地址定位，在聯絡資訊卡或 Footer 修改地址即可。', 'chia-lin' ) }
					</Notice>
				</PanelBody>
			</InspectorControls>
			<section { ...useBlockProps( { className: 'inquiry' } ) } id="inquiry" aria-label={ __( '詢價表單', 'chia-lin' ) }>
				<div className="inquiry-inner">
					<form className="inquiry-form" onSubmit={ ( event ) => event.preventDefault() }>
						<div className="inquiry-items">
							<RichText
								{ ...plainText }
								tagName="p"
								className="inquiry-items-title"
								value={ attributes.itemsLabel }
								onChange={ ( value ) => setAttributes( { itemsLabel: value } ) }
								placeholder={ __( '清單標題', 'chia-lin' ) }
							/>
							<p className="inquiry-items-note">{ __( '（前台依訪客加入的產品列出，清單是空的時候不顯示）', 'chia-lin' ) }</p>
						</div>
						{ FIELDS.map( ( field ) => (
							<div className="inquiry-field" key={ field.name }>
								<label className="inquiry-label" htmlFor={ `inquiry-${ field.name }` }>
									<RichText
										{ ...plainText }
										tagName="span"
										value={ attributes[ field.labelKey ] }
										onChange={ ( value ) => setAttributes( { [ field.labelKey ]: value } ) }
										placeholder={ __( '欄位名稱', 'chia-lin' ) }
									/>
									{ field.required && (
										<span className="inquiry-required" aria-hidden="true">
											*
										</span>
									) }
								</label>
								{ field.type === 'textarea' ? (
									<textarea className="inquiry-input inquiry-textarea" id={ `inquiry-${ field.name }` } readOnly></textarea>
								) : (
									<input className="inquiry-input" type={ field.type } id={ `inquiry-${ field.name }` } readOnly />
								) }
							</div>
						) ) }
						<div className="inquiry-trap" aria-hidden="true">
							<label htmlFor="inquiry-website">{ __( '網站（請留空）', 'chia-lin' ) }</label>
							<input type="text" id="inquiry-website" tabIndex="-1" readOnly />
						</div>
						<RichText
							{ ...plainText }
							tagName="button"
							className="inquiry-submit"
							value={ submitLabel }
							onChange={ ( value ) => setAttributes( { submitLabel: value } ) }
							placeholder={ __( '按鈕文字', 'chia-lin' ) }
						/>
					</form>
					<span className="inquiry-divider" aria-hidden="true"></span>
					<div className="inquiry-map">
						{ contact.address && (
							<iframe
								className="inquiry-map-frame"
								title={ __( '公司位置地圖', 'chia-lin' ) }
								src={ `https://www.google.com/maps?q=${ encodeURIComponent( contact.address ) }&output=embed` }
								loading="lazy"
							></iframe>
						) }
					</div>
				</div>
			</section>
		</>
	);
}
