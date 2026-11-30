/**
 * Renderização das estantes de madeira, busca, filtros e zoom.
 */

// Filtra os livros conforme busca, categoria, curso, formato e botões laterais
function filtrarLivros() {
  const busca = document.getElementById('searchInput').value.trim().toLowerCase();
  const cursoFiltro = document.getElementById('courseSelectFilter').value;
  const formatoFiltro = document.getElementById('formatSelectFilter').value;
  const cursoUsuario = appState.currentUser ? appState.currentUser.course : 'ADS';

  const resultado = [];
  for (const livro of appState.books || []) {
    const textoBusca = (livro.title + ' ' + livro.author + ' ' + livro.course + ' ' + livro.category + ' ' + livro.synopsis).toLowerCase();

    if (busca && !textoBusca.includes(busca)) continue;
    if (activeCategory !== 'TODOS' && livro.category !== activeCategory) continue;
    if (cursoFiltro !== 'TODOS' && livro.course !== cursoFiltro) continue;
    if (formatoFiltro !== 'TODOS' && livro.format !== formatoFiltro) continue;
    if (onlyRecommended && livro.course !== cursoUsuario) continue;
    if (onlyTopRated && Number(livro.rating) < 4.8) continue;

    resultado.push(livro);
  }
  return resultado;
}

// Monta o HTML de um card de livro na estante
function criarCardLivroHtml(livro, largura, altura) {
  // Se o livro tiver imagem de capa, exibe apenas a capa sem letras por cima
  if (livro.cover) {
    return `
      <div onclick="openBookModal(${livro.id})" title="${escapeHtml(livro.title)}"
        style="width: ${largura}px; height: ${altura}px;"
        class="book-item shrink-0 cursor-pointer rounded-lg relative overflow-hidden ${escapeHtml(livro.bg)}">
        <img src="${escapeHtml(livro.cover)}" alt="${escapeHtml(livro.title)}" class="w-full h-full object-cover" />
        <div class="absolute inset-0 book-spine-gloss pointer-events-none"></div>
      </div>`;
  }

  // Caso não tenha capa, mostra o card colorido com título, autor e nota
  const disponivel = Number(livro.stock) > 0;
  const corBolinha = disponivel ? 'bg-emerald-400' : 'bg-amber-300';

  return `
    <div onclick="openBookModal(${livro.id})" style="width: ${largura}px; height: ${altura}px;"
      class="book-item shrink-0 cursor-pointer rounded-lg relative overflow-hidden flex flex-col justify-between p-3 text-white ${escapeHtml(livro.bg)}">
      <div class="absolute inset-0 book-spine-gloss pointer-events-none"></div>
      <div class="relative z-10 flex items-center justify-between">
        <span class="px-1.5 py-0.5 rounded bg-black/40 text-[9px] font-extrabold uppercase">${escapeHtml(livro.course)}</span>
        <span class="w-2 h-2 rounded-full ${corBolinha}"></span>
      </div>
      <div class="relative z-10 my-auto pt-2">
        <h3 class="font-bold text-xs leading-snug line-clamp-3">${escapeHtml(livro.title)}</h3>
        <p class="text-[10px] text-white/85 mt-1.5 line-clamp-1">${escapeHtml(livro.author)}</p>
      </div>
      <div class="relative z-10 flex items-center justify-between pt-2 border-t border-white/15 text-[10px] font-bold">
        <span class="text-amber-300">★ ${Number(livro.rating).toFixed(1)}</span>
        <span class="opacity-90">${escapeHtml(livro.format)}</span>
      </div>
    </div>`;
}

// Desenha todas as prateleiras na tela
function renderShelf() {
  const wrapper = document.getElementById('shelfWrapper');
  const zoom = parseFloat(document.getElementById('zoomRange').value) || 1;
  const filtrados = filtrarLivros();

  // Mostra barra informando quantos livros passaram no filtro
  const statusBar = document.getElementById('shelfFilterStatus');
  const temFiltro = activeCategory !== 'TODOS' || onlyRecommended || onlyTopRated ||
    document.getElementById('searchInput').value.trim() !== '' ||
    document.getElementById('courseSelectFilter').value !== 'TODOS' ||
    document.getElementById('formatSelectFilter').value !== 'TODOS';

  statusBar.classList.toggle('hidden', !temFiltro);
  if (temFiltro) {
    document.getElementById('shelfFilterStatusText').textContent = `Mostrando ${filtrados.length} obra(s) filtrada(s).`;
  }

  if (filtrados.length === 0) {
    wrapper.innerHTML = `<div class="p-12 text-center text-sm font-semibold text-stone-600 dark:text-stone-300">Nenhuma obra encontrada para este filtro.</div>`;
    return;
  }

  const largura = Math.round(138 * zoom);
  const altura = Math.round(192 * zoom);
  const categorias = activeCategory === 'TODOS' ? (appState.categories || []) : [activeCategory];

  let html = '';
  for (const cat of categorias) {
    const livrosDaPrateleira = filtrados.filter(b => b.category === cat);
    if (livrosDaPrateleira.length === 0) continue;

    let cardsHtml = '';
    for (const livro of livrosDaPrateleira) {
      cardsHtml += criarCardLivroHtml(livro, largura, altura);
    }

    html += `
      <div class="shelf-row-cavity pt-5 px-4 md:px-6">
        <div class="flex items-end gap-4 md:gap-5 overflow-x-auto pb-1.5">
          <div class="shrink-0 w-28 sm:w-32 mb-4 bg-white/95 dark:bg-stone-900/95 rounded-2xl p-3 shadow-md border border-[#e3d7c3] dark:border-stone-700 text-center">
            <p class="text-[11px] font-extrabold text-[#2c251e] dark:text-stone-100">${escapeHtml(cat)}</p>
            <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full bg-[#7a5c3c] text-white text-[10px] font-bold">${livrosDaPrateleira.length} obra(s)</span>
          </div>
          <div class="flex items-end gap-4">${cardsHtml}</div>
        </div>
        <div class="wood-plank w-full mb-3"></div>
      </div>`;
  }

  wrapper.innerHTML = html;
}

// Atualiza o destaque visual das pílulas de categoria
function setShelfCategory(cat) {
  activeCategory = cat;
  onlyRecommended = false;
  onlyTopRated = false;

  document.querySelectorAll('.cat-pill').forEach(btn => {
    const ativo = btn.dataset.cat === cat;
    btn.className = ativo
      ? 'cat-pill is-active px-4 py-1.5 rounded-full text-xs font-bold bg-[#4a3723] text-white whitespace-nowrap shadow-sm transition'
      : 'cat-pill px-4 py-1.5 rounded-full text-xs font-semibold bg-white dark:bg-stone-800 text-stone-700 dark:text-stone-200 border border-[#e3d9c6] dark:border-stone-700 whitespace-nowrap transition';
  });

  switchTab('estantes');
  renderShelf();
}

function filterRecommended() {
  onlyRecommended = !onlyRecommended;
  onlyTopRated = false;
  switchTab('estantes', true);
  setActiveSidebarBtn(onlyRecommended ? 'side-recomendados' : 'side-estantes');
  renderShelf();
}

function filterTopRated() {
  onlyTopRated = !onlyTopRated;
  onlyRecommended = false;
  switchTab('estantes', true);
  setActiveSidebarBtn(onlyTopRated ? 'side-avaliados' : 'side-estantes');
  renderShelf();
}

function resetShelfFiltersAndShow() {
  document.getElementById('searchInput').value = '';
  document.getElementById('courseSelectFilter').value = 'TODOS';
  document.getElementById('formatSelectFilter').value = 'TODOS';
  closeAllPopovers();
  setShelfCategory('TODOS');
}

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('searchInput').addEventListener('input', renderShelf);
  document.getElementById('zoomRange').addEventListener('input', renderShelf);
});
