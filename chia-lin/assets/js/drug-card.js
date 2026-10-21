/**
 * 藥品卡片：名稱被截斷（一行放不下）時加上 is-truncated，滑過或鍵盤聚焦時以提示框顯示完整名稱（CSS 見 base.css）。
 * 字型載入、頁面載入完成（首頁輪播 slider.js 補上的複製卡片）、視窗寬度改變後重新判斷。
 */
(() => {
  'use strict';

  const mark = () => {
    document.querySelectorAll('.drug-card').forEach((card) => {
      const title = card.querySelector('.drug-card-title');
      if (title) card.classList.toggle('is-truncated', title.scrollHeight > title.clientHeight + 1);
    });
  };

  let timer = 0;
  window.addEventListener('resize', () => {
    clearTimeout(timer);
    timer = setTimeout(mark, 150);
  });
  document.fonts?.ready.then(mark);
  window.addEventListener('load', mark);
  mark();
})();
