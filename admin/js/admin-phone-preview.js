(() => {
  function ensurePhonePreview() {
    const navbar = document.querySelector(".top-navbar");
    if (!navbar) return;
    if (document.querySelector(".admin-phone-toggle")) return;

    const button = document.createElement("button");
    button.type = "button";
    button.className = "admin-phone-toggle";
    button.innerHTML = '<img src="../imgs/mobile/icons/profile-v1.webp" alt=""><span>Vista del juego</span>';
    button.setAttribute('aria-expanded','false');
    const slot = document.createElement("div");
    slot.className = "admin-phone-slot";
    slot.appendChild(button);

    const dock = document.createElement("aside");
    dock.className = "admin-phone-dock";
    dock.innerHTML = `
      <div class="admin-phone-drag-handle" title="Mover teléfono"></div>
      <div class="admin-phone-resize-handle" title="Redimensionar teléfono"></div>
      <div class="admin-phone-frame">
        <div class="admin-phone-notch"></div>
        <div class="admin-phone-screen">
          <iframe class="admin-phone-iframe" data-src="../inicio" title="Vista móvil del juego"></iframe>
        </div>
      </div>
    `;

    let isOpen = false;
    button.addEventListener("click", () => {
      isOpen = !isOpen;
      dock.classList.toggle("is-open", isOpen);
      button.querySelector("span").textContent = isOpen ? "Cerrar vista" : "Vista del juego";
      button.setAttribute('aria-expanded',String(isOpen));
      if(isOpen){iframe.src=iframe.dataset.src;requestAnimationFrame(updateMobileViewportScale);}else iframe.removeAttribute('src');
    });

    const dragHandle = dock.querySelector(".admin-phone-drag-handle");
    const resizeHandle = dock.querySelector(".admin-phone-resize-handle");
    const screen = dock.querySelector(".admin-phone-screen");
    const iframe = dock.querySelector(".admin-phone-iframe");
    const close=document.createElement('button');close.type='button';close.className='admin-phone-close';close.textContent='×';close.setAttribute('aria-label','Cerrar vista del juego');close.onclick=()=>{if(isOpen)button.click();};dock.append(close);
    document.addEventListener('keydown',e=>{if(e.key==='Escape'&&isOpen)button.click();});
    const PHONE_RATIO = 390 / 844;
    const MOBILE_VIEWPORT_WIDTH = 390;
    const MOBILE_VIEWPORT_HEIGHT = 844;
    let dragging = false;
    let resizing = false;
    let pointerOffsetX = 0;
    let pointerOffsetY = 0;
    let startWidth = 0;
    let startHeight = 0;
    let startPointerX = 0;
    let startPointerY = 0;

    function clamp(value, min, max) {
      return Math.min(Math.max(value, min), max);
    }

    function setDockLeftTop(left, top) {
      const rect = dock.getBoundingClientRect();
      const maxLeft = Math.max(0, window.innerWidth - rect.width - 6);
      const maxTop = Math.max(0, window.innerHeight - rect.height - 6);
      dock.style.right = "auto";
      dock.style.left = `${clamp(left, 6, maxLeft)}px`;
      dock.style.top = `${clamp(top, 6, maxTop)}px`;
    }

    function updateMobileViewportScale() {
      if (!screen || !iframe) return;
      const screenRect = screen.getBoundingClientRect();
      const scaleX = screenRect.width / MOBILE_VIEWPORT_WIDTH;
      const scaleY = screenRect.height / MOBILE_VIEWPORT_HEIGHT;
      const scale = Math.min(scaleX, scaleY);
      const contentW = MOBILE_VIEWPORT_WIDTH * scale;
      const contentH = MOBILE_VIEWPORT_HEIGHT * scale;
      const offsetX = (screenRect.width - contentW) / 2;
      const offsetY = (screenRect.height - contentH) / 2;

      iframe.style.width = `${MOBILE_VIEWPORT_WIDTH}px`;
      iframe.style.height = `${MOBILE_VIEWPORT_HEIGHT}px`;
      iframe.style.transform = `translate(${offsetX}px, ${offsetY}px) scale(${scale})`;
    }

    function startDrag(e) {
      const rect = dock.getBoundingClientRect();
      dragging = true;
      pointerOffsetX = e.clientX - rect.left;
      pointerOffsetY = e.clientY - rect.top;
      if (!dock.style.left) {
        dock.style.left = `${rect.left}px`;
        dock.style.top = `${rect.top}px`;
        dock.style.right = "auto";
      }
      dragHandle.setPointerCapture(e.pointerId);
      dock.style.userSelect = "none";
    }

    function onDrag(e) {
      if (!dragging || resizing) return;
      setDockLeftTop(e.clientX - pointerOffsetX, e.clientY - pointerOffsetY);
    }

    function endDrag(e) {
      if (!dragging && !resizing) return;
      dragging = false;
      resizing = false;
      dock.style.userSelect = "";
      if (e && typeof e.pointerId === "number") {
        if (dragHandle.hasPointerCapture(e.pointerId)) dragHandle.releasePointerCapture(e.pointerId);
        if (resizeHandle.hasPointerCapture(e.pointerId)) resizeHandle.releasePointerCapture(e.pointerId);
      }
    }

    function startResize(e) {
      const rect = dock.getBoundingClientRect();
      resizing = true;
      startWidth = rect.width;
      startHeight = rect.height;
      startPointerX = e.clientX;
      startPointerY = e.clientY;
      if (!dock.style.left) {
        dock.style.left = `${rect.left}px`;
        dock.style.top = `${rect.top}px`;
        dock.style.right = "auto";
      }
      resizeHandle.setPointerCapture(e.pointerId);
      dock.style.userSelect = "none";
      e.stopPropagation();
    }

    function onResize(e) {
      if (!resizing) return;
      const deltaX = e.clientX - startPointerX;
      const deltaY = e.clientY - startPointerY;
      const proposedByX = startWidth + deltaX;
      const proposedByY = (startHeight + deltaY) * PHONE_RATIO;
      let nextWidth = Math.max(proposedByX, proposedByY);
      nextWidth = clamp(nextWidth, 280, window.innerWidth - 20);
      let nextHeight = nextWidth / PHONE_RATIO;
      const maxHeight = window.innerHeight - 20;
      if (nextHeight > maxHeight) {
        nextHeight = maxHeight;
        nextWidth = nextHeight * PHONE_RATIO;
      }
      dock.style.width = `${nextWidth}px`;
      dock.style.height = `${nextHeight}px`;
      dock.style.aspectRatio = "auto";
      const rect = dock.getBoundingClientRect();
      setDockLeftTop(rect.left, rect.top);
      updateMobileViewportScale();
    }

    dragHandle.addEventListener("pointerdown", startDrag);
    dragHandle.addEventListener("pointermove", onDrag);
    dragHandle.addEventListener("pointerup", endDrag);
    dragHandle.addEventListener("pointercancel", endDrag);
    resizeHandle.addEventListener("pointerdown", startResize);
    resizeHandle.addEventListener("pointermove", onResize);
    resizeHandle.addEventListener("pointerup", endDrag);
    resizeHandle.addEventListener("pointercancel", endDrag);
    window.addEventListener("resize", () => {
      if(window.innerWidth<=700&&isOpen)button.click();
      const rect = dock.getBoundingClientRect();
      if (dock.style.left) setDockLeftTop(rect.left, rect.top);
      updateMobileViewportScale();
    });

    navbar.appendChild(slot);
    document.body.appendChild(dock);
    updateMobileViewportScale();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", ensurePhonePreview);
  } else {
    ensurePhonePreview();
  }
})();
