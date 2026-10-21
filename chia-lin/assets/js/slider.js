/**
 * 最新品項輪播（Swiper 11，設定比照 FirstTrade 的 HOT ITEMS）：無限循環、每 3 秒往下一張、每次移動 1 秒（ease），
 * 滑鼠可拖曳、觸控可滑；767px 以下目前那張置中，768px 以上對齊內容寬左緣（CSS 的容器左內距）。
 * 偏好減少動態時不自動播放。卡片寬與間距由 CSS 決定（--slide、--slide-gap）。
 */
(() => {
  'use strict';

  if (!window.Swiper) return;
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.querySelectorAll('[data-slider]').forEach((slider) => {
    // eslint-disable-next-line no-new
    new window.Swiper(slider, {
      wrapperClass: 'product-slider-track',
      slideClass: 'product-slider-slide',
      slidesPerView: 'auto',
      spaceBetween: 0,
      loop: true,
      // 循環時左側也預先放好卡片，往右拖、拖得較遠時左邊才不會空掉
      loopAdditionalSlides: 2,
      speed: 1000,
      autoplay: reduce ? false : { delay: 3000, disableOnInteraction: false },
      centeredSlides: true,
      breakpoints: {
        768: { centeredSlides: false },
      },
      on: {
        // 啟動後先把卡片接到左側（與 FirstTrade 相同，左邊緣露出上一張）
        afterInit: (swiper) => swiper.loopFix({ direction: 'prev' }),
      },
    });
  });
})();
