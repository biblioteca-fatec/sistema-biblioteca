/**
 * Confirmação de senha antes de qualquer ação que altera o banco de dados.
 * Evita que alguém use um computador deixado logado. O servidor (php/api.php)
 * também confere a senha: este arquivo só cuida da janela de pedido.
 */

// Ações da API que gravam/alteram/excluem dados (mesma lista do api.php)
const ACOES_COM_SENHA = {
  save_book: 'salvar a obra',
  remove_cover: 'remover a capa',
  delete_book: 'excluir a obra do acervo',
  reserve_book: 'reservar o exemplar',
  renew_loan: 'renovar o empréstimo',
  return_loan: 'registrar a devolução',
  create_collection: 'criar a coleção',
  add_to_collection: 'salvar na coleção',
  remove_from_collection: 'remover da coleção',
  rename_collection: 'renomear a coleção',
  delete_collection: 'excluir a coleção',
  add_review: 'publicar a avaliação',
  add_highlight: 'salvar o grifo',
  submit_support: 'enviar o chamado',
  create_user: 'cadastrar o usuário',
  delete_user: 'excluir o usuário',
  approve_reservation: 'aprovar a solicitação de empréstimo',
  request_renewal: 'solicitar a renovação do empréstimo',
};

function acaoPedeSenha(action) {
  return Object.prototype.hasOwnProperty.call(ACOES_COM_SENHA, action);
}

function openCollectionPicker(collections, bookId, onSelect) {
  const overlay = document.createElement('div');
  overlay.id = 'collectionPickerModal';
  overlay.className = 'fixed inset-0 z-[80] bg-black/70 backdrop-blur-sm flex items-center justify-center p-4';
  overlay.setAttribute('role', 'dialog');
  overlay.setAttribute('aria-modal', 'true');
  overlay.setAttribute('aria-labelledby', 'collectionPickerTitle');
  overlay.innerHTML = `
    <div class="w-full max-w-md bg-[#fbf8f2] dark:bg-[#1b1815] text-[#2c251e] dark:text-stone-100 rounded-2xl border border-[#d6c7ae] dark:border-stone-700 shadow-2xl p-5 space-y-3 text-xs">
      <h3 id="collectionPickerTitle" class="text-base font-bold">Escolha uma coleção</h3>
      <p class="text-stone-500 dark:text-stone-400">Selecione onde deseja salvar esta obra.</p>
      <div data-collection-list class="max-h-64 overflow-y-auto space-y-2"></div>
      <div class="flex justify-end pt-1">
        <button type="button" data-close-collection-picker class="px-3.5 py-2 rounded-lg bg-stone-200 dark:bg-stone-800 font-semibold hover:opacity-90 transition">Fechar</button>
      </div>
    </div>`;

  const list = overlay.querySelector('[data-collection-list]');
  const disponiveis = (Array.isArray(collections) ? collections : [])
    .filter(colecao => colecao && Number(colecao.id) > 0 && typeof colecao.name === 'string');

  if (disponiveis.length === 0) {
    const vazio = document.createElement('p');
    vazio.className = 'py-3 text-stone-500 dark:text-stone-400';
    vazio.textContent = 'Você ainda não criou nenhuma coleção. Crie uma na aba Coleções.';
    list.appendChild(vazio);
  } else {
    for (const colecao of disponiveis) {
      const jaSalva = Array.isArray(colecao.ids) && colecao.ids.some(id => Number(id) === Number(bookId));
      const botao = document.createElement('button');
      botao.type = 'button';
      botao.disabled = jaSalva;
      botao.className = 'w-full text-left px-3.5 py-2.5 rounded-xl border border-[#dfd5c3] dark:border-stone-700 bg-white dark:bg-stone-900 font-semibold hover:border-[#4a3723] dark:hover:border-amber-400 transition disabled:opacity-60 disabled:cursor-not-allowed';
      botao.textContent = jaSalva ? `${colecao.name} • Obra já salva` : colecao.name;
      botao.addEventListener('click', () => {
        fechar();
        onSelect(Number(colecao.id));
      });
      list.appendChild(botao);
    }
  }

  function fechar() {
    document.removeEventListener('keydown', aoApertarTecla, true);
    overlay.remove();
  }

  function aoApertarTecla(event) {
    if (event.key === 'Escape') {
      event.stopImmediatePropagation();
      event.preventDefault();
      fechar();
    }
  }

  overlay.querySelector('[data-close-collection-picker]').addEventListener('click', fechar);
  overlay.addEventListener('mousedown', event => {
    if (event.target === overlay) fechar();
  });
  document.addEventListener('keydown', aoApertarTecla, true);
  document.body.appendChild(overlay);
  const primeiraOpcao = list.querySelector('button:not(:disabled)');
  (primeiraOpcao || overlay.querySelector('[data-close-collection-picker]')).focus();
}

// Abre a janela e devolve a senha digitada (ou null se o usuário cancelar)
function pedirSenhaConfirmacao(action) {
  return new Promise(resolve => {
    const overlay = document.createElement('div');
    overlay.className = 'fixed inset-0 z-[90] bg-black/70 backdrop-blur-sm flex items-center justify-center p-4';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'confirmaSenhaTitulo');

    overlay.innerHTML = `
      <form class="w-full max-w-sm bg-[#fbf8f2] dark:bg-[#1b1815] text-[#2c251e] dark:text-stone-100 rounded-2xl border border-[#d6c7ae] dark:border-stone-700 shadow-2xl p-5 space-y-3 text-xs">
        <h3 id="confirmaSenhaTitulo" class="text-base font-bold">🔒 Confirme sua senha</h3>
        <p class="text-stone-500 dark:text-stone-400"></p>
        <input type="password" required autocomplete="current-password" maxlength="128" aria-label="Sua senha"
          class="w-full p-2.5 rounded-lg border border-[#dfd5c3] bg-white dark:bg-stone-800 dark:border-stone-700" />
        <div class="flex justify-end gap-2 pt-1">
          <button type="button" data-cancelar class="px-3.5 py-2 rounded-lg bg-stone-200 dark:bg-stone-800 font-semibold hover:opacity-90 transition">Cancelar</button>
          <button type="submit" class="px-4 py-2 rounded-lg bg-[#4a3723] text-white font-bold hover:opacity-90 transition">Confirmar</button>
        </div>
      </form>`;

    // textContent (e não innerHTML) para o texto da ação
    overlay.querySelector('p').textContent =
      'Por segurança, digite a senha da sua conta para ' + (ACOES_COM_SENHA[action] || 'continuar') + '.';

    const form = overlay.querySelector('form');
    const input = overlay.querySelector('input');

    function fechar(valor) {
      document.removeEventListener('keydown', aoApertarTecla, true);
      overlay.remove();
      resolve(valor);
    }

    // Captura o ESC antes dos outros fechamentos de modal da página
    function aoApertarTecla(e) {
      if (e.key === 'Escape') {
        e.stopImmediatePropagation();
        e.preventDefault();
        fechar(null);
      }
    }

    form.addEventListener('submit', e => {
      e.preventDefault();
      if (input.value === '') return;
      fechar(input.value);
    });
    overlay.querySelector('[data-cancelar]').addEventListener('click', () => fechar(null));
    overlay.addEventListener('mousedown', e => {
      if (e.target === overlay) fechar(null);
    });
    document.addEventListener('keydown', aoApertarTecla, true);

    document.body.appendChild(overlay);
    input.focus();
  });
}

// Pop-up de pergunta "Deseja mesmo...?" (substitui o confirm() do navegador).
// Devolve true se o usuário confirmar e false se cancelar.
function confirmarAcao({ titulo = 'Tem certeza?', mensagem = '', textoConfirmar = 'Confirmar', perigo = false } = {}) {
  return new Promise(resolve => {
    const overlay = document.createElement('div');
    overlay.className = 'fixed inset-0 z-[85] bg-black/70 backdrop-blur-sm flex items-center justify-center p-4';
    overlay.setAttribute('role', 'alertdialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'confirmarAcaoTitulo');

    const corBotao = perigo ? 'bg-[#b21e23] hover:bg-red-800' : 'bg-[#4a3723] hover:opacity-90';
    overlay.innerHTML = `
      <div class="w-full max-w-sm bg-[#fbf8f2] dark:bg-[#1b1815] text-[#2c251e] dark:text-stone-100 rounded-2xl border border-[#d6c7ae] dark:border-stone-700 shadow-2xl p-5 space-y-3 text-xs">
        <h3 id="confirmarAcaoTitulo" class="text-base font-bold"></h3>
        <p class="whitespace-pre-line text-stone-600 dark:text-stone-300"></p>
        <div class="flex justify-end gap-2 pt-1">
          <button type="button" data-cancelar class="px-3.5 py-2 rounded-lg bg-stone-200 dark:bg-stone-800 font-semibold hover:opacity-90 transition">Cancelar</button>
          <button type="button" data-confirmar class="px-4 py-2 rounded-lg text-white font-bold transition ${corBotao}"></button>
        </div>
      </div>`;

    // textContent: o texto (título do livro, nome do aluno) nunca vira HTML
    overlay.querySelector('h3').textContent = (perigo ? '⚠️ ' : '') + titulo;
    overlay.querySelector('p').textContent = mensagem;
    overlay.querySelector('[data-confirmar]').textContent = textoConfirmar;

    function fechar(valor) {
      document.removeEventListener('keydown', aoApertarTecla, true);
      overlay.remove();
      resolve(valor);
    }
    function aoApertarTecla(e) {
      if (e.key === 'Escape') {
        e.stopImmediatePropagation();
        e.preventDefault();
        fechar(false);
      }
    }

    overlay.querySelector('[data-confirmar]').addEventListener('click', () => fechar(true));
    overlay.querySelector('[data-cancelar]').addEventListener('click', () => fechar(false));
    overlay.addEventListener('mousedown', e => {
      if (e.target === overlay) fechar(false);
    });
    document.addEventListener('keydown', aoApertarTecla, true);

    document.body.appendChild(overlay);
    overlay.querySelector('[data-cancelar]').focus(); // foco no "Cancelar": evita excluir sem querer com Enter
  });
}

// Pop-up de sucesso (fecha sozinho em ~2,5s, ou ao clicar / apertar Esc / Enter)
function mostrarPopupSucesso(mensagem) {
  const antigo = document.getElementById('popupSucesso');
  if (antigo) antigo.remove();

  if (!document.getElementById('popupSucessoEstilo')) {
    const estilo = document.createElement('style');
    estilo.id = 'popupSucessoEstilo';
    estilo.textContent = `
      @keyframes popupSucessoEntra { from { opacity: 0; transform: scale(0.9) translateY(6px); } to { opacity: 1; transform: scale(1) translateY(0); } }
      @keyframes popupSucessoCheck { from { stroke-dashoffset: 30; } to { stroke-dashoffset: 0; } }
      #popupSucesso .popup-card { animation: popupSucessoEntra 0.18s ease-out; }
      #popupSucesso .popup-check { stroke-dasharray: 30; animation: popupSucessoCheck 0.4s ease-out 0.1s both; }
      @media (prefers-reduced-motion: reduce) {
        #popupSucesso .popup-card, #popupSucesso .popup-check { animation: none; }
      }`;
    document.head.appendChild(estilo);
  }

  const overlay = document.createElement('div');
  overlay.id = 'popupSucesso';
  overlay.className = 'fixed inset-0 z-[95] bg-black/50 backdrop-blur-sm flex items-center justify-center p-4';
  overlay.setAttribute('role', 'alertdialog');
  overlay.setAttribute('aria-modal', 'true');
  overlay.setAttribute('aria-labelledby', 'popupSucessoTitulo');
  overlay.innerHTML = `
    <div class="popup-card w-full max-w-xs bg-[#fbf8f2] dark:bg-[#1b1815] text-[#2c251e] dark:text-stone-100 rounded-2xl border border-[#d6c7ae] dark:border-stone-700 shadow-2xl p-6 text-center space-y-3">
      <div class="mx-auto w-14 h-14 rounded-full bg-emerald-600 flex items-center justify-center">
        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true">
          <path class="popup-check" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
      </div>
      <h3 id="popupSucessoTitulo" class="text-base font-bold">Sucesso!</h3>
      <p class="text-xs text-stone-600 dark:text-stone-300"></p>
      <button type="button" class="px-5 py-2 rounded-lg bg-emerald-700 text-white text-xs font-bold hover:bg-emerald-800 transition">OK</button>
    </div>`;
  overlay.querySelector('p').textContent = mensagem || 'Ação concluída com sucesso.';

  let timer = null;
  function fechar() {
    clearTimeout(timer);
    document.removeEventListener('keydown', aoApertarTecla, true);
    overlay.remove();
  }
  function aoApertarTecla(e) {
    if (e.key === 'Escape' || e.key === 'Enter') {
      e.stopImmediatePropagation();
      e.preventDefault();
      fechar();
    }
  }

  overlay.addEventListener('click', fechar);
  document.addEventListener('keydown', aoApertarTecla, true);
  document.body.appendChild(overlay);
  overlay.querySelector('button').focus();
  timer = setTimeout(fechar, 2500);
}

// Se a ação exige senha, pede e anexa em `payload` (JSON ou FormData). Lança erro se cancelar.
async function anexarSenhaConfirmacao(action, payload) {
  if (!acaoPedeSenha(action)) return payload;

  const senha = await pedirSenhaConfirmacao(action);
  if (senha === null) {
    throw new Error('Ação cancelada: a senha não foi confirmada.');
  }

  if (payload instanceof FormData) {
    payload.append('confirm_password', senha);
    return payload;
  }
  return { ...payload, confirm_password: senha };
}
