/**
 * 最新品項輪播（Script Module，Swiper 11 由 npm 安裝並打包進來；最新品項區塊的 render.php 呼叫 chln_use_slider() 才載入）。
 * 設定比照 FirstTrade 的 HOT ITEMS：無限循環、每 3 秒往下一張、每次移動 1 秒（ease），滑鼠可拖曳、觸控可滑；
 * 767px 以下目前那張置中，768px 以上對齊內容寬左緣（CSS 的容器左內距）。
 * 偏好減少動態時不自動播放。卡片寬與間距由 CSS 決定（--slide、--slide-gap）。
 */
import Swiper from 'swiper';
import { A11y, Autoplay } from 'swiper/modules';

const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

// 循環需要的卡片數：畫面兩倍寬再多幾張（左側預放與拖曳時用）。卡片太少（寬螢幕、品項少）時整組複製補足，
// 複製的卡片不給讀屏軟體與 Tab；以螢幕寬計算，視窗之後拉寬也夠用.
const fill = ( slider ) => {
	const track = slider.querySelector( '.product-slider-track' );
	const originals = [ ...track.children ];
	const first = originals[ 0 ];
	if ( ! first ) {
		return;
	}
	const style = window.getComputedStyle( first );
	const size = first.offsetWidth + parseFloat( style.marginLeft ) + parseFloat( style.marginRight );
	const need = Math.ceil( ( Math.max( slider.clientWidth, window.screen.width ) * 2 ) / size ) + 4;
	let count = originals.length;
	while ( count < need ) {
		originals.forEach( ( slide ) => {
			const clone = slide.cloneNode( true );
			clone.setAttribute( 'aria-hidden', 'true' );
			clone.querySelectorAll( 'a, button, [tabindex]' ).forEach( ( el ) => el.setAttribute( 'tabindex', '-1' ) );
			track.append( clone );
		} );
		count += originals.length;
	}
};

document.querySelectorAll( '[data-slider]' ).forEach( ( slider ) => {
	fill( slider );
	// 卡片圖片延遲載入（輪播在首頁下方，不和首屏主視覺搶頻寬）；但畫面外的卡片要等滑進來才會載入而先空白，
	// 所以輪播接近畫面（一個畫面高）時全部改成立即載入.
	const loadImages = new window.IntersectionObserver(
		( entries ) => {
			if ( ! entries[ 0 ].isIntersecting ) {
				return;
			}
			loadImages.disconnect();
			slider.querySelectorAll( 'img[loading="lazy"]' ).forEach( ( img ) => {
				img.loading = 'eager';
			} );
		},
		{ rootMargin: '100% 0px' }
	);
	loadImages.observe( slider );
	// 循環時 Swiper 會把卡片搬到另一端（重新插入 DOM），進場動畫會再播一次；卡片進場播完後就不再套用動畫（motion.css）.
	slider.addEventListener( 'animationend', ( event ) => {
		if ( event.target.classList.contains( 'product-slider-slide' ) ) {
			event.target.classList.add( 'is-entered' );
		}
	} );
	new Swiper( slider, {
		modules: [ A11y, Autoplay ],
		wrapperClass: 'product-slider-track',
		slideClass: 'product-slider-slide',
		slidesPerView: 'auto',
		spaceBetween: 0,
		loop: true,
		// 循環時左側也預先放好卡片，往右拖、拖得較遠時左邊才不會空掉.
		loopAdditionalSlides: 3,
		speed: 1000,
		autoplay: reduce ? false : { delay: 3000, disableOnInteraction: false },
		centeredSlides: true,
		breakpoints: {
			768: { centeredSlides: false },
		},
		on: {
			// 啟動後先把卡片接到左側（與 FirstTrade 相同，左邊緣露出上一張）.
			afterInit: ( swiper ) => swiper.loopFix( { direction: 'prev' } ),
		},
	} );
} );
