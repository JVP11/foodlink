(() => {
  document.querySelectorAll("[data-auto-dismiss]").forEach((el) => {
    setTimeout(() => el.remove(), 4000);
  });
})();
