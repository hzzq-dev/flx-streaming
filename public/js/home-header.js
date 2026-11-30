(function () {
      const hdr = document.getElementById("flx-main-header");
      if (!hdr || !hdr.classList.contains("flx-mobile-scroll-collapse")) return;

      const catNav = hdr.querySelector("nav.flx-mobile-cat-nav");
      let toggleBtn = document.getElementById("flx-mobile-cat-toggle");
      if (catNav && !toggleBtn) {
        toggleBtn = document.createElement("button");
        toggleBtn.id = "flx-mobile-cat-toggle";
        toggleBtn.type = "button";
        toggleBtn.setAttribute("aria-expanded", "false");
        toggleBtn.setAttribute("aria-label", "Mostrar ou ocultar categorias");
        toggleBtn.className = "w-full items-center justify-center gap-1.5 py-1.5 text-[11px] font-semibold tracking-wide uppercase text-gray-600 dark:text-gray-300 border-t border-black/5 dark:border-white/10 bg-transparent cursor-pointer";
        toggleBtn.textContent = "Categorias ▾";
        catNav.parentNode.insertBefore(toggleBtn, catNav);
      }

      let rafId = null;
      let collapsed = false;
      let manualExpanded = false;

      const syncAria = () => {
        const isHidden = collapsed && !manualExpanded && window.innerWidth < 768;
        if (catNav) {
          catNav.setAttribute("aria-hidden", isHidden ? "true" : "false");
        }
        if (toggleBtn) {
          toggleBtn.setAttribute("aria-expanded", manualExpanded ? "true" : "false");
          toggleBtn.textContent = manualExpanded ? "Ocultar categorias ▴" : "Categorias ▾";
        }
      };

      if (toggleBtn) {
        toggleBtn.addEventListener("click", () => {
          manualExpanded = !manualExpanded;
          hdr.classList.toggle("is-cat-expanded", manualExpanded);
          syncAria();
        });
      }

      const updateState = () => {
        rafId = null;
        if (window.innerWidth >= 768) {
          if (collapsed || manualExpanded) {
            collapsed = false;
            manualExpanded = false;
            hdr.classList.remove("is-scrolled", "is-cat-expanded");
            syncAria();
          }
          return;
        }

        const y = Math.max(
          0,
          window.scrollY || window.pageYOffset || document.documentElement.scrollTop || 0
        );

        // Histerese: esconde só após 110px e só reabre antes de 25px para evitar loop de altura
        if (!collapsed && y > 110) {
          collapsed = true;
          manualExpanded = false;
          hdr.classList.add("is-scrolled");
          hdr.classList.remove("is-cat-expanded");
          syncAria();
        } else if (collapsed && y < 25) {
          collapsed = false;
          manualExpanded = false;
          hdr.classList.remove("is-scrolled", "is-cat-expanded");
          syncAria();
        }
      };

      const onScrollOrResize = () => {
        if (rafId === null) {
          rafId = window.requestAnimationFrame(updateState);
        }
      };

      window.addEventListener("scroll", onScrollOrResize, { passive: true });
      window.addEventListener("resize", onScrollOrResize, { passive: true });
      updateState();
    })();
