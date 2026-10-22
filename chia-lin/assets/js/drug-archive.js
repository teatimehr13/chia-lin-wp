/**
 * 藥品列表：選擇排序後直接送出（沒有 JS 時用表單內的按鈕送出）；
 * 手機分類列（原生橫向捲動）：
 *   - 把目前的分類捲到可見位置；
 *   - 左右還有內容時加上 is-more-start／is-more-end，CSS 以此在邊緣淡出提示；
 *   - 滑鼠可按住拖曳捲動（觸控與觸控板用原生捲動），拖曳後放開不會誤點到分類。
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

    const update = () => {
      const max = pills.scrollWidth - pills.clientWidth;
      pills.classList.toggle('is-more-start', pills.scrollLeft > 1);
      pills.classList.toggle('is-more-end', pills.scrollLeft < max - 1);
    };
    update();
    pills.addEventListener('scroll', update, { passive: true });
    new ResizeObserver(update).observe(pills);

    // 滑鼠拖曳：移動超過 5px 才算拖曳，之後的 click 取消一次.
    let startX = 0;
    let startScroll = 0;
    let pressed = false;
    let dragged = false;

    pills.addEventListener('pointerdown', (event) => {
      if (event.pointerType !== 'mouse' || event.button !== 0) return;
      pressed = true;
      dragged = false;
      startX = event.clientX;
      startScroll = pills.scrollLeft;
    });
    pills.addEventListener('pointermove', (event) => {
      if (!pressed) return;
      const dx = event.clientX - startX;
      if (!dragged && Math.abs(dx) > 5) {
        dragged = true;
        pills.setPointerCapture(event.pointerId);
        pills.classList.add('is-dragging');
      }
      if (dragged) pills.scrollLeft = startScroll - dx;
    });
    const release = () => {
      pressed = false;
      pills.classList.remove('is-dragging');
    };
    pills.addEventListener('pointerup', release);
    pills.addEventListener('pointercancel', release);
    pills.addEventListener('click', (event) => {
      if (!dragged) return;
      event.preventDefault();
      dragged = false;
    }, true);
    // 避免瀏覽器把連結當成檔案拖走.
    pills.addEventListener('dragstart', (event) => event.preventDefault());
  });
})();
