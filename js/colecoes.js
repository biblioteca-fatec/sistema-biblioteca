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
              <a href="obra.php?id=${b.id}" class="font-bold text-[#4a3723] dark:text-amber-400 hover:underline">Abrir</a>
              <button type="button" onclick="removeFromCollection(${col.id}, ${b.id})" class="text-stone-400 hover:text-red-600 font-bold">✕</button>
            </div>
          </li>`;
      }
      listaHtml += '</ul>';
    }

    html += `
      <div class="collection-card p-4 rounded-xl bg-white dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
          <div class="flex items-center gap-2 min-w-0">
            <h3 class="font-bold text-sm truncate">📁 ${escapeHtml(col.name)}</h3>
            <span class="shrink-0 text-[10px] px-2 py-0.5 rounded-full bg-[#efe7d8] dark:bg-stone-800 font-semibold">${livros.length} obra(s)</span>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-collection-action="rename" data-collection-id="${Number(col.id)}" data-collection-name="${escapeHtml(col.name)}" class="text-[11px] font-semibold text-[#4a3723] dark:text-amber-300 hover:underline">Renomear</button>
            <button type="button" data-collection-action="delete" data-collection-id="${Number(col.id)}" data-collection-name="${escapeHtml(col.name)}" class="text-[11px] font-semibold text-red-700 dark:text-red-300 hover:underline">Excluir</button>
          </div>
        </div>
        ${listaHtml}
      </div>`;
  }

  grid.innerHTML = html;
  grid.querySelectorAll('[data-collection-action]').forEach(botao => {
    botao.addEventListener('click', () => {
      const id = Number(botao.dataset.collectionId);
      const nome = botao.dataset.collectionName || '';
      if (botao.dataset.collectionAction === 'rename') {
        renameCollection(id, nome);
      } else if (botao.dataset.collectionAction === 'delete') {
        deleteCollection(id, nome);
      }
    });
  });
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

function pedirNovoNomeColecao(nomeAtual) {
  return new Promise(resolve => {
    const overlay = document.createElement('div');
    overlay.className = 'fixed inset-0 z-[80] bg-black/70 backdrop-blur-sm flex items-center justify-center p-4';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'renameCollectionTitle');
    overlay.innerHTML = `
      <form class="w-full max-w-sm bg-[#fbf8f2] dark:bg-[#1b1815] text-[#2c251e] dark:text-stone-100 rounded-2xl border border-[#d6c7ae] dark:border-stone-700 shadow-2xl p-5 space-y-3 text-xs">
        <h3 id="renameCollectionTitle" class="text-base font-bold">Renomear coleção</h3>
        <label for="renameCollectionInput" class="font-semibold block">Novo nome</label>
        <input id="renameCollectionInput" type="text" required maxlength="100" class="w-full p-2.5 rounded-lg border border-[#dfd5c3] bg-white dark:bg-stone-800 dark:border-stone-700" />
        <div class="flex justify-end gap-2 pt-1">
          <button type="button" data-cancel class="px-3.5 py-2 rounded-lg bg-stone-200 dark:bg-stone-800 font-semibold hover:opacity-90 transition">Cancelar</button>
          <button type="submit" class="px-4 py-2 rounded-lg bg-[#4a3723] text-white font-bold hover:opacity-90 transition">Salvar nome</button>
        </div>
      </form>`;

    const form = overlay.querySelector('form');
    const input = overlay.querySelector('input');
    input.value = nomeAtual;

    function fechar(valor) {
      document.removeEventListener('keydown', aoApertarTecla, true);
      overlay.remove();
      resolve(valor);
    }

    function aoApertarTecla(event) {
      if (event.key === 'Escape') {
        event.stopImmediatePropagation();
        event.preventDefault();
        fechar(null);
      }
    }

    form.addEventListener('submit', event => {
      event.preventDefault();
      fechar(input.value.trim());
    });
    overlay.querySelector('[data-cancel]').addEventListener('click', () => fechar(null));
    overlay.addEventListener('mousedown', event => {
      if (event.target === overlay) fechar(null);
    });
    document.addEventListener('keydown', aoApertarTecla, true);
    document.body.appendChild(overlay);
    input.focus();
    input.select();
  });
}

async function renameCollection(collectionId, currentName) {
  const name = await pedirNovoNomeColecao(currentName);
  if (name === null) return;
  if (!name) {
    showToast('Informe um nome para a coleção.', 'error');
    return;
  }
  if (name === currentName) return;

  try {
    const res = await apiRequest('rename_collection', { collectionId, name });
    renderCollections();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

async function deleteCollection(collectionId, name) {
  const confirmado = await confirmarAcao({
    titulo: 'Excluir coleção?',
    mensagem: `A coleção "${name}" e todas as obras salvas nela serão excluídas.`,
    textoConfirmar: 'Excluir',
    perigo: true,
  });
  if (!confirmado) return;

  try {
    const res = await apiRequest('delete_collection', { collectionId });
    renderCollections();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}
