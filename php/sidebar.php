
<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}

$cssBase = getCssBase(__FILE__);
$currentRole = (int) ($state['currentRole'] ?? 1);
$activeLoansCount = countActiveLoans($state);
?>

<link rel="stylesheet" href="<?= e($cssBase) ?>sidebar.css">

<!-- SIDEBAR ESQUERDA -->
<aside class="sidebar-panel sticky top-0 h-screen self-start overflow-y-auto w-[150px] sm:w-[140px] shrink-0 bg-[#fbf8f2] dark:bg-[#1b1815] border-r border-[#e5dccb] dark:border-stone-800 flex flex-col items-center py-3.5 justify-between z-30">

  <div class="flex flex-col items-center gap-4 w-full">

    <!-- LOGO OFICIAL FATEC -->
    <button
      type="button"
      onclick="resetShelfFiltersAndShow()"
      title="Voltar para Estantes"
      class="cps_logo-btn w-full max-w-[110px] px-2 flex items-center justify-center hover:opacity-90 transition"
    >
      <img
        src="img/cps_logo.png"
        alt="Fatec - Faculdade de Tecnologia"
        class="w-full h-auto object-contain relative -top-1 -left-1"
      >
    </button>

    <!-- ITENS DE NAVEGAÇÃO -->
    <nav
      class="flex flex-col items-center gap-1.5 w-full px-2 mt-1"
      aria-label="Menu principal"
    >

      <!-- ESTANTES -->
      <button
        type="button"
        onclick="switchTab('estantes')"
        id="side-estantes"
        class="side-nav-btn is-active w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition"
      >
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
          <path d="M9 4.804A7.968 7.968 0 005.5 4c-1.255 0-2.443.29-3.5.804v10A7.969 7.969 0 015.5 14c1.669 0 3.218.51 4.5 1.385A7.962 7.962 0 0114.5 14c1.255 0 2.443.29 3.5.804v-10A7.968 7.968 0 0014.5 4c-1.255 0-2.443.29-3.5.804V12a1 1 0 11-2 0V4.804z"/>
        </svg>
        <span class="text-[10px] leading-tight text-center">Estantes</span>
      </button>

      <button type="button" onclick="switchTab('colecoes')" id="side-colecoes" class="side-nav-btn w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
        <span class="text-[10px] leading-tight text-center">Coleções</span>
      </button>

      <!-- EMPRÉSTIMOS -->
      <button
        type="button"
        onclick="switchTab('emprestimos')"
        id="side-emprestimos"
        class="side-nav-btn relative w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition"
      >
        <span
          id="loanBadgeCount"
          class="loan-badge <?= $activeLoansCount === 0 ? 'hidden' : '' ?>"
        >
          <?= $activeLoansCount ?>
        </span>

        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span class="text-[10px] leading-tight text-center">Meus Empréstimos</span>
      </button>

      <!-- SUPORTE -->
     <button
    type="button"
    onclick="switchTab('suporte')"
    id="side-suporte"
    class="side-nav-btn w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition"
>
    <svg class="w-5 h-5" fill="none" stroke="currentColor"
        stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round"
            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
    </svg>
    <span class="text-[10px] leading-tight text-center">Ajuda e Suporte</span>
</button>

      <!-- Botão Gestão (Visível para Nível 2 Bibliotecário e Nível 3 Admin) -->
      <button type="button" onclick="switchTab('gestao')" id="side-gestao" title="Gestão de livros" class="<?= $currentRole < 2 ? 'hidden ' : '' ?>side-nav-btn side-nav-gestao w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        <span class="text-[10px] leading-tight text-center">Acervo</span>
      </button>

      <!-- Botão Usuários (somente Nível 3 Admin) -->
      <button type="button" onclick="switchTab('usuarios')" id="side-usuarios" title="<?= $currentRole === 3 ? 'Gestão de usuários' : 'Cadastro de alunos' ?>" class="<?= $currentRole < 2 ? 'hidden ' : '' ?>side-nav-btn side-nav-gestao w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        <span class="text-[10px] leading-tight text-center"><?= $currentRole === 3 ? 'Usuários' : 'Alunos' ?></span>
      </button>

      <!-- Botão Perfil (todos os níveis) -->
      <button type="button" onclick="switchTab('perfil')" id="side-perfil" title="Meu perfil e senha" class="side-nav-btn w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        <span class="text-[10px] leading-tight text-center">Perfil</span>
      </button>

    </nav>
  </div>

  <!-- IMAGEM DECORATIVA DE LIVROS NO RODAPÉ DA SIDEBAR -->
<div class="sidebar-books-decoration">
    <img
        src="img/livros.png"
        alt="Pilha de livros"
          class="w-full h-auto object-contain"
    >
</div>


</aside>
