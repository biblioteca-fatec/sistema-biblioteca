/**
 * Seção de Gestão de Usuários (Admin): cadastro, filtros, ordenação, paginação e exclusão.
 * Filtro, ordenação e paginação são feitos no MySQL (php/api.php → list_users).
 */

const FILTRO_PADRAO_USUARIOS = {
  level: 'TODOS',
  course: 'TODOS',
  search: '',
  sort: 'name',
  dir: 'asc',
  page: 1,
  perPage: 25,
};

let usuariosFiltro = { ...FILTRO_PADRAO_USUARIOS };
let usuariosPagina = []; // usuários da página atual
let usuariosBuscaTimer = null;

// Busca no servidor a página atual com os filtros escolhidos
async function carregarUsuarios() {
  try {
    const res = await apiRequest('list_users', usuariosFiltro);
    usuariosFiltro.page = res.page;
    usuariosPagina = res.users || [];
    renderUsersTable();
    renderUsersPager(res);
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Lê os controles de filtro e volta para a página 1
function aplicarFiltrosUsuarios() {
  usuariosFiltro.search = document.getElementById('userSearch').value.trim();
  const nivelEl = document.getElementById('userLevelFilter'); // só existe para o Admin
  usuariosFiltro.level = nivelEl ? nivelEl.value : 'TODOS';
  usuariosFiltro.course = document.getElementById('userCourseFilter').value;
  usuariosFiltro.sort = document.getElementById('userSort').value;
  usuariosFiltro.perPage = Number(document.getElementById('userPerPage').value);
  usuariosFiltro.page = 1;
  carregarUsuarios();
}

// Espera o usuário parar de digitar antes de buscar
function buscarUsuariosComAtraso() {
  clearTimeout(usuariosBuscaTimer);
  usuariosBuscaTimer = setTimeout(aplicarFiltrosUsuarios, 300);
}

function sincronizarOrdemUsuarios() {
  document.getElementById('userSort').value = usuariosFiltro.sort;
  document.getElementById('userDirBtn').textContent = usuariosFiltro.dir === 'asc' ? 'A → Z' : 'Z → A';
}

function alternarDirecaoUsuarios() {
  usuariosFiltro.dir = usuariosFiltro.dir === 'asc' ? 'desc' : 'asc';
  usuariosFiltro.page = 1;
  sincronizarOrdemUsuarios();
  carregarUsuarios();
}

// Ordena ao clicar no cabeçalho da coluna
function sortUsers(coluna) {
  if (usuariosFiltro.sort === coluna) {
    usuariosFiltro.dir = usuariosFiltro.dir === 'asc' ? 'desc' : 'asc';
  } else {
    usuariosFiltro.sort = coluna;
    usuariosFiltro.dir = 'asc';
  }
  usuariosFiltro.page = 1;
  sincronizarOrdemUsuarios();
  carregarUsuarios();
}

function limparFiltrosUsuarios() {
  usuariosFiltro = { ...FILTRO_PADRAO_USUARIOS };
  document.getElementById('userSearch').value = '';
  const nivelEl = document.getElementById('userLevelFilter');
  if (nivelEl) nivelEl.value = 'TODOS';
  document.getElementById('userCourseFilter').value = 'TODOS';
  document.getElementById('userPerPage').value = String(FILTRO_PADRAO_USUARIOS.perPage);
  sincronizarOrdemUsuarios();
  carregarUsuarios();
}

function mudarPaginaUsuarios(delta) {
  usuariosFiltro.page = Math.max(1, usuariosFiltro.page + delta);
  carregarUsuarios();
}

function classeNivelUsuario(nivel) {
  if (Number(nivel) === 3) return 'bg-red-100 text-red-900';
  if (Number(nivel) === 2) return 'bg-amber-100 text-amber-900';
  return 'bg-emerald-100 text-emerald-900';
}

function renderUsersTable() {
  const tbody = document.getElementById('usersTableBody');
  if (!tbody) return;

  if (usuariosPagina.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="p-4 text-center text-stone-500">Nenhum usuário encontrado com esses filtros.</td></tr>`;
    return;
  }

  const meuId = Number((appState.currentUser || {}).id);
  const souAdmin = Number(appState.currentRole) === 3; // só o Admin exclui
  let html = '';
  for (const u of usuariosPagina) {
    let acao;
    if (Number(u.id) === meuId) {
      acao = `<span class="text-stone-400">Você</span>`;
    } else if (Number(u.level) === 3) {
      acao = `<span class="text-stone-400" title="Contas de administrador não são excluídas por aqui">Protegido</span>`;
    } else {
      acao = `<button type="button" onclick="excluirUsuario(${Number(u.id)})" class="px-2 py-0.5 rounded bg-red-100 text-red-800 font-bold hover:bg-red-200">Excluir</button>`;
    }

    html += `
      <tr>
        <td class="p-2.5 font-bold">${escapeHtml(u.name)}</td>
        <td class="p-2.5 font-mono">${escapeHtml(u.ra)}</td>
        <td class="p-2.5"><span class="px-2 py-0.5 rounded-full font-bold ${classeNivelUsuario(u.level)}">${escapeHtml(u.roleLabel)}</span></td>
        <td class="p-2.5">${escapeHtml(u.course)}</td>
        <td class="p-2.5">${escapeHtml(u.email)}</td>
        ${souAdmin ? `<td class="p-2.5">${acao}</td>` : ''}
      </tr>`;
  }
  tbody.innerHTML = html;
}

function renderUsersPager(res) {
  const total = Number(res.total || 0);
  const pagina = Number(res.page || 1);
  const paginas = Number(res.pages || 1);
  const porPagina = Number(res.perPage || usuariosFiltro.perPage);

  let info = 'Nenhum resultado.';
  if (total > 0) {
    const inicio = (pagina - 1) * porPagina + 1;
    const fim = inicio + usuariosPagina.length - 1;
    info = `Mostrando ${inicio}–${fim} de ${total} usuário(s).`;
  }
  document.getElementById('userPagerInfo').textContent = info;
  document.getElementById('userPageLabel').textContent = `Página ${pagina} de ${paginas}`;
  document.getElementById('userPrevBtn').disabled = pagina <= 1;
  document.getElementById('userNextBtn').disabled = pagina >= paginas;
}

// Cadastra um usuário (aluno, funcionário ou admin)
async function salvarUsuario(event) {
  event.preventDefault();
  const senha = document.getElementById('userFormSenha').value;
  const senha2 = document.getElementById('userFormSenha2').value;

  if (senha !== senha2) {
    showToast('As senhas não conferem.', 'error');
    return;
  }

  try {
    const res = await apiRequest('create_user', {
      nivel: document.getElementById('userFormNivel').value,
      ra: document.getElementById('userFormRa').value.trim(),
      name: document.getElementById('userFormNome').value.trim(),
      email: document.getElementById('userFormEmail').value.trim(),
      course: document.getElementById('userFormCurso').value,
      password: senha,
      password2: senha2,
    });
    document.getElementById('userCrudForm').reset();
    await carregarUsuarios();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}

// Exclui um aluno ou funcionário
// Exclui um aluno ou funcionário
async function excluirUsuario(id) {
  const alvo = usuariosPagina.find(u => Number(u.id) === Number(id));
  if (!alvo) return;

  const confirmou = await confirmarAcao({
    titulo: 'Excluir usuário?',
    mensagem: `Deseja realmente excluir ${alvo.name} (RA ${alvo.ra})?\n\nAs coleções, avaliações e grifos dessa conta também serão apagados. Esta ação não pode ser desfeita.`,
    textoConfirmar: 'Sim, excluir',
    perigo: true,
  });
  if (!confirmou) return;

  try {
    const res = await apiRequest('delete_user', { id });
    await carregarUsuarios();
    showToast(res.message, 'info');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}