<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
$currentRole = (int) ($state['currentRole'] ?? 1);
$categories = $state['categories'] ?? [];
$courses = $state['courses'] ?? [];
$users = $state['allUsers'] ?? ($state['users'] ?? []);
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>gestao.css">

<!-- ABA 5: GESTÃO (NÍVEL 2 BIBLIOTECÁRIO E NÍVEL 3 ADMIN) -->
<section id="tab-gestao" class="gestao-section hidden space-y-4">
  <div class="bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
      <h2 class="text-lg font-bold">📚 Cadastro &amp; Edição de Obras (CRUD + Upload/Remoção de Capa)</h2>
      <span id="formEditIndicator" class="hidden px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900">Editando obra existente</span>
    </div>
    <p class="text-xs text-stone-500 dark:text-stone-400 mb-4">Requisito técnico: entrada via interface de cadastro com gerenciamento de imagens no servidor PHP.</p>

    <form id="bookCrudForm" onsubmit="saveBookForm(event)" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
      <input type="hidden" id="formBookId" />
      <div>
        <label for="formBookTitle" class="font-bold block mb-1">Título *</label>
        <input id="formBookTitle" required type="text" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
      </div>
      <div>
        <label for="formBookAuthor" class="font-bold block mb-1">Autor *</label>
        <input id="formBookAuthor" required type="text" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
      </div>
      <div>
        <label for="formBookCategory" class="font-bold block mb-1">Prateleira / Categoria *</label>
        <select id="formBookCategory" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="formBookCourse" class="font-bold block mb-1">Curso Fatec *</label>
        <select id="formBookCourse" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
          <?php foreach ($courses as $code => $label): ?>
            <option value="<?= e($code) ?>"><?= e($label) ?> (<?= e($code) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="formBookFormat" class="font-bold block mb-1">Formato *</label>
        <select id="formBookFormat" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
          <option value="PDF">Digital (PDF Online)</option>
          <option value="FÍSICO">Exemplar Físico</option>
        </select>
      </div>
      <div>
        <label for="formBookStock" class="font-bold block mb-1">Qtd. Exemplares Físicos</label>
        <input id="formBookStock" type="number" min="0" value="3" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
      </div>
      <div>
        <label for="formBookCover" class="font-bold block mb-1">Upload de Capa (Imagem)</label>
        <input id="formBookCover" type="file" accept="image/*" class="w-full p-1.5 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700" />
      </div>
      <div class="md:col-span-2">
        <label for="formBookSynopsis" class="font-bold block mb-1">Sinopse / Descrição</label>
        <input id="formBookSynopsis" type="text" placeholder="Breve resumo acadêmico da obra..." class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
      </div>
      <div class="md:col-span-3 flex flex-wrap gap-2">
        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white font-bold hover:bg-emerald-800 transition">Salvar Obra</button>
        <button type="button" onclick="clearBookForm()" class="px-3 py-2 rounded-lg bg-stone-200 dark:bg-stone-800 font-semibold hover:opacity-90 transition">Limpar</button>
      </div>
    </form>
  </div>

  <!-- Relatório Ordenável -->
  <div class="bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800">
    <h2 class="text-lg font-bold mb-1">📊 Relatório Gerencial Ordenável</h2>
    <p class="text-xs text-stone-500 dark:text-stone-400 mb-3">Clique nas colunas para ordenar os registros.</p>
    <div class="overflow-x-auto">
      <table class="gestao-report-table w-full text-left text-xs">
        <thead class="bg-[#efe7d8] dark:bg-stone-800 font-bold uppercase cursor-pointer">
          <tr>
            <th class="p-2.5" onclick="sortReport('title')">Título ⇅</th>
            <th class="p-2.5" onclick="sortReport('category')">Prateleira ⇅</th>
            <th class="p-2.5" onclick="sortReport('loans')">Empréstimos ⇅</th>
            <th class="p-2.5" onclick="sortReport('rating')">Nota ⇅</th>
            <th class="p-2.5" onclick="sortReport('stock')">Estoque ⇅</th>
            <th class="p-2.5">Ações CRUD</th>
          </tr>
        </thead>
        <tbody id="reportTableBody" class="divide-y divide-stone-200 dark:divide-stone-800"></tbody>
      </table>
    </div>
  </div>

  <!-- Painel Exclusivo Nível 3 (Admin) -->
  <div id="adminLevel3Box" class="<?= $currentRole === 3 ? '' : 'hidden ' ?>bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border-2 border-[#b21e23]/40">
    <h2 class="text-lg font-bold text-[#b21e23] mb-2">🛡️ Administração de Usuários (Exclusivo Nível 3)</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
      <?php foreach ($users as $u): ?>
        <div class="p-3 rounded-xl bg-white dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-700">
          <p class="font-bold"><?= e($u['name']) ?></p>
          <p class="text-stone-500 dark:text-stone-400"><?= e($u['adminMeta']) ?></p>
          <p class="text-[11px] text-stone-400 mt-1"><?= e($u['email']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
