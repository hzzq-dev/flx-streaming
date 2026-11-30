(function () {
    const stage = document.getElementById("player-stage");
    const miniControls = document.getElementById("flx-video-mini-controls");
    const pipBtn = document.getElementById("flx-mini-pip-btn");
    const closeMiniBtn = document.getElementById("flx-mini-close-btn");
    const videoEl = document.getElementById("meu-player");

    if (!stage || !miniControls) return;

    let placeholder = null;
    let docked = false;
    let dismissedByUser = false;
    let anchorTop = 0;

    const ensurePlaceholder = () => {
      if (!placeholder) {
        placeholder = document.createElement("div");
        placeholder.id = "flx-player-stage-placeholder";
        placeholder.style.display = "none";
        stage.parentNode.insertBefore(placeholder, stage);
      }
      const rect = stage.getBoundingClientRect();
      if (rect.height > 40) {
        placeholder.style.width = rect.width + "px";
        placeholder.style.height = rect.height + "px";
      }
    };

    const isPlayingVideo = () => {
      if (videoEl && !videoEl.paused && !videoEl.ended) return true;
      if (window.YT && typeof window.YT.get === "function") {
        try {
          const yt = window.YT.get("yt-player");
          if (yt && typeof yt.getPlayerState === "function" && yt.getPlayerState() === 1) {
            return true;
          }
        } catch (e) {}
      }
      return false;
    };

    const positionControls = () => {
      const audioBar = document.getElementById("flx-audio-bar");
      const audioVisible = audioBar && window.getComputedStyle(audioBar).display !== "none";
      const bottomOffset = audioVisible ? 92 : 12;
      const stageRect = stage.getBoundingClientRect();

      stage.style.bottom = bottomOffset + "px";
      miniControls.style.right = (window.innerWidth < 640 ? 16 : 20) + "px";
      miniControls.style.bottom = (bottomOffset + stageRect.height - 24) + "px";
    };

    const dockStage = () => {
      if (docked) {
        positionControls();
        return;
      }
      ensurePlaceholder();
      const rect = stage.getBoundingClientRect();
      anchorTop = rect.top + window.scrollY;
      placeholder.style.width = rect.width + "px";
      placeholder.style.height = rect.height + "px";
      placeholder.style.display = "block";
      stage.classList.add("flx-stage-docked");
      miniControls.classList.remove("hidden");
      docked = true;
      positionControls();
    };

    const undockStage = () => {
      if (!docked) return;
      stage.classList.remove("flx-stage-docked");
      stage.style.bottom = "";
      miniControls.classList.add("hidden");
      if (placeholder) {
        placeholder.style.display = "none";
      }
      docked = false;
    };

    const updateState = () => {
      if (dismissedByUser) {
        undockStage();
        return;
      }

      const scrollY = window.scrollY || window.pageYOffset || 0;
      if (!docked) {
        if (!isPlayingVideo()) return;
        const rect = stage.getBoundingClientRect();
        if (rect.bottom < 70) {
          dockStage();
        }
      } else {
        positionControls();
        // Só retorna ao topo quando o usuário sobe de volta para a posição do player
        if (scrollY <= Math.max(0, anchorTop - 60)) {
          undockStage();
        }
      }
    };

    pipBtn?.addEventListener("click", async () => {
      try {
        if (videoEl && document.pictureInPictureEnabled && typeof videoEl.requestPictureInPicture === "function") {
          if (document.pictureInPictureElement) {
            await document.exitPictureInPicture();
          } else {
            await videoEl.requestPictureInPicture();
          }
        }
      } catch (e) {}
    });

    closeMiniBtn?.addEventListener("click", () => {
      dismissedByUser = true;
      undockStage();
    });

    window.addEventListener("scroll", updateState, { passive: true });
    window.addEventListener("resize", updateState, { passive: true });
    setInterval(updateState, 700);
  })();
