<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
$courses = $state['courses'] ?? [];
$ehAdmin = (int) ($state['currentRole'] ?? 1) === 3;
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>gestao_usuarios.css">

<!-- ABA: GESTÃO DE USUÁRIOS (Admin: todos os níveis) / CADASTRO DE ALUNOS (Bibliotecário). O servidor confere a permissão. -->
<section id="tab-usuarios" class="usuarios-section hidden space-y-4">

  <div class="bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border-2 <?= $ehAdmin ? 'border-[#b21e23]/40' : 'border-amber-700/30' ?>">
    <?php if ($ehAdmin): ?>
      <h2 class="text-lg font-bold text-[#b21e23]">👥 Gestão de Usuários</h2>
      <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Cadastre alunos, funcionários e administradores e remova alunos e funcionários. Alunos não se cadastram sozinhos: toda conta é criada aqui.</p>
    <?php else: ?>
      <h2 class="text-lg font-bold text-amber-800 dark:text-amber-300">🎓 Cadastro de Alunos</h2>
      <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Cadastre e consulte os alunos da biblioteca. Funcionários e administradores são cadastrados pelo administrador.</p>
    <?php endif; ?>

    <details class="mt-4 rounded-xl border border-[#e5dccb] dark:border-stone-700 bg-white dark:bg-stone-900">
      <summary class="collapse-toggle cursor-pointer px-4 py-2.5 text-xs font-bold text-[#4a3723] dark:text-amber-300"><?= $ehAdmin ? 'Cadastrar novo usuário' : 'Cadastrar novo aluno' ?></summary>
      <form id="userCrudForm" onsubmit="salvarUsuario(event)" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs p-4 pt-2">
        <div>
          <label for="userFormNivel" class="font-bold block mb-1">Tipo de usuário *</label>
          <select id="userFormNivel" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
            <option value="Aluno">Aluno</option>
            <?php if ($ehAdmin): ?>
              <option value="Bibliotecario">Funcionário (Bibliotecário)</option>
              <option value="Admin">Administrador</option>
            <?php endif; ?>
          </select>
        </div>
        <div>
          <label for="userFormRa" class="font-bold block mb-1">RA / Matrícula *</label>
          <input id="userFormRa" required type="text" maxlength="30" autocomplete="off" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
        </div>
        <div>
          <label for="userFormNome" class="font-bold block mb-1">Nome completo *</label>
          <input id="userFormNome" required type="text" maxlength="120" autocomplete="off" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
        </div>
        <div>
          <label for="userFormEmail" class="font-bold block mb-1">E-mail *</label>
          <input id="userFormEmail" required type="email" maxlength="150" autocomplete="off" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
        </div>
        <div>
          <label for="userFormCurso" class="font-bold block mb-1">Curso *</label>
          <select id="userFormCurso" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
            <?php foreach ($courses as $code => $label): ?>
              <option value="<?= e($code) ?>"><?= e($label) ?> (<?= e($code) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="grid grid-cols-2 gap-2">
          <div>
            <label for="userFormSenha" class="font-bold block mb-1">Senha *</label>
            <input id="userFormSenha" required type="password" minlength="8" autocomplete="new-password" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
          </div>
          <div>
            <label for="userFormSenha2" class="font-bold block mb-1">Confirmar *</label>
            <input id="userFormSenha2" required type="password" minlength="8" autocomplete="new-password" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
          </div>
        </div>
        <div class="md:col-span-3 flex flex-wrap gap-2">
          <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white font-bold hover:bg-emerald-800 transition">Cadastrar Usuário</button>
          <button type="button" onclick="document.getElementById('userCrudForm').reset()" class="px-3 py-2 rounded-lg bg-stone-200 dark:bg-stone-800 font-semibold hover:opacity-90 transition">Limpar</button>
        </div>
      </form>
    </details>
  </div>

  <div class="bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800">
    <h2 class="text-lg font-bold mb-3">📋 Usuários cadastrados</h2>

    <!-- Filtros: o MySQL filtra, ordena e pagina (funciona bem com centenas de usuários) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs mb-4">
      <div class="lg:col-span-2">
        <label for="userSearch" class="font-bold block mb-1">Buscar</label>
        <input id="userSearch" type="search" oninput="buscarUsuariosComAtraso()" placeholder="Nome, RA ou e-mail..." class="w-full p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700" />
      </div>
      <?php if ($ehAdmin): ?>
      <div>
        <label for="userLevelFilter" class="font-bold block mb-1">Tipo</label>
        <select id="userLevelFilter" onchange="aplicarFiltrosUsuarios()" class="w-full p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700">
          <option value="TODOS">Todos</option>
          <option value="Aluno">Alunos</option>
          <option value="FUNCIONARIOS">Funcionários (inclui admins)</option>
          <option value="Bibliotecario">Somente bibliotecários</option>
          <option value="Admin">Somente administradores</option>
        </select>
      </div>
      <?php endif; ?>
      <div>
        <label for="userCourseFilter" class="font-bold block mb-1">Curso</label>
        <select id="userCourseFilter" onchange="aplicarFiltrosUsuarios()" class="w-full p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700">
          <option value="TODOS">Todos os cursos</option>
          <?php foreach ($courses as $code => $label): ?>
            <option value="<?= e($code) ?>"><?= e($label) ?> (<?= e($code) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="userSort" class="font-bold block mb-1">Ordenar por</label>
        <div class="flex gap-1.5">
          <select id="userSort" onchange="aplicarFiltrosUsuarios()" class="flex-1 min-w-0 p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700">
            <option value="name">Nome</option>
            <option value="ra">RA / Matrícula</option>
            <option value="course">Curso</option>
            <option value="level">Nível</option>
            <option value="email">E-mail</option>
          </select>
          <button type="button" id="userDirBtn" onclick="alternarDirecaoUsuarios()" title="Inverter a ordem" class="shrink-0 px-2.5 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700 font-bold">A → Z</button>
        </div>
      </div>
      <div>
        <label for="userPerPage" class="font-bold block mb-1">Por página</label>
        <select id="userPerPage" onchange="aplicarFiltrosUsuarios()" class="w-full p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700">
          <option value="10">10</option>
          <option value="25" selected>25</option>
          <option value="50">50</option>
          <option value="100">100</option>
        </select>
      </div>
    </div>
    <div class="flex justify-end -mt-2 mb-3">
      <button type="button" onclick="limparFiltrosUsuarios()" class="text-[11px] font-semibold text-[#b21e23] dark:text-red-300 hover:underline">Limpar filtros</button>
    </div>

    <div class="overflow-x-auto">
      <table class="usuarios-table w-full text-left text-xs">
        <thead class="bg-[#efe7d8] dark:bg-stone-800 font-bold uppercase cursor-pointer">
          <tr>
            <th class="p-2.5" onclick="sortUsers('name')">Nome ⇅</th>
            <th class="p-2.5" onclick="sortUsers('ra')">RA / Matrícula ⇅</th>
            <th class="p-2.5" onclick="sortUsers('level')">Nível ⇅</th>
            <th class="p-2.5" onclick="sortUsers('course')">Curso ⇅</th>
            <th class="p-2.5" onclick="sortUsers('email')">E-mail ⇅</th>
            <?php if ($ehAdmin): ?>
              <th class="p-2.5 cursor-default">Ação</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody id="usersTableBody" class="divide-y divide-stone-200 dark:divide-stone-800"></tbody>
      </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 mt-3 text-xs">
      <span id="userPagerInfo" class="text-stone-500 dark:text-stone-400"></span>
      <div class="flex items-center gap-2">
        <button type="button" id="userPrevBtn" onclick="mudarPaginaUsuarios(-1)" class="pager-btn px-3 py-1.5 rounded-lg bg-[#efe7d8] dark:bg-stone-800 font-semibold">← Anterior</button>
        <span id="userPageLabel" class="font-semibold"></span>
        <button type="button" id="userNextBtn" onclick="mudarPaginaUsuarios(1)" class="pager-btn px-3 py-1.5 rounded-lg bg-[#efe7d8] dark:bg-stone-800 font-semibold">Próxima →</button>
      </div>
    </div>
  </div>
</section>
