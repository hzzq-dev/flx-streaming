@extends('layouts.app')

@section('title', 'Política de Privacidade — Fluxo Streaming')

@section('content')
<main class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-28 pb-16 space-y-8 text-gray-300">
  <header class="space-y-2 border-b border-white/10 pb-6">
    <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Política de Privacidade</h1>
    <p class="text-xs text-gray-500">Última atualização: 01/12/2026</p>
  </header>

  <section class="space-y-3 text-sm leading-relaxed">
    <h2 class="text-lg font-bold text-white">1. Controlador e canal de contato</h2>
    <p>
      O <strong>Fluxo Streaming</strong> (<em>flx.xyz.br</em>) é o controlador responsável pelo tratamento dos dados pessoais coletados nesta plataforma. Para exercer seus direitos ou tirar dúvidas sobre privacidade, entre em contato pelo e-mail
      <a href="mailto:fluxo@hzzq.com.br" class="text-red-400 hover:text-red-300 underline">fluxo@hzzq.com.br</a>.
    </p>
  </section>

  <section class="space-y-3 text-sm leading-relaxed">
    <h2 class="text-lg font-bold text-white">2. Dados coletados</h2>
    <p>
      Para criar sua conta gratuita, coletamos apenas os dados necessários para autenticação e adequação do catálogo por faixa etária: nome, sobrenome, endereço de e-mail, data de nascimento e senha (armazenada de forma criptografada).
    </p>
    <p>
      Dados adicionais eventualmente informados pelo usuário na área <em>Minha Conta</em> (como telefone, localização, gênero ou orientação sexual) são opcionais e podem ser alterados ou removidos a qualquer momento.
    </p>
  </section>

  <section class="space-y-3 text-sm leading-relaxed">
    <h2 class="text-lg font-bold text-white">3. Finalidade, telemetria e serviços de terceiros</h2>
    <ul class="list-disc list-inside space-y-1.5 text-gray-400">
      <li><strong class="text-gray-200">Conta e catálogo:</strong> autenticação, segurança, controle de classificação indicativa (menores de 18 anos) e comunicações essenciais (como recuperação de senha).</li>
      <li><strong class="text-gray-200">Histórico e telemetria:</strong> registro de favoritos, lista "Ver mais tarde", histórico de reprodução e métricas técnicas de audiência/desempenho (como Google Analytics e relatórios agregados) para melhorar a plataforma.</li>
      <li><strong class="text-gray-200">Publicidade:</strong> exibição de anúncios via <strong>Google Ad Manager</strong> e <strong>Google AdSense</strong>, que podem utilizar cookies ou identificadores de dispositivo conforme as políticas do Google.</li>
      <li><strong class="text-gray-200">Notificações push:</strong> caso você autorize no navegador, utilizamos o <strong>OneSignal</strong> para envio de avisos sobre novos conteúdos e programação ao vivo, podendo cancelar a qualquer momento nas configurações do navegador.</li>
    </ul>
  </section>

  <section class="space-y-3 text-sm leading-relaxed">
    <h2 class="text-lg font-bold text-white">4. Retenção e segurança</h2>
    <p>
      Seus dados de conta e histórico permanecem armazenados enquanto sua conta estiver ativa ou pelo período necessário ao cumprimento de obrigações legais. Ao solicitar a exclusão da conta, os dados pessoais são removidos ou anonimizados, ressalvadas hipóteses legais de guarda.
    </p>
    <p>
      Não vendemos seus dados pessoais. Aplicamos criptografia de senhas, sessões protegidas e controles de acesso para proteger as informações contra acessos não autorizados.
    </p>
  </section>

  <section class="space-y-3 text-sm leading-relaxed">
    <h2 class="text-lg font-bold text-white">5. Seus direitos (LGPD)</h2>
    <p>
      Nos termos da Lei Geral de Proteção de Dados (Lei nº 13.709/2018), você pode solicitar a confirmação, acesso, correção, portabilidade ou exclusão dos seus dados pessoais pela área <em>Minha Conta</em> ou escrevendo para
      <a href="mailto:fluxo@hzzq.com.br" class="text-red-400 hover:text-red-300 underline">fluxo@hzzq.com.br</a>.
    </p>
  </section>
</main>
@endsection
