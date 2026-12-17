(() => {
  const data = window.MODAL_GLOBAL_ACTIVO || null;
  if (!data || !data.id) return;

  const overlay = document.getElementById("modalGlobalOverlay");
  const closeBtn = document.getElementById("modalGlobalClose");
  const content = document.getElementById("modalGlobalContent");
  if (!overlay || !closeBtn || !content) return;

  function closeModal() {
    overlay.style.display = "none";
  }

  function goToEventIfLinked() {
    if (data.evento_id && Number(data.evento_id) > 0) {
      window.location.href = `eventos/detalle?id=${encodeURIComponent(data.evento_id)}`;
      return;
    }
    closeModal();
  }

  closeBtn.addEventListener("click", (e) => {
    e.stopPropagation();
    closeModal();
  });

  content.addEventListener("click", () => {
    goToEventIfLinked();
  });

  overlay.addEventListener("click", (e) => {
    if (e.target === overlay) closeModal();
  });

  overlay.style.display = "flex";
})();
