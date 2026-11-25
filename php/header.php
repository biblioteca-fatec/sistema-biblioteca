<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
$currentUser = getCurrentUser($state);
$categories = $state['categories'] ?? [];
$courses = $state['courses'] ?? [];
$users = $state['users'] ?? [];
$notifications = $state['notifications'] ?? [];
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>header.css">

<!-- HEADER SUPERIOR -->
<header class="library-header w-full bg-[#fbf8f2] dark:bg-[#1b1815] border-b border-[#e5dccb] dark:border-stone-800 px-4 md:px-6 pt-3.5 pb-3">
  <!-- Linha 1: Título, Busca, Filtros, Zoom, Ícones e Perfil -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="flex items-center gap-2.5 flex-wrap">
        <h1 class="text-xl md:text-2xl font-extrabold tracking-tight text-[#2c251e] dark:text-white">
          Biblioteca Digital <span class="text-[#9e1b1e]">•</span> Fatec Araraquara
        </h1>
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#efe3ce] text-[#6d4c2f] dark:bg-amber-900/40 dark:text-amber-200">
          Acervo Físico &amp; E-books 24h
        </span>
      </div>
      <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">
        O encontro com o conhecimento acadêmico — a qualquer hora, em qualquer lugar.
      </p>
    </div>

    <!-- Controles à direita -->
    <div class="flex flex-wrap items-center gap-2">
      <!-- Campo de Busca -->
      <div class="relative w-56 sm:w-64">
        <input id="searchInput" type="text" placeholder="Buscar título, autor, curso ou tema..."
          class="w-full pl-8 pr-3 py-1.5 text-xs rounded-full bg-white dark:bg-stone-800 border border-[#dfd5c3] dark:border-stone-700 focus:outline-none focus:ring-2 focus:ring-[#6d4c2f]" />
        <svg class="w-3.5 h-3.5 text-stone-400 absolute left-3 top-2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
        </svg>
      </div>

      <!-- Botão Filtros -->
      <div class="relative" data-popover-root>
        <button type="button" id="filterToggleBtn" onclick="togglePopover('filterPopover')"
          class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white dark:bg-stone-800 border border-[#dfd5c3] dark:border-stone-700 text-xs font-semibold hover:bg-[#f3eadc] dark:hover:bg-stone-700 transition">
          <span>▼</span> Filtros
        </button>
        <div id="filterPopover" class="header-popover hidden absolute right-0 mt-2 w-64 bg-white dark:bg-stone-900 rounded-2xl shadow-xl border border-stone-200 dark:border-stone-700 p-3.5 z-40 text-xs space-y-2.5">
          <div>
            <label for="courseSelectFilter" class="font-bold block mb-1">Curso Fatec</label>
            <select id="courseSelectFilter" onchange="renderShelf()" class="w-full p-1.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
              <option value="TODOS">Todos os Cursos</option>
              <?php foreach ($courses as $code => $label): ?>
                <option value="<?= e($code) ?>"><?= e($label) ?> (<?= e($code) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="formatSelectFilter" class="font-bold block mb-1">Disponibilidade</label>
            <select id="formatSelectFilter" onchange="renderShelf()" class="w-full p-1.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
              <option value="TODOS">Todos os Formatos</option>
              <option value="PDF">Digital (PDF Online)</option>
              <option value="FÍSICO">Exemplar Físico</option>
            </select>
          </div>
          <div class="pt-1 border-t border-stone-100 dark:border-stone-800 flex justify-end">
            <button type="button" onclick="resetShelfFiltersAndShow()" class="text-[11px] font-semibold text-[#b21e23] hover:underline">Limpar filtros</button>
          </div>
        </div>
      </div>

      <!-- Controle de Zoom -->
      <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-white dark:bg-stone-800 border border-[#dfd5c3] dark:border-stone-700 text-xs">
        <span class="font-semibold text-stone-600 dark:text-stone-300">🔍 Zoom</span>
        <input id="zoomRange" type="range" min="0.85" max="1.35" step="0.05" value="1" class="w-20 accent-[#1b7a78] cursor-pointer" />
      </div>

      <!-- Botão Tema Claro/Escuro -->
      <button type="button" id="themeToggle" title="Alternar Modo Claro/Escuro"
        class="w-8 h-8 rounded-full bg-white dark:bg-stone-800 border border-[#dfd5c3] dark:border-stone-700 flex items-center justify-center text-xs hover:bg-[#f3eadc] dark:hover:bg-stone-700 transition">
        <span id="themeIcon">🌙</span>
      </button>

      <!-- Notificações Institucionais -->
      <div class="relative" data-popover-root>
        <button type="button" id="notificationsBtn" onclick="togglePopover('notificationsPopover')" title="Notificações Institucionais"
          class="relative w-8 h-8 rounded-full bg-white dark:bg-stone-800 border border-[#dfd5c3] dark:border-stone-700 flex items-center justify-center text-xs hover:bg-[#f3eadc] dark:hover:bg-stone-700 transition">
          🔔
          <span class="notif-dot"></span>
        </button>
        <div id="notificationsPopover" class="header-popover hidden absolute right-0 mt-2 w-72 bg-white dark:bg-stone-900 rounded-2xl shadow-xl border border-stone-200 dark:border-stone-700 p-3.5 z-40 text-xs space-y-2">
          <div class="flex items-center justify-between pb-1.5 border-b border-stone-100 dark:border-stone-800">
            <span class="font-bold text-[#2c251e] dark:text-stone-100">Notificações (@fatec.sp.gov.br)</span>
          </div>
          <ul id="notificationsList" class="space-y-1.5 text-stone-600 dark:text-stone-300">
            <?php foreach ($notifications as $note): ?>
              <li class="flex items-start gap-1.5">
                <span class="text-[#b21e23] font-bold">•</span>
                <span><?= e($note) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <!-- Perfil do Usuário (Troca entre os 3 Níveis de Acesso) -->
      <div class="relative" data-popover-root>
        <button type="button" id="profileMenuBtn" onclick="togglePopover('profileDropdown')"
          class="flex items-center gap-2 pl-2 pr-3 py-1 rounded-full bg-[#4a3723] text-white text-xs hover:bg-[#5c452d] transition shadow-sm">
          <span id="userAvatarLetter" class="w-6 h-6 rounded-full bg-[#8c6b48] flex items-center justify-center font-bold text-[11px]"><?= e($currentUser['avatar']) ?></span>
          <div class="text-left leading-tight">
            <div id="userDisplayName" class="font-bold text-[11px]"><?= e($currentUser['name']) ?></div>
            <div id="userDisplayRole" class="text-[9px] text-amber-200/90"><?= e($currentUser['roleLabel']) ?></div>
          </div>
          <span class="text-[10px] ml-0.5">▾</span>
        </button>

        <div id="profileDropdown" class="header-popover hidden absolute right-0 mt-2 w-72 bg-white dark:bg-stone-900 rounded-2xl shadow-2xl border border-stone-200 dark:border-stone-700 p-2.5 z-50 text-xs">
          <div class="px-2.5 py-1.5 border-b border-stone-100 dark:border-stone-800">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Alternar Nível de Acesso (RBAC)</p>
            <p id="userDisplayRA" class="text-[11px] text-stone-600 dark:text-stone-300 mt-0.5"><?= e($currentUser['raDisplay']) ?></p>
          </div>
          <?php foreach ($users as $roleId => $u): ?>
            <button type="button" onclick="switchRole(<?= (int) $roleId ?>)" class="w-full text-left px-2.5 py-2 rounded-xl hover:bg-amber-50 dark:hover:bg-stone-800 flex items-center justify-between mt-0.5">
              <span><strong>Nível <?= (int) $roleId ?>:</strong> <?= e($u['fullName']) ?></span>
              <span class="<?= e($u['badgeClass']) ?> font-bold"><?= e($u['levelBadge']) ?></span>
            </button>
          <?php endforeach; ?>
          <div class="border-t border-stone-100 dark:border-stone-800 mt-1.5 pt-1.5">
            <button type="button" onclick="openAuthModal()" class="w-full text-left px-2.5 py-1.5 text-amber-900 dark:text-amber-400 font-semibold hover:underline">
              🔐 Login Institucional (RA / Recuperar Senha)
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Linha 2: Pílulas de Categorias -->
  <div class="category-pills-row flex items-center gap-2 overflow-x-auto pt-3 mt-3 border-t border-[#ece3d3] dark:border-stone-800">
    <button type="button" onclick="setShelfCategory('TODOS')" data-cat="TODOS" class="cat-pill is-active px-4 py-1.5 rounded-full text-xs font-bold bg-[#4a3723] text-white whitespace-nowrap shadow-sm transition">
      Todos
    </button>
    <?php foreach ($categories as $cat): ?>
      <button type="button" onclick="setShelfCategory('<?= e($cat) ?>')" data-cat="<?= e($cat) ?>" class="cat-pill px-4 py-1.5 rounded-full text-xs font-semibold bg-white dark:bg-stone-800 text-stone-700 dark:text-stone-200 border border-[#e3d9c6] dark:border-stone-700 hover:bg-[#f2e9d8] dark:hover:bg-stone-700 whitespace-nowrap transition">
        <?= e($cat) ?>
      </button>
    <?php endforeach; ?>
  </div>
</header>
