import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, Notice } from '@wordpress/components';
import { plainText } from '../../shared/text';
import { useContact } from '../../shared/site';

const CARDS = [
	{ key: 'phone', labelKey: 'phoneLabel', tagName: 'a' },
	{ key: 'fax', labelKey: 'faxLabel', tagName: 'span' },
	{ key: 'email', labelKey: 'emailLabel', tagName: 'a' },
	{ key: 'address', labelKey: 'addressLabel', tagName: 'span' },
];

/** 與 render.php 相同的結構；內容為網站設定（與 Footer 共用）。 */
export default function Edit( { attributes, setAttributes } ) {
	const [ contact, setContact ] = useContact();

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '聯絡資訊', 'chia-lin' ) }>
					<Notice status="info" isDismissible={ false }>
						{ __( '電話、傳真、Email、地址與 Footer 共用，任一處修改都會同步；地圖也以這裡的地址定位。', 'chia-lin' ) }
					</Notice>
				</PanelBody>
			</InspectorControls>
			<section { ...useBlockProps( { className: 'contact-info' } ) } aria-label={ __( '聯絡資訊', 'chia-lin' ) }>
				<div className="contact-info-inner">
					<ul className="contact-info-list">
						{ CARDS.map( ( card ) => (
							<li className="contact-card" key={ card.key }>
								<RichText
									{ ...plainText }
									tagName="p"
									className="contact-card-label"
									value={ attributes[ card.labelKey ] }
									onChange={ ( value ) => setAttributes( { [ card.labelKey ]: value } ) }
									placeholder={ __( '標籤', 'chia-lin' ) }
								/>
								<p className="contact-card-value">
									<RichText
										{ ...plainText }
										tagName={ card.tagName }
										value={ contact[ card.key ] }
										onChange={ ( value ) => setContact( card.key, value ) }
										placeholder={ __( '內容', 'chia-lin' ) }
									/>
								</p>
							</li>
						) ) }
					</ul>
				</div>
			</section>
		</>
	);
}
