/**
 * 藥品列表：選擇排序後直接送出（沒有 JS 時用表單內的按鈕送出）；
 * 手機分類列把目前的分類捲到可見位置。
 */
(() => {
  'use strict';

  document.querySelectorAll('[data-drug-sort]').forEach((form) => {
    form.querySelector('select')?.addEventListener('change', () => form.submit());
  });

  document.querySelectorAll('[data-drug-pills]').forEach((pills) => {
    const active = pills.querySelector('.is-active');
    if (active && pills.scrollWidth > pills.clientWidth) {
      pills.scrollLeft = active.offsetLeft - pills.offsetLeft;
    }
  });
})();
