
<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
$currentUser = getCurrentUser($state);
$categories = $state['categories'] ?? [];
$courses = $state['courses'] ?? [];
$notifications = $state['notifications'] ?? [];
$activeLoansCount = countActiveLoans($state);
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>header.css?v=<?= (int) filemtime(dirname(__DIR__) . '/css/header.css') ?>">

<!-- HEADER SUPERIOR -->
<header class="library-header w-full bg-[#fbf8f2] dark:bg-[#1b1815] border-b border-[#e5dccb] dark:border-stone-800 px-4 md:px-6 pt-2 pb-2">

  <!-- LINHA 1: TÍTULO, BUSCA, FILTROS, ZOOM, ÍCONES E PERFIL -->
 <div class="header-main-row flex flex-wrap items-center justify-between gap-3">

    <!-- LOGO E TÍTULO DA BIBLIOTECA -->
    <div class="flex items-center gap-0 flex-shrink-0">

      <!-- ÍCONE DO LIVRO -->
      <img
        src="img/icone_livro.png"
        class="w-55 h-28 object-contain relative -top-2 -left-10"
        alt="Ícone de livro"
      >

      <!-- TÍTULO -->
      <div class="flex flex-col -ml-14 relative -top-2">
        <h1 class="text-xl md:text-3xl font-extrabold tracking-tight text-[#B20000] dark:text-white leading-tight">
          Biblioteca Digital
        </h1>

        <span class="text-sm md:text-base font-semibold text-[#33251f] dark:text-stone-200">
          Fatec Araraquara
        </span>
      </div>

    </div>

    <!-- CONTROLES À DIREITA -->
    <div class="flex flex-wrap items-center gap-2">

      <!-- CAMPO DE BUSCA -->
      <div class="relative w-56 sm:w-64">
        <input
          id="searchInput"
          type="text"
          placeholder="Buscar título, autor, curso ou tema..."
          class="w-full pl-8 pr-3 py-1.5 text-xs rounded-full bg-white dark:bg-stone-800 border border-[#dfd5c3] dark:border-stone-700 focus:outline-none focus:ring-2 focus:ring-[#6d4c2f]"
        />

        <svg class="w-3.5 h-3.5 text-stone-400 absolute left-3 top-2 pointer-events-none"
          fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round"
            d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
        </svg>
      </div>

      <!-- BOTÃO FILTROS -->
      <details class="relative" data-popover-root>
        <summary id="filterToggleBtn"
          aria-haspopup="true"
          aria-expanded="false"
          aria-controls="filterPopover"
          class="list-none cursor-pointer flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white dark:bg-stone-800 border border-[#dfd5c3] dark:border-stone-700 text-xs font-semibold hover:bg-[#f3eadc] dark:hover:bg-stone-700 transition">
          <span>▼</span> Filtros
        </summary>

        <div id="filterPopover"
          class="header-popover absolute right-0 mt-2 w-64 bg-white dark:bg-stone-900 rounded-2xl shadow-xl border border-stone-200 dark:border-stone-700 p-3.5 z-40 text-xs space-y-2.5">

          <div>
            <label for="courseSelectFilter" class="font-bold block mb-1">Curso Fatec</label>
            <select id="courseSelectFilter" onchange="renderShelf()"
              class="w-full p-1.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
              <option value="TODOS">Todos os Cursos</option>
              <?php foreach ($courses as $code => $label): ?>
                <option value="<?= e($code) ?>"><?= e($label) ?> (<?= e($code) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="categorySelectFilter" class="font-bold block mb-1">Categoria / gênero</label>
            <select id="categorySelectFilter" onchange="setShelfCategory(this.value)"
              class="w-full p-1.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
              <option value="TODOS">Todas as categorias</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="formatSelectFilter" class="font-bold block mb-1">Disponibilidade</label>
            <select id="formatSelectFilter" onchange="renderShelf()"
              class="w-full p-1.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
              <option value="TODOS">Todos os Formatos</option>
              <option value="PDF">Digital (PDF Online)</option>
              <option value="FÍSICO">Exemplar Físico</option>
            </select>
          </div>

          <div class="pt-1 border-t border-stone-100 dark:border-stone-800 flex justify-end">
            <button type="button" onclick="resetShelfFiltersAndShow()"
              class="text-[11px] font-semibold text-[#b21e23] hover:underline">
              Limpar filtros
            </button>
          </div>
        </div>
      </details>

      <!-- CONTROLE DE ZOOM -->
      <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-white dark:bg-stone-800 border border-[#dfd5c3] dark:border-stone-700 text-xs">
        <span class="font-semibold text-stone-600 dark:text-stone-300">🔍 Zoom</span>
        <input id="zoomRange" type="range" min="0.85" max="1.35" step="0.05" value="1"
          class="w-20 accent-[#B20000] cursor-pointer" />
      </div>

      <!-- NOTIFICAÇÕES -->
      <details class="relative" data-popover-root>
        <summary id="notificationsBtn"
          aria-haspopup="true"
          aria-expanded="false"
          aria-controls="notificationsPopover"
          title="Notificações Institucionais"
          class="list-none cursor-pointer relative w-8 h-8 rounded-full bg-white dark:bg-stone-800 border border-[#dfd5c3] dark:border-stone-700 flex items-center justify-center text-xs hover:bg-[#f3eadc] dark:hover:bg-stone-700 transition">

          🔔

          <span id="notificationBadge"
            class="notification-badge <?= $activeLoansCount > 0 ? '' : 'hidden' ?>">
            <?= $activeLoansCount ?>
          </span>
        </summary>

        <div id="notificationsPopover"
          class="header-popover absolute right-0 mt-2 w-72 bg-white dark:bg-stone-900 rounded-2xl shadow-xl border border-stone-200 dark:border-stone-700 p-3.5 z-40 text-xs space-y-2">

          <div class="flex items-center justify-between pb-1.5 border-b border-stone-100 dark:border-stone-800">
            <span class="font-bold text-[#2c251e] dark:text-stone-100">Notificações</span>
          </div>

          <ul id="notificationsList"
            class="max-h-72 space-y-2 overflow-y-auto text-stone-600 dark:text-stone-300">

            <?php foreach ($notifications as $note): ?>
              <?php $noteTitle = is_array($note) ? ($note['title'] ?? 'Aviso') : 'Aviso'; ?>
              <?php $noteMessage = is_array($note) ? ($note['message'] ?? '') : $note; ?>

              <li class="flex items-start gap-2">
                <span class="text-[#b21e23] font-bold">•</span>
                <span>
                  <strong class="text-stone-800 dark:text-stone-100"><?= e($noteTitle) ?></strong><br>
                  <?= e($noteMessage) ?>
                </span>
              </li>
            <?php endforeach; ?>

          </ul>

          <button type="button"
            onclick="switchTab('emprestimos'); closeAllPopovers()"
            class="w-full border-t border-stone-100 dark:border-stone-800 pt-2 text-left font-semibold text-[#7a5c3c] dark:text-amber-300 hover:underline">
            Ver empréstimos e devoluções
          </button>
        </div>
      </details>

      <!-- PERFIL DO USUÁRIO -->
      <details class="relative" data-popover-root>
        <summary id="profileMenuBtn"
          aria-haspopup="true"
          aria-expanded="false"
          aria-controls="profileDropdown"
          aria-label="Abrir perfil e configurações"
          class="list-none cursor-pointer flex items-center gap-2 pl-2 pr-3 py-1.5 rounded-full bg-[#4a3723] text-white text-xs hover:bg-[#5c452d] transition shadow-sm">

          <span id="userAvatarLetter"
            class="w-6 h-6 rounded-full bg-[#8c6b48] flex items-center justify-center font-bold text-[11px]">
            <?= e($currentUser['avatar']) ?>
          </span>

          <span class="text-left leading-tight">
            <span class="block font-bold text-[11px]">Meu perfil</span>
            <span id="userDisplayRole" class="block text-[9px] text-amber-200/90">
              <?= e($currentUser['roleLabel']) ?>
            </span>
          </span>

          <span class="text-[10px] ml-0.5">▾</span>
        </summary>

        <div id="profileDropdown"
          class="header-popover absolute right-0 mt-2 w-72 bg-white dark:bg-stone-900 rounded-2xl shadow-2xl border border-stone-200 dark:border-stone-700 p-2.5 z-50 text-xs">

          <div class="profile-summary rounded-xl border p-3">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-stone-500">
              Perfil do aluno
            </p>

            <p id="userDisplayName" class="mt-1 text-sm font-bold text-stone-900 dark:text-stone-100">
              <?= e($currentUser['name']) ?>
            </p>

            <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-[11px]">
              <dt class="text-stone-500">RA / matrícula</dt>
              <dd id="userDisplayRA" class="font-semibold text-stone-700 dark:text-stone-200">
                <?= e($currentUser['ra']) ?>
              </dd>

              <dt class="text-stone-500">Curso</dt>
              <dd id="userDisplayCourse" class="font-semibold text-stone-700 dark:text-stone-200">
                <?= e($currentUser['course']) ?>
              </dd>

              <dt class="text-stone-500">E-mail</dt>
              <dd id="userDisplayEmail" class="break-all font-semibold text-stone-700 dark:text-stone-200">
                <?= e($currentUser['email']) ?>
              </dd>
            </dl>
          </div>

          <div class="mt-2 border-t border-stone-100 dark:border-stone-800 pt-2">
            <p class="px-2.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-stone-400">
              Configurações
            </p>

            <button type="button" id="themeToggle" aria-pressed="false"
              class="w-full flex items-center justify-between px-2.5 py-2 rounded-xl hover:bg-amber-50 dark:hover:bg-stone-800">
              <span class="font-semibold text-stone-700 dark:text-stone-200">Aparência</span>

              <span class="flex items-center gap-2 text-stone-500 dark:text-stone-300">
                <span id="themeLabel">Modo claro</span>
                <span id="themeIcon" aria-hidden="true">🌙</span>
              </span>
            </button>

            <button type="button" data-profile-tab="emprestimos"
              class="w-full text-left px-2.5 py-2 rounded-xl hover:bg-amber-50 dark:hover:bg-stone-800 font-semibold">
              📚 Meus empréstimos e devoluções
            </button>

            <button type="button" data-profile-tab="colecoes"
              class="w-full text-left px-2.5 py-2 rounded-xl hover:bg-amber-50 dark:hover:bg-stone-800 font-semibold">
              ⭐ Minhas coleções
            </button>

            <button type="button" data-profile-tab="suporte"
              class="w-full text-left px-2.5 py-2 rounded-xl hover:bg-amber-50 dark:hover:bg-stone-800 font-semibold">
              💬 Ajuda e suporte
            </button>

            <button type="button" data-profile-tab="perfil"
              class="w-full text-left px-2.5 py-2 rounded-xl hover:bg-amber-50 dark:hover:bg-stone-800 font-semibold">
              👤 Meu perfil e senha
            </button>

            <button type="button" id="logoutBtn"
              class="w-full text-left px-2.5 py-2 rounded-xl hover:bg-red-50 dark:hover:bg-stone-800 font-semibold text-[#b21e23] dark:text-red-300">
              🚪 Sair
            </button>
          </div>
        </div>
      </details>

    </div>
  </div>

  <!-- ATALHOS DE DESCOBERTA -->
  <div class="quick-filters-row flex items-center gap-2 overflow-x-auto pt-2 mt-1 border-t border-[#ece3d3] dark:border-stone-800">

    <button type="button" id="filterRecommendedBtn"
      onclick="filterRecommended()"
      aria-pressed="false"
      class="quick-filter-btn px-4 py-1.5 rounded-full text-xs font-semibold bg-white dark:bg-stone-800 text-stone-700 dark:text-stone-200 border border-[#e3d9c6] dark:border-stone-700 whitespace-nowrap transition">
      ✦ Para meu curso
    </button>

    <button type="button" id="filterTopRatedBtn"
      onclick="filterTopRated()"
      aria-pressed="false"
      class="quick-filter-btn px-4 py-1.5 rounded-full text-xs font-semibold bg-white dark:bg-stone-800 text-stone-700 dark:text-stone-200 border border-[#e3d9c6] dark:border-stone-700 whitespace-nowrap transition">
      ★ Mais avaliados
    </button>

  </div>

</header>
