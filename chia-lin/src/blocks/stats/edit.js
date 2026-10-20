import { __ } from '@wordpress/i18n';
import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';

const TEMPLATE = [ [ 'chln/stat' ] ];

/** 與 render.php 相同的結構；數據項目為子區塊（可增減、排序）。 */
export default function Edit() {
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'stats-list' },
		{ allowedBlocks: [ 'chln/stat' ], template: TEMPLATE, orientation: 'horizontal', templateLock: false }
	);
	return (
		<section { ...useBlockProps( { className: 'stats' } ) } aria-label={ __( '數據', 'chia-lin' ) }>
			<div className="stats-inner">
				<ul { ...innerBlocksProps } />
			</div>
		</section>
	);
}
