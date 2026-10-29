/**
 * 建置設定：沿用 @wordpress/scripts（npm run build 帶 --experimental-modules，輸出 [一般腳本, 模組] 兩組），
 * 模組另外加上多個區塊共用的 Interactivity API store（src/modules/*.js → build/modules/*.js，
 * 由 inc/interactivity.php 註冊、各區塊 render.php 載入）。
 */
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

const sharedModules = {
	'modules/inquiry': path.resolve( __dirname, 'src/modules/inquiry.js' ),
	// 輪播（Swiper），inc/assets.php 註冊、最新品項區塊載入.
	'modules/slider': path.resolve( __dirname, 'src/modules/slider.js' ),
};

if ( ! Array.isArray( defaultConfig ) ) {
	throw new Error( '請以 --experimental-modules 建置（見 package.json）。' );
}

const [ scriptConfig, moduleConfig ] = defaultConfig;

module.exports = [
	scriptConfig,
	{
		...moduleConfig,
		entry: () => ( { ...moduleConfig.entry(), ...sharedModules } ),
	},
];
