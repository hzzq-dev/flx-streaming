document.querySelectorAll('.js-play-audio').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (typeof window.flxPlayAudio === 'function') {
          window.flxPlayAudio({
            kind: btn.dataset.kind,
            id: Number(btn.dataset.id),
            stationId: Number(btn.dataset.stationId),
            stationName: btn.dataset.stationName,
            title: btn.dataset.title,
            audioUrl: btn.dataset.audioUrl,
            cover: btn.dataset.cover,
          });
        }
      });
    });
