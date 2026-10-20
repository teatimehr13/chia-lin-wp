import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl, Notice } from '@wordpress/components';
import { useMenuTree, preventNavigation } from '../../shared/menu';
import { SiteLogo, SearchForm } from '../../shared/site';
import { Icon } from '../../shared/icons';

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
						<button className={ MENU_CLASSES.trigger } type="button" data-nav-trigger aria-expanded={ isOpen } data-state={ state }>
							{ item.title }
							<Icon name="arrow-down" className="nav-trigger-icon" />
						</button>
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

export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { searchPlaceholder } = attributes;
	const items = useMenuTree( 'primary' );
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
						value={ searchPlaceholder }
						onChange={ ( value ) => setAttributes( { searchPlaceholder: value } ) }
					/>
					<Notice status="info" isDismissible={ false }>
						{ __( 'Logo 使用「網站 Logo」；選單項目請在「外觀 → 選單」的「主選單」位置維護。', 'chia-lin' ) }
					</Notice>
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
						<div className="offcanvas-search">
							<SearchForm className="search-form search-form-offcanvas" placeholder={ searchPlaceholder } />
						</div>
					</nav>
					<SearchForm className="search-form search-form-header" placeholder={ searchPlaceholder } />
					<button className="nav-toggle" type="button" data-nav-toggle aria-expanded={ isSelected } aria-label={ __( '開啟主選單', 'chia-lin' ) }>
						<Icon name="menu" />
					</button>
					<button className="nav-scrim" type="button" data-nav-scrim tabIndex="-1" aria-label={ __( '關閉主選單', 'chia-lin' ) }></button>
				</div>
			</header>
		</>
	);
}
