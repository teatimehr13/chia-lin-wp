/**
 * 藥品圖片放大：點 [data-lightbox] 連結時以 <dialog> 顯示原圖（連結網址），
 * Escape、關閉按鈕或點背景關閉，焦點回到原本的連結。沒有 JS 時連結直接開啟原圖。
 */
(() => {
  'use strict';

  const links = document.querySelectorAll('[data-lightbox]');
  if (!links.length || typeof HTMLDialogElement === 'undefined') return;

  const dialog = document.createElement('dialog');
  dialog.className = 'lightbox';
  const close = document.createElement('button');
  close.className = 'lightbox-close';
  close.type = 'button';
  close.setAttribute('aria-label', document.documentElement.lang.startsWith('zh') ? '關閉' : 'Close');
  close.textContent = '×';
  const image = document.createElement('img');
  image.className = 'lightbox-image';
  image.alt = '';
  dialog.append(close, image);
  document.body.append(dialog);

  let opener = null;
  close.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
  dialog.addEventListener('close', () => {
    image.removeAttribute('src');
    opener?.focus();
  });

  links.forEach((link) => {
    link.addEventListener('click', (event) => {
      event.preventDefault();
      opener = link;
      image.src = link.href;
      image.alt = link.querySelector('img')?.alt || '';
      dialog.showModal();
    });
  });
})();
