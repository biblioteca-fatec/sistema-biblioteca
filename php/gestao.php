<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
$categories = $state['categories'] ?? [];
$courses = $state['courses'] ?? [];
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>gestao.css">

<!-- ABA: GESTÃO DE LIVROS / ACERVO (NÍVEL 2 BIBLIOTECÁRIO E NÍVEL 3 ADMIN) -->
<section id="tab-gestao" class="gestao-section hidden space-y-4">

  <div class="bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
      <h2 class="text-lg font-bold">📚 Gestão de Livros (Acervo)</h2>
      <span id="formEditIndicator" class="hidden px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900">Editando obra existente</span>
    </div>
    <p class="text-xs text-stone-500 dark:text-stone-400">Cadastre, edite e remova obras, com upload e remoção de capa. Use os filtros da tabela para localizar livros no acervo.</p>

    <details id="bookFormDetails" class="mt-4 rounded-xl border border-[#e5dccb] dark:border-stone-700 bg-white dark:bg-stone-900">
      <summary class="collapse-toggle cursor-pointer px-4 py-2.5 text-xs font-bold text-[#4a3723] dark:text-amber-300">Cadastrar novo livro</summary>
      <form id="bookCrudForm" onsubmit="saveBookForm(event)" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs p-4 pt-2">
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
          <select id="formBookFormat" onchange="atualizarCamposFormato()" class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
            <option value="PDF">Digital (PDF Online)</option>
            <option value="FÍSICO">Exemplar Físico</option>
          </select>
        </div>
        <!-- Só aparece quando o formato é Físico: pergunta se a obra também tem PDF -->
        <div id="formBookHasPdfBox" class="hidden md:pt-6">
          <label for="formBookHasPdf" class="inline-flex items-center gap-2 font-bold cursor-pointer">
            <input id="formBookHasPdf" type="checkbox" onchange="atualizarCamposFormato()" class="w-4 h-4 accent-[#4a3723]" />
            Esta obra física também tem PDF
          </label>
        </div>
        <!-- Quantidade: só para obras físicas -->
        <div id="formBookStockBox" class="hidden">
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
        <!-- Link do PDF: obra digital, ou obra física marcada como "também tem PDF" -->
        <div id="formBookPdfBox">
          <label for="formBookPdfUrl" class="font-bold block mb-1">Link do PDF</label>
          <input id="formBookPdfUrl" type="url" maxlength="2048" placeholder="https://..." class="w-full p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
        </div>
        <div class="md:col-span-3 flex flex-wrap gap-2">
          <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white font-bold hover:bg-emerald-800 transition">Salvar Obra</button>
          <button type="button" onclick="clearBookForm()" class="px-3 py-2 rounded-lg bg-stone-200 dark:bg-stone-800 font-semibold hover:opacity-90 transition">Limpar</button>
        </div>
      </form>
    </details>
  </div>

  <!-- Relatório do acervo: filtros, ordenação e paginação -->
  <div class="bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800">
    <h2 class="text-lg font-bold mb-3">📊 Obras do acervo</h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs mb-2">
      <div class="lg:col-span-2">
        <label for="acervoSearch" class="font-bold block mb-1">Buscar</label>
        <input id="acervoSearch" type="search" oninput="aplicarFiltrosAcervo()" placeholder="Título ou autor..." class="w-full p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700" />
      </div>
      <div>
        <label for="acervoCategory" class="font-bold block mb-1">Prateleira / Categoria</label>
        <select id="acervoCategory" onchange="aplicarFiltrosAcervo()" class="w-full p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700">
          <option value="TODOS">Todas as categorias</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="acervoCourse" class="font-bold block mb-1">Curso</label>
        <select id="acervoCourse" onchange="aplicarFiltrosAcervo()" class="w-full p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700">
          <option value="TODOS">Todos os cursos</option>
          <?php foreach ($courses as $code => $label): ?>
            <option value="<?= e($code) ?>"><?= e($label) ?> (<?= e($code) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="acervoFormat" class="font-bold block mb-1">Formato</label>
        <select id="acervoFormat" onchange="aplicarFiltrosAcervo()" class="w-full p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700">
          <option value="TODOS">Todos os formatos</option>
          <option value="PDF">Digital (PDF Online)</option>
          <option value="FÍSICO">Exemplar Físico</option>
        </select>
      </div>
      <div>
        <label for="acervoStock" class="font-bold block mb-1">Estoque físico</label>
        <select id="acervoStock" onchange="aplicarFiltrosAcervo()" class="w-full p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700">
          <option value="TODOS">Todos</option>
          <option value="COM">Com exemplares disponíveis</option>
          <option value="SEM">Sem exemplares (estoque 0)</option>
        </select>
        
      </div>
      <div>
        <label for="acervoSort" class="font-bold block mb-1">Ordenar por</label>
        <div class="flex gap-1.5">
          <select id="acervoSort" onchange="aplicarFiltrosAcervo()" class="flex-1 min-w-0 p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700">
            <option value="title">Título</option>
            <option value="category">Prateleira</option>
            <option value="course">Curso</option>
            <option value="format">Formato</option>
            <option value="loans" selected>Empréstimos</option>
            <option value="rating">Nota</option>
            <option value="stock">Estoque</option>
          </select>
          <button type="button" id="acervoDirBtn" onclick="alternarDirecaoAcervo()" title="Inverter a ordem" class="shrink-0 px-2.5 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700 font-bold">9 → 0</button>
        </div>
      </div>
      <div>
        <label for="acervoPerPage" class="font-bold block mb-1">Por página</label>
        <select id="acervoPerPage" onchange="aplicarFiltrosAcervo()" class="w-full p-2 rounded-lg border bg-white dark:bg-stone-800 dark:border-stone-700">
          <option value="10" selected>10</option>
          <option value="25">25</option>
          <option value="50">50</option>
          <option value="100">100</option>
        </select>
        
      </div>
    </div>

  <!-- Relatório Ordenável -->
  <div class="bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800">
    <h2 class="text-lg font-bold mb-1">Relatório Gerencial Ordenável</h2>
    <p class="text-xs text-stone-500 dark:text-stone-400 mb-3">Clique nas colunas para ordenar os registros.</p>
    <div class="overflow-x-auto">
      <table class="gestao-report-table w-full text-left text-xs">
        <thead class="bg-[#efe7d8] dark:bg-stone-800 font-bold uppercase cursor-pointer">
          <tr>
            <th class="p-2.5" onclick="sortReport('title')">Título ⇅</th>
            <th class="p-2.5" onclick="sortReport('category')">Prateleira ⇅</th>
            <th class="p-2.5" onclick="sortReport('course')">Curso ⇅</th>
            <th class="p-2.5" onclick="sortReport('format')">Formato ⇅</th>
            <th class="p-2.5" onclick="sortReport('loans')">Empréstimos ⇅</th>
            <th class="p-2.5" onclick="sortReport('rating')">Nota ⇅</th>
            <th class="p-2.5" onclick="sortReport('stock')">Estoque ⇅</th>
            <th class="p-2.5 cursor-default">Ações CRUD</th>
          </tr>
        </thead>
        <tbody id="reportTableBody" class="divide-y divide-stone-200 dark:divide-stone-800"></tbody>
      </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 mt-3 text-xs">
      <span id="acervoPagerInfo" class="text-stone-500 dark:text-stone-400"></span>
      <div class="flex items-center gap-2">
        <button type="button" id="acervoPrevBtn" onclick="mudarPaginaAcervo(-1)" class="pager-btn px-3 py-1.5 rounded-lg bg-[#efe7d8] dark:bg-stone-800 font-semibold">← Anterior</button>
        <span id="acervoPageLabel" class="font-semibold"></span>
        <button type="button" id="acervoNextBtn" onclick="mudarPaginaAcervo(1)" class="pager-btn px-3 py-1.5 rounded-lg bg-[#efe7d8] dark:bg-stone-800 font-semibold">Próxima →</button>
      </div>
    </div>
  </div>
</section>
