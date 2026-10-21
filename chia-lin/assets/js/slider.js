/**
 * 最新品項輪播：[data-slider-track] 是可橫向捲動的清單（觸控可直接滑動，滑鼠可拖曳），
 * 箭頭一次移動一張；一次顯示幾張由 CSS 依寬度決定。
 * 無縫循環：在原本的卡片後面接一份複製（aria-hidden、不可 Tab），捲進複製區後停下時，無聲跳回對應的原本位置；
 * 在第一張往回時先跳到複製區再往回捲。卡片不夠填滿一個畫面寬時不循環，改為到頭、到尾停用箭頭。
 * 自動播放：每 3 秒往下一張；滑鼠停在卡片列上、鍵盤焦點在內、拖曳或觸控中、
 * 不在畫面上、分頁隱藏時暫停；使用者操作後重新計時；偏好減少動態時不自動播放。
 */
(() => {
  'use strict';

  document.querySelectorAll('[data-slider]').forEach((slider) => {
    const track = slider.querySelector('[data-slider-track]');
    const prev = slider.querySelector('[data-slider-prev]');
    const next = slider.querySelector('[data-slider-next]');
    if (!track || !prev || !next) return;

    const step = () => {
      const slide = track.firstElementChild;
      if (!slide) return 0;
      const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      return slide.getBoundingClientRect().width + gap;
    };

    // 無縫循環
    const originals = [...track.children];
    const setWidth = () => originals.length * step();
    const loop = originals.length > 1 && setWidth() > track.clientWidth;
    if (loop) {
      originals.forEach((slide) => {
        const clone = slide.cloneNode(true);
        clone.setAttribute('aria-hidden', 'true');
        clone.querySelectorAll('a, button, [tabindex]').forEach((el) => el.setAttribute('tabindex', '-1'));
        track.append(clone);
      });
    }
    // 暫停 scroll-snap 後直接改捲動位置（畫面內容相同，看不出跳動）
    const jump = (left) => {
      track.classList.add('is-settling');
      track.scrollLeft = left;
      requestAnimationFrame(() => track.classList.remove('is-settling'));
    };
    // 在複製區停下時跳回原本的位置
    const normalize = () => {
      if (!loop || track.classList.contains('is-dragging') || track.classList.contains('is-settling')) return;
      const width = setWidth();
      if (track.scrollLeft >= width - 1) jump(track.scrollLeft - width);
    };
    // 在最前面要往回時，先跳到複製區
    const shiftForward = () => {
      if (loop && track.scrollLeft < step() - 1) jump(track.scrollLeft + setWidth());
    };

    const update = () => {
      // 循環時兩個箭頭都一直可用（render.php 預設停用「上一個」）
      if (loop) {
        prev.disabled = false;
        next.disabled = false;
        return;
      }
      const max = track.scrollWidth - track.clientWidth;
      prev.disabled = track.scrollLeft <= 1;
      next.disabled = track.scrollLeft >= max - 1;
    };

    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
    const move = (direction) => {
      if (direction < 0) shiftForward();
      track.scrollBy({ left: direction * step(), behavior: reduce.matches ? 'auto' : 'smooth' });
    };

    // 滑鼠拖曳（觸控本來就能滑）：拖曳中暫停 scroll-snap；拖過頭尾時有阻力並在放開後彈回，
    // 放開時依甩動速度決定停在哪一張，以略為超出再回位的曲線對齊；有拖動就取消這次點擊，避免誤開產品頁
    const maxLeft = () => track.scrollWidth - track.clientWidth;
    const easeOutBack = (t) => 1 + 2.2 * (t - 1) ** 3 + 1.2 * (t - 1) ** 2;
    let settle = 0;
    const settleTo = (target) => {
      cancelAnimationFrame(settle);
      const from = track.scrollLeft;
      const start = performance.now();
      const duration = 550;
      track.classList.add('is-settling');
      const frame = (now) => {
        const t = Math.min(1, (now - start) / duration);
        track.scrollLeft = from + (target - from) * easeOutBack(t);
        if (t < 1) {
          settle = requestAnimationFrame(frame);
        } else {
          track.classList.remove('is-settling');
          normalize();
        }
      };
      settle = requestAnimationFrame(frame);
    };
    const springBack = () => {
      track.style.transition = 'transform 0.6s cubic-bezier(0.22, 1.6, 0.36, 1)';
      track.style.transform = '';
      track.addEventListener('transitionend', () => {
        track.style.transition = '';
      }, { once: true });
    };

    let drag = null;
    track.addEventListener('pointerdown', (event) => {
      if (event.pointerType !== 'mouse' || event.button !== 0) return;
      cancelAnimationFrame(settle);
      track.classList.remove('is-settling');
      shiftForward();
      drag = { x: event.clientX, left: track.scrollLeft, moved: false, offset: 0, samples: [] };
    });
    track.addEventListener('pointermove', (event) => {
      if (!drag) return;
      const dx = event.clientX - drag.x;
      if (!drag.moved && Math.abs(dx) < 5) return;
      if (!drag.moved) {
        drag.moved = true;
        track.setPointerCapture(event.pointerId);
        track.classList.add('is-dragging');
      }
      const wanted = drag.left - dx;
      const left = Math.max(0, Math.min(maxLeft(), wanted));
      track.scrollLeft = left;
      // 超出頭尾的部分以遞減阻力位移，像橡皮筋
      const over = wanted - left;
      drag.offset = over ? -Math.sign(over) * Math.min(120, Math.abs(over) ** 0.75) : 0;
      track.style.transform = drag.offset ? `translateX(${drag.offset}px)` : '';
      drag.samples.push({ x: event.clientX, t: event.timeStamp });
      if (drag.samples.length > 5) drag.samples.shift();
    });
    const endDrag = (event) => {
      if (!drag) return;
      const { moved, offset, samples } = drag;
      drag = null;
      if (!moved) return;
      // 先加 is-settling 再移除 is-dragging，否則 scroll-snap 恢復的瞬間會直接跳到對齊點
      track.classList.add('is-settling');
      track.classList.remove('is-dragging');
      if (offset) springBack();
      // 甩動速度（px/ms）往前推算約 180ms，決定對齊哪一張
      const first = samples[0];
      const last = samples[samples.length - 1];
      // 停住超過 100ms 才放開視為沒有甩動
      const fresh = last && event.timeStamp - last.t < 100;
      const velocity = fresh && last.t > first.t ? (last.x - first.x) / (last.t - first.t) : 0;
      const size = step();
      if (size) {
        const projected = track.scrollLeft - velocity * 180;
        const target = Math.max(0, Math.min(maxLeft(), Math.round(projected / size) * size));
        if (reduce.matches) {
          track.scrollLeft = target;
          track.classList.remove('is-settling');
          normalize();
        } else {
          settleTo(target);
        }
      }
      suppressClick = true;
      setTimeout(() => {
        suppressClick = false;
      }, 0);
    };
    let suppressClick = false;
    track.addEventListener('click', (event) => {
      if (!suppressClick) return;
      event.preventDefault();
      event.stopPropagation();
    }, { capture: true });
    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);
    track.addEventListener('dragstart', (event) => event.preventDefault());

    prev.addEventListener('click', () => move(-1));
    next.addEventListener('click', () => move(1));
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', () => {
      update();
      normalize();
    });
    update();
    if (loop) {
      if ('onscrollend' in window) {
        track.addEventListener('scrollend', normalize);
      } else {
        let idle = 0;
        track.addEventListener('scroll', () => {
          clearTimeout(idle);
          idle = setTimeout(normalize, 150);
        }, { passive: true });
      }
    }

    // 自動播放
    const DELAY = 3000;
    let timer = 0;
    let hovering = false;
    let focused = false;
    let touching = false;
    let visible = false;
    const paused = () => reduce.matches || hovering || focused || touching || drag || !visible || document.hidden;
    const schedule = () => {
      clearTimeout(timer);
      if (paused()) return;
      timer = setTimeout(() => {
        if (paused()) return;
        if (!loop && track.scrollLeft >= maxLeft() - 1) {
          track.scrollTo({ left: 0, behavior: 'smooth' });
        } else {
          move(1);
        }
        schedule();
      }, DELAY);
    };
    // 滑鼠停在卡片列上才暫停（不含標題、箭頭與留白）
    track.addEventListener('pointerenter', (event) => {
      if (event.pointerType !== 'mouse') return;
      hovering = true;
      schedule();
    });
    track.addEventListener('pointerleave', (event) => {
      if (event.pointerType !== 'mouse') return;
      hovering = false;
      schedule();
    });
    // 只有鍵盤焦點才暫停（滑鼠點箭頭也會讓按鈕取得焦點，但不算）
    slider.addEventListener('focusin', (event) => {
      focused = event.target.matches(':focus-visible');
      schedule();
    });
    slider.addEventListener('focusout', (event) => {
      if (slider.contains(event.relatedTarget)) return;
      focused = false;
      schedule();
    });
    track.addEventListener('touchstart', () => {
      shiftForward();
      touching = true;
      schedule();
    }, { passive: true });
    track.addEventListener('touchend', () => {
      touching = false;
      schedule();
    }, { passive: true });
    // 點箭頭、拖曳放開後從頭計時
    [prev, next].forEach((button) => button.addEventListener('click', schedule));
    track.addEventListener('pointerup', schedule);
    document.addEventListener('visibilitychange', schedule);
    reduce.addEventListener('change', schedule);
    new IntersectionObserver(([entry]) => {
      visible = entry.isIntersecting;
      schedule();
    }, { threshold: 0.3 }).observe(track);
  });
})();
