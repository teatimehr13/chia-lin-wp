import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, Notice } from '@wordpress/components';
import { useMenuTree, preventNavigation } from '../../shared/menu';
import { plainText } from '../../shared/text';
import { BlockImage, ImageSettings, ImageToolbarMenu } from '../../shared/image';
import { SiteLogo, useContact, translatedFieldHelp } from '../../shared/site';
import { Icon } from '../../shared/icons';

// 與 render.php 的 item_classes 相同。
const MENU_CLASSES = {
	group: 'footer-col',
	title: 'footer-title',
	list: 'footer-list',
};

/**
 * 與 Chln_Footer_Menu_Walker 相同的結構。
 */
function FooterMenu( { items } ) {
	if ( ! items.length ) {
		return null;
	}
	return (
		<nav className="footer-nav" aria-label={ __( '頁尾導覽', 'chia-lin' ) }>
			{ items.map( ( group ) => (
				<div className={ MENU_CLASSES.group } key={ group.id }>
					<p className={ MENU_CLASSES.title }>{ group.title }</p>
					{ group.children.length > 0 && (
						<ul className={ MENU_CLASSES.list }>
							{ group.children.map( ( item ) => (
								<li key={ item.id }>{ item.url ? <a href={ item.url }>{ item.title }</a> : <span>{ item.title }</span> }</li>
							) ) }
						</ul>
					) }
				</div>
			) ) }
		</nav>
	);
}

/** 聯絡資訊（網站設定，與聯絡頁共用）；locked 為其他語言的翻譯，唯讀。 */
function ContactItem( { tagName: Tag, value, onChange, placeholder, locked } ) {
	if ( locked ) {
		return <Tag title={ translatedFieldHelp() }>{ value }</Tag>;
	}
	return <RichText { ...plainText } tagName={ Tag } value={ value } onChange={ onChange } placeholder={ placeholder } />;
}

export default function Edit( { attributes, setAttributes } ) {
	const { contactTitle, qrCode, qrLine, copyright } = attributes;
	const items = useMenuTree( 'footer' );
	const [ contact, setContact, lockedContact ] = useContact();

	return (
		<>
			<ImageToolbarMenu
				items={ [
					{ label: __( '第 1 張 QR code', 'chia-lin' ), image: qrCode, onChange: ( value ) => setAttributes( { qrCode: value } ) },
					{ label: __( '第 2 張 QR code（LINE）', 'chia-lin' ), image: qrLine, onChange: ( value ) => setAttributes( { qrLine: value } ) },
				] }
			/>
			<InspectorControls>
				<PanelBody title={ __( 'Footer', 'chia-lin' ) }>
					<Notice status="info" isDismissible={ false }>
						{ __( '聯絡資訊與聯絡頁共用，任一處修改都會同步。頁尾連結請在「外觀 → 選單」的「Footer 選單」位置維護：第一層為群組標題，第二層為連結。', 'chia-lin' ) }
					</Notice>
				</PanelBody>
				<PanelBody title={ __( 'QR code', 'chia-lin' ) }>
					<ImageSettings label={ __( '第 1 張 QR code', 'chia-lin' ) } image={ qrCode } onChange={ ( value ) => setAttributes( { qrCode: value } ) } />
					<ImageSettings label={ __( '第 2 張 QR code（LINE）', 'chia-lin' ) } image={ qrLine } onChange={ ( value ) => setAttributes( { qrLine: value } ) } />
				</PanelBody>
			</InspectorControls>
			<footer { ...useBlockProps( { className: 'site-footer' } ) } onClickCapture={ preventNavigation }>
				<div className="site-footer-inner">
					<div className="site-footer-top">
						<SiteLogo className="site-logo site-logo-footer" />
					</div>
					<div className="site-footer-middle">
						<div className="footer-col">
							<RichText
								{ ...plainText }
								tagName="p"
								className="footer-title"
								value={ contactTitle }
								onChange={ ( value ) => setAttributes( { contactTitle: value } ) }
								placeholder={ __( '標題', 'chia-lin' ) }
							/>
							<ul className="footer-list">
								<li>
									<ContactItem tagName="a" value={ contact.phone } onChange={ ( value ) => setContact( 'phone', value ) } placeholder={ __( '電話', 'chia-lin' ) } />
								</li>
								<li>
									<ContactItem tagName="a" value={ contact.email } onChange={ ( value ) => setContact( 'email', value ) } placeholder={ __( 'Email', 'chia-lin' ) } />
								</li>
								<li>
									<ContactItem tagName="span" value={ contact.address } onChange={ ( value ) => setContact( 'address', value ) } placeholder={ __( '地址', 'chia-lin' ) } locked={ lockedContact.includes( 'address' ) } />
								</li>
							</ul>
						</div>
						<span className="footer-spacer" aria-hidden="true"></span>
						<FooterMenu items={ items } />
						<div className="footer-qr">
							<BlockImage image={ qrCode } className="footer-qr-image" />
							<BlockImage image={ qrLine } className="footer-qr-image" />
						</div>
					</div>
					<div className="site-footer-bottom">
						<ul className="social-icons" aria-hidden="true">
							<li>
								<Icon name="x" className="social-icon social-icon-x" />
							</li>
							<li>
								<Icon name="facebook" className="social-icon social-icon-facebook" />
							</li>
							<li>
								<Icon name="instagram" className="social-icon social-icon-instagram" />
							</li>
							<li>
								<Icon name="line" className="social-icon social-icon-line" />
							</li>
						</ul>
						<div className="footer-legal">
							<a className="footer-privacy" href="/">
								{ __( '隱私權政策', 'chia-lin' ) }
							</a>
							<RichText
								{ ...plainText }
								tagName="p"
								className="copyright"
								value={ copyright }
								onChange={ ( value ) => setAttributes( { copyright: value } ) }
								placeholder={ __( '版權文字', 'chia-lin' ) }
							/>
						</div>
					</div>
				</div>
			</footer>
		</>
	);
}
