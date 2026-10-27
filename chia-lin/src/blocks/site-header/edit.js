import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls, URLInput } from '@wordpress/block-editor';
import { PanelBody, TextControl, Notice } from '@wordpress/components';
import { useMenuTree, preventNavigation } from '../../shared/menu';
import { SiteLogo } from '../../shared/site';
import { Icon, LineIcon } from '../../shared/icons';
import { editorData, useEditingLang } from '../../shared/lang';

// 與 render.php 的 item_classes 相同。
const MENU_CLASSES = {
	item: 'primary-nav-item',
	link: 'primary-nav-link',
	trigger: 'primary-nav-trigger',
	submenu: 'mega-menu',
	submenuList: 'mega-menu-list',
	subitem: 'mega-menu-item',
	sublink: 'mega-menu-link',
};

function MenuItemLink( { item, className, children } ) {
	return item.url ? (
		<a className={ className } href={ item.url }>
			{ children }
		</a>
	) : (
		<span className={ className }>{ children }</span>
	);
}

/**
 * 與 Chln_Primary_Menu_Walker 相同的結構。選取區塊時展開下拉（規範「收合與捲動元件」）。
 */
function PrimaryMenu( { items, isOpen } ) {
	const state = isOpen ? 'open' : 'closed';
	return (
		<ul className="primary-nav-list">
			{ items.map( ( item ) =>
				item.children.length ? (
					<li className={ MENU_CLASSES.item } data-nav-item data-state={ state } key={ item.id }>
						{ item.url ? (
							<>
								<a className={ MENU_CLASSES.link } href={ item.url }>
									{ item.title }
								</a>
								<button className={ MENU_CLASSES.trigger } type="button" data-nav-trigger aria-expanded={ isOpen } data-state={ state } aria-label={ item.title }>
									<Icon name="arrow-down" className="nav-trigger-icon" />
								</button>
							</>
						) : (
							<button className={ MENU_CLASSES.trigger } type="button" data-nav-trigger aria-expanded={ isOpen } data-state={ state }>
								{ item.title }
								<Icon name="arrow-down" className="nav-trigger-icon" />
							</button>
						) }
						<div className={ MENU_CLASSES.submenu } data-nav-submenu data-state={ state }>
							<ul className={ MENU_CLASSES.submenuList }>
								{ item.children.map( ( child ) => (
									<li className={ MENU_CLASSES.subitem } key={ child.id }>
										<MenuItemLink item={ child } className={ MENU_CLASSES.sublink }>
											{ child.title }
										</MenuItemLink>
									</li>
								) ) }
							</ul>
						</div>
					</li>
				) : (
					<li className={ MENU_CLASSES.item } key={ item.id }>
						<MenuItemLink item={ item } className={ MENU_CLASSES.link }>
							{ item.title }
						</MenuItemLink>
					</li>
				)
			) }
		</ul>
	);
}

/**
 * 與 chln_language_switcher() 相同的結構；正在編輯的語言（header-en 為英文）標為目前語言。
 */
function LanguageSwitcher( { lang } ) {
	const languages = editorData().languages || [];
	if ( languages.length < 2 ) {
		return null;
	}
	return (
		<nav className="lang-switch" aria-label={ __( '語言', 'chia-lin' ) }>
			{ languages.map( ( language ) => (
				<a className={ language.slug === lang ? 'lang-switch-link is-current' : 'lang-switch-link' } href="/" key={ language.slug } aria-current={ language.slug === lang ? 'true' : undefined }>
					{ language.label }
				</a>
			) ) }
		</nav>
	);
}

export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { searchPlaceholder, inquiryLabel, inquiryUrl, inquiryGoLabel, inquiryMoreLabel, inquiryAddedLabel } = attributes;
	const items = useMenuTree( 'primary' );
	const lang = useEditingLang();
	const blockProps = useBlockProps( {
		className: 'site-header',
		'data-nav': '',
		'data-nav-desktop': '(min-width: 992px)',
		'data-nav-state': isSelected ? 'open' : 'closed',
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Header', 'chia-lin' ) }>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( '搜尋框提示文字', 'chia-lin' ) }
						help={ __( '顯示在點放大鏡後展開的搜尋列。', 'chia-lin' ) }
						value={ searchPlaceholder }
						onChange={ ( value ) => setAttributes( { searchPlaceholder: value } ) }
					/>
					<Notice status="info" isDismissible={ false }>
						{ __( 'Logo 使用「網站 Logo」；選單項目請在「外觀 → 選單」的「主選單」位置維護。', 'chia-lin' ) }
					</Notice>
				</PanelBody>
				<PanelBody title={ __( '詢價清單', 'chia-lin' ) }>
					<Notice status="info" isDismissible={ false }>
						{ __( '前台在詢價清單有產品時才顯示圖示與件數（編輯器固定顯示以便預覽）；滑過圖示時列出清單，加入產品時右下角顯示通知。', 'chia-lin' ) }
					</Notice>
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '名稱（給讀屏軟體）', 'chia-lin' ) } value={ inquiryLabel } onChange={ ( value ) => setAttributes( { inquiryLabel: value } ) } />
					<URLInput __nextHasNoMarginBottom label={ __( '詢價表單頁面', 'chia-lin' ) } value={ inquiryUrl } onChange={ ( value ) => setAttributes( { inquiryUrl: value } ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '前往詢價連結文字', 'chia-lin' ) } value={ inquiryGoLabel } onChange={ ( value ) => setAttributes( { inquiryGoLabel: value } ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '清單預覽：其餘件數', 'chia-lin' ) } help={ __( '%d 會換成件數。', 'chia-lin' ) } value={ inquiryMoreLabel } onChange={ ( value ) => setAttributes( { inquiryMoreLabel: value } ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '加入後的通知', 'chia-lin' ) } value={ inquiryAddedLabel } onChange={ ( value ) => setAttributes( { inquiryAddedLabel: value } ) } />
				</PanelBody>
			</InspectorControls>
			<header { ...blockProps } onClickCapture={ preventNavigation }>
				<div className="site-header-inner">
					<SiteLogo className="site-logo" />
					<nav className="primary-nav" data-nav-panel aria-label={ __( '主要導覽', 'chia-lin' ) }>
						<button className="primary-nav-close" type="button" data-nav-close aria-label={ __( '關閉主選單', 'chia-lin' ) }>
							<Icon name="close" />
						</button>
						<PrimaryMenu items={ items } isOpen={ isSelected } />
						<div className="offcanvas-lang">
							<LanguageSwitcher lang={ lang } />
						</div>
					</nav>
					<LanguageSwitcher lang={ lang } />
					<button className="header-search-toggle" type="button" aria-label={ __( '搜尋', 'chia-lin' ) }>
						<LineIcon name="search" className="header-search-icon" />
					</button>
					<div className="header-inquiry">
						<a className="header-inquiry-link" href="/" aria-label={ inquiryLabel }>
							<LineIcon name="inquiry" className="header-inquiry-icon" />
							<span className="header-inquiry-count">0</span>
						</a>
					</div>
					<button className="nav-toggle" type="button" data-nav-toggle aria-expanded={ isSelected } aria-label={ __( '開啟主選單', 'chia-lin' ) }>
						<LineIcon name="menu" className="nav-toggle-icon" />
					</button>
					<button className="nav-scrim" type="button" data-nav-scrim tabIndex="-1" aria-label={ __( '關閉主選單', 'chia-lin' ) }></button>
				</div>
			</header>
		</>
	);
}
