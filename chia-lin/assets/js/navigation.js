/**
 * Header：手機 offcanvas 選單與桌面下拉。
 *
 * 只依賴 data-nav-* 屬性，不依賴 class，設計稿的 class 可自由命名：
 *   [data-nav]           Header 外框；data-nav-desktop 可指定桌面斷點（預設 (min-width: 768px)）
 *   [data-nav-toggle]    開啟手機選單的按鈕（aria-controls 指向 [data-nav-panel]；data-label-open／close 為 aria-label）
 *   [data-nav-panel]     手機 offcanvas 選單
 *   [data-nav-close]     關閉按鈕（選用）
 *   [data-nav-scrim]     遮罩（選用）
 *   [data-nav-item]      有下拉的第一層項目；內含 [data-nav-trigger]（aria-controls 指向 [data-nav-submenu]）
 * 狀態以屬性表示，CSS 依此設計樣式：
 *   [data-nav] 的 data-nav-state="open|closed"、<body> 的 data-nav-open（開啟時存在）、
 *   下拉的 trigger／submenu／item 的 data-state="open|closed"。
 * 下拉面板由選單 walker 輸出在對應的 <li> 內，不搬動 DOM。
 */
(() => {
  'use strict';

  const root = document.querySelector('[data-nav]');
  if (!root) return;

  const desktop = window.matchMedia(root.dataset.navDesktop || '(min-width: 768px)');
  const toggle = root.querySelector('[data-nav-toggle]');
  const panel = root.querySelector('[data-nav-panel]');
  const close = root.querySelector('[data-nav-close]');
  const scrim = root.querySelector('[data-nav-scrim]');

  // ── 手機 offcanvas ──
  if (toggle && panel) {
    const setMenuOpen = (open) => {
      root.dataset.navState = open ? 'open' : 'closed';
      document.body.toggleAttribute('data-nav-open', open);
      toggle.setAttribute('aria-expanded', String(open));
      const label = open ? toggle.dataset.labelClose : toggle.dataset.labelOpen;
      if (label) toggle.setAttribute('aria-label', label);
    };

    const closeMenu = () => {
      setMenuOpen(false);
      toggle.focus();
    };

    toggle.addEventListener('click', () => {
      const willOpen = toggle.getAttribute('aria-expanded') !== 'true';
      setMenuOpen(willOpen);
      if (willOpen) (close || panel.querySelector('a, button'))?.focus();
    });
    close?.addEventListener('click', closeMenu);
    scrim?.addEventListener('click', closeMenu);
    panel.addEventListener('click', (event) => {
      if (event.target.closest('a')) setMenuOpen(false);
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && root.dataset.navState === 'open') closeMenu();
    });
    // 切換到桌面寬度時收合手機選單。
    desktop.addEventListener('change', () => setMenuOpen(false));
    setMenuOpen(false);
  }

  // ── 桌面下拉 ──
  const items = Array.from(root.querySelectorAll('[data-nav-item]'));
  if (!items.length) return;

  const partsOf = (item) => {
    const trigger = item.querySelector('[data-nav-trigger]');
    const submenu = trigger ? document.getElementById(trigger.getAttribute('aria-controls')) : null;
    return { trigger, submenu };
  };

  const setSubmenuOpen = (target, open) => {
    items.forEach((item) => {
      const isOpen = item === target && open;
      const { trigger, submenu } = partsOf(item);
      const state = isOpen ? 'open' : 'closed';
      item.dataset.state = state;
      trigger?.setAttribute('aria-expanded', String(isOpen));
      trigger?.setAttribute('data-state', state);
      if (submenu) {
        submenu.dataset.state = state;
        submenu.inert = !isOpen;
      }
    });
  };

  let closeTimer = 0;
  const cancelClose = () => window.clearTimeout(closeTimer);
  const scheduleClose = (item) => {
    cancelClose();
    closeTimer = window.setTimeout(() => setSubmenuOpen(item, false), 260);
  };

  items.forEach((item) => {
    const { trigger, submenu } = partsOf(item);
    if (!trigger || !submenu) return;

    item.addEventListener('pointerenter', () => {
      if (!desktop.matches) return;
      cancelClose();
      setSubmenuOpen(item, true);
    });
    item.addEventListener('pointerleave', () => {
      if (desktop.matches) scheduleClose(item);
    });
    item.addEventListener('focusout', () => {
      window.setTimeout(() => {
        if (!item.contains(document.activeElement)) setSubmenuOpen(item, false);
      });
    });
    trigger.addEventListener('click', () => {
      setSubmenuOpen(item, trigger.getAttribute('aria-expanded') !== 'true');
    });
    trigger.addEventListener('keydown', (event) => {
      if (event.key !== 'ArrowDown') return;
      event.preventDefault();
      setSubmenuOpen(item, true);
      submenu.querySelector('a')?.focus();
    });
    submenu.addEventListener('click', (event) => {
      if (event.target.closest('a')) setSubmenuOpen(item, false);
    });
  });

  document.addEventListener('pointerdown', (event) => {
    if (!event.target.closest('[data-nav-item]')) setSubmenuOpen(null, false);
  });

  // 下拉開啟時 Escape 只收合下拉；手機 offcanvas 的 Escape 由上方處理。
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const openItem = items.find((item) => item.dataset.state === 'open');
    if (!openItem) return;
    event.stopImmediatePropagation();
    setSubmenuOpen(openItem, false);
    partsOf(openItem).trigger?.focus();
  }, true);

  desktop.addEventListener('change', () => setSubmenuOpen(null, false));
})();
