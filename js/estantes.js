/**
 * Renderização da estante de madeira, busca, filtros e zoom.
 */

function renderShelf() {
  const wrapper = document.getElementById('shelfWrapper');
  const searchEl = document.getElementById('searchInput');
  const courseEl = document.getElementById('courseSelectFilter');
  const formatEl = document.getElementById('formatSelectFilter');
  const zoomEl = document.getElementById('zoomRange');
  const statusBar = document.getElementById('shelfFilterStatus');
  const statusText = document.getElementById('shelfFilterStatusText');

  if (!wrapper || !searchEl || !courseEl || !formatEl || !zoomEl) return;

  const query = searchEl.value.trim().toLowerCase();
  const courseFilter = courseEl.value;
  const formatFilter = formatEl.value;
  const zoom = parseFloat(zoomEl.value) || 1;
  const userCourse = (appState.currentUser && appState.currentUser.course) ? appState.currentUser.course : 'ADS';

  const filtered = appState.books.filter(b => {
    const fullCourseName = (appState.courses[b.course] || '').toLowerCase();
    const matchQuery = !query || (
      b.title.toLowerCase().includes(query) ||
      b.author.toLowerCase().includes(query) ||
      b.course.toLowerCase().includes(query) ||
      fullCourseName.includes(query) ||
      b.category.toLowerCase().includes(query) ||
      (b.synopsis || '').toLowerCase().includes(query)
    );
    const matchCat = activeCategory === 'TODOS' ? true : b.category === activeCategory;
    const matchCourse = courseFilter === 'TODOS' ? true : b.course === courseFilter;
    const matchFormat = formatFilter === 'TODOS' ? true : b.format === formatFilter;
    const matchRec = onlyRecommended ? b.course === userCourse : true;
    const matchTop = onlyTopRated ? Number(b.rating) >= 4.8 : true;
    return matchQuery && matchCat && matchCourse && matchFormat && matchRec && matchTop;
  });

  const activeFiltersDesc = [];
  if (onlyRecommended) activeFiltersDesc.push(`Para Meu Curso (${userCourse})`);
  if (onlyTopRated) activeFiltersDesc.push('Mais Avaliados (★ ≥ 4.8)');
  if (activeCategory !== 'TODOS') activeFiltersDesc.push(`Prateleira: ${activeCategory}`);
  if (courseFilter !== 'TODOS') activeFiltersDesc.push(`Curso: ${courseFilter}`);
  if (formatFilter !== 'TODOS') activeFiltersDesc.push(`Formato: ${formatFilter}`);
  if (query) activeFiltersDesc.push(`Busca: "${query}"`);

  if (statusBar && statusText) {
    if (activeFiltersDesc.length > 0) {
      statusText.textContent = `Filtros ativos: ${activeFiltersDesc.join(' • ')} (${filtered.length} ${filtered.length === 1 ? 'obra' : 'obras'})`;
      statusBar.classList.remove('hidden');
    } else {
      statusBar.classList.add('hidden');
    }
  }

  const categoriesToRender = activeCategory === 'TODOS'
    ? appState.categories.filter(cat => filtered.some(b => b.category === cat))
    : [activeCategory];

  if (categoriesToRender.length === 0 || filtered.length === 0) {
    wrapper.innerHTML = `<div class="p-12 text-center text-sm font-semibold text-stone-600 dark:text-stone-300">Nenhuma obra encontrada para este filtro.</div>`;
    return;
  }

  const cardW = Math.round(138 * zoom);
  const cardH = Math.round(192 * zoom);

  wrapper.innerHTML = categoriesToRender.map(catName => {
    const shelfBooks = filtered.filter(b => b.category === catName);
    if (shelfBooks.length === 0) return '';

    return `
      <div class="shelf-row-cavity pt-5 px-4 md:px-6">
        <div class="flex items-end gap-4 md:gap-5 overflow-x-auto pb-1.5">
          <div class="shrink-0 w-28 sm:w-32 mb-4 bg-white/95 dark:bg-stone-900/95 rounded-2xl p-3 shadow-md border border-[#e3d7c3] dark:border-stone-700 text-center">
            <p class="text-[11px] font-extrabold text-[#2c251e] dark:text-stone-100 leading-snug">${escapeHtml(catName)}</p>
            <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full bg-[#7a5c3c] text-white text-[10px] font-bold">
              ${shelfBooks.length} ${shelfBooks.length === 1 ? 'obra' : 'obras'}
            </span>
          </div>

          <div class="flex items-end gap-4">
            ${shelfBooks.map(book => `
              <div onclick="openBookModal(${Number(book.id)})"
                style="width: ${cardW}px; height: ${cardH}px;"
                class="book-item shrink-0 cursor-pointer rounded-lg relative overflow-hidden flex flex-col justify-between p-3 text-white ${escapeHtml(book.bg)}">
                ${book.cover ? `<img src="${escapeHtml(book.cover)}" alt="${escapeHtml(book.title)}" class="absolute inset-0 w-full h-full object-cover" /><div class="absolute inset-0 book-cover-scrim pointer-events-none"></div>` : ''}
                <div class="absolute inset-0 book-spine-gloss pointer-events-none"></div>

                <div class="relative z-10 flex items-center justify-between">
                  <span class="px-1.5 py-0.5 rounded bg-black/40 text-[9px] font-extrabold uppercase tracking-wider">${escapeHtml(book.course)}</span>
                  <span class="w-2 h-2 rounded-full ${Number(book.stock) > 0 ? 'bg-emerald-400' : 'bg-amber-300'}" title="${Number(book.stock) > 0 ? 'Disponível físico' : 'Somente digital'}"></span>
                </div>

                <div class="relative z-10 my-auto pt-2">
                  <h3 class="font-bold text-xs leading-snug line-clamp-3 drop-shadow-sm">${escapeHtml(book.title)}</h3>
                  <p class="text-[10px] text-white/85 mt-1.5 line-clamp-1">${escapeHtml(book.author)}</p>
                </div>

                <div class="relative z-10 flex items-center justify-between pt-2 border-t border-white/15 text-[10px] font-bold">
                  <span class="text-amber-300">★ ${Number(book.rating).toFixed(1)}</span>
                  <span class="opacity-90">${escapeHtml(book.format)}</span>
                </div>
              </div>
            `).join('')}
          </div>
        </div>
        <div class="wood-plank w-full mb-3"></div>
      </div>
    `;
  }).join('');
}

function updateCategoryPillsUI() {
  document.querySelectorAll('.cat-pill').forEach(btn => {
    const isActive = btn.dataset.cat === activeCategory;
    btn.classList.toggle('is-active', isActive);
    if (isActive) {
      btn.className = 'cat-pill is-active px-4 py-1.5 rounded-full text-xs font-bold bg-[#4a3723] text-white whitespace-nowrap shadow-sm transition';
    } else {
      btn.className = 'cat-pill px-4 py-1.5 rounded-full text-xs font-semibold bg-white dark:bg-stone-800 text-stone-700 dark:text-stone-200 border border-[#e3d9c6] dark:border-stone-700 hover:bg-[#f2e9d8] dark:hover:bg-stone-700 whitespace-nowrap transition';
    }
  });
}

function setShelfCategory(cat) {
  activeCategory = cat;
  onlyRecommended = false;
  onlyTopRated = false;
  updateCategoryPillsUI();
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
  activeCategory = 'TODOS';
  onlyRecommended = false;
  onlyTopRated = false;
  const searchEl = document.getElementById('searchInput');
  const courseEl = document.getElementById('courseSelectFilter');
  const formatEl = document.getElementById('formatSelectFilter');
  if (searchEl) searchEl.value = '';
  if (courseEl) courseEl.value = 'TODOS';
  if (formatEl) formatEl.value = 'TODOS';
  closeAllPopovers();
  updateCategoryPillsUI();
  switchTab('estantes');
  renderShelf();
}

document.addEventListener('DOMContentLoaded', () => {
  const searchEl = document.getElementById('searchInput');
  const zoomEl = document.getElementById('zoomRange');
  if (searchEl) searchEl.addEventListener('input', renderShelf);
  if (zoomEl) zoomEl.addEventListener('input', renderShelf);


  
});
