/**
 * 進場動效：[data-motion] 進入畫面時加上 is-visible（淡入），與原網站的 fadeIn 互動相同。
 *
 * <html> 的 motion-ready 由 inc/assets.php 在 <head> 加上（偏好減少動態時不加），
 * CSS 只在 motion-ready 時隱藏尚未進場的元素；沒有 JS、減少動態或編輯器中一律直接顯示。
 */
(() => {
  'use strict';

  const root = document.documentElement;
  if (!root.classList.contains('motion-ready')) return;

  const items = Array.from(document.querySelectorAll('[data-motion]'));
  if (!('IntersectionObserver' in window)) {
    items.forEach((item) => item.classList.add('is-visible'));
    return;
  }

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      observer.unobserve(entry.target);
    });
  }, { rootMargin: '0px 0px -10% 0px' });

  items.forEach((item) => observer.observe(item));
})();

/**
 * 行動呼籲照片的滑鼠視差：滑鼠在卡片上移動時，照片往反方向輕微位移（最多約 2.5%），離開後回正。
 * 只在有滑鼠（pointer: fine）且未偏好減少動態時啟用；位移寫入 CSS 變數，由 home.css 套用。
 */
(() => {
  'use strict';

  if (!window.matchMedia('(pointer: fine)').matches) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  document.querySelectorAll('.cta-panel').forEach((panel) => {
    let frame = 0;
    panel.addEventListener('pointermove', (event) => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        const rect = panel.getBoundingClientRect();
        const x = (event.clientX - rect.left) / rect.width - 0.5;
        const y = (event.clientY - rect.top) / rect.height - 0.5;
        panel.style.setProperty('--cta-x', `${(-x * 5).toFixed(2)}%`);
        panel.style.setProperty('--cta-y', `${(-y * 5).toFixed(2)}%`);
      });
    });
    panel.addEventListener('pointerleave', () => {
      cancelAnimationFrame(frame);
      panel.style.removeProperty('--cta-x');
      panel.style.removeProperty('--cta-y');
    });
  });
})();
