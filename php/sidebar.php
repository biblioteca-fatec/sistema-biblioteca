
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
<aside class="sidebar-panel w-[150px] sm:w-[170px] shrink-0 bg-[#fbf8f2] dark:bg-[#1b1815] border-r border-[#e5dccb] dark:border-stone-800 flex flex-col items-center py-3.5 justify-between z-30">

  <div class="flex flex-col items-center gap-4 w-full">

    <!-- LOGO OFICIAL FATEC -->
    <button
      type="button"
      onclick="resetShelfFiltersAndShow()"
      title="Voltar para Estantes"
      class="fatec-logo-btn w-full max-w-[150px] px-2 flex items-center justify-center hover:opacity-90 transition"
    >
      <img
        src="img/Fatec_Logo.png"
        alt="Fatec - Faculdade de Tecnologia"
        class="w-full h-auto object-contain"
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

      <!-- PARA MEU CURSO -->
      <button
        type="button"
        onclick="filterRecommended()"
        id="side-recomendados"
        class="side-nav-btn w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition"
      >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
        </svg>
        <span class="text-[10px] leading-tight text-center">Para Meu<br>Curso</span>
      </button>

      <!-- MAIS AVALIADOS -->
      <button
        type="button"
        onclick="filterTopRated()"
        id="side-avaliados"
        class="side-nav-btn w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition"
      >
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
          <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3 1.3-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
        </svg>
        <span class="text-[10px] leading-tight text-center">Mais<br>Avaliados</span>
      </button>

      <!-- COLEÇÕES -->
      <button
        type="button"
        onclick="switchTab('colecoes')"
        id="side-colecoes"
        class="side-nav-btn w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition"
      >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
        </svg>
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
        <span class="text-[10px] leading-tight text-center">Empréstimos</span>
      </button>

      <!-- SUPORTE -->
      <button
        type="button"
        onclick="switchTab('suporte')"
        id="side-suporte"
        class="side-nav-btn w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition"
      >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
        </svg>
        <span class="text-[10px] leading-tight text-center">Suporte</span>
      </button>

      <!-- GESTÃO: NÍVEL 2 E 3 -->
      <button
        type="button"
        onclick="switchTab('gestao')"
        id="side-gestao"
        class="<?= $currentRole < 2 ? 'hidden ' : '' ?>side-nav-btn side-nav-gestao w-full py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition"
      >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
        <span class="text-[10px] leading-tight text-center">Gestão</span>
      </button>

    </nav>
  </div>

  <!-- RODAPÉ: ACESSIBILIDADE LIBRAS -->
  <button
    type="button"
    onclick="toggleLibrasWidget()"
    title="Acessibilidade em Libras (VLibras)"
    class="libras-trigger-btn w-11 h-11 rounded-xl bg-blue-600 text-white flex flex-col items-center justify-center shadow hover:bg-blue-700 transition"
  >
    <span class="text-base leading-none">🤟</span>
    <span class="text-[8px] font-bold mt-0.5">Libras</span>
  </button>

</aside>
