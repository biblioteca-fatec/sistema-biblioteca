<?php
require_once __DIR__ . '/php/config.php';
$state = getAppState();

// Só redireciona para o sistema se o banco conectou e a sessão foi validada
if (!empty($state['authenticated'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Entrar • Biblioteca Digital Fatec Araraquara</title>
  <script>
    // Aplica o tema salvo antes de renderizar (evita "piscar" claro/escuro)
    if (localStorage.getItem('biblioteca_theme') === 'dark') document.documentElement.classList.add('dark');
  </script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="js/tailwind-config.js"></script>
  <link rel="stylesheet" href="css/global.css" />
  <link rel="stylesheet" href="css/login.css" />
</head>
<body class="bg-[#f7f3eb] dark:bg-[#141210] text-[#2c251e] dark:text-stone-100 min-h-screen">

  <main class="min-h-screen flex items-center justify-center p-4">
    <div class="login-card w-full max-w-md bg-[#fbf8f2] dark:bg-[#1b1815] rounded-3xl border border-[#e5dccb] dark:border-stone-800 shadow-xl p-6 sm:p-8">

      <div class="flex items-center gap-3.5">
        <div class="w-14 h-14 shrink-0 rounded-xl bg-[#b21e23] text-white flex flex-col items-center justify-center shadow-md">
          <span class="font-extrabold text-xs tracking-tight leading-none">FATEC</span>
          <span class="text-[9px] font-semibold tracking-widest opacity-85 mt-0.5">ARA</span>
        </div>
        <div>
          <h1 class="font-serif-book text-xl font-bold leading-tight">Biblioteca Digital</h1>
          <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Fatec Araraquara</p>
        </div>
      </div>

      <!-- VISÃO 1: LOGIN (aluno ou funcionário) -->
      <?php if (empty($state['dbConnected']) && !empty($state['dbError'])): ?>
        <div class="mt-5 px-3.5 py-2.5 rounded-xl bg-red-100 border border-red-300 text-red-900 text-xs">
          <strong>⚠️ Banco de dados desconectado:</strong> <?= e($state['dbError']) ?> (verifique se o MySQL do XAMPP está ativo).
        </div>
      <?php endif; ?>

      <section id="viewLogin">
        <div role="tablist" aria-label="Tipo de acesso" class="mt-7 grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-[#efe7d8] dark:bg-stone-800 text-xs font-bold">
          <button type="button" role="tab" id="tab-aluno" data-tipo="aluno" aria-selected="true" aria-controls="loginForm"
            class="login-tab is-active py-2 rounded-lg transition">Sou aluno(a)</button>
          <button type="button" role="tab" id="tab-funcionario" data-tipo="funcionario" aria-selected="false" aria-controls="loginForm"
            class="login-tab py-2 rounded-lg transition">Sou funcionário(a)</button>
        </div>

        <form id="loginForm" role="tabpanel" class="mt-6 space-y-4 text-xs" novalidate>
          <div>
            <label id="loginRaLabel" for="loginRa" class="font-bold block mb-1">RA do aluno</label>
            <input id="loginRa" name="ra" type="text" required autocomplete="username" autocapitalize="characters" spellcheck="false"
              class="login-input w-full p-2.5 rounded-lg border border-[#dfd5c3] bg-white dark:bg-stone-800 dark:border-stone-700" />
          </div>
          <div>
            <label for="loginSenha" class="font-bold block mb-1">Senha</label>
            <input id="loginSenha" name="password" type="password" required autocomplete="current-password"
              class="login-input w-full p-2.5 rounded-lg border border-[#dfd5c3] bg-white dark:bg-stone-800 dark:border-stone-700" />
          </div>

          <p id="loginFeedback" role="alert" aria-live="polite" class="hidden text-[11px] font-semibold"></p>

          <button id="loginSubmit" type="submit" class="w-full py-2.5 rounded-xl bg-[#4a3723] text-white text-sm font-bold hover:opacity-90 transition disabled:opacity-60 disabled:cursor-not-allowed">
            Entrar como aluno(a)
          </button>

          <div class="text-center">
            <button type="button" id="recoverBtn" class="text-[#b21e23] dark:text-red-300 font-semibold hover:underline">Esqueci minha senha</button>
          </div>
        </form>

        <p class="mt-5 text-[11px] text-center text-stone-500 dark:text-stone-400">Ainda não tem acesso? Procure a biblioteca: o cadastro é feito por um bibliotecário ou administrador.</p>
      </section>

    </div>
  </main>

  <script src="js/login.js"></script>
</body>
</html>
