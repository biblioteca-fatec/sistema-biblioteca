/**
 * Tela de login: acesso de aluno/funcionário e auto-cadastro de aluno (via php/api.php).
 */

const TIPOS_ACESSO = {
  aluno: { rotulo: 'RA do aluno', botao: 'Entrar como aluno(a)' },
  funcionario: { rotulo: 'Matrícula do funcionário', botao: 'Entrar como funcionário(a)' },
};

let tipoAcesso = 'aluno';

const viewLogin = document.getElementById('viewLogin');
const viewCadastro = document.getElementById('viewCadastro');
const formEl = document.getElementById('loginForm');
const raEl = document.getElementById('loginRa');
const senhaEl = document.getElementById('loginSenha');
const feedbackEl = document.getElementById('loginFeedback');
const botaoEl = document.getElementById('loginSubmit');
const regFeedbackEl = document.getElementById('registerFeedback');

function mostrarFeedback(el, mensagem, tipo) {
  el.textContent = mensagem;
  el.className = 'text-[11px] font-semibold ' +
    (tipo === 'ok' ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400');
}

function limparFeedback(el) {
  el.className = 'hidden text-[11px] font-semibold';
  el.textContent = '';
}

async function chamarApi(corpo) {
  const resposta = await fetch('php/api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(corpo),
  });
  const dados = await resposta.json().catch(() => ({}));
  if (!resposta.ok || !dados.ok) {
    throw new Error(dados.message || 'Erro ao processar solicitação.');
  }
  return dados;
}

// ---------- Alternar entre login e cadastro ----------
function mostrarVisao(nome) {
  viewLogin.classList.toggle('hidden', nome !== 'login');
  viewCadastro.classList.toggle('hidden', nome !== 'cadastro');
  if (nome === 'login') raEl.focus();
  else document.getElementById('regRa').focus();
}

// ---------- Login ----------
function selecionarTipo(tipo) {
  tipoAcesso = tipo;
  document.querySelectorAll('.login-tab').forEach(aba => {
    const ativa = aba.dataset.tipo === tipo;
    aba.classList.toggle('is-active', ativa);
    aba.setAttribute('aria-selected', String(ativa));
  });
  document.getElementById('loginRaLabel').textContent = TIPOS_ACESSO[tipo].rotulo;
  botaoEl.textContent = TIPOS_ACESSO[tipo].botao;
  senhaEl.value = '';
  limparFeedback(feedbackEl);
  raEl.focus();
}

formEl.addEventListener('submit', async (event) => {
  event.preventDefault();
  const ra = raEl.value.trim();
  const password = senhaEl.value;

  if (!ra || !password) {
    mostrarFeedback(feedbackEl, 'Informe o ' + (tipoAcesso === 'aluno' ? 'RA' : 'número de matrícula') + ' e a senha.', 'erro');
    return;
  }

  botaoEl.disabled = true;
  limparFeedback(feedbackEl);
  try {
    const res = await chamarApi({ action: 'login', tipo: tipoAcesso, ra, password });
    mostrarFeedback(feedbackEl, res.message, 'ok');
    window.location.href = res.redirect || 'index.php';
  } catch (erro) {
    mostrarFeedback(feedbackEl, erro.message, 'erro');
    senhaEl.value = '';
    senhaEl.focus();
    botaoEl.disabled = false;
  }
});

document.querySelectorAll('.login-tab').forEach(aba => {
  aba.addEventListener('click', () => selecionarTipo(aba.dataset.tipo));
});

document.getElementById('recoverBtn').addEventListener('click', async () => {
  try {
    const res = await chamarApi({ action: 'recover_password', ra: raEl.value.trim() });
    mostrarFeedback(feedbackEl, res.message, 'ok');
  } catch (erro) {
    mostrarFeedback(feedbackEl, erro.message, 'erro');
  }
});

// ---------- Auto-cadastro de aluno ----------
document.getElementById('registerForm').addEventListener('submit', async (event) => {
  event.preventDefault();
  const botao = document.getElementById('registerSubmit');
  const ra = document.getElementById('regRa').value.trim();
  const senha = document.getElementById('regSenha').value;
  const senha2 = document.getElementById('regSenha2').value;

  if (senha !== senha2) {
    mostrarFeedback(regFeedbackEl, 'As senhas não conferem.', 'erro');
    return;
  }

  botao.disabled = true;
  limparFeedback(regFeedbackEl);
  try {
    const res = await chamarApi({
      action: 'register_student',
      ra,
      name: document.getElementById('regNome').value.trim(),
      email: document.getElementById('regEmail').value.trim(),
      course: document.getElementById('regCurso').value,
      password: senha,
      password2: senha2,
    });
    document.getElementById('registerForm').reset();
    mostrarVisao('login');
    selecionarTipo('aluno');
    raEl.value = ra;
    senhaEl.focus();
    mostrarFeedback(feedbackEl, res.message + ' Entre com seu RA e sua senha.', 'ok');
  } catch (erro) {
    mostrarFeedback(regFeedbackEl, erro.message, 'erro');
  } finally {
    botao.disabled = false;
  }
});

document.getElementById('goCadastroBtn').addEventListener('click', () => mostrarVisao('cadastro'));
document.getElementById('goLoginBtn').addEventListener('click', () => mostrarVisao('login'));

raEl.focus();
