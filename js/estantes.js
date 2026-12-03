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
    const textoBusca = [
      livro.title,
      livro.author,
      livro.course,
      livro.category,
      livro.synopsis,
      appState.courses && appState.courses[livro.course],
    ].filter(Boolean).join(' ').toLowerCase();

    if (busca && !textoBusca.includes(busca)) continue;
    if (activeCategory !== 'TODOS' && livro.category !== activeCategory) continue;
    if (cursoFiltro !== 'TODOS' && livro.course !== cursoFiltro) continue;
    // Obra física com link de PDF aparece nos dois filtros (Digital e Físico)
    const ehFisico = livro.format === 'FÍSICO';
    const temPdf = livro.format === 'PDF' || Boolean(livro.pdfUrl);
    if (formatoFiltro === 'PDF' && !temPdf) continue;
    if (formatoFiltro === 'FÍSICO' && !ehFisico) continue;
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
      <a href="obra.php?id=${livro.id}" title="${escapeHtml(livro.title)}"
        style="width: ${largura}px; height: ${altura}px;"
        class="book-item block shrink-0 cursor-pointer rounded-lg relative overflow-hidden ${escapeHtml(livro.bg)}">
        <img src="${escapeHtml(livro.cover)}" alt="${escapeHtml(livro.title)}" class="w-full h-full object-cover" />
        <div class="absolute inset-0 book-spine-gloss pointer-events-none"></div>
      </a>`;
  }

  // Caso não tenha capa, mostra o card colorido com título, autor e nota
  // Obra digital está sempre disponível; a bolinha só depende do estoque nas obras físicas
  const disponivel = livro.format !== 'FÍSICO' || Number(livro.stock) > 0;
  const corBolinha = disponivel ? 'bg-emerald-400' : 'bg-amber-300';

  return `
    <a href="obra.php?id=${livro.id}" style="width: ${largura}px; height: ${altura}px;"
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
        <span class="opacity-90">${escapeHtml(rotuloFormato(livro))}</span>
      </div>
    </a>`;
}

// Desenha todas as prateleiras na tela
function renderShelf() {
  const wrapper = document.getElementById('shelfWrapper');
  if (!wrapper) return;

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
  const categoriasDosLivros = [...new Set(filtrados.map(livro => livro.category || 'Sem categoria'))];
  const categorias = activeCategory === 'TODOS'
    ? [
        ...(appState.categories || []).filter(cat => categoriasDosLivros.includes(cat)),
        ...categoriasDosLivros.filter(cat => !(appState.categories || []).includes(cat)),
      ]
    : [activeCategory];

  let html = '';
  for (const cat of categorias) {
    const livrosDaPrateleira = filtrados.filter(b => (b.category || 'Sem categoria') === cat);
    if (livrosDaPrateleira.length === 0) continue;

    let cardsHtml = '';
    for (const livro of livrosDaPrateleira) {
      cardsHtml += criarCardLivroHtml(livro, largura, altura);
    }

          const iconesCategorias = {
      'Programação Web': '▣', 
      'Banco de Dados & SQL': '▤',
      'Engenharia de Software': '⚙',
      'Gestão de Negócios': '▥',
      'TCCs & Artigos': '▤'
    };

    const icone = iconesCategorias[cat] || '▤';

    html += `
      <div class="shelf-row-cavity pt-5 px-4 md:px-6">

        <div class="shelf-heading">
          <h2 class="shelf-title">
            <span aria-hidden="true">${icone}</span>
            ${escapeHtml(cat)}
          </h2>

          <button
            type="button"
            onclick="setShelfCategory(${escapeHtml(JSON.stringify(cat))})"
            class="shelf-view-all"
            aria-label="Ver todos os livros de ${escapeHtml(cat)}"
          >
            Ver todos <span aria-hidden="true">→</span>
          </button>
        </div>

        <div class="flex items-end gap-4 md:gap-5 overflow-x-auto pb-3">
          ${cardsHtml}
        </div>

        <div class="wood-plank w-full mb-3"></div>
      </div>`;
  }

  if (!html) {
    wrapper.innerHTML = `<div class="p-12 text-center text-sm font-semibold text-stone-600 dark:text-stone-300">Nenhuma obra encontrada para este filtro.</div>`;
    return;
  }

  wrapper.innerHTML = html;
  wrapper.querySelectorAll('.shelf-category-card').forEach(button => {
    button.classList.toggle('is-selected', button.getAttribute('aria-pressed') === 'true');
  });
}

// Seleciona uma categoria pela caixa da estante ou pelo menu de filtros
function setShelfCategory(cat) {
  activeCategory = cat;
  document.getElementById('categorySelectFilter').value = cat;

  switchTab('estantes');
  renderShelf();
  syncShelfQuickFiltersUI();
}

function syncShelfQuickFiltersUI() {
  const recommendedBtn = document.getElementById('filterRecommendedBtn');
  const topRatedBtn = document.getElementById('filterTopRatedBtn');

  if (recommendedBtn) {
    recommendedBtn.classList.toggle('is-active', onlyRecommended);
    recommendedBtn.setAttribute('aria-pressed', String(onlyRecommended));
  }
  if (topRatedBtn) {
    topRatedBtn.classList.toggle('is-active', onlyTopRated);
    topRatedBtn.setAttribute('aria-pressed', String(onlyTopRated));
  }
}

function filterRecommended() {
  onlyRecommended = !onlyRecommended;
  onlyTopRated = false;
  switchTab('estantes', true);
  setActiveSidebarBtn('side-estantes');
  syncShelfQuickFiltersUI();
  renderShelf();
}

function filterTopRated() {
  onlyTopRated = !onlyTopRated;
  onlyRecommended = false;
  switchTab('estantes', true);
  setActiveSidebarBtn('side-estantes');
  syncShelfQuickFiltersUI();
  renderShelf();
}

function resetShelfFiltersAndShow() {
  document.getElementById('searchInput').value = '';
  document.getElementById('courseSelectFilter').value = 'TODOS';
  document.getElementById('formatSelectFilter').value = 'TODOS';
  onlyRecommended = false;
  onlyTopRated = false;
  closeAllPopovers();
  setShelfCategory('TODOS');
}

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('searchInput').addEventListener('input', renderShelf);
  document.getElementById('zoomRange').addEventListener('input', renderShelf);
});
