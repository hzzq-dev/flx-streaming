<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Criar Conta — Fluxo Streaming</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#0a0a0c] text-white flex flex-col justify-center items-center px-4 py-10 antialiased">

  @php
    $countries = [
      'Brasil',
      'Afeganistão', 'África do Sul', 'Alemanha', 'Angola', 'Argentina', 'Austrália', 'Áustria',
      'Bélgica', 'Bolívia', 'Cabo Verde', 'Canadá', 'Chile', 'China', 'Colômbia', 'Coreia do Sul',
      'Costa Rica', 'Cuba', 'Dinamarca', 'Equador', 'Egito', 'Espanha', 'Estados Unidos', 'Finlândia',
      'França', 'Grécia', 'Guiné-Bissau', 'Holanda', 'Índia', 'Irlanda', 'Israel', 'Itália', 'Japão',
      'México', 'Moçambique', 'Noruega', 'Nova Zelândia', 'Panamá', 'Paraguai', 'Peru', 'Polônia',
      'Portugal', 'Reino Unido', 'República Dominicana', 'Rússia', 'São Tomé e Príncipe', 'Suécia',
      'Suíça', 'Timor-Leste', 'Turquia', 'Ucrânia', 'Uruguai', 'Venezuela', 'Outro país',
    ];

    $states = [
      'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas', 'BA' => 'Bahia',
      'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo', 'GO' => 'Goiás',
      'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul', 'MG' => 'Minas Gerais',
      'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná', 'PE' => 'Pernambuco', 'PI' => 'Piauí',
      'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte', 'RS' => 'Rio Grande do Sul',
      'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina', 'SP' => 'São Paulo',
      'SE' => 'Sergipe', 'TO' => 'Tocantins',
    ];
  @endphp

  <div class="w-full max-w-2xl space-y-6">
    <div class="text-center space-y-2">
      <a href="{{ route('login') }}" class="text-4xl font-black tracking-wider text-red-600">FLUXO</a>
      <p class="text-sm text-gray-400">Crie sua assinatura gratuita para acessar todo o catálogo.</p>
    </div>

    <div class="bg-[#141418] border border-white/10 rounded-2xl p-6 md:p-8 shadow-2xl space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold">Cadastro de Assinante</h1>
        <span class="text-xs bg-green-500/15 text-green-400 border border-green-500/30 font-semibold px-3 py-1 rounded-full">
          Gratuito
        </span>
      </div>

      @if($errors->any())
        <div class="bg-red-500/10 border border-red-500/30 text-red-300 text-sm rounded-xl p-4 space-y-1">
          <p class="font-semibold">Confira os campos abaixo:</p>
          <ul class="list-disc list-inside text-xs space-y-0.5">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <form method="POST" action="{{ route('register.store') }}" class="space-y-5">
        @csrf

        <!-- Nome e Sobrenome -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="first_name" class="block text-xs font-semibold text-gray-300 mb-1.5">Nome *</label>
            <input id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" required
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>

          <div>
            <label for="last_name" class="block text-xs font-semibold text-gray-300 mb-1.5">Sobrenome *</label>
            <input id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" required
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>
        </div>

        <!-- Data de nascimento e CPF -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="birth_date" class="block text-xs font-semibold text-gray-300 mb-1.5">Data de nascimento *</label>
            <input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date') }}" max="{{ now()->format('Y-m-d') }}" required
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
            <p id="minor-notice" class="hidden text-[11px] text-amber-400 mt-1">
              Perfil para menores de 18 anos: acesso liberado apenas a conteúdos Livres e Infantis.
            </p>
          </div>

          <div>
            <label for="cpf" class="block text-xs font-semibold text-gray-300 mb-1.5">CPF *</label>
            <input id="cpf" name="cpf" type="text" inputmode="numeric" maxlength="14" placeholder="000.000.000-00"
                   value="{{ old('cpf') }}" required
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>
        </div>

        <!-- E-mail e Telefone -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="email" class="block text-xs font-semibold text-gray-300 mb-1.5">E-mail *</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>

          <div>
            <label for="phone" class="block text-xs font-semibold text-gray-300 mb-1.5">Telefone *</label>
            <input id="phone" name="phone" type="tel" maxlength="20" placeholder="(00) 00000-0000"
                   value="{{ old('phone') }}" required
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>
        </div>

        <!-- País -> Estado -> Cidade -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div>
            <label for="country" class="block text-xs font-semibold text-gray-300 mb-1.5">País *</label>
            <select id="country" name="country" required
                    class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-3 py-2.5 text-sm">
              @foreach($countries as $country)
                <option value="{{ $country }}" @selected(old('country', 'Brasil') === $country)>{{ $country }}</option>
              @endforeach
            </select>
          </div>

          <div id="state-wrapper">
            <label for="state" class="block text-xs font-semibold text-gray-300 mb-1.5">Estado *</label>
            <select id="state" name="state"
                    class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-3 py-2.5 text-sm">
              <option value="">Selecione o estado...</option>
              @foreach($states as $uf => $stateName)
                <option value="{{ $uf }}" @selected(old('state') === $uf)>{{ $stateName }}</option>
              @endforeach
            </select>
          </div>

          <div id="city-wrapper" class="hidden">
            <label for="city" class="block text-xs font-semibold text-gray-300 mb-1.5">Cidade *</label>
            <select id="city" name="city"
                    class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-3 py-2.5 text-sm">
              <option value="">Selecione a cidade...</option>
            </select>
          </div>
        </div>

        <!-- Endereço (Opcional) -->
        <div>
          <label for="address" class="block text-xs font-semibold text-gray-300 mb-1.5">
            Endereço <span class="text-gray-500 font-normal">(opcional)</span>
          </label>
          <input id="address" name="address" type="text" placeholder="Rua, número, bairro..."
                 value="{{ old('address') }}"
                 class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
        </div>

        <!-- Gênero e Orientação Sexual -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="gender" class="block text-xs font-semibold text-gray-300 mb-1.5">Gênero *</label>
            <select id="gender" name="gender" required
                    class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-3 py-2.5 text-sm">
              <option value="">Selecione...</option>
              @foreach($genders as $gender)
                <option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ $gender }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="sexual_orientation" class="block text-xs font-semibold text-gray-300 mb-1.5">
              Orientação sexual <span class="text-gray-500 font-normal">(opcional)</span>
            </label>
            <select id="sexual_orientation" name="sexual_orientation"
                    class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-3 py-2.5 text-sm">
              <option value="">Prefiro não informar</option>
              @foreach($orientations as $orientation)
                <option value="{{ $orientation }}" @selected(old('sexual_orientation') === $orientation)>{{ $orientation }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <!-- Senha e Confirmação -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="password" class="block text-xs font-semibold text-gray-300 mb-1.5">Senha *</label>
            <input id="password" name="password" type="password" required minlength="10"
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>

          <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-gray-300 mb-1.5">Confirmar senha *</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="10"
                   class="w-full bg-zinc-900 border border-white/15 focus:border-red-500 focus:outline-none rounded-xl px-4 py-2.5 text-sm">
          </div>
        </div>

        <!-- Consentimento LGPD -->
        <label class="flex items-start gap-2.5 text-xs text-gray-300 cursor-pointer pt-1">
          <input type="checkbox" name="accept_terms" value="1" @checked(old('accept_terms')) required
                 class="mt-0.5 rounded bg-zinc-900 border-white/20 text-red-600">
          <span>
            Concordo com o tratamento dos meus dados pessoais para criação da conta gratuita e adequação do catálogo conforme a faixa etária (LGPD).
          </span>
        </label>

        <button type="submit"
                class="w-full bg-red-600 hover:bg-red-500 text-white font-bold text-sm py-3 rounded-full transition cursor-pointer shadow-lg">
          Concluir cadastro gratuito
        </button>
      </form>

      <div class="pt-2 border-t border-white/10 text-center text-sm text-gray-400">
        Já possui conta?
        <a href="{{ route('login') }}" class="text-white font-semibold hover:text-red-500 transition">Entrar</a>
      </div>
    </div>
  </div>

  <script>
    (function () {
      const countryEl = document.getElementById('country');
      const stateWrapper = document.getElementById('state-wrapper');
      const stateEl = document.getElementById('state');
      const cityWrapper = document.getElementById('city-wrapper');
      const cityEl = document.getElementById('city');
      const oldCity = @json(old('city', ''));

      const cpfEl = document.getElementById('cpf');
      const phoneEl = document.getElementById('phone');
      const birthEl = document.getElementById('birth_date');
      const minorNotice = document.getElementById('minor-notice');

      // Máscara de CPF
      const formatCpf = (val) => {
        const d = val.replace(/\D/g, '').slice(0, 11);
        return d
          .replace(/(\d{3})(\d)/, '$1.$2')
          .replace(/(\d{3})(\d)/, '$1.$2')
          .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
      };
      cpfEl.value = formatCpf(cpfEl.value);
      cpfEl.addEventListener('input', () => { cpfEl.value = formatCpf(cpfEl.value); });

      // Máscara de Telefone (BR)
      phoneEl.addEventListener('input', () => {
        if (countryEl.value !== 'Brasil') return;
        const d = phoneEl.value.replace(/\D/g, '').slice(0, 11);
        if (d.length > 10) {
          phoneEl.value = d.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
        } else if (d.length > 6) {
          phoneEl.value = d.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
        } else if (d.length > 2) {
          phoneEl.value = d.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
        }
      });

      // Aviso de menor de 18 anos ao digitar data de nascimento
      const checkAge = () => {
        if (!birthEl.value) { minorNotice.classList.add('hidden'); return; }
        const birth = new Date(birthEl.value + 'T00:00:00');
        const today = new Date();
        let age = today.getFullYear() - birth.getFullYear();
        const m = today.getMonth() - birth.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
        minorNotice.classList.toggle('hidden', age >= 18);
      };
      birthEl.addEventListener('change', checkAge);
      checkAge();

      // Carrega cidades do IBGE quando seleciona um Estado
      const loadCities = async (uf, preselect = '') => {
        if (!uf) {
          cityWrapper.classList.add('hidden');
          cityEl.required = false;
          cityEl.innerHTML = '<option value="">Selecione a cidade...</option>';
          return;
        }

        cityWrapper.classList.remove('hidden');
        cityEl.required = true;
        cityEl.innerHTML = '<option value="">Carregando cidades...</option>';

        try {
          const res = await fetch(`https://servicodados.ibge.gov.br/api/v1/localidades/estados/${uf}/municipios?orderBy=nome`);
          const cities = await res.json();
          cityEl.innerHTML = '<option value="">Selecione a cidade...</option>';
          cities.forEach((c) => {
            const opt = document.createElement('option');
            opt.value = c.nome;
            opt.textContent = c.nome;
            if (preselect && c.nome === preselect) opt.selected = true;
            cityEl.appendChild(opt);
          });
        } catch (e) {
          // Fallback caso a API do IBGE falhe
          const input = document.createElement('input');
          input.type = 'text';
          input.id = 'city';
          input.name = 'city';
          input.required = true;
          input.value = preselect;
          input.placeholder = 'Digite sua cidade';
          input.className = cityEl.className;
          cityEl.replaceWith(input);
        }
      };

      const toggleBrazilFields = (initial = false) => {
        const isBrazil = countryEl.value === 'Brasil';
        stateWrapper.classList.toggle('hidden', !isBrazil);
        stateEl.required = isBrazil;

        if (!isBrazil) {
          stateEl.value = '';
          cityWrapper.classList.add('hidden');
          cityEl.required = false;
          cityEl.value = '';
        } else if (stateEl.value) {
          loadCities(stateEl.value, initial ? oldCity : '');
        }
      };

      countryEl.addEventListener('change', () => toggleBrazilFields(false));
      stateEl.addEventListener('change', () => loadCities(stateEl.value));

      toggleBrazilFields(true);
    })();
  </script>

</body>
</html>