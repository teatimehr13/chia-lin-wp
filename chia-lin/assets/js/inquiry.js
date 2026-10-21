/**
 * 詢價清單（類似詢價車）：產品頁「加入詢價」把產品存在瀏覽器（localStorage，不需登入），
 * Header 顯示件數（清單是空的時候不顯示），詢價表單上方列出清單（可改數量、移除），
 * 隨表單送出 items[產品 ID]=數量；送出成功（?inquiry=sent）後清空。
 * 名稱、圖片只用來顯示；伺服器以產品 ID 重新取得名稱（inc/site-info.php）。
 */
(() => {
  'use strict';

  const KEY = 'chln-inquiry-list';
  const MAX_ITEMS = 50;
  const MAX_QTY = 9999;

  const read = () => {
    try {
      const list = JSON.parse(window.localStorage.getItem(KEY) || '[]');
      return Array.isArray(list) ? list.filter((item) => item && Number.isInteger(item.id) && item.id > 0) : [];
    } catch {
      return [];
    }
  };

  const clampQty = (value) => Math.min(MAX_QTY, Math.max(1, parseInt(value, 10) || 1));

  let render = () => {};
  const write = (list) => {
    try {
      window.localStorage.setItem(KEY, JSON.stringify(list.slice(0, MAX_ITEMS)));
    } catch {
      // 無痕模式等無法儲存時，清單只在這一頁有效
    }
    render();
  };

  // Header：件數
  const renderCount = (list) => {
    document.querySelectorAll('[data-inquiry-link]').forEach((link) => {
      link.hidden = list.length === 0;
      link.setAttribute('aria-label', `${link.dataset.label}（${list.length}）`);
      const count = link.querySelector('[data-inquiry-count]');
      if (count) count.textContent = String(list.length);
    });
  };

  // 產品頁：加入詢價
  const renderAddButtons = (list) => {
    document.querySelectorAll('[data-inquiry-add]').forEach((button) => {
      const added = list.some((item) => item.id === Number(button.dataset.id));
      const status = button.parentElement.querySelector('[data-inquiry-status]');
      if (status) status.hidden = !added;
    });
  };

  document.querySelectorAll('[data-inquiry-add]').forEach((button) => {
    button.addEventListener('click', () => {
      const id = Number(button.dataset.id);
      const list = read();
      if (!list.some((item) => item.id === id)) {
        list.push({ id, title: button.dataset.title || '', url: button.dataset.url || '', image: button.dataset.image || '', qty: 1 });
        write(list);
      }
      button.parentElement.querySelector('[data-inquiry-status] a')?.focus();
    });
  });

  // 詢價表單：清單
  const renderRows = (list) => {
    document.querySelectorAll('[data-inquiry-items]').forEach((box) => {
      const rows = box.querySelector('[data-inquiry-rows]');
      if (!rows) return;
      box.hidden = list.length === 0;
      rows.replaceChildren(
        ...list.map((item) => {
          const row = document.createElement('li');
          row.className = 'inquiry-item';

          const media = document.createElement(item.image ? 'img' : 'span');
          media.className = 'inquiry-item-image';
          if (item.image) {
            media.src = item.image;
            media.alt = '';
            media.loading = 'lazy';
          }

          const name = document.createElement(item.url ? 'a' : 'span');
          name.className = 'inquiry-item-name';
          name.textContent = item.title;
          if (item.url) name.href = item.url;

          const qtyLabel = document.createElement('label');
          qtyLabel.className = 'inquiry-item-qty';
          const qtyText = document.createElement('span');
          qtyText.textContent = box.dataset.qtyLabel || '';
          const qty = document.createElement('input');
          qty.type = 'number';
          qty.name = `items[${item.id}]`;
          qty.min = '1';
          qty.max = String(MAX_QTY);
          qty.inputMode = 'numeric';
          qty.value = String(clampQty(item.qty));
          qty.addEventListener('change', () => {
            qty.value = String(clampQty(qty.value));
            const next = read();
            const found = next.find((entry) => entry.id === item.id);
            if (found) {
              found.qty = Number(qty.value);
              window.localStorage.setItem(KEY, JSON.stringify(next));
            }
          });
          qtyLabel.append(qtyText, qty);

          const remove = document.createElement('button');
          remove.type = 'button';
          remove.className = 'inquiry-item-remove';
          remove.textContent = box.dataset.removeLabel || '';
          remove.setAttribute('aria-label', `${box.dataset.removeLabel || ''} ${item.title}`);
          remove.addEventListener('click', () => write(read().filter((entry) => entry.id !== item.id)));

          row.append(media, name, qtyLabel, remove);
          return row;
        }),
      );
    });
  };

  render = () => {
    const list = read();
    renderCount(list);
    renderAddButtons(list);
    renderRows(list);
  };

  // 送出成功後清空
  if (new URLSearchParams(window.location.search).get('inquiry') === 'sent') write([]);
  render();
  // 其他分頁加入或移除時同步
  window.addEventListener('storage', (event) => {
    if (event.key === KEY) render();
  });
})();
