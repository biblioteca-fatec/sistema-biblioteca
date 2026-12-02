<?php
/**
 * API em PHP procedural: recebe ações do JavaScript, altera o MySQL e devolve JSON.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/usuarios.php';

header('Content-Type: application/json; charset=utf-8');

// Envia a resposta em JSON e encerra o script
function responderJson($ok, $mensagem = '', $extra = [], $statusHttp = 200)
{
    http_response_code($statusHttp);
    echo json_encode(
        array_merge(['ok' => $ok, 'message' => $mensagem], $extra),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

// Apaga do disco apenas capas enviadas pelo formulário (uploads/covers/)
function apagarCapaEnviada($caminho)
{
    if ($caminho && str_starts_with($caminho, PASTA_CAPAS_WEB)) {
        $arquivo = PASTA_CAPAS_FISICA . basename($caminho);
        if (is_file($arquivo)) {
            @unlink($arquivo);
        }
    }
}

$estado = getAppState();
if (!$estado['dbConnected']) {
    responderJson(false, 'Erro ao conectar ao banco: ' . $estado['dbError'], [], 500);
}

// Lê os dados enviados via formulário (FormData) ou JSON
$dados = !empty($_POST) ? $_POST : (json_decode(file_get_contents('php://input'), true) ?: []);
$acao  = $dados['action'] ?? ($_GET['action'] ?? '');

// Somente estas ações funcionam sem estar autenticado
$acoesPublicas = ['login', 'logout', 'recover_password'];
$autenticado   = !empty($estado['authenticated']);

if (!$autenticado && !in_array($acao, $acoesPublicas, true)) {
    responderJson(false, 'Sessão expirada. Faça login novamente.', ['redirect' => 'login.php'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $acao === 'state') {
    responderJson(true, '', ['state' => getPublicClientState($estado)]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(false, 'Método HTTP não permitido.', [], 405);
}

$nivelAtual   = (int) ($estado['currentRole'] ?? 0);
$usuarioAtual = $autenticado ? getCurrentUser($estado) : [];
$usuarioId    = (int) ($usuarioAtual['id'] ?? 0);

// Ações que alteram o banco: exigem a senha do usuário logado (protege PC deixado aberto)
$acoesComSenha = [
    'save_book', 'remove_cover', 'delete_book',
    'reserve_book', 'renew_loan', 'return_loan',
    'create_collection', 'add_to_collection', 'remove_from_collection',
    'add_review', 'add_highlight', 'submit_support',
    'create_user', 'delete_user',
];

if (in_array($acao, $acoesComSenha, true)) {
    $agora = time();
    if (($_SESSION['confirma_bloqueado_ate'] ?? 0) > $agora) {
        $restante = $_SESSION['confirma_bloqueado_ate'] - $agora;
        responderJson(false, "Muitas tentativas. Aguarde $restante segundo(s).", [], 429);
    }

    $senhaConfirma = is_string($dados['confirm_password'] ?? null) ? $dados['confirm_password'] : '';
    if ($senhaConfirma === '') {
        responderJson(false, 'Confirme sua senha para continuar.', ['needPassword' => true], 403);
    }

    if (!verifySaltedPassword($senhaConfirma, $usuarioAtual)) {
        $_SESSION['confirma_falhas'] = ($_SESSION['confirma_falhas'] ?? 0) + 1;
        if ($_SESSION['confirma_falhas'] >= 5) {
            $_SESSION['confirma_bloqueado_ate'] = $agora + 60;
            $_SESSION['confirma_falhas'] = 0;
        }
        responderJson(false, 'Senha incorreta. A ação não foi executada.', [], 403);
    }

    unset($_SESSION['confirma_falhas'], $_SESSION['confirma_bloqueado_ate']);
}

switch ($acao) {

    // 1. Login separado por tipo de acesso: aluno ou funcionário
    case 'login':
        $tipo  = $dados['tipo'] ?? '';
        $ra    = trim($dados['ra'] ?? '');
        $senha = $dados['password'] ?? '';

        if (!in_array($tipo, ['aluno', 'funcionario'], true)) {
            responderJson(false, 'Tipo de acesso inválido.', [], 400);
        }
        if ($ra === '' || $senha === '') {
            responderJson(false, 'Informe o RA/Matrícula e a senha.', [], 400);
        }

        // Proteção simples contra força bruta: 5 erros bloqueiam a sessão por 60 segundos
        $agora = time();
        if (($_SESSION['login_bloqueado_ate'] ?? 0) > $agora) {
            $restante = $_SESSION['login_bloqueado_ate'] - $agora;
            responderJson(false, "Muitas tentativas. Aguarde $restante segundo(s) e tente novamente.", [], 429);
        }

        // A única diferença entre os dois acessos é ONDE o RA é procurado na tabela.
        // Os dois SQLs são fixos; o dado digitado entra apenas pelo parâmetro (?).
        if ($tipo === 'aluno') {
            $sql = "SELECT * FROM usuarios WHERE LOWER(ra) = LOWER(?) AND nivel = 'Aluno' LIMIT 1";
        } else {
            $sql = "SELECT * FROM usuarios WHERE LOWER(ra) = LOWER(?) AND nivel IN ('Bibliotecario', 'Admin') LIMIT 1";
        }

        $stmt = mysqli_prepare($con, $sql);
        if (!$stmt) {
            responderJson(false, 'Não foi possível processar o login agora.', [], 500);
        }
        mysqli_stmt_bind_param($stmt, "s", $ra);
        mysqli_stmt_execute($stmt);
        $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        $usuario = $linha ? formatarUsuario($linha) : null;
        if ($usuario) {
            $senhaOk = verifySaltedPassword($senha, $usuario);
        } else {
            hash('sha256', 'salt_falso' . $senha); // gasta o mesmo tempo quando o RA não existe
            $senhaOk = false;
        }

        if (!$senhaOk) {
            $_SESSION['login_falhas'] = ($_SESSION['login_falhas'] ?? 0) + 1;
            if ($_SESSION['login_falhas'] >= 5) {
                $_SESSION['login_bloqueado_ate'] = $agora + 60;
                $_SESSION['login_falhas'] = 0;
            }
            // Mesma mensagem para RA inexistente, senha errada ou tipo de acesso errado
            responderJson(false, 'RA/Matrícula ou senha inválidos.', [], 401);
        }

        session_regenerate_id(true);
        unset($_SESSION['login_falhas'], $_SESSION['login_bloqueado_ate']);
        $_SESSION['currentRole']   = $usuario['role'];
        $_SESSION['currentUserId'] = $usuario['id'];
        responderJson(true, 'Bem-vindo(a), ' . $usuario['name'] . '!', ['redirect' => 'index.php']);

    // 2. Logout: destrói a sessão inteira
    case 'logout':
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        responderJson(true, 'Sessão encerrada.', ['redirect' => 'login.php']);

    // 3. Recuperar senha (resposta igual exista ou não o RA, para não revelar e-mails)
    case 'recover_password':
        responderJson(true, 'Se o RA/Matrícula estiver cadastrado, enviaremos as instruções ao e-mail institucional.');

    // 4. Cadastrar ou editar livro (Nível 2 e 3)
    case 'save_book':
        if ($nivelAtual < 2) {
            responderJson(false, 'Acesso restrito a Bibliotecário ou Admin.', [], 403);
        }

        $id        = (int) ($dados['id'] ?? 0);
        $titulo    = trim($dados['title'] ?? '');
        $autor     = trim($dados['author'] ?? '');
        $categoria = trim($dados['category'] ?? 'Programação & Web');
        $curso     = trim($dados['course'] ?? 'ADS');
        $formato   = trim($dados['format'] ?? 'PDF');
        $estoque   = max(0, (int) ($dados['stock'] ?? 0));
        $sinopse   = trim($dados['synopsis'] ?? '');
        $pdfUrl    = trim($dados['pdfUrl'] ?? '');
        if ($pdfUrl !== '') {
            $partesUrl = parse_url($pdfUrl);
            if (strlen($pdfUrl) > 2048 || filter_var($pdfUrl, FILTER_VALIDATE_URL) === false
                || !in_array(strtolower($partesUrl['scheme'] ?? ''), ['http', 'https'], true)) {
                responderJson(false, 'Informe um link de PDF válido começando com http:// ou https://.', [], 400);
            }
        }
        $pdfUrl = $pdfUrl !== '' ? $pdfUrl : null;

        if ($titulo === '' || $autor === '') {
            responderJson(false, 'Título e autor são obrigatórios.', [], 400);
        }

        // Upload opcional de imagem de capa
        $novaCapa = null;
        if (isset($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                responderJson(false, 'Formato inválido. Use JPG, PNG, WEBP ou GIF.', [], 400);
            }
            if (!is_dir(PASTA_CAPAS_FISICA)) {
                mkdir(PASTA_CAPAS_FISICA, 0775, true);
            }
            $nomeArquivo = 'capa_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['cover']['tmp_name'], PASTA_CAPAS_FISICA . $nomeArquivo)) {
                $novaCapa = PASTA_CAPAS_WEB . $nomeArquivo;
            }
        }

        if ($id > 0) {
            // Edição de livro existente
            $stmtBusca = mysqli_prepare($con, "SELECT imagem_capa, sinopse FROM livros WHERE id = ?");
            mysqli_stmt_bind_param($stmtBusca, "i", $id);
            mysqli_stmt_execute($stmtBusca);
            $atual = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtBusca));
            mysqli_stmt_close($stmtBusca);

            if (!$atual) {
                responderJson(false, 'Obra não encontrada.', [], 404);
            }

            $capaFinal = $novaCapa ?? $atual['imagem_capa'];
            if ($novaCapa && $atual['imagem_capa']) {
                apagarCapaEnviada($atual['imagem_capa']);
            }
            if ($sinopse === '') {
                $sinopse = $atual['sinopse'];
            }

            $stmt = mysqli_prepare($con, "UPDATE livros SET titulo=?, autor=?, categoria=?, curso=?, formato=?, estoque=?, sinopse=?, imagem_capa=?, pdf_url=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "sssssisssi", $titulo, $autor, $categoria, $curso, $formato, $estoque, $sinopse, $capaFinal, $pdfUrl, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            // Cadastro de livro novo
            if ($sinopse === '') {
                $sinopse = 'Obra cadastrada no acervo da Fatec Araraquara.';
            }
            $cores = ['bg-[#2b579a]', 'bg-[#0d7a6f]', 'bg-[#9e2622]', 'bg-[#0e7c47]', 'bg-[#4a3723]', 'bg-[#5b21b6]'];
            $cor   = $cores[array_rand($cores)];
            $pt    = "1. Visão Geral da Obra: $sinopse\n\nMaterial catalogado na Biblioteca Digital Fatec Araraquara.";
            $en    = "1. Book Overview: $sinopse\n\nMaterial cataloged in the Fatec Araraquara Digital Library.";

            $stmt = mysqli_prepare($con, "INSERT INTO livros (titulo, autor, categoria, curso, formato, estoque, cor_capa, imagem_capa, sinopse, trecho_pt, trecho_en, pdf_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssssissssss", $titulo, $autor, $categoria, $curso, $formato, $estoque, $cor, $novaCapa, $sinopse, $pt, $en, $pdfUrl);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Obra salva com sucesso!', ['state' => getPublicClientState($novoEstado)]);

    // 5. Remover capa de um livro
    case 'remove_cover':
        if ($nivelAtual < 2) {
            responderJson(false, 'Permissão negada.', [], 403);
        }
        $id = (int) ($dados['id'] ?? 0);

        $stmt = mysqli_prepare($con, "SELECT imagem_capa FROM livros WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($linha) {
            apagarCapaEnviada($linha['imagem_capa']);
        }

        $stmtUpd = mysqli_prepare($con, "UPDATE livros SET imagem_capa = NULL WHERE id = ?");
        mysqli_stmt_bind_param($stmtUpd, "i", $id);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $novoEstado = getAppState();
        responderJson(true, 'Capa removida com sucesso.', ['state' => getPublicClientState($novoEstado)]);

    // 6. Excluir livro do acervo
    case 'delete_book':
        if ($nivelAtual < 2) {
            responderJson(false, 'Permissão negada.', [], 403);
        }
        $id = (int) ($dados['id'] ?? 0);

        $stmt = mysqli_prepare($con, "SELECT imagem_capa FROM livros WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        // Remove registros vinculados antes de excluir o livro
        foreach (['colecoes', 'avaliacoes', 'grifos', 'emprestimos'] as $tabela) {
            $stmtFilho = mysqli_prepare($con, "DELETE FROM $tabela WHERE livro_id = ?");
            mysqli_stmt_bind_param($stmtFilho, "i", $id);
            mysqli_stmt_execute($stmtFilho);
            mysqli_stmt_close($stmtFilho);
        }

        $stmtDel = mysqli_prepare($con, "DELETE FROM livros WHERE id = ?");
        mysqli_stmt_bind_param($stmtDel, "i", $id);
        mysqli_stmt_execute($stmtDel);
        mysqli_stmt_close($stmtDel);

        if ($linha) {
            apagarCapaEnviada($linha['imagem_capa']);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Obra removida do acervo.', ['state' => getPublicClientState($novoEstado)]);

    // 7. Reservar exemplar físico
    case 'reserve_book':
        $bookId = (int) ($dados['bookId'] ?? 0);

        $stmt = mysqli_prepare($con, "SELECT estoque FROM livros WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $bookId);
        mysqli_stmt_execute($stmt);
        $livro = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$livro || (int) $livro['estoque'] <= 0) {
            responderJson(false, 'Sem exemplares físicos disponíveis no momento.', [], 400);
        }

        // Diminui 1 do estoque e soma 1 no total de empréstimos
        $stmtUpd = mysqli_prepare($con, "UPDATE livros SET estoque = estoque - 1, emprestimos = emprestimos + 1 WHERE id = ?");
        mysqli_stmt_bind_param($stmtUpd, "i", $bookId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        // Registra o empréstimo com devolução para daqui 14 dias
        $stmtIns = mysqli_prepare($con, "INSERT INTO emprestimos (usuario_id, livro_id, data_emprestimo, data_devolucao, status) VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Reservado')");
        mysqli_stmt_bind_param($stmtIns, "ii", $usuarioId, $bookId);
        mysqli_stmt_execute($stmtIns);
        mysqli_stmt_close($stmtIns);

        $novoEstado = getAppState();
        responderJson(true, 'Reserva realizada! Confira a data de devolução nas notificações.', ['state' => getPublicClientState($novoEstado)]);

    // 8. Renovar empréstimo (+14 dias)
    case 'renew_loan':
        $loanId = (int) ($dados['loanId'] ?? 0);

        $stmt = mysqli_prepare($con, "UPDATE emprestimos SET data_devolucao = DATE_ADD(data_devolucao, INTERVAL 14 DAY), status = 'Renovado' WHERE id = ? AND status <> 'Devolvido'");
        mysqli_stmt_bind_param($stmt, "i", $loanId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $novoEstado = getAppState();
        responderJson(true, 'Empréstimo renovado por mais 14 dias!', ['state' => getPublicClientState($novoEstado)]);

    // 9. Devolver livro (marca como Devolvido e devolve 1 ao estoque)
    case 'return_loan':
        $loanId = (int) ($dados['loanId'] ?? 0);

        $stmtBusca = mysqli_prepare($con, "SELECT livro_id, status FROM emprestimos WHERE id = ?");
        mysqli_stmt_bind_param($stmtBusca, "i", $loanId);
        mysqli_stmt_execute($stmtBusca);
        $emp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtBusca));
        mysqli_stmt_close($stmtBusca);

        if (!$emp || $emp['status'] === 'Devolvido') {
            responderJson(false, 'Este exemplar já foi devolvido.', [], 400);
        }

        $stmtUpd = mysqli_prepare($con, "UPDATE emprestimos SET status = 'Devolvido' WHERE id = ?");
        mysqli_stmt_bind_param($stmtUpd, "i", $loanId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $stmtLivro = mysqli_prepare($con, "UPDATE livros SET estoque = estoque + 1 WHERE id = ?");
        mysqli_stmt_bind_param($stmtLivro, "i", $emp['livro_id']);
        mysqli_stmt_execute($stmtLivro);
        mysqli_stmt_close($stmtLivro);

        $novoEstado = getAppState();
        responderJson(true, 'Devolução registrada e estoque atualizado.', ['state' => getPublicClientState($novoEstado)]);

    // 10. Criar coleção pessoal
    case 'create_collection':
        $nome = trim($dados['name'] ?? '');
        if ($nome === '') {
            responderJson(false, 'Informe o nome da coleção.', [], 400);
        }

        $stmt = mysqli_prepare($con, "INSERT INTO colecoes (usuario_id, livro_id, nome) VALUES (?, NULL, ?)");
        mysqli_stmt_bind_param($stmt, "is", $usuarioId, $nome);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $novoEstado = getAppState();
        responderJson(true, 'Coleção criada com sucesso!', ['state' => getPublicClientState($novoEstado)]);

    // 11. Adicionar livro em uma coleção
    case 'add_to_collection':
        $bookId = (int) ($dados['bookId'] ?? 0);
        $colId  = (int) ($dados['collectionId'] ?? 0);

        // Descobre o nome da coleção alvo (ou cria "Minhas Leituras")
        $nomeColecao = 'Minhas Leituras';
        if ($colId > 0) {
            $stmtNome = mysqli_prepare($con, "SELECT nome FROM colecoes WHERE id = ? AND usuario_id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmtNome, "ii", $colId, $usuarioId);
            mysqli_stmt_execute($stmtNome);
            $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtNome));
            mysqli_stmt_close($stmtNome);
            if ($linha) {
                $nomeColecao = $linha['nome'];
            }
        }

        // Verifica se o livro já está nessa coleção
        $stmtCheck = mysqli_prepare($con, "SELECT id FROM colecoes WHERE usuario_id = ? AND nome = ? AND livro_id = ?");
        mysqli_stmt_bind_param($stmtCheck, "isi", $usuarioId, $nomeColecao, $bookId);
        mysqli_stmt_execute($stmtCheck);
        $jaExiste = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheck));
        mysqli_stmt_close($stmtCheck);

        if (!$jaExiste) {
            // Remove linha vazia (livro_id NULL) se a coleção acabou de ser criada
            $stmtLimpa = mysqli_prepare($con, "DELETE FROM colecoes WHERE usuario_id = ? AND nome = ? AND livro_id IS NULL");
            mysqli_stmt_bind_param($stmtLimpa, "is", $usuarioId, $nomeColecao);
            mysqli_stmt_execute($stmtLimpa);
            mysqli_stmt_close($stmtLimpa);

            $stmtIns = mysqli_prepare($con, "INSERT INTO colecoes (usuario_id, livro_id, nome) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmtIns, "iis", $usuarioId, $bookId, $nomeColecao);
            mysqli_stmt_execute($stmtIns);
            mysqli_stmt_close($stmtIns);
        }

        $novoEstado = getAppState();
        $msg = $jaExiste ? "Esta obra já está na coleção \"$nomeColecao\"." : "Adicionado à coleção \"$nomeColecao\"!";
        responderJson(true, $msg, ['state' => getPublicClientState($novoEstado)]);

    // 12. Remover livro de uma coleção
    case 'remove_from_collection':
        $bookId = (int) ($dados['bookId'] ?? 0);
        $colId  = (int) ($dados['collectionId'] ?? 0);

        $stmtNome = mysqli_prepare($con, "SELECT nome FROM colecoes WHERE id = ? AND usuario_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmtNome, "ii", $colId, $usuarioId);
        mysqli_stmt_execute($stmtNome);
        $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtNome));
        mysqli_stmt_close($stmtNome);

        if ($linha) {
            $nome = $linha['nome'];
            $stmtDel = mysqli_prepare($con, "DELETE FROM colecoes WHERE usuario_id = ? AND nome = ? AND livro_id = ?");
            mysqli_stmt_bind_param($stmtDel, "isi", $usuarioId, $nome, $bookId);
            mysqli_stmt_execute($stmtDel);
            mysqli_stmt_close($stmtDel);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Obra removida da coleção.', ['state' => getPublicClientState($novoEstado)]);

    // 13. Adicionar avaliação com estrelas e atualizar nota do livro
    case 'add_review':
        $bookId   = (int) ($dados['bookId'] ?? 0);
        $estrelas = max(1, min(5, (int) ($dados['stars'] ?? 5)));
        $texto    = trim($dados['text'] ?? '');

        if ($texto === '') {
            responderJson(false, 'Escreva um comentário para avaliar.', [], 400);
        }

        $stmtIns = mysqli_prepare($con, "INSERT INTO avaliacoes (livro_id, usuario_id, estrelas, comentario) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmtIns, "iiis", $bookId, $usuarioId, $estrelas, $texto);
        mysqli_stmt_execute($stmtIns);
        mysqli_stmt_close($stmtIns);

        // Atualiza a nota média do livro
        $stmtMedia = mysqli_prepare($con, "SELECT ROUND(AVG(estrelas), 1) AS media FROM avaliacoes WHERE livro_id = ?");
        mysqli_stmt_bind_param($stmtMedia, "i", $bookId);
        mysqli_stmt_execute($stmtMedia);
        $resMedia = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMedia));
        mysqli_stmt_close($stmtMedia);

        if ($resMedia && $resMedia['media'] !== null) {
            $novaNota = (float) $resMedia['media'];
            $stmtUpd = mysqli_prepare($con, "UPDATE livros SET nota = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmtUpd, "di", $novaNota, $bookId);
            mysqli_stmt_execute($stmtUpd);
            mysqli_stmt_close($stmtUpd);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Avaliação publicada!', ['state' => getPublicClientState($novoEstado)]);

    // 14. Salvar trecho grifado no leitor
    case 'add_highlight':
        $bookId = (int) ($dados['bookId'] ?? 0);
        $texto  = trim($dados['text'] ?? '');
        if ($texto === '') {
            responderJson(false, 'Selecione um trecho do texto primeiro.', [], 400);
        }

        $stmt = mysqli_prepare($con, "INSERT INTO grifos (livro_id, usuario_id, texto) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iis", $bookId, $usuarioId, $texto);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $novoEstado = getAppState();
        responderJson(true, 'Trecho grifado e salvo!', ['state' => getPublicClientState($novoEstado)]);

    // 15. Enviar chamado de suporte
    case 'submit_support':
        $email    = trim($dados['email'] ?? '');
        $mensagem = trim($dados['message'] ?? '');
        if ($email === '' || $mensagem === '') {
            responderJson(false, 'Preencha o e-mail e a mensagem.', [], 400);
        }

        $stmt = mysqli_prepare($con, "INSERT INTO suporte (email, mensagem, status, data_envio) VALUES (?, ?, 'Enviado', NOW())");
        mysqli_stmt_bind_param($stmt, "ss", $email, $mensagem);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $novoEstado = getAppState();
        responderJson(true, 'Chamado enviado para o suporte institucional!', ['state' => getPublicClientState($novoEstado)]);

    // 16/17. Cadastro de usuário: Bibliotecário cadastra ALUNOS; Admin cadastra qualquer nível
    case 'create_user':
        if ($nivelAtual < 2) {
            responderJson(false, 'Somente bibliotecário ou administrador podem cadastrar usuários.', [], 403);
        }
        $nivelNovo = $dados['nivel'] ?? '';
        if (!in_array($nivelNovo, ['Aluno', 'Bibliotecario', 'Admin'], true)) {
            responderJson(false, 'Nível de acesso inválido.', [], 400);
        }
        if ($nivelNovo !== 'Aluno' && $nivelAtual < 3) {
            responderJson(false, 'Somente o administrador cadastra funcionários e administradores.', [], 403);
        }
        $r = cadastrarUsuario($con, $nivelNovo, $dados);
        responderJson($r['ok'], $r['msg'], [], $r['ok'] ? 200 : $r['status']);

    // 18. Listar usuários com filtros, ordenação e paginação (sem salt/hash).
    // Admin vê todos; Bibliotecário vê somente alunos (o filtro é forçado no servidor).
    case 'list_users':
        if ($nivelAtual < 2) {
            responderJson(false, 'Somente bibliotecário ou administrador podem ver os usuários.', [], 403);
        }
        if ($nivelAtual === 2) {
            $dados['level'] = 'Aluno';
        }
        responderJson(true, '', listarUsuariosFiltrados($con, $dados));

    // 19. Excluir aluno ou funcionário (somente Admin)
    case 'delete_user':
        if ($nivelAtual < 3) {
            responderJson(false, 'Somente o administrador pode excluir usuários.', [], 403);
        }
        $r = excluirUsuario($con, (int) ($dados['id'] ?? 0), $usuarioId);
        responderJson($r['ok'], $r['msg'], [], $r['ok'] ? 200 : $r['status']);

    // 20. Trocar a própria senha (qualquer usuário logado)
    case 'change_password':
        $r = alterarSenha($con, $usuarioAtual, $dados);
        if ($r['ok']) {
            session_regenerate_id(true);
        }
        responderJson($r['ok'], $r['msg'], [], $r['ok'] ? 200 : $r['status']);

    default:
        responderJson(false, 'Ação desconhecida.', [], 400);
}
