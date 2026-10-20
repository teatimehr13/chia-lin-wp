import { __ } from '@wordpress/i18n';
import { useBlockProps, useInnerBlocksProps, RichText } from '@wordpress/block-editor';
import { plainText } from '../../shared/text';
import { SectionIntro } from '../../shared/site';

const TEMPLATE = [ [ 'chln/service-item' ] ];

/** 與 render.php 相同的結構；服務為子區塊（可增減、排序）。 */
export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { eyebrow, heading, summary } = attributes;
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'services-list' },
		{ allowedBlocks: [ 'chln/service-item' ], template: TEMPLATE, templateLock: false }
	);

	return (
		<section { ...useBlockProps( { className: 'services' } ) } id="service" aria-labelledby="service-title">
			<div className="services-inner">
				<div className="services-grid" data-motion>
					<div className="services-intro">
						<SectionIntro eyebrow={ eyebrow } heading={ heading } id="service-title" onChange={ setAttributes } isSelected={ isSelected } />
						{ ( summary || isSelected ) && (
							<RichText
								{ ...plainText }
								tagName="p"
								className="services-summary"
								value={ summary }
								onChange={ ( value ) => setAttributes( { summary: value } ) }
								placeholder={ __( '說明（留空不顯示）', 'chia-lin' ) }
							/>
						) }
					</div>
					<ol { ...innerBlocksProps } />
				</div>
			</div>
		</section>
	);
}
