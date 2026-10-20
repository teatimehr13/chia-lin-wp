import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import { BlockImage, ImageSettings, ImageToolbarMenu, fallbackUrl } from '../../shared/image';
import { plainText } from '../../shared/text';
import { SectionIntro } from '../../shared/site';

/** 與 render.php 相同的結構。 */
export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { eyebrow, heading, summary, imageMain } = attributes;

	return (
		<>
			<ImageToolbarMenu
				items={ [
					{ label: __( '主圖', 'chia-lin' ), image: imageMain, onChange: ( value ) => setAttributes( { imageMain: value } ) },
				] }
			/>
			<InspectorControls>
				<PanelBody title={ __( '圖片', 'chia-lin' ) }>
					<ImageSettings label={ __( '主圖', 'chia-lin' ) } image={ imageMain } onChange={ ( value ) => setAttributes( { imageMain: value } ) } />
				</PanelBody>
			</InspectorControls>
			<section { ...useBlockProps( { className: 'about' } ) } id="about" aria-labelledby="about-title">
				<div className="about-inner">
					<div className="about-grid" data-motion>
						<div className="about-text">
							<SectionIntro eyebrow={ eyebrow } heading={ heading } id="about-title" onChange={ setAttributes } isSelected={ isSelected } />
							{ ( summary || isSelected ) && (
								<RichText
									{ ...plainText }
									tagName="p"
									className="about-summary"
									value={ summary }
									onChange={ ( value ) => setAttributes( { summary: value } ) }
									placeholder={ __( '內文（留空不顯示）', 'chia-lin' ) }
								/>
							) }
						</div>
						<div className="about-visual">
							<div className="about-map" role="img" aria-label={ __( '嘉林藥品據點：三重總部、台中、高雄', 'chia-lin' ) } data-motion>
								<img className="about-map-dots" src={ fallbackUrl( 'taiwan-dots.svg' ) } alt="" width="375" height="720" />
								<svg className="about-map-routes" viewBox="-1 -1 37.47 72" aria-hidden="true" focusable="false">
									<defs>
										<linearGradient id="chln-route-1" gradientUnits="userSpaceOnUse" x1="27.04" y1="4.55" x2="11.47" y2="23.78">
											<stop className="about-map-stop-fade" offset="0" /><stop className="about-map-stop" offset="0.12" /><stop className="about-map-stop" offset="0.88" /><stop className="about-map-stop-fade" offset="1" />
										</linearGradient>
										<linearGradient id="chln-route-2" gradientUnits="userSpaceOnUse" x1="27.04" y1="4.55" x2="4.35" y2="55.47">
											<stop className="about-map-stop-fade" offset="0" /><stop className="about-map-stop" offset="0.08" /><stop className="about-map-stop" offset="0.92" /><stop className="about-map-stop-fade" offset="1" />
										</linearGradient>
									</defs>
									<path className="about-map-route" pathLength="1" stroke="url(#chln-route-1)" d="M27.04 4.55 Q12.5 8.7 11.47 23.78" />
									<path className="about-map-route" pathLength="1" stroke="url(#chln-route-2)" d="M27.04 4.55 Q26.7 34.9 4.35 55.47" />
									<circle className="about-map-pulse" cx="27.04" cy="4.55" r="0.55" />
									<circle className="about-map-pulse" cx="11.47" cy="23.78" r="0.4" />
									<circle className="about-map-pulse" cx="4.35" cy="55.47" r="0.4" />
									<circle className="about-map-pin" cx="27.04" cy="4.55" r="0.55" />
									<circle className="about-map-pin" cx="11.47" cy="23.78" r="0.4" />
									<circle className="about-map-pin" cx="4.35" cy="55.47" r="0.4" />
								</svg>
								<span className="about-map-label about-map-label-hq" aria-hidden="true">{ __( '三重總部', 'chia-lin' ) }</span>
								<span className="about-map-label about-map-label-taichung" aria-hidden="true">{ __( '台中', 'chia-lin' ) }</span>
								<span className="about-map-label about-map-label-kaohsiung" aria-hidden="true">{ __( '高雄', 'chia-lin' ) }</span>
							</div>
							<BlockImage image={ imageMain } className="about-image" />
						</div>
					</div>
				</div>
			</section>
		</>
	);
}
