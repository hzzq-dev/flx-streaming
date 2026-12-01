@extends('layouts.app')

@section('title', 'Política de Privacidade — Fluxo Streaming')

@section('content')
<main class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-28 pb-16 space-y-8 text-gray-300">
  <header class="space-y-2 border-b border-white/10 pb-6">
    <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Política de Privacidade</h1>
    <p class="text-xs text-gray-500">Última atualização: {{ date('d/m/Y') }}</p>
  </header>

  <section class="space-y-3 text-sm leading-relaxed">
    <h2 class="text-lg font-bold text-white">1. Dados coletados</h2>
    <p>
      Para criar sua conta gratuita no <strong>Fluxo Streaming</strong>, coletamos apenas os dados necessários para autenticação, personalização da experiência e adequação do catálogo por faixa etária: nome, sobrenome, endereço de e-mail, data de nascimento e senha (armazenada de forma criptografada).
    </p>
    <p>
      Dados adicionais eventualmente informados pelo usuário na área <em>Minha Conta</em> são opcionais e podem ser editados ou removidos a qualquer momento.
    </p>
  </section>

  <section class="space-y-3 text-sm leading-relaxed">
    <h2 class="text-lg font-bold text-white">2. Finalidade do tratamento (LGPD)</h2>
    <ul class="list-disc list-inside space-y-1 text-gray-400">
      <li>Autenticação e segurança da conta do usuário.</li>
      <li>Adequação do catálogo exibido conforme a classificação indicativa (menores de 18 anos).</li>
      <li>Armazenamento de preferências, favoritos, lista "Ver mais tarde" e histórico de reprodução.</li>
      <li>Envio de comunicações essenciais da conta (como recuperação de senha).</li>
    </ul>
  </section>

  <section class="space-y-3 text-sm leading-relaxed">
    <h2 class="text-lg font-bold text-white">3. Compartilhamento e segurança</h2>
    <p>
      Não vendemos nem comercializamos seus dados pessoais. Adotamos medidas técnicas de segurança (criptografia de senhas, sessões protegidas e controle de acesso) para proteger as informações contra acessos não autorizados.
    </p>
  </section>

  <section class="space-y-3 text-sm leading-relaxed">
    <h2 class="text-lg font-bold text-white">4. Seus direitos</h2>
    <p>
      Nos termos da Lei Geral de Proteção de Dados (Lei nº 13.709/2018), você pode solicitar a confirmação, acesso, correção ou exclusão dos seus dados pessoais diretamente pela área <em>Minha Conta</em> ou pelos canais de contato informados no rodapé da plataforma.
    </p>
  </section>
</main>
@endsection
