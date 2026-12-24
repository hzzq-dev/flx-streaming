@if(! (bool) auth()->user()?->isMinor())
<style id="flx-consent-styles">
  #flx-consent-banner {
    position: fixed;
    left: 1rem;
    right: 1rem;
    bottom: 1rem;
    z-index: 9990;
    max-width: 760px;
    margin: 0 auto;
    background: rgba(18, 18, 22, 0.97);
    color: #e4e4e7;
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 16px;
    padding: 1rem 1.25rem;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.55);
    backdrop-filter: blur(12px);
    display: none;
    font-size: 0.875rem;
    line-height: 1.45;
  }
  #flx-consent-banner.is-open { display: block; }
  #flx-consent-banner .flx-cb-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 0.85rem;
    justify-content: flex-end;
  }
  #flx-consent-banner button {
    border-radius: 9999px;
    padding: 0.45rem 0.95rem;
    font-size: 0.8125rem;
    font-weight: 600;
    cursor: pointer;
    border: 1px solid rgba(255, 255, 255, 0.16);
    background: rgba(255, 255, 255, 0.06);
    color: #f4f4f5;
    transition: background 0.15s ease;
  }
  #flx-consent-banner button:hover { background: rgba(255, 255, 255, 0.14); }
  #flx-consent-banner button.flx-cb-primary {
    background: #dc2626;
    border-color: #dc2626;
    color: #fff;
  }
  #flx-consent-banner button.flx-cb-primary:hover { background: #b91c1c; }
  #flx-consent-prefs {
    display: none;
    margin-top: 0.85rem;
    padding-top: 0.85rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
  }
  #flx-consent-prefs.is-open { display: block; }
  #flx-consent-prefs label {
    display: flex;
    align-items: flex-start;
    gap: 0.6rem;
    margin-bottom: 0.6rem;
    cursor: pointer;
    font-size: 0.8125rem;
  }
</style>

<div id="flx-consent-banner" role="dialog" aria-label="Preferências de privacidade e cookies">
  <div>
    <strong style="color:#fff;">Sua privacidade no Fluxo</strong>
    <p style="margin: 0.3rem 0 0; color: #a1a1aa;">
      Usamos cookies essenciais para funcionamento da conta e, com sua permissão, cookies de medição de audiência (Google Analytics) e publicidade personalizada (Google Ad Manager).
      <a href="{{ route('privacy') }}" style="color:#f87171; text-decoration:underline;">Política de Privacidade</a>.
    </p>
  </div>

  <div id="flx-consent-prefs">
    <label>
      <input type="checkbox" checked disabled style="margin-top:0.2rem;">
      <span><strong>Essenciais (sempre ativos):</strong> autenticação, segurança (CSRF/2FA) e leitura do jornal/player.</span>
    </label>
    <label>
      <input id="flx-cb-analytics" type="checkbox" style="margin-top:0.2rem;">
      <span><strong>Medição de audiência (GA4):</strong> ajuda a entender quais programas e páginas são mais acessados.</span>
    </label>
    <label>
      <input id="flx-cb-ads" type="checkbox" style="margin-top:0.2rem;">
      <span><strong>Publicidade personalizada (GAM):</strong> se desativado, você continua vendo anúncios contextuais sem perfilamento comportamental.</span>
    </label>
  </div>

  <div class="flx-cb-actions">
    <button type="button" id="flx-cb-toggle-prefs">Preferências</button>
    <button type="button" id="flx-cb-reject">Apenas essenciais</button>
    <button type="button" id="flx-cb-save" style="display:none;">Salvar escolhas</button>
    <button type="button" id="flx-cb-accept" class="flx-cb-primary">Aceitar todos</button>
  </div>
</div>

<script>
  (function () {
    var banner = document.getElementById('flx-consent-banner');
    var prefs = document.getElementById('flx-consent-prefs');
    var cbAnalytics = document.getElementById('flx-cb-analytics');
    var cbAds = document.getElementById('flx-cb-ads');
    var btnToggle = document.getElementById('flx-cb-toggle-prefs');
    var btnSave = document.getElementById('flx-cb-save');
    var btnReject = document.getElementById('flx-cb-reject');
    var btnAccept = document.getElementById('flx-cb-accept');
    if (!banner) return;

    function syncCheckboxes() {
      var st = window.__flxConsent || { analytics: false, ads: false };
      if (cbAnalytics) cbAnalytics.checked = st.analytics === true;
      if (cbAds) cbAds.checked = st.ads === true;
    }

    function persistConsent(analytics, ads) {
      var payload = { analytics: !!analytics, ads: !!ads, v: 1, ts: Date.now() };
      var secure = location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = 'flx_consent=' + encodeURIComponent(JSON.stringify(payload)) + '; path=/; max-age=15552000; SameSite=Lax' + secure;

      window.__flxConsent = { analytics: !!analytics, ads: !!ads, decided: true };

      var allowAds = !window.__flxIsMinor && !window.__flxIsKidsContent && !!ads;
      var allowAnalytics = !window.__flxIsMinor && !!analytics;

      if (typeof window.gtag === 'function') {
        window.gtag('consent', 'update', {
          ad_storage: allowAds ? 'granted' : 'denied',
          ad_user_data: allowAds ? 'granted' : 'denied',
          ad_personalization: allowAds ? 'granted' : 'denied',
          analytics_storage: allowAnalytics ? 'granted' : 'denied',
        });
        window.gtag('set', 'ads_data_redaction', !allowAds);
      }

      if (typeof window.__flxApplyGptPrivacy === 'function') {
        window.__flxApplyGptPrivacy(allowAds);
      }

      banner.classList.remove('is-open');
      if (prefs) prefs.classList.remove('is-open');
      if (btnSave) btnSave.style.display = 'none';
    }

    window.flxOpenConsentModal = function () {
      syncCheckboxes();
      banner.classList.add('is-open');
      if (prefs) prefs.classList.add('is-open');
      if (btnSave) btnSave.style.display = 'inline-block';
    };

    btnToggle?.addEventListener('click', function () {
      syncCheckboxes();
      var open = prefs.classList.toggle('is-open');
      btnSave.style.display = open ? 'inline-block' : 'none';
    });

    btnReject?.addEventListener('click', function () { persistConsent(false, false); });
    btnAccept?.addEventListener('click', function () { persistConsent(true, true); });
    btnSave?.addEventListener('click', function () { persistConsent(cbAnalytics.checked, cbAds.checked); });

    document.addEventListener('click', function (e) {
      var trigger = e.target && e.target.closest ? e.target.closest('[data-open-consent]') : null;
      if (trigger) {
        e.preventDefault();
        window.flxOpenConsentModal();
      }
    });

    // Injeta atalho discreto "Preferências de cookies" ao lado do link de Privacidade no rodapé
    try {
      var footerPrivacy = document.querySelector('footer a[href*="/privacidade"]');
      if (footerPrivacy && !document.querySelector('[data-open-consent]')) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.setAttribute('data-open-consent', '1');
        btn.textContent = 'Preferências de cookies';
        btn.className = footerPrivacy.className || '';
        btn.style.marginLeft = '0.75rem';
        btn.style.cursor = 'pointer';
        footerPrivacy.insertAdjacentElement('afterend', btn);
      }
    } catch (e) {}

    if (!window.__flxConsent || !window.__flxConsent.decided) {
      banner.classList.add('is-open');
    }
  })();
</script>
@endif