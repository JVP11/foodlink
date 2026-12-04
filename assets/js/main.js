(() => {
  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  const toggle = document.querySelector("[data-nav-toggle]");
  const mobileNav = document.querySelector("[data-mobile-nav]");
  const header = document.querySelector(".site-header");

  if (toggle && mobileNav) {
    toggle.addEventListener("click", () => {
      const open = mobileNav.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }

  if (header && document.body.classList.contains("page-home")) {
    let ticking = false;
    const syncHeader = () => {
      header.classList.toggle("is-solid", window.scrollY > 40);
      ticking = false;
    };
    syncHeader();
    window.addEventListener(
      "scroll",
      () => {
        if (!ticking) {
          ticking = true;
          requestAnimationFrame(syncHeader);
        }
      },
      { passive: true }
    );
  }

  const reveals = Array.from(document.querySelectorAll(".reveal"));
  reveals.forEach((el, index) => {
    if (!el.style.getPropertyValue("--reveal-delay")) {
      el.style.setProperty("--reveal-delay", `${Math.min(index % 6, 5) * 90}ms`);
    }
  });

  if (!reduced && "IntersectionObserver" in window) {
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            io.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.14, rootMargin: "0px 0px -6% 0px" }
    );
    reveals.forEach((el) => io.observe(el));
  } else {
    reveals.forEach((el) => el.classList.add("is-visible"));
  }

  document.querySelectorAll("img").forEach((img) => {
    if (img.closest(".hero-media") || img.classList.contains("brand-logo")) return;
    img.classList.add("soft-load");
    const mark = () => img.classList.add("is-loaded");
    if (img.complete && img.naturalWidth > 0) mark();
    else {
      img.addEventListener("load", mark, { once: true });
      img.addEventListener("error", mark, { once: true });
    }
  });

  const hero = document.querySelector("[data-home-hero]");
  const heroImg = document.querySelector("[data-hero-media] img");
  if (!reduced && hero && heroImg) {
    let frame = false;
    const onScroll = () => {
      const rect = hero.getBoundingClientRect();
      const progress = Math.min(Math.max(-rect.top / Math.max(rect.height, 1), 0), 1);
      heroImg.style.transform = `scale(${(1.04 + progress * 0.04).toFixed(3)}) translate3d(0, ${(progress * 36).toFixed(1)}px, 0)`;
      frame = false;
    };
    window.addEventListener(
      "scroll",
      () => {
        if (!frame) {
          frame = true;
          requestAnimationFrame(onScroll);
        }
      },
      { passive: true }
    );
    onScroll();
  }

  window.FoodLinkToast = (message) => {
    const stack = document.querySelector("[data-toast-stack]");
    if (!stack) return;
    const toast = document.createElement("div");
    toast.className = "toast";
    toast.textContent = message;
    stack.appendChild(toast);
    setTimeout(() => {
      toast.style.transition = "opacity 360ms ease, transform 360ms ease";
      toast.style.opacity = "0";
      toast.style.transform = "translateY(8px)";
      setTimeout(() => toast.remove(), 380);
    }, 3000);
  };

  document.querySelectorAll("[data-auto-dismiss]").forEach((el) => {
    setTimeout(() => {
      el.style.transition = "opacity 400ms ease, transform 400ms ease";
      el.style.opacity = "0";
      el.style.transform = "translateY(-6px)";
      setTimeout(() => el.remove(), 420);
    }, 4500);
  });
})();
