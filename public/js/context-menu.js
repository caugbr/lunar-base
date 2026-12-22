/**
 * LunarContextMenu - Menu de contexto / popover reutilizável com detecção de limites
 *
 * API:
 *   LunarContextMenu.open(eventOrElement, options)
 *   LunarContextMenu.close()
 *   LunarContextMenu.bind(containerOrSelector, config) -> retorna função unbind()
 */
(function (global) {
  'use strict';

  let menuEl = null;
  let currentOptions = null;
  let currentTriggerEl = null;
  let openedAt = 0;
  let focusedIndex = -1;
  let itemButtons = [];
  let cleanupFns = [];

  function resolveElement(target) {
    if (!target) return null;
    if (typeof target === 'string') return document.querySelector(target);
    if (target instanceof Element) return target;
    return null;
  }

  function resolveBoundaryRect(boundaryOption, triggerEl) {
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const viewport = { left: 0, top: 0, right: vw, bottom: vh };

    let el = null;
    if (typeof boundaryOption === 'function') {
      el = boundaryOption(triggerEl);
    } else {
      el = resolveElement(boundaryOption);
    }

    if (!el) return viewport;

    const r = el.getBoundingClientRect();
    // Interseção com a viewport para nunca jogar o menu fora da tela
    const left = Math.max(0, r.left);
    const top = Math.max(0, r.top);
    const right = Math.min(vw, r.right);
    const bottom = Math.min(vh, r.bottom);

    if (right <= left || bottom <= top) return viewport;
    return { left, top, right, bottom };
  }

  function getAnchorPoint(eventOrEl, options) {
    const anchorMode = options.anchor || 'auto'; // 'auto' | 'pointer' | 'element'
    const isEvent = eventOrEl && typeof eventOrEl.preventDefault === 'function';
    const triggerEl = isEvent
      ? (options.triggerEl || eventOrEl.currentTarget || eventOrEl.target)
      : resolveElement(eventOrEl);

    const hasPointerCoords =
      isEvent &&
      typeof eventOrEl.clientX === 'number' &&
      typeof eventOrEl.clientY === 'number' &&
      (eventOrEl.clientX !== 0 || eventOrEl.clientY !== 0);

    // Se pediu ancorar no elemento ou veio por teclado (0,0)
    if (anchorMode === 'element' || (!hasPointerCoords && triggerEl instanceof Element)) {
      const r = triggerEl.getBoundingClientRect();
      return {
        x: r.left,
        y: r.bottom + (options.offset ?? 4),
        altX: r.right,
        altY: r.top - (options.offset ?? 4),
        triggerEl,
        fromElement: true,
      };
    }

    if (hasPointerCoords) {
      return {
        x: eventOrEl.clientX + (options.offset ?? 2),
        y: eventOrEl.clientY + (options.offset ?? 2),
        altX: eventOrEl.clientX - (options.offset ?? 2),
        altY: eventOrEl.clientY - (options.offset ?? 2),
        triggerEl,
        fromElement: false,
      };
    }

    return {
      x: window.innerWidth / 2,
      y: window.innerHeight / 2,
      altX: window.innerWidth / 2,
      altY: window.innerHeight / 2,
      triggerEl: null,
      fromElement: false,
    };
  }

  function positionMenu(menu, anchor, bounds, padding) {
    const maxW = Math.max(120, bounds.right - bounds.left - padding * 2);
    const maxH = Math.max(80, bounds.bottom - bounds.top - padding * 2);

    menu.style.maxWidth = `${Math.min(340, maxW)}px`;
    menu.style.maxHeight = `${maxH}px`;
    menu.style.left = '0px';
    menu.style.top = '0px';

    const rect = menu.getBoundingClientRect();
    const w = rect.width;
    const h = rect.height;

    let x = anchor.x;
    let y = anchor.y;
    let originX = 'left';
    let originY = 'top';

    // Horizontal: se estourar a direita, vira para a esquerda do ponto/elemento
    if (x + w > bounds.right - padding) {
      const flippedX = (anchor.fromElement ? anchor.altX : anchor.x) - w;
      x = flippedX;
      originX = 'right';
    }
    x = Math.max(bounds.left + padding, Math.min(x, bounds.right - w - padding));

    // Vertical: se estourar embaixo, abre para cima do ponto/elemento
    if (y + h > bounds.bottom - padding) {
      const flippedY = (anchor.fromElement ? anchor.altY : anchor.y) - h;
      y = flippedY;
      originY = 'bottom';
    }
    y = Math.max(bounds.top + padding, Math.min(y, bounds.bottom - h - padding));

    menu.style.left = `${Math.round(x)}px`;
    menu.style.top = `${Math.round(y)}px`;
    menu.style.transformOrigin = `${originY} ${originX}`;
  }

  function buildMenuDom(options) {
    const menu = document.createElement('div');
    menu.className = `lunar-ctx-menu${options.className ? ' ' + options.className : ''}`;
    menu.setAttribute('role', 'menu');
    itemButtons = [];
    focusedIndex = -1;

    // 1) Conteúdo HTML livre (opcional)
    if (options.html) {
      const htmlBox = document.createElement('div');
      htmlBox.className = 'lunar-ctx-html';
      if (options.html instanceof Node) {
        htmlBox.appendChild(options.html);
      } else {
        htmlBox.innerHTML = String(options.html);
      }
      menu.appendChild(htmlBox);
    }

    // 2) Lista de ações (opcional)
    const items = Array.isArray(options.items) ? options.items.filter((i) => i && !i.hidden) : [];
    if (items.length) {
      if (options.html) {
        const sep = document.createElement('div');
        sep.className = 'lunar-ctx-separator';
        menu.appendChild(sep);
      }

      const list = document.createElement('div');
      list.className = 'lunar-ctx-list';

      items.forEach((item) => {
        if (item.type === 'separator') {
          const sep = document.createElement('div');
          sep.className = 'lunar-ctx-separator';
          sep.setAttribute('role', 'separator');
          list.appendChild(sep);
          return;
        }

        if (item.html) {
          const custom = document.createElement('div');
          custom.className = 'lunar-ctx-html';
          if (item.html instanceof Node) {
            custom.appendChild(item.html);
          } else {
            custom.innerHTML = String(item.html);
          }
          list.appendChild(custom);
          return;
        }

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = `lunar-ctx-item${item.danger ? ' is-danger' : ''}`;
        btn.setAttribute('role', 'menuitem');
        btn.disabled = !!item.disabled;

        if (item.icon) {
          const iconSpan = document.createElement('span');
          iconSpan.className = 'lunar-ctx-item-icon';
          iconSpan.innerHTML = item.icon;
          btn.appendChild(iconSpan);
        }

        const labelSpan = document.createElement('span');
        labelSpan.className = 'lunar-ctx-item-label';
        labelSpan.textContent = item.label || '';
        btn.appendChild(labelSpan);

        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          if (item.disabled) return;
          const keepOpen = item.closeOnClick === false;
          if (typeof item.onClick === 'function') {
            item.onClick(e, currentTriggerEl);
          }
          if (!keepOpen) close();
        });

        list.appendChild(btn);
        if (!item.disabled) itemButtons.push(btn);
      });

      menu.appendChild(list);
    }

    return menu;
  }

  function updateFocus(nextIdx) {
    if (!itemButtons.length) return;
    itemButtons.forEach((b) => b.classList.remove('is-focused'));
    focusedIndex = (nextIdx + itemButtons.length) % itemButtons.length;
    itemButtons[focusedIndex].classList.add('is-focused');
    itemButtons[focusedIndex].focus({ preventScroll: true });
  }

  function attachGlobalListeners(options) {
    const onPointerDown = (e) => {
      if (!menuEl) return;
      if (Date.now() - openedAt < 120) return; // evita fechar no próprio toque/abertura
      if (menuEl.contains(e.target)) return;
      close();
    };

    const onKeyDown = (e) => {
      if (!menuEl) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        close();
      } else if (e.key === 'ArrowDown' && itemButtons.length) {
        e.preventDefault();
        updateFocus(focusedIndex + 1);
      } else if (e.key === 'ArrowUp' && itemButtons.length) {
        e.preventDefault();
        updateFocus(focusedIndex <= 0 ? itemButtons.length - 1 : focusedIndex - 1);
      } else if (e.key === 'Enter' && focusedIndex >= 0 && itemButtons[focusedIndex]) {
        e.preventDefault();
        itemButtons[focusedIndex].click();
      }
    };

    const onScrollOrResize = (e) => {
      if (!menuEl) return;
      if (e && e.type === 'scroll' && (e.target === menuEl || menuEl.contains(e.target))) {
        return; // permite rolar dentro do próprio menu se necessário
      }
      if (options.closeOnScroll !== false) {
        close();
      }
    };

    document.addEventListener('pointerdown', onPointerDown, true);
    document.addEventListener('keydown', onKeyDown, true);
    window.addEventListener('resize', onScrollOrResize, { passive: true });
    window.addEventListener('scroll', onScrollOrResize, true);

    cleanupFns.push(() => {
      document.removeEventListener('pointerdown', onPointerDown, true);
      document.removeEventListener('keydown', onKeyDown, true);
      window.removeEventListener('resize', onScrollOrResize);
      window.removeEventListener('scroll', onScrollOrResize, true);
    });
  }

  function open(eventOrEl, options = {}) {
    const isEvent = eventOrEl && typeof eventOrEl.preventDefault === 'function';
    if (isEvent && eventOrEl.type === 'contextmenu') {
      eventOrEl.preventDefault();
    }

    const anchor = getAnchorPoint(eventOrEl, options);

    // Toggle opcional quando clica novamente no mesmo botão trigger
    if (
      options.toggle !== false &&
      isEvent &&
      eventOrEl.type === 'click' &&
      menuEl &&
      currentTriggerEl &&
      anchor.triggerEl === currentTriggerEl
    ) {
      close();
      return null;
    }

    close();

    currentOptions = options;
    currentTriggerEl = anchor.triggerEl;
    openedAt = Date.now();

    const padding = options.padding ?? 8;
    const bounds = resolveBoundaryRect(options.boundary, currentTriggerEl);

    menuEl = buildMenuDom(options);
    document.body.appendChild(menuEl);

    positionMenu(menuEl, anchor, bounds, padding);

    requestAnimationFrame(() => {
      if (menuEl) menuEl.classList.add('is-open');
    });

    attachGlobalListeners(options);

    if (typeof options.onOpen === 'function') {
      options.onOpen(menuEl, currentTriggerEl);
    }

    return menuEl;
  }

  function close() {
    cleanupFns.forEach((fn) => fn());
    cleanupFns = [];

    if (menuEl) {
      const elToRemove = menuEl;
      menuEl = null;
      elToRemove.remove();
    }

    if (currentOptions && typeof currentOptions.onClose === 'function') {
      currentOptions.onClose(currentTriggerEl);
    }

    currentOptions = null;
    currentTriggerEl = null;
    itemButtons = [];
    focusedIndex = -1;
  }

  /**
   * Faz bind com delegação de eventos em um container (funciona para elementos adicionados dinamicamente).
   *
   * config:
   *   selector: '.minha-classe' (obrigatório ou opcional)
   *   trigger: 'contextmenu' | 'click' | 'both' (padrão 'contextmenu')
   *   longPress: true | false (padrão true quando trigger inclui contextmenu - ajuda no iPhone!)
   *   boundary: selector | Element | (targetEl) => Element
   *   getOptions: (targetEl, event) => ({ items, html, ... })
   */
  function bind(containerOrSelector, config = {}) {
    const container = resolveElement(containerOrSelector) || document;
    const trigger = config.trigger || 'contextmenu';
    const enableLongPress = config.longPress !== false && (trigger === 'contextmenu' || trigger === 'both');
    const unbinds = [];

    const resolveTarget = (e) => {
      if (!config.selector) return container;
      const matched = e.target.closest(config.selector);
      return matched && container.contains(matched) ? matched : null;
    };

    const triggerOpen = (e, targetEl) => {
      const dynamicOpts = typeof config.getOptions === 'function'
        ? config.getOptions(targetEl, e)
        : config;
      if (!dynamicOpts) return;

      open(e, {
        boundary: config.boundary,
        padding: config.padding,
        anchor: config.anchor,
        ...dynamicOpts,
        triggerEl: targetEl,
      });
    };

    if (trigger === 'contextmenu' || trigger === 'both') {
      const onContext = (e) => {
        // Não intercepta cliques em links reais se quiser deixá-los com comportamento normal
        if (config.ignoreSelector && e.target.closest(config.ignoreSelector)) return;
        const targetEl = resolveTarget(e);
        if (!targetEl) return;
        e.preventDefault();
        triggerOpen(e, targetEl);
      };
      container.addEventListener('contextmenu', onContext);
      unbinds.push(() => container.removeEventListener('contextmenu', onContext));
    }

    if (trigger === 'click' || trigger === 'both') {
      const onClick = (e) => {
        const targetEl = resolveTarget(e);
        if (!targetEl) return;
        e.stopPropagation();
        triggerOpen(e, targetEl);
      };
      container.addEventListener('click', onClick);
      unbinds.push(() => container.removeEventListener('click', onClick));
    }

    // Long-press para celular (especialmente iOS Safari, que não dispara contextmenu)
    if (enableLongPress) {
      let pressTimer = null;
      let startX = 0;
      let startY = 0;
      let suppressNextClick = false;

      const cancelPress = () => {
        if (pressTimer) {
          clearTimeout(pressTimer);
          pressTimer = null;
        }
      };

      const onTouchStart = (e) => {
        if (e.touches.length !== 1) return;
        if (config.ignoreSelector && e.target.closest(config.ignoreSelector)) return;
        const targetEl = resolveTarget(e);
        if (!targetEl) return;

        const touch = e.touches[0];
        startX = touch.clientX;
        startY = touch.clientY;

        pressTimer = setTimeout(() => {
          suppressNextClick = true;
          const syntheticEvent = {
            type: 'contextmenu',
            clientX: startX,
            clientY: startY,
            target: targetEl,
            currentTarget: targetEl,
            preventDefault: () => {},
          };
          triggerOpen(syntheticEvent, targetEl);
          setTimeout(() => { suppressNextClick = false; }, 400);
        }, config.longPressDelay || 450);
      };

      const onTouchMove = (e) => {
        if (!pressTimer || !e.touches.length) return;
        const dx = Math.abs(e.touches[0].clientX - startX);
        const dy = Math.abs(e.touches[0].clientY - startY);
        if (dx > 10 || dy > 10) cancelPress();
      };

      const onClickCapture = (e) => {
        if (suppressNextClick) {
          e.preventDefault();
          e.stopPropagation();
          suppressNextClick = false;
        }
      };

      container.addEventListener('touchstart', onTouchStart, { passive: true });
      container.addEventListener('touchmove', onTouchMove, { passive: true });
      container.addEventListener('touchend', cancelPress, { passive: true });
      container.addEventListener('touchcancel', cancelPress, { passive: true });
      container.addEventListener('click', onClickCapture, true);

      unbinds.push(() => {
        cancelPress();
        container.removeEventListener('touchstart', onTouchStart);
        container.removeEventListener('touchmove', onTouchMove);
        container.removeEventListener('touchend', cancelPress);
        container.removeEventListener('touchcancel', cancelPress);
        container.removeEventListener('click', onClickCapture, true);
      });
    }

    return () => unbinds.forEach((fn) => fn());
  }

  global.LunarContextMenu = {
    open,
    close,
    bind,
  };
})(window);
