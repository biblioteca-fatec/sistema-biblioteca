/**
 * Modais: Login Institucional e Widget VLibras.
 */

function handleBackdropClick(event, modalId, fecharFn) {
  if (event.target && event.target.id === modalId) {
    fecharFn();
  }
}

function toggleLibrasWidget() {
  document.getElementById('vlibrasWidget').classList.toggle('hidden');
}

function openAuthModal() {
  closeAllPopovers();
  document.getElementById('authFeedback').classList.add('hidden');
  document.getElementById('authModal').classList.remove('hidden');
}

function closeAuthModal() {
  document.getElementById('authModal').classList.add('hidden');
}

async function submitAuthLogin(event) {
  event.preventDefault();
  const ra = document.getElementById('authRaInput').value.trim();
  const password = document.getElementById('authPassInput').value;
  const feedback = document.getElementById('authFeedback');

  try {
    const res = await apiRequest('login', { ra, password });
    closeAuthModal();
    if (Number(appState.currentRole) === 1 && activeTab === 'gestao') {
      switchTab('estantes');
    } else if (activeTab === 'gestao') {
      renderReportTable();
    }
    renderShelf();
    showToast(res.message, 'success');
  } catch (erro) {
    feedback.textContent = erro.message;
    feedback.className = 'text-[11px] font-semibold text-red-600';
  }
}

async function recoverPassword() {
  const ra = document.getElementById('authRaInput').value.trim();
  const feedback = document.getElementById('authFeedback');
  try {
    const res = await apiRequest('recover_password', { ra });
    feedback.textContent = res.message;
    feedback.className = 'text-[11px] font-semibold text-emerald-700 dark:text-emerald-400';
  } catch (erro) {
    feedback.textContent = erro.message;
    feedback.className = 'text-[11px] font-semibold text-red-600';
  }
}
