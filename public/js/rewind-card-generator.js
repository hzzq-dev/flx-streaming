(function () {
  const modal = document.getElementById('flx-rewind-card-modal');
  const openBtn = document.getElementById('flx-open-rewind-card');
  const closeBtn = document.getElementById('flx-close-rewind-card');
  const canvas = document.getElementById('flx-rewind-canvas');
  const formatBtns = document.querySelectorAll('[data-rewind-format]');
  const downloadBtn = document.getElementById('flx-rewind-download');
  const shareBtn = document.getElementById('flx-rewind-share');
  const showNameToggle = document.getElementById('flx-rewind-toggle-name');
  const statusEl = document.getElementById('flx-rewind-status');
  const payloadEl = document.getElementById('flx-rewind-card-payload');

  if (!modal || !openBtn || !canvas || !payloadEl) return;

  let payload = {};
  try {
    payload = JSON.parse(payloadEl.textContent || '{}');
  } catch (e) {
    return;
  }

  let currentFormat = 'square'; // 'square' | 'stories'
  let renderSeq = 0;
  const imageCache = new Map();

  function setStatus(msg) {
    if (statusEl) statusEl.textContent = msg || '';
  }

  function hexToRgba(hex, alpha) {
    const clean = String(hex || '#ec007b').replace('#', '').trim();
    const full = clean.length === 3
      ? clean.split('').map((c) => c + c).join('')
      : clean.padEnd(6, '0').slice(0, 6);
    const num = parseInt(full, 16);
    if (Number.isNaN(num)) return `rgba(236, 0, 123, ${alpha})`;
    const r = (num >> 16) & 255;
    const g = (num >> 8) & 255;
    const b = num & 255;
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
  }

  function loadImageSafe(url) {
    if (!url) return Promise.resolve(null);
    if (imageCache.has(url)) return imageCache.get(url);

    const promise = new Promise((resolve) => {
      const img = new Image();
      let settled = false;
      const done = (res) => {
        if (!settled) {
          settled = true;
          resolve(res);
        }
      };

      const timer = setTimeout(() => done(null), 5000);

      try {
        const parsed = new URL(url, window.location.origin);
        if (parsed.origin !== window.location.origin) {
          img.crossOrigin = 'anonymous';
        }
      } catch (e) {
        // URL relativa ou data URI
      }

      img.onload = () => {
        clearTimeout(timer);
        done(img.naturalWidth > 0 ? img : null);
      };
      img.onerror = () => {
        clearTimeout(timer);
        done(null);
      };
      img.src = url;
    });

    imageCache.set(url, promise);
    return promise;
  }

  function roundRectPath(ctx, x, y, w, h, r) {
    const radius = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.arcTo(x + w, y, x + w, y + h, radius);
    ctx.arcTo(x + w, y + h, x, y + h, radius);
    ctx.arcTo(x, y + h, x, y, radius);
    ctx.arcTo(x, y, x + w, y, radius);
    ctx.closePath();
  }

  function drawImageCover(ctx, img, x, y, w, h, radius) {
    ctx.save();
    if (radius > 0) {
      roundRectPath(ctx, x, y, w, h, radius);
      ctx.clip();
    } else {
      ctx.beginPath();
      ctx.rect(x, y, w, h);
      ctx.clip();
    }
    const scale = Math.max(w / img.naturalWidth, h / img.naturalHeight);
    const dw = img.naturalWidth * scale;
    const dh = img.naturalHeight * scale;
    const dx = x + (w - dw) / 2;
    const dy = y + (h - dh) / 2;
    ctx.drawImage(img, dx, dy, dw, dh);
    ctx.restore();
  }

  function drawImageContain(ctx, img, x, y, w, h, pad) {
    const p = pad || 0;
    const iw = Math.max(1, w - p * 2);
    const ih = Math.max(1, h - p * 2);
    const scale = Math.min(iw / img.naturalWidth, ih / img.naturalHeight);
    const dw = img.naturalWidth * scale;
    const dh = img.naturalHeight * scale;
    const dx = x + p + (iw - dw) / 2;
    const dy = y + p + (ih - dh) / 2;
    ctx.drawImage(img, dx, dy, dw, dh);
  }

  function truncateText(ctx, text, maxWidth) {
    const str = String(text || '');
    if (ctx.measureText(str).width <= maxWidth) return str;
    let lo = 0;
    let hi = str.length;
    while (lo < hi) {
      const mid = Math.ceil((lo + hi) / 2);
      if (ctx.measureText(str.slice(0, mid) + '…').width <= maxWidth) {
        lo = mid;
      } else {
        hi = mid - 1;
      }
    }
    return str.slice(0, Math.max(1, lo)) + '…';
  }

  function wrapLines(ctx, text, maxWidth, maxLines) {
    const words = String(text || '').trim().split(/\s+/).filter(Boolean);
    if (!words.length) return [];
    const lines = [];
    let current = words[0];

    for (let i = 1; i < words.length; i++) {
      const candidate = current + ' ' + words[i];
      if (ctx.measureText(candidate).width <= maxWidth) {
        current = candidate;
      } else {
        lines.push(current);
        current = words[i];
        if (lines.length === maxLines - 1) {
          const rest = [current, ...words.slice(i + 1)].join(' ');
          lines.push(truncateText(ctx, rest, maxWidth));
          return lines;
        }
      }
    }
    lines.push(truncateText(ctx, current, maxWidth));
    return lines.slice(0, maxLines);
  }

  const FONT = 'system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif';

  async function renderCard(skipExternalImages) {
    const seq = ++renderSeq;
    const isStories = currentFormat === 'stories';
    const W = 1080;
    const H = isStories ? 1920 : 1080;

    canvas.width = W;
    canvas.height = H;
    canvas.style.aspectRatio = isStories ? '9 / 16' : '1 / 1';
    canvas.style.maxHeight = isStories ? '64vh' : '56vh';
    canvas.style.width = 'auto';
    canvas.style.maxWidth = '100%';

    const ctx = canvas.getContext('2d');
    const cfg = payload.config || {};
    const user = payload.user || {};
    const stats = payload.stats || {};

    const bgType = cfg.bg_type || 'gradient';
    const bgStart = cfg.bg_start || '#0f0f15';
    const bgEnd = cfg.bg_end || '#2b091c';
    const accent = cfg.accent_color || '#ec007b';
    const secondary = cfg.secondary_color || '#f59e0b';
    const textColor = cfg.text_color || '#ffffff';
    const surfaceColor = cfg.surface_color || '#141821';
    const overlayOpacity = Math.max(0, Math.min(92, Number(cfg.overlay_opacity ?? 55))) / 100;

    const showUser = Boolean(cfg.show_user) && (!showNameToggle || showNameToggle.checked);

    const [bgImg, logoImg, avatarImg, topVideoImg, topRadioImg] = await Promise.all([
      bgType === 'image' && cfg.bg_image ? loadImageSafe(cfg.bg_image) : Promise.resolve(null),
      cfg.logo ? loadImageSafe(cfg.logo) : Promise.resolve(null),
      showUser && user.avatar ? loadImageSafe(user.avatar) : Promise.resolve(null),
      !skipExternalImages && cfg.show_top_video && stats.top_video?.image
        ? loadImageSafe(stats.top_video.image)
        : Promise.resolve(null),
      !skipExternalImages && cfg.show_top_radio && stats.top_radio?.image
        ? loadImageSafe(stats.top_radio.image)
        : Promise.resolve(null),
    ]);

    if (seq !== renderSeq) return;

    // 1. Fundo
    if (bgType === 'solid') {
      ctx.fillStyle = bgStart;
      ctx.fillRect(0, 0, W, H);
    } else {
      const grad = ctx.createLinearGradient(0, 0, W, H);
      grad.addColorStop(0, bgStart);
      grad.addColorStop(1, bgEnd);
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, W, H);
    }

    if (bgType === 'image' && bgImg) {
      drawImageCover(ctx, bgImg, 0, 0, W, H, 0);
      ctx.fillStyle = `rgba(8, 8, 12, ${overlayOpacity})`;
      ctx.fillRect(0, 0, W, H);
    }

    // Luzes radiais sutis
    const glow1 = ctx.createRadialGradient(W * 0.88, H * 0.12, 20, W * 0.88, H * 0.12, W * 0.65);
    glow1.addColorStop(0, hexToRgba(accent, 0.28));
    glow1.addColorStop(1, 'rgba(0,0,0,0)');
    ctx.fillStyle = glow1;
    ctx.fillRect(0, 0, W, H);

    const glow2 = ctx.createRadialGradient(W * 0.12, H * 0.86, 20, W * 0.12, H * 0.86, W * 0.60);
    glow2.addColorStop(0, hexToRgba(secondary, 0.20));
    glow2.addColorStop(1, 'rgba(0,0,0,0)');
    ctx.fillStyle = glow2;
    ctx.fillRect(0, 0, W, H);

    // Moldura sutil interna
    const padX = isStories ? 76 : 64;
    const topSafe = isStories ? 140 : 62;
    const bottomSafe = isStories ? 150 : 58;
    const contentW = W - padX * 2;

    ctx.strokeStyle = 'rgba(255,255,255,0.08)';
    ctx.lineWidth = 2;
    roundRectPath(ctx, 28, 28, W - 56, H - 56, 36);
    ctx.stroke();

    let y = topSafe;

    // 2. Cabeçalho: Logo / Marca + Selo
    const headerH = isStories ? 74 : 58;
    if (logoImg) {
      const maxLogoW = 280;
      const scale = Math.min(maxLogoW / logoImg.naturalWidth, headerH / logoImg.naturalHeight);
      const lw = logoImg.naturalWidth * scale;
      const lh = logoImg.naturalHeight * scale;
      ctx.drawImage(logoImg, padX, y + (headerH - lh) / 2, lw, lh);
    } else {
      ctx.fillStyle = accent;
      ctx.font = `900 ${isStories ? 52 : 44}px ${FONT}`;
      ctx.textBaseline = 'middle';
      ctx.fillText(String(cfg.brand_text || 'FLUXO').toUpperCase(), padX, y + headerH / 2);
    }

    const badgeText = String(cfg.badge || 'RETROSPECTIVA FLUXO').trim().toUpperCase();
    if (badgeText) {
      ctx.font = `700 ${isStories ? 22 : 19}px ${FONT}`;
      const bw = Math.min(contentW * 0.58, ctx.measureText(badgeText).width + 44);
      const bh = isStories ? 50 : 42;
      const bx = W - padX - bw;
      const by = y + (headerH - bh) / 2;

      ctx.fillStyle = hexToRgba(accent, 0.22);
      roundRectPath(ctx, bx, by, bw, bh, bh / 2);
      ctx.fill();
      ctx.strokeStyle = hexToRgba(accent, 0.55);
      ctx.lineWidth = 2;
      ctx.stroke();

      ctx.fillStyle = textColor;
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(truncateText(ctx, badgeText, bw - 28), bx + bw / 2, by + bh / 2 + 1);
      ctx.textAlign = 'left';
    }

    y += headerH + (isStories ? 58 : 34);

    // 3. Título e Subtítulo
    const titleText = String(cfg.title || 'Meu Rewind').trim();
    ctx.fillStyle = textColor;
    ctx.font = `900 ${isStories ? 76 : 58}px ${FONT}`;
    ctx.textBaseline = 'top';
    const titleLines = wrapLines(ctx, titleText, contentW, 2);
    const titleLH = isStories ? 86 : 64;
    titleLines.forEach((line) => {
      ctx.fillText(line, padX, y);
      y += titleLH;
    });

    const subtitleText = String(cfg.subtitle || '').trim();
    if (subtitleText) {
      y += isStories ? 10 : 4;
      ctx.fillStyle = hexToRgba(textColor, 0.74);
      ctx.font = `500 ${isStories ? 30 : 23}px ${FONT}`;
      const subLines = wrapLines(ctx, subtitleText, contentW, 2);
      const subLH = isStories ? 40 : 30;
      subLines.forEach((line) => {
        ctx.fillText(line, padX, y);
        y += subLH;
      });
    }

    // 4. Identidade do Usuário
    if (showUser) {
      y += isStories ? 34 : 20;
      const avSize = isStories ? 76 : 58;
      const avX = padX;
      const avY = y;

      if (avatarImg) {
        drawImageCover(ctx, avatarImg, avX, avY, avSize, avSize, avSize / 2);
        ctx.strokeStyle = hexToRgba(accent, 0.8);
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.arc(avX + avSize / 2, avY + avSize / 2, avSize / 2, 0, Math.PI * 2);
        ctx.stroke();
      } else {
        ctx.fillStyle = hexToRgba(accent, 0.25);
        ctx.beginPath();
        ctx.arc(avX + avSize / 2, avY + avSize / 2, avSize / 2, 0, Math.PI * 2);
        ctx.fill();
        ctx.strokeStyle = hexToRgba(accent, 0.75);
        ctx.lineWidth = 3;
        ctx.stroke();

        ctx.fillStyle = textColor;
        ctx.font = `800 ${isStories ? 34 : 26}px ${FONT}`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(String(user.initial || 'U').toUpperCase(), avX + avSize / 2, avY + avSize / 2 + 1);
        ctx.textAlign = 'left';
      }

      const nameX = avX + avSize + 20;
      const nameMaxW = contentW - avSize - 24;
      ctx.fillStyle = textColor;
      ctx.font = `700 ${isStories ? 34 : 26}px ${FONT}`;
      ctx.textBaseline = 'top';
      ctx.fillText(truncateText(ctx, user.name || 'Assinante Fluxo', nameMaxW), nameX, avY + (isStories ? 6 : 3));

      if (cfg.show_member_since && stats.member_since) {
        ctx.fillStyle = hexToRgba(textColor, 0.65);
        ctx.font = `500 ${isStories ? 24 : 18}px ${FONT}`;
        ctx.fillText(`No Fluxo desde ${stats.member_since}`, nameX, avY + (isStories ? 46 : 34));
      }

      y += avSize + (isStories ? 42 : 24);
    } else {
      y += isStories ? 44 : 26;
    }

    // 5. Cards de Métricas (filtrados conforme painel Admin)
    const metricCards = [];
    if (cfg.show_watch_time) {
      metricCards.push({
        label: 'TEMPO ASSISTIDO',
        value: stats.watch_time || '0 min',
        sub: `${stats.videos_watched ?? 0} ${stats.videos_watched === 1 ? 'vídeo' : 'vídeos'} • ${stats.videos_completed ?? 0} ${stats.videos_completed === 1 ? 'concluído' : 'concluídos'}`,
        color: accent,
      });
    }
    if (cfg.show_radio_time) {
      metricCards.push({
        label: 'TEMPO DE RÁDIO',
        value: stats.radio_time || '0 min',
        sub: `${stats.radios_listened ?? 0} ${stats.radios_listened === 1 ? 'emissora' : 'emissoras'}`,
        color: secondary,
      });
    }
    if (cfg.show_polls) {
      metricCards.push({
        label: 'ENQUETES',
        value: String(stats.polls_answered ?? 0),
        sub: 'participações',
        color: '#10b981',
      });
    }
    if (cfg.show_curadoria) {
      metricCards.push({
        label: 'CURADORIA',
        value: String(stats.favorites_count ?? 0),
        sub: `${stats.favorites_count === 1 ? 'favorito' : 'favoritos'} • ${stats.watch_later_count ?? 0} ver depois`,
        color: '#38bdf8',
      });
    }

    // Destaques habilitados
    const highlights = [];
    if (cfg.show_top_video && stats.top_video) {
      highlights.push({
        kind: 'video',
        label: 'VÍDEO MAIS ASSISTIDO',
        title: stats.top_video.title,
        sub: `Tempo assistido: ${stats.top_video.time}`,
        img: topVideoImg,
        color: accent,
      });
    }
    if (cfg.show_top_radio && stats.top_radio) {
      highlights.push({
        kind: 'radio',
        label: 'RÁDIO MAIS OUVIDA',
        title: stats.top_radio.title,
        sub: `Tempo sintonizado: ${stats.top_radio.time}`,
        img: topRadioImg,
        color: secondary,
      });
    }

    const footerAreaH = isStories ? 105 : 74;
    const availableH = (H - bottomSafe - footerAreaH) - y;

    if (metricCards.length > 0) {
      const cols = metricCards.length === 1 ? 1 : 2;
      const rows = Math.ceil(metricCards.length / cols);
      const gap = isStories ? 24 : 18;
      const cardW = (contentW - gap * (cols - 1)) / cols;
      const hasHighlights = highlights.length > 0;
      const cardH = isStories
        ? (rows === 1 ? 230 : (hasHighlights ? 215 : 270))
        : (rows === 1 ? 175 : (hasHighlights ? 148 : 195));

      metricCards.forEach((m, idx) => {
        const col = idx % cols;
        const row = Math.floor(idx / cols);
        const isLastAlone = cols === 2 && metricCards.length === 3 && idx === 2;
        const mw = isLastAlone ? contentW : cardW;
        const mx = padX + col * (cardW + gap);
        const my = y + row * (cardH + gap);

        ctx.fillStyle = hexToRgba(surfaceColor, 0.84);
        roundRectPath(ctx, mx, my, mw, cardH, 24);
        ctx.fill();
        ctx.strokeStyle = 'rgba(255,255,255,0.12)';
        ctx.lineWidth = 2;
        ctx.stroke();

        // Barra superior colorida
        ctx.fillStyle = m.color;
        roundRectPath(ctx, mx + 24, my, Math.min(110, mw - 48), 6, 3);
        ctx.fill();

        const innerPad = isStories ? 30 : 24;
        ctx.textBaseline = 'top';
        ctx.fillStyle = hexToRgba(textColor, 0.65);
        ctx.font = `700 ${isStories ? 22 : 17}px ${FONT}`;
        ctx.fillText(m.label, mx + innerPad, my + (isStories ? 28 : 20));

        ctx.fillStyle = textColor;
        ctx.font = `900 ${isStories ? 58 : 44}px ${FONT}`;
        ctx.fillText(truncateText(ctx, m.value, mw - innerPad * 2), mx + innerPad, my + (isStories ? 68 : 48));

        ctx.fillStyle = hexToRgba(textColor, 0.72);
        ctx.font = `500 ${isStories ? 23 : 17}px ${FONT}`;
        ctx.fillText(truncateText(ctx, m.sub, mw - innerPad * 2), mx + innerPad, my + cardH - (isStories ? 48 : 36));
      });

      y += rows * cardH + (rows - 1) * gap + (isStories ? 32 : 20);
    }

    // 6. Destaques (Top Vídeo e Top Rádio)
    if (highlights.length > 0 && availableH > 120) {
      const gap = isStories ? 24 : 18;
      if (isStories) {
        const hCardH = highlights.length === 1 ? 260 : 215;
        highlights.forEach((hl) => {
          ctx.fillStyle = hexToRgba(surfaceColor, 0.88);
          roundRectPath(ctx, padX, y, contentW, hCardH, 26);
          ctx.fill();
          ctx.strokeStyle = hexToRgba(hl.color, 0.38);
          ctx.lineWidth = 2;
          ctx.stroke();

          const thumbPad = 24;
          let textX = padX + thumbPad;
          if (hl.img) {
            const thumbH = hCardH - thumbPad * 2;
            const thumbW = hl.kind === 'video' ? Math.round(thumbH * 1.48) : thumbH;
            if (hl.kind === 'radio') {
              ctx.fillStyle = 'rgba(255,255,255,0.94)';
              roundRectPath(ctx, padX + thumbPad, y + thumbPad, thumbW, thumbH, 20);
              ctx.fill();
              drawImageContain(ctx, hl.img, padX + thumbPad, y + thumbPad, thumbW, thumbH, 14);
            } else {
              drawImageCover(ctx, hl.img, padX + thumbPad, y + thumbPad, thumbW, thumbH, 18);
            }
            textX = padX + thumbPad + thumbW + 26;
          }

          const maxTW = (padX + contentW - 26) - textX;
          ctx.textBaseline = 'top';
          ctx.fillStyle = hl.color;
          ctx.font = `800 21px ${FONT}`;
          ctx.fillText(hl.label, textX, y + 30);

          ctx.fillStyle = textColor;
          ctx.font = `800 34px ${FONT}`;
          const lines = wrapLines(ctx, hl.title, maxTW, 2);
          let ty = y + 68;
          lines.forEach((line) => {
            ctx.fillText(line, textX, ty);
            ty += 42;
          });

          ctx.fillStyle = hexToRgba(textColor, 0.72);
          ctx.font = `600 23px ${FONT}`;
          ctx.fillText(truncateText(ctx, hl.sub, maxTW), textX, y + hCardH - 50);

          y += hCardH + gap;
        });
      } else {
        // Quadrado: lado a lado se 2, largura total se 1
        const cols = highlights.length;
        const hCardW = (contentW - gap * (cols - 1)) / cols;
        const maxBottom = H - bottomSafe - footerAreaH - 8;
        const hCardH = Math.max(122, Math.min(168, maxBottom - y));

        highlights.forEach((hl, idx) => {
          const hx = padX + idx * (hCardW + gap);
          ctx.fillStyle = hexToRgba(surfaceColor, 0.88);
          roundRectPath(ctx, hx, y, hCardW, hCardH, 22);
          ctx.fill();
          ctx.strokeStyle = hexToRgba(hl.color, 0.38);
          ctx.lineWidth = 2;
          ctx.stroke();

          const thumbPad = 18;
          let textX = hx + thumbPad;
          if (hl.img) {
            const thumbH = hCardH - thumbPad * 2;
            const thumbW = hl.kind === 'video' ? Math.round(thumbH * 1.25) : thumbH;
            if (hl.kind === 'radio') {
              ctx.fillStyle = 'rgba(255,255,255,0.94)';
              roundRectPath(ctx, hx + thumbPad, y + thumbPad, thumbW, thumbH, 16);
              ctx.fill();
              drawImageContain(ctx, hl.img, hx + thumbPad, y + thumbPad, thumbW, thumbH, 10);
            } else {
              drawImageCover(ctx, hl.img, hx + thumbPad, y + thumbPad, thumbW, thumbH, 14);
            }
            textX = hx + thumbPad + thumbW + 18;
          }

          const maxTW = (hx + hCardW - 18) - textX;
          ctx.textBaseline = 'top';
          ctx.fillStyle = hl.color;
          ctx.font = `800 15px ${FONT}`;
          ctx.fillText(truncateText(ctx, hl.label, maxTW), textX, y + 20);

          ctx.fillStyle = textColor;
          ctx.font = `800 22px ${FONT}`;
          const lines = wrapLines(ctx, hl.title, maxTW, 2);
          let ty = y + 46;
          lines.forEach((line) => {
            ctx.fillText(line, textX, ty);
            ty += 27;
          });

          ctx.fillStyle = hexToRgba(textColor, 0.72);
          ctx.font = `600 16px ${FONT}`;
          ctx.fillText(truncateText(ctx, hl.sub, maxTW), textX, y + hCardH - 34);
        });
      }
    }

    // 7. Rodapé
    const footerY = H - bottomSafe - (isStories ? 72 : 52);
    ctx.strokeStyle = 'rgba(255,255,255,0.14)';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(padX, footerY - 18);
    ctx.lineTo(W - padX, footerY - 18);
    ctx.stroke();

    const ctaText = String(cfg.cta || 'Descubra o seu na plataforma').trim();
    const footerDomain = String(cfg.footer || 'flx.xyz.br').trim();

    ctx.textBaseline = 'middle';
    ctx.fillStyle = hexToRgba(textColor, 0.78);
    ctx.font = `600 ${isStories ? 26 : 21}px ${FONT}`;
    ctx.fillText(truncateText(ctx, ctaText, contentW * 0.62), padX, footerY + 18);

    if (footerDomain) {
      ctx.font = `800 ${isStories ? 24 : 20}px ${FONT}`;
      const pillW = Math.min(contentW * 0.36, ctx.measureText(footerDomain).width + 40);
      const pillH = isStories ? 48 : 40;
      const px = W - padX - pillW;
      const py = footerY + 18 - pillH / 2;

      ctx.fillStyle = accent;
      roundRectPath(ctx, px, py, pillW, pillH, pillH / 2);
      ctx.fill();

      ctx.fillStyle = '#ffffff';
      ctx.textAlign = 'center';
      ctx.fillText(truncateText(ctx, footerDomain, pillW - 20), px + pillW / 2, footerY + 19);
      ctx.textAlign = 'left';
    }
  }

  function canvasToBlobSafe() {
    return new Promise((resolve, reject) => {
      try {
        canvas.toBlob((blob) => {
          if (blob) resolve(blob);
          else reject(new Error('Falha ao gerar PNG'));
        }, 'image/png', 1.0);
      } catch (err) {
        reject(err);
      }
    });
  }

  async function exportBlob() {
    try {
      return await canvasToBlobSafe();
    } catch (e) {
      // Fallback caso alguma miniatura externa tenha bloqueado CORS
      await renderCard(true);
      return await canvasToBlobSafe();
    }
  }

  function updateFormatButtons() {
    formatBtns.forEach((btn) => {
      const active = btn.getAttribute('data-rewind-format') === currentFormat;
      btn.style.background = active ? '#e50914' : 'rgba(255,255,255,0.06)';
      btn.style.color = active ? '#ffffff' : '#d4d4d8';
      btn.style.borderColor = active ? '#ef4444' : 'rgba(255,255,255,0.14)';
    });
  }

  function openModal() {
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    setStatus('');
    updateFormatButtons();
    renderCard(false);
  }

  function closeModal() {
    modal.style.display = 'none';
    document.body.style.overflow = '';
  }

  openBtn.addEventListener('click', openModal);
  if (closeBtn) closeBtn.addEventListener('click', closeModal);
  modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
  });

  formatBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const fmt = btn.getAttribute('data-rewind-format');
      if (fmt && fmt !== currentFormat) {
        currentFormat = fmt;
        updateFormatButtons();
        setStatus('');
        renderCard(false);
      }
    });
  });

  if (showNameToggle) {
    showNameToggle.addEventListener('change', () => renderCard(false));
  }

  if (downloadBtn) {
    downloadBtn.addEventListener('click', async () => {
      setStatus('Gerando imagem em alta resolução...');
      try {
        const blob = await exportBlob();
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `meu-rewind-fluxo-${currentFormat === 'stories' ? 'stories-1080x1920' : 'quadrado-1080x1080'}.png`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1500);
        setStatus('Imagem PNG baixada com sucesso!');
      } catch (e) {
        setStatus('Não foi possível baixar a imagem. Tente novamente.');
      }
    });
  }

  if (shareBtn) {
    shareBtn.addEventListener('click', async () => {
      setStatus('Preparando imagem para compartilhar...');
      try {
        const blob = await exportBlob();
        const filename = `meu-rewind-fluxo-${currentFormat}.png`;
        const file = new File([blob], filename, { type: 'image/png' });
        const shareData = {
          title: (payload.config && payload.config.title) || 'Meu Rewind — Fluxo Streaming',
          text: (payload.config && payload.config.cta) || 'Confira o meu Rewind no Fluxo Streaming!',
          files: [file],
        };

        if (navigator.canShare && navigator.canShare({ files: [file] })) {
          await navigator.share(shareData);
          setStatus('Compartilhado!');
          return;
        }

        // Fallback desktop: baixa a imagem automaticamente
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1500);
        setStatus('Seu navegador não suporta envio direto — baixamos o PNG pronto para postar!');
      } catch (e) {
        if (e && e.name === 'AbortError') {
          setStatus('');
          return;
        }
        setStatus('Não foi possível compartilhar agora. Use o botão Baixar PNG.');
      }
    });
  }
})();
