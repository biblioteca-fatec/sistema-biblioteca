/**
 * Gerenciamento da seção de Coleções Pessoais.
 */

function renderCollections() {
  const grid = document.getElementById('collectionsGrid');
  if (!grid) return;

  if (!appState.collections || appState.collections.length === 0) {
    grid.innerHTML = `<p class="text-xs text-stone-500 col-span-full">Nenhuma coleção criada ainda.</p>`;
    return;
  }

  grid.innerHTML = appState.collections.map(c => {
    const items = appState.books.filter(b => (c.ids || []).includes(b.id));
    return `
      <div class="collection-card p-4 rounded-xl bg-white dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
        <div class="flex items-center justify-between mb-2">
          <h3 class="font-bold text-sm">📁 ${escapeHtml(c.name)}</h3>
          <span class="text-[10px] px-2 py-0.5 rounded-full bg-[#efe7d8] dark:bg-stone-800 font-semibold">${items.length} ${items.length === 1 ? 'obra' : 'obras'}</span>
        </div>
        ${items.length === 0
          ? `<p class="text-xs text-stone-400">Nenhuma obra salva nesta coleção.</p>`
          : `<ul class="space-y-1.5 text-xs">
              ${items.map(b => `
                <li class="flex items-center justify-between gap-2">
                  <span class="truncate">• ${escapeHtml(b.title)}</span>
                  <div class="flex items-center gap-2 shrink-0">
                    <button type="button" onclick="openBookModal(${Number(b.id)})" class="font-bold text-[#4a3723] dark:text-amber-400 hover:underline">Abrir</button>
                    <button type="button" onclick="removeFromCollection(${Number(c.id)}, ${Number(b.id)})" title="Remover da coleção" class="text-stone-400 hover:text-red-600 font-bold">✕</button>
                  </div>
                </li>
              `).join('')}
            </ul>`
        }
      </div>
    `;
  }).join('');
}

async function createCollection(event) {
  if (event) event.preventDefault();
  const inp = document.getElementById('newCollectionInput');
  if (!inp) return;
  const name = inp.value.trim();
  if (!name) {
    showToast('Digite um nome para a coleção.', 'error');
    return;
  }

  try {
    const res = await apiRequest('create_collection', { name });
    inp.value = '';
    renderCollections();
    showToast(res.message, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function saveToCollection() {
  const book = getSelectedBook();
  if (!book) return;
  const firstColId = (appState.collections && appState.collections.length > 0) ? appState.collections[0].id : 0;

  try {
    const res = await apiRequest('add_to_collection', {
      bookId: book.id,
      collectionId: firstColId
    });
    if (activeTab === 'colecoes') renderCollections();
    showToast(res.message, 'success');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function removeFromCollection(collectionId, bookId) {
  try {
    const res = await apiRequest('remove_from_collection', { collectionId, bookId });
    renderCollections();
    showToast(res.message, 'info');
  } catch (err) {
    showToast(err.message, 'error');
  }
}
