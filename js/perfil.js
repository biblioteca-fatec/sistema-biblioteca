/**
 * Seção Meu Perfil: exibe os dados do usuário logado e troca a senha.
 */

// Preenche os dados do perfil com o usuário da sessão
function renderProfile() {
  const user = appState.currentUser || {};
  document.getElementById('perfilNome').textContent = user.name || '';
  document.getElementById('perfilRa').textContent = user.ra || '';
  document.getElementById('perfilNivel').textContent = user.roleLabel || '';
  document.getElementById('perfilCurso').textContent = user.course || '';
  document.getElementById('perfilEmail').textContent = user.email || '';
}

// Envia a troca de senha para o PHP
async function submitChangePassword(event) {
  event.preventDefault();
  const atual = document.getElementById('perfilSenhaAtual').value;
  const nova = document.getElementById('perfilSenhaNova').value;
  const nova2 = document.getElementById('perfilSenhaNova2').value;

  if (nova !== nova2) {
    showToast('A confirmação não confere com a nova senha.', 'error');
    return;
  }

  try {
    const res = await apiRequest('change_password', {
      currentPassword: atual,
      newPassword: nova,
      newPassword2: nova2,
    });
    document.getElementById('passwordForm').reset();
    showToast(res.message, 'success');
  } catch (erro) {
    showToast(erro.message, 'error');
  }
}
