/**
 * Seção de Coleções Pessoais.
 */

// Desenha os cards das coleções do usuário na aba Coleções
function renderCollections() {
  const grid = document.getElementById('collectionsGrid');
  const colecoes = appState.collections || [];

  if (colecoes.length === 0) {
    grid.innerHTML = `<p class="text-xs text-stone-500 col-span-full">Nenhuma coleção criada ainda.</p>`;
    return;
  }

  let html = '';
  for (const col of colecoes) {
    const livros = (appState.books || []).filter(b => (col.ids || []).includes(b.id));

    let listaHtml = `<p class="text-xs text-stone-400">Nenhuma obra salva nesta coleção.</p>`;
    if (livros.length > 0) {
      listaHtml = '<ul class="space-y-1.5 text-xs">';
      for (const b of livros) {
        listaHtml += `
          <li class="flex items-center justify-between gap-2">
            <span class="truncate">• ${escapeHtml(b.title)}</span>
            <div class="flex items-center gap-2 shrink-0">
              <button type="button" onclick="openBookModal(${b.id})" class="font-bold text-[#4a3723] dark:text-amber-400 hover:underline">Abrir</button>
              <button type="button" onclick="removeFromCollection(${col.id}, ${b.id})" class="text-stone-400 hover:text-red-600 font-bold">✕</button>
            </div>
          </li>`;
      }
      listaHtml += '</ul>';
    }

    html += `
      <div class="collection-card p-4 rounded-xl bg-white dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
        <div class="flex items-center justify-between mb-2">
          <h3 class="font-bold text-sm">📁 ${escapeHtml(col.name)}</h3>
          <span class="text-[10px] px-2 py-0.5 rounded-full bg-[#efe7d8] dark:bg-stone-800 font-semibold">${livros.length} obra(s)</span>
        </div>
        ${listaHtml}
      </div>`;
  }

  grid.innerHTML = html;
}

// Cria uma nova coleção no banco de dados
async function createCollection(event) {
  event.preventDefault();
  const input = document.getElementById('newCollectionInput');
  const nome = input.value.trim();

  if (!nome) {
    showToast('Digite um nome para a coleção.', 'error');
    return;
  }

  try {
    const res = await apiRequest('create_collection', { name: nome });
    input.value = '';
    renderCollections();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Salva o livro aberto na primeira coleção do usuário
async function saveToCollection() {
  const livro = getSelectedBook();
  if (!livro) return;

  const colId = (appState.collections && appState.collections[0]) ? appState.collections[0].id : 0;
  try {
    const res = await apiRequest('add_to_collection', { bookId: livro.id, collectionId: colId });
    if (activeTab === 'colecoes') renderCollections();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Remove um livro de uma coleção
async function removeFromCollection(collectionId, bookId) {
  try {
    const res = await apiRequest('remove_from_collection', { collectionId, bookId });
    renderCollections();
    showToast(res.message, 'info');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}
