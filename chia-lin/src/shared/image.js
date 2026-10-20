/**
 * 區塊圖片（編輯器）：附件優先，沒有附件時使用主題內建預設圖。
 */
import { __ } from '@wordpress/i18n';
import { useRef } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { MediaUpload, MediaUploadCheck, BlockControls } from '@wordpress/block-editor';
import { BaseControl, Button, TextareaControl, Flex, ToolbarGroup, ToolbarButton, ToolbarDropdownMenu } from '@wordpress/components';

export const fallbackUrl = ( fallback ) =>
	fallback ? `${ window.chlnEditor?.imagesUrl || '' }${ fallback }` : '';

export function useImageSource( image ) {
	const id = image?.id || 0;
	const media = useSelect(
		( select ) => ( id ? select( coreStore ).getEntityRecord( 'postType', 'attachment', id, { context: 'view' } ) : null ),
		[ id ]
	);
	if ( id && media ) {
		return {
			src: media.media_details?.sizes?.large?.source_url || media.source_url,
			width: media.media_details?.sizes?.large?.width || media.media_details?.width,
			height: media.media_details?.sizes?.large?.height || media.media_details?.height,
		};
	}
	return { src: id ? '' : fallbackUrl( image?.fallback ) };
}

/**
 * 設計中的 <img>；alt 與前台相同取自區塊欄位。
 */
export function BlockImage( { image, alt, ...props } ) {
	const { src, width, height } = useImageSource( image );
	if ( ! src ) {
		return null;
	}
	return (
		<img
			src={ src }
			width={ width }
			height={ height }
			alt={ alt ?? image?.alt ?? '' }
			{ ...props }
		/>
	);
}

/**
 * 選取附件後的新圖片值；替代文字沿用媒體庫的 alt，沒有時保留原值。
 */
export const imageFromMedia = ( image, media ) => ( {
	...image,
	id: media.id,
	alt: media.alt || image?.alt || '',
} );

/**
 * 側欄的圖片設定：預覽、替換、還原預設圖、替代文字。
 */
export function ImageSettings( { label, image, onChange, help } ) {
	const { src } = useImageSource( image );
	return (
		<div style={ { marginBottom: '16px' } }>
		<BaseControl __nextHasNoMarginBottom label={ label } help={ help }>
			{ src && (
				<img
					src={ src }
					alt=""
					style={ { display: 'block', width: '100%', maxHeight: '8rem', objectFit: 'contain', marginBottom: '0.5rem' } }
				/>
			) }
			<Flex justify="flex-start" wrap style={ { marginBottom: '12px' } }>
				<MediaUploadCheck>
					<MediaUpload
						allowedTypes={ [ 'image' ] }
						value={ image?.id }
						onSelect={ ( media ) => onChange( imageFromMedia( image, media ) ) }
						render={ ( { open } ) => (
							<Button variant="secondary" onClick={ open }>
								{ src ? __( '替換圖片', 'chia-lin' ) : __( '選擇圖片', 'chia-lin' ) }
							</Button>
						) }
					/>
				</MediaUploadCheck>
				{ !! image?.id && (
					<Button variant="tertiary" onClick={ () => onChange( { ...image, id: 0 } ) }>
						{ image?.fallback ? __( '還原預設圖', 'chia-lin' ) : __( '移除圖片', 'chia-lin' ) }
					</Button>
				) }
			</Flex>
			<TextareaControl
				__nextHasNoMarginBottom
				label={ __( '替代文字（alt）', 'chia-lin' ) }
				value={ image?.alt || '' }
				onChange={ ( alt ) => onChange( { ...image, alt } ) }
				rows={ 2 }
			/>
		</BaseControl>
		</div>
	);
}

/**
 * 區塊工具列的換圖按鈕：選取區塊後直接出現「替換圖片」，和 WordPress 內建圖片區塊的操作相同。
 * 只有一張圖的區塊加上這個；替代文字與多張圖的區塊仍在側欄（ImageSettings）編輯。
 */
export function ImageToolbar( { image, onChange } ) {
	const { src } = useImageSource( image );
	return (
		<BlockControls>
			<ToolbarGroup>
				<MediaUploadCheck>
					<MediaUpload
						allowedTypes={ [ 'image' ] }
						value={ image?.id }
						onSelect={ ( media ) => onChange( imageFromMedia( image, media ) ) }
						render={ ( { open } ) => (
							<ToolbarButton onClick={ open }>
								{ src ? __( '替換圖片', 'chia-lin' ) : __( '選擇圖片', 'chia-lin' ) }
							</ToolbarButton>
						) }
					/>
				</MediaUploadCheck>
			</ToolbarGroup>
		</BlockControls>
	);
}

/**
 * 區塊工具列的換圖下拉選單：一個區塊有多張圖時（例如「關於我們」三幕），工具列出現「替換圖片 ▾」，
 * 選單逐張列出，選一張就開啟媒體庫。items：[ { label, image, onChange, optional } ]。
 * optional 為 true 的選填圖片，有內容（媒體庫附件或主題預設圖）才列出；沒有時在側欄新增，新增後自動出現在選單。
 * 媒體庫視窗屬於 MediaUpload 元件，元件卸載時視窗會一起關閉；所以 MediaUpload 一直掛在工具列上，
 * 下拉選單只呼叫它們的 open，選單收起時媒體庫仍保持開啟。
 */
export function ImageToolbarMenu( { items: allItems } ) {
	const opens = useRef( [] );
	const items = allItems.filter( ( item ) => ! item.optional || item.image?.id || item.image?.fallback );
	return (
		<BlockControls>
			<MediaUploadCheck>
				{ items.map( ( item, index ) => (
					<MediaUpload
						key={ index }
						allowedTypes={ [ 'image' ] }
						value={ item.image?.id }
						onSelect={ ( media ) => item.onChange( imageFromMedia( item.image, media ) ) }
						render={ ( { open } ) => {
							opens.current[ index ] = open;
							return null;
						} }
					/>
				) ) }
				<ToolbarGroup>
					<ToolbarDropdownMenu
						icon="format-image"
						label={ __( '替換圖片', 'chia-lin' ) }
						text={ __( '替換圖片', 'chia-lin' ) }
						controls={ items.map( ( item, index ) => ( {
							title: item.label,
							onClick: () => opens.current[ index ]?.(),
						} ) ) }
					/>
				</ToolbarGroup>
			</MediaUploadCheck>
		</BlockControls>
	);
}
