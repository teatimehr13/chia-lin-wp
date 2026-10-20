import { __ } from '@wordpress/i18n';
import { useBlockProps, useInnerBlocksProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import { BlockImage, ImageSettings, ImageToolbar } from '../../shared/image';
import { plainText } from '../../shared/text';

/**
 * 與 render.php 相同的結構；標章為子區塊（可增減、排序）。
 */
export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { heading, summary, image } = attributes;
	const blockProps = useBlockProps( { className: 'hero' } );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'hero-badges' },
		{ allowedBlocks: [ 'chln/hero-badge' ], orientation: 'horizontal', templateLock: false }
	);

	return (
		<>
			<ImageToolbar image={ image } onChange={ ( value ) => setAttributes( { image: value } ) } />
			<InspectorControls>
				<PanelBody title={ __( '背景圖', 'chia-lin' ) }>
					<ImageSettings label={ __( '背景圖', 'chia-lin' ) } image={ image } onChange={ ( value ) => setAttributes( { image: value } ) } help={ __( '裝飾用背景圖，替代文字可留空。', 'chia-lin' ) } />
				</PanelBody>
			</InspectorControls>
			<section { ...blockProps }>
				<BlockImage image={ image } className="hero-image" />
				<div className="hero-inner">
					<div className="hero-content" data-motion>
						<RichText
							{ ...plainText }
							tagName="h1"
							className="hero-title"
							value={ heading }
							onChange={ ( value ) => setAttributes( { heading: value } ) }
							placeholder={ __( '標題', 'chia-lin' ) }
						/>
						{ ( summary || isSelected ) && (
							<RichText
								{ ...plainText }
								tagName="p"
								className="hero-summary"
								value={ summary }
								onChange={ ( value ) => setAttributes( { summary: value } ) }
								placeholder={ __( '說明（留空不顯示）', 'chia-lin' ) }
							/>
						) }
						<ul { ...innerBlocksProps } />
					</div>
				</div>
			</section>
		</>
	);
}
