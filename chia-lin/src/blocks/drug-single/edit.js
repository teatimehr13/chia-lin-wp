import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls, URLInput } from '@wordpress/block-editor';
import { PanelBody, TextControl, Notice } from '@wordpress/components';
import { plainText } from '../../shared/text';
import { Breadcrumbs, DrugCard, useDrugs } from '../../shared/drug';
import { preventNavigation } from '../../shared/menu';

// 與 render.php 相同的順序：ACF 欄位 → 標籤欄位；SUMMARY 放右側摘要，其餘放下方產品資訊。
const SUMMARY = [ 'specification', 'nhi_code' ];
const FIELDS = [
	[ 'ingredient', 'ingredientField' ],
	[ 'specification', 'specificationField' ],
	[ 'nhi_code', 'nhiCodeField' ],
	[ 'indication', 'indicationField' ],
	[ 'notes', 'notesField' ],
	[ 'dosage', 'dosageField' ],
];

/**
 * 與 render.php 相同的結構。編輯器以最新上架的藥品預覽；沒填的欄位與前台一樣不顯示。
 */
export default function Edit( { attributes, setAttributes } ) {
	const { detailsHeading, relatedHeading, homeLabel, ingredientLabel, inquiryLabel, inquiryAddedLabel, inquiryGoLabel, inquiryUrl } = attributes;
	const { items } = useDrugs( 1, true );
	const drug = items[ 0 ];
	const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
	const images = drug ? [ drug.image, ...( drug.gallery || [] ) ].filter( Boolean ) : [];
	const filled = FIELDS.filter( ( [ key ] ) => drug?.fields?.[ key ] );
	const summary = filled.filter( ( [ key ] ) => SUMMARY.includes( key ) );
	const details = filled.filter( ( [ key ] ) => ! SUMMARY.includes( key ) );

	const crumbs = [ { label: homeLabel, url: '/' } ];
	if ( drug?.term ) {
		if ( drug.term.parent ) {
			crumbs.push( { label: drug.term.parent, url: '/' } );
		}
		crumbs.push( { label: drug.term.name, url: '/' } );
	}
	if ( drug ) {
		crumbs.push( { label: drug.title, url: '' } );
	}

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( '固定文字', 'chia-lin' ) }>
					<Notice status="info" isDismissible={ false }>
						{ __( '以最新上架的藥品預覽。欄位名稱可直接在畫面上修改；藥品資料請到各藥品的編輯畫面修改。', 'chia-lin' ) }
					</Notice>
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '麵包屑：首頁', 'chia-lin' ) } value={ homeLabel } onChange={ set( 'homeLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '主成分前綴', 'chia-lin' ) } value={ ingredientLabel } onChange={ set( 'ingredientLabel' ) } />
				</PanelBody>
				<PanelBody title={ __( '詢價按鈕', 'chia-lin' ) }>
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '按鈕文字', 'chia-lin' ) } help={ __( '留空時不顯示按鈕。', 'chia-lin' ) } value={ inquiryLabel } onChange={ set( 'inquiryLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '加入後的提示', 'chia-lin' ) } value={ inquiryAddedLabel } onChange={ set( 'inquiryAddedLabel' ) } />
					<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( '前往詢價連結文字', 'chia-lin' ) } value={ inquiryGoLabel } onChange={ set( 'inquiryGoLabel' ) } />
					<URLInput __nextHasNoMarginBottom label={ __( '詢價表單頁面', 'chia-lin' ) } value={ inquiryUrl } onChange={ set( 'inquiryUrl' ) } />
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps( { className: 'drug-single' } ) } onClickCapture={ preventNavigation }>
				<div className="drug-detail">
					<div className="drug-detail-inner">
						<Breadcrumbs items={ crumbs } />
						<div className="drug-detail-grid">
							{ images.length > 0 && (
								<div className={ images.length > 1 ? 'drug-media has-thumbs' : 'drug-media' }>
									<div className="drug-media-frame">
										<figure className="wp-block-image size-large">
											<img src={ images[ 0 ].src } width={ images[ 0 ].width } height={ images[ 0 ].height } alt="" />
										</figure>
									</div>
									{ images.length > 1 && (
										<ul className="drug-thumbs">
											{ images.map( ( image, index ) => (
												<li key={ index }>
													<button className={ index ? 'drug-thumb' : 'drug-thumb is-current' } type="button">
														<img src={ image.src } alt="" />
													</button>
												</li>
											) ) }
										</ul>
									) }
								</div>
							) }
							<div className="drug-info">
								{ drug?.term && <p className="drug-eyebrow">{ drug.term.name }</p> }
								<h1 className="drug-title">{ drug?.title }</h1>
								{ summary.length > 0 && (
									<dl className="drug-fields drug-summary">
										{ summary.map( ( [ key, labelKey ] ) => (
											<div className="drug-field" key={ key }>
												<RichText
													{ ...plainText }
													tagName="dt"
													className="drug-field-label"
													value={ attributes[ labelKey ] }
													onChange={ set( labelKey ) }
													placeholder={ __( '欄位名稱', 'chia-lin' ) }
												/>
												<dd className="drug-field-value">{ drug.fields[ key ] }</dd>
											</div>
										) ) }
									</dl>
								) }
								{ inquiryLabel && (
									<div className="drug-inquiry">
										<button className="button drug-inquiry-add" type="button">
											{ inquiryLabel }
										</button>
									</div>
								) }
							</div>
						</div>
						{ details.length > 0 && (
							<section className="drug-details" aria-labelledby="drug-details-title">
								<RichText
									{ ...plainText }
									tagName="h2"
									className="drug-details-title"
									id="drug-details-title"
									value={ detailsHeading }
									onChange={ set( 'detailsHeading' ) }
									placeholder={ __( '標題', 'chia-lin' ) }
								/>
								<dl className="drug-fields">
									{ details.map( ( [ key, labelKey ] ) => (
										<div className="drug-field" key={ key }>
											<RichText
												{ ...plainText }
												tagName="dt"
												className="drug-field-label"
												value={ attributes[ labelKey ] }
												onChange={ set( labelKey ) }
												placeholder={ __( '欄位名稱', 'chia-lin' ) }
											/>
											<dd className="drug-field-value">{ drug.fields[ key ] }</dd>
										</div>
									) ) }
								</dl>
							</section>
						) }
					</div>
				</div>
				{ drug?.related?.length > 0 && (
					<section className="drug-related" aria-labelledby="drug-related-title">
						<div className="drug-related-inner">
							<RichText
								{ ...plainText }
								tagName="h2"
								className="drug-related-title"
								id="drug-related-title"
								value={ relatedHeading }
								onChange={ set( 'relatedHeading' ) }
								placeholder={ __( '標題', 'chia-lin' ) }
							/>
							<ul className="drug-related-grid">
								{ drug.related.map( ( item ) => (
									<li key={ item.id }>
										<DrugCard drug={ item } ingredientLabel={ ingredientLabel } />
									</li>
								) ) }
							</ul>
						</div>
					</section>
				) }
			</div>
		</>
	);
}
