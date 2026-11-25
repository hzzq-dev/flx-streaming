<!-- Modal Central de Login / Cadastro -->
<div id="auth-prompt-modal"
     class="hidden fixed inset-0 z-[60] bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="relative w-full max-w-md bg-[#141418] border border-white/15 rounded-2xl p-6 sm:p-7 shadow-[0_25px_70px_rgba(0,0,0,0.9)] text-center space-y-5">

    <button id="btn-close-auth-modal" type="button" aria-label="Fechar"
            class="absolute top-4 right-4 w-8 h-8 rounded-full hover:bg-white/10 text-gray-400 hover:text-white flex items-center justify-center text-2xl leading-none transition cursor-pointer">
      &times;
    </button>

    <div class="mx-auto w-14 h-14 rounded-2xl bg-red-600/15 border border-red-500/30 flex items-center justify-center text-red-500">
      <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
      </svg>
    </div>

    <div class="space-y-2">
      <h3 id="auth-modal-title" class="text-xl font-extrabold text-white tracking-tight">
        Entre para salvar seus vídeos
      </h3>
      <p id="auth-modal-desc" class="text-sm text-gray-300 leading-relaxed">
        Crie uma conta gratuita ou faça login para favoritar títulos, montar sua lista de <strong class="text-white">Ver mais tarde</strong> e continuar assistindo de onde parou.
      </p>
    </div>

    <div class="flex flex-col gap-2.5 pt-1">
      <a href="{{ route('register') }}"
         class="w-full inline-flex items-center justify-center bg-red-600 hover:bg-red-500 text-white font-bold text-sm py-3 px-5 rounded-full transition shadow-[0_0_25px_rgba(229,9,20,0.35)]">
        Criar conta grátis
      </a>

      <a href="{{ route('login') }}"
         class="w-full inline-flex items-center justify-center bg-white/10 hover:bg-white/15 border border-white/15 text-white font-semibold text-sm py-3 px-5 rounded-full transition">
        Já tenho conta &bull; Entrar
      </a>

      <button id="btn-cancel-auth-modal" type="button"
              class="text-xs text-gray-400 hover:text-gray-200 pt-1.5 transition cursor-pointer">
        Continuar assistindo sem conta
      </button>
    </div>
  </div>
</div>

<script>
  (function () {
    const modal = document.getElementById('auth-prompt-modal');
    const closeBtn = document.getElementById('btn-close-auth-modal');
    const cancelBtn = document.getElementById('btn-cancel-auth-modal');
    const titleEl = document.getElementById('auth-modal-title');
    const descEl = document.getElementById('auth-modal-desc');

    if (!modal) return;

    const closeModal = () => modal.classList.add('hidden');

    window.openAuthModal = function (title, desc) {
      if (title && titleEl) titleEl.textContent = title;
      if (desc && descEl) descEl.textContent = desc;
      modal.classList.remove('hidden');
    };

    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
        closeModal();
      }
    });
  })();
</script>