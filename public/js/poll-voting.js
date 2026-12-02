(function () {
  if (window.__fluxoPollsInitialized) return;
  window.__fluxoPollsInitialized = true;

  const getCsrfToken = (card) => {
    return (
      document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
      card?.dataset?.csrfToken ||
      ''
    );
  };

  const getVisitorId = () => {
    try {
      let vid = localStorage.getItem('fluxo_vid');
      if (!vid) {
        vid = (window.crypto && crypto.randomUUID)
          ? crypto.randomUUID()
          : 'v_' + Math.random().toString(36).slice(2) + Date.now();
        localStorage.setItem('fluxo_vid', vid);
      }
      return vid;
    } catch (e) {
      return null;
    }
  };

  const renderPollResults = (card, results, feedbackMsg) => {
    if (!card || !results) return;

    const totalVotes = Number(results.total_votes || 0);
    const selectedId = Number(results.selected_option_id || 0);
    const options = Array.isArray(results.options) ? results.options : [];

    const totalCountEl = card.querySelector('.poll-total-count');
    const totalBadgeEl = card.querySelector('.poll-total-badge');
    if (totalCountEl) totalCountEl.textContent = String(totalVotes);
    if (totalBadgeEl && totalBadgeEl.lastChild && totalBadgeEl.lastChild.nodeType === Node.TEXT_NODE) {
      totalBadgeEl.lastChild.textContent = ' ' + (totalVotes === 1 ? 'voto' : 'votos');
    }

    const optionMap = new Map(options.map((o) => [Number(o.id), o]));

    card.querySelectorAll('.poll-option-btn').forEach((btn) => {
      const optId = Number(btn.dataset.optionId);
      const optData = optionMap.get(optId);
      const isSelected = selectedId > 0 && optId === selectedId;
      const pct = optData ? Number(optData.percent || 0) : 0;
      const count = optData ? Number(optData.votes_count || 0) : 0;

      btn.classList.toggle('border-red-500', isSelected);
      btn.classList.toggle('bg-red-600/15', isSelected);
      btn.classList.toggle('border-white/10', !isSelected);
      btn.classList.toggle('bg-white/[0.03]', !isSelected);

      const bar = btn.querySelector('.poll-bar-fill');
      if (bar) {
        const hasCustomColor = Boolean(bar.style.backgroundColor);
        bar.style.opacity = hasCustomColor ? (isSelected ? '0.45' : '0.25') : '1';
        bar.style.width = pct + '%';
        bar.classList.toggle('bg-red-600/30', isSelected);
        bar.classList.toggle('bg-white/10', !isSelected);
      }

      const dot = btn.querySelector('.poll-check-dot');
      if (dot) {
        dot.classList.toggle('border-red-400', isSelected);
        dot.classList.toggle('bg-red-600', isSelected);
        dot.classList.toggle('text-white', isSelected);
        dot.classList.toggle('border-gray-500', !isSelected);
        dot.classList.toggle('text-transparent', !isSelected);
      }

      const statEl = btn.querySelector('.poll-stat-text');
      if (statEl) {
        statEl.classList.remove('hidden');
        const pctEl = statEl.querySelector('.poll-percent');
        if (pctEl) pctEl.textContent = pct + '%';
        const countSpan = statEl.querySelector('span:last-child');
        if (countSpan && countSpan !== pctEl) {
          countSpan.textContent = '(' + count + ')';
        }
      }
    });

    if (selectedId > 0) {
      card.dataset.votedOption = String(selectedId);
    }

    const feedbackEl = card.querySelector('.poll-feedback');
    if (feedbackEl && feedbackMsg) {
      feedbackEl.textContent = feedbackMsg;
    }
  };

  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.poll-option-btn');
    if (!btn) return;

    const card = btn.closest('.poll-card');
    if (!card || card.dataset.submitting === '1') return;

    const voteUrl = card.dataset.voteUrl;
    const optionId = Number(btn.dataset.optionId);
    if (!voteUrl || !optionId) return;

    card.dataset.submitting = '1';
    const feedbackEl = card.querySelector('.poll-feedback');
    if (feedbackEl) feedbackEl.textContent = 'Registrando voto...';

    try {
      const res = await fetch(voteUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': getCsrfToken(card),
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          option_id: optionId,
          visitor_id: getVisitorId(),
        }),
      });

      const data = await res.json().catch(() => ({}));

      if (!res.ok) {
        if (feedbackEl) feedbackEl.textContent = data.message || 'Não foi possível computar o voto.';
        card.dataset.submitting = '0';
        return;
      }

      const pollId = card.dataset.pollId;
      const targetCards = pollId
        ? document.querySelectorAll('.poll-card[data-poll-id="' + pollId + '"]')
        : [card];

      targetCards.forEach((c) => {
        renderPollResults(c, data.results, data.message || 'Voto registrado!');
      });
    } catch (err) {
      if (feedbackEl) feedbackEl.textContent = 'Erro de conexão ao enviar o voto.';
    }

    card.dataset.submitting = '0';
  });
})();
