<?php
/**
 * API em PHP procedural: recebe ações do JavaScript, altera o MySQL e devolve JSON.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/usuarios.php';
require_once __DIR__ . '/conecta.php';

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
    'rename_collection', 'delete_collection',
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
        if (!in_array($formato, ['PDF', 'FÍSICO'], true)) {
            responderJson(false, 'Formato inválido. Use PDF ou FÍSICO.', [], 400);
        }
        // Obra só digital não tem exemplares físicos
        if ($formato === 'PDF') {
            $estoque = 0;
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

    // 7. Aluno solicita livro físico; equipe pode reservar diretamente
    case 'reserve_book':
        $bookId = (int) ($dados['bookId'] ?? 0);
        if ($bookId <= 0) {
            responderJson(false, 'Livro inválido.', [], 400);
        }

        if (!mysqli_begin_transaction($con)) {
            responderJson(false, 'Não foi possível iniciar a reserva.', [], 500);
        }

        $stmt = mysqli_prepare($con, "SELECT estoque, formato FROM livros WHERE id = ? FOR UPDATE");
        if (!$stmt) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível consultar o livro.', [], 500);
        }
        mysqli_stmt_bind_param($stmt, "i", $bookId);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível consultar o livro.', [], 500);
        }
        $resultadoLivro = mysqli_stmt_get_result($stmt);
        if (!$resultadoLivro) {
            mysqli_stmt_close($stmt);
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível consultar o livro.', [], 500);
        }
        $livro = mysqli_fetch_assoc($resultadoLivro);
        mysqli_stmt_close($stmt);

        if (!$livro) {
            mysqli_rollback($con);
            responderJson(false, 'Livro não encontrado.', [], 404);
        }
        if ($livro['formato'] !== 'FÍSICO') {
            mysqli_rollback($con);
            responderJson(false, 'Esta obra não possui exemplar físico para reserva.', [], 400);
        }

        $stmtDuplicado = mysqli_prepare($con, "SELECT status FROM emprestimos WHERE usuario_id = ? AND livro_id = ? AND status <> 'Devolvido' LIMIT 1");
        if (!$stmtDuplicado) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível verificar seus pedidos anteriores.', [], 500);
        }
        mysqli_stmt_bind_param($stmtDuplicado, "ii", $usuarioId, $bookId);
        if (!mysqli_stmt_execute($stmtDuplicado)) {
            mysqli_stmt_close($stmtDuplicado);
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível verificar seus pedidos anteriores.', [], 500);
        }
        $resultadoDuplicado = mysqli_stmt_get_result($stmtDuplicado);
        if (!$resultadoDuplicado) {
            mysqli_stmt_close($stmtDuplicado);
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível verificar seus pedidos anteriores.', [], 500);
        }
        $emprestimoExistente = mysqli_fetch_assoc($resultadoDuplicado);
        mysqli_stmt_close($stmtDuplicado);
        if ($emprestimoExistente) {
            mysqli_rollback($con);
            $mensagem = $emprestimoExistente['status'] === 'Solicitado'
                ? 'Você já tem um pedido aguardando aprovação para este livro.'
                : 'Você já possui uma reserva ativa para este livro.';
            responderJson(false, $mensagem, [], 409);
        }

        if ((int) $livro['estoque'] <= 0) {
            mysqli_rollback($con);
            responderJson(false, 'Sem exemplares físicos disponíveis no momento.', [], 409);
        }

        if ($nivelAtual === 1) {
            $stmtIns = mysqli_prepare($con, "INSERT INTO emprestimos (usuario_id, livro_id, data_emprestimo, data_devolucao, status) VALUES (?, ?, CURDATE(), CURDATE(), 'Solicitado')");
            if (!$stmtIns) {
                mysqli_rollback($con);
                responderJson(false, 'Não foi possível registrar seu pedido.', [], 500);
            }
            mysqli_stmt_bind_param($stmtIns, "ii", $usuarioId, $bookId);
            $gravou = mysqli_stmt_execute($stmtIns);
            mysqli_stmt_close($stmtIns);
            if (!$gravou || !mysqli_commit($con)) {
                mysqli_rollback($con);
                responderJson(false, 'Não foi possível registrar seu pedido.', [], 500);
            }

            $novoEstado = getAppState();
            responderJson(true, 'Pedido de livro físico enviado à bibliotecária para aprovação.', ['state' => getPublicClientState($novoEstado)]);
        }

        $stmtUpd = mysqli_prepare($con, "UPDATE livros SET estoque = estoque - 1, emprestimos = emprestimos + 1 WHERE id = ? AND estoque > 0");
        if (!$stmtUpd) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível atualizar o estoque do livro.', [], 500);
        }
        mysqli_stmt_bind_param($stmtUpd, "i", $bookId);
        $estoqueAtualizado = mysqli_stmt_execute($stmtUpd) && mysqli_stmt_affected_rows($stmtUpd) === 1;
        mysqli_stmt_close($stmtUpd);
        if (!$estoqueAtualizado) {
            mysqli_rollback($con);
            responderJson(false, 'Sem exemplares físicos disponíveis no momento.', [], 409);
        }

        $stmtIns = mysqli_prepare($con, "INSERT INTO emprestimos (usuario_id, livro_id, data_emprestimo, data_devolucao, status) VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Reservado')");
        if (!$stmtIns) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível registrar a reserva.', [], 500);
        }
        mysqli_stmt_bind_param($stmtIns, "ii", $usuarioId, $bookId);
        $gravou = mysqli_stmt_execute($stmtIns);
        mysqli_stmt_close($stmtIns);
        if (!$gravou || !mysqli_commit($con)) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível registrar a reserva.', [], 500);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Reserva realizada! Confira a data de devolução nas notificações.', ['state' => getPublicClientState($novoEstado)]);

    // 8. Aceitar pedido de livro físico
    case 'approve_reservation':
        if (!in_array($nivelAtual, [2, 3], true)) {
            responderJson(false, 'Somente a bibliotecária ou o administrador pode aceitar pedidos.', [], 403);
        }

        $loanId = (int) ($dados['loanId'] ?? 0);
        if ($loanId <= 0) {
            responderJson(false, 'Pedido inválido.', [], 400);
        }
        if (!mysqli_begin_transaction($con)) {
            responderJson(false, 'Não foi possível iniciar a aprovação do pedido.', [], 500);
        }

        $stmtPedido = mysqli_prepare($con, "SELECT e.livro_id, e.status, l.estoque, l.formato FROM emprestimos e INNER JOIN livros l ON l.id = e.livro_id WHERE e.id = ? FOR UPDATE");
        if (!$stmtPedido) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível consultar o pedido.', [], 500);
        }
        mysqli_stmt_bind_param($stmtPedido, "i", $loanId);
        if (!mysqli_stmt_execute($stmtPedido)) {
            mysqli_stmt_close($stmtPedido);
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível consultar o pedido.', [], 500);
        }
        $resultadoPedido = mysqli_stmt_get_result($stmtPedido);
        if (!$resultadoPedido) {
            mysqli_stmt_close($stmtPedido);
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível consultar o pedido.', [], 500);
        }
        $pedido = mysqli_fetch_assoc($resultadoPedido);
        mysqli_stmt_close($stmtPedido);

        if (!$pedido) {
            mysqli_rollback($con);
            responderJson(false, 'Pedido não encontrado.', [], 404);
        }
        if ($pedido['status'] !== 'Solicitado') {
            mysqli_rollback($con);
            responderJson(false, 'Este pedido já foi processado.', [], 409);
        }
        if ($pedido['formato'] !== 'FÍSICO' || (int) $pedido['estoque'] <= 0) {
            mysqli_rollback($con);
            responderJson(false, 'Não há exemplar físico disponível para aceitar este pedido.', [], 409);
        }

        $stmtEstoque = mysqli_prepare($con, "UPDATE livros SET estoque = estoque - 1, emprestimos = emprestimos + 1 WHERE id = ? AND estoque > 0 AND formato = 'FÍSICO'");
        if (!$stmtEstoque) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível atualizar o estoque do livro.', [], 500);
        }
        mysqli_stmt_bind_param($stmtEstoque, "i", $pedido['livro_id']);
        $estoqueAtualizado = mysqli_stmt_execute($stmtEstoque) && mysqli_stmt_affected_rows($stmtEstoque) === 1;
        mysqli_stmt_close($stmtEstoque);
        if (!$estoqueAtualizado) {
            mysqli_rollback($con);
            responderJson(false, 'O exemplar não está mais disponível para este pedido.', [], 409);
        }

        $stmtAceite = mysqli_prepare($con, "UPDATE emprestimos SET status = 'Reservado', data_emprestimo = CURDATE(), data_devolucao = DATE_ADD(CURDATE(), INTERVAL 14 DAY) WHERE id = ? AND status = 'Solicitado'");
        if (!$stmtAceite) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível aceitar o pedido.', [], 500);
        }
        mysqli_stmt_bind_param($stmtAceite, "i", $loanId);
        $aceitou = mysqli_stmt_execute($stmtAceite) && mysqli_stmt_affected_rows($stmtAceite) === 1;
        mysqli_stmt_close($stmtAceite);
        if (!$aceitou || !mysqli_commit($con)) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível aceitar o pedido.', [], 500);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Pedido aceito. O empréstimo ficará disponível para renovação pelo aluno.', ['state' => getPublicClientState($novoEstado)]);

    // 8. Renovar empréstimo (+14 dias): somente Bibliotecário/Admin
    case 'renew_loan':
        if (!in_array($nivelAtual, [2, 3], true)) {
            responderJson(false, 'Somente a bibliotecária ou o administrador pode renovar empréstimos.', [], 403);
        }

        $loanId = (int) ($dados['loanId'] ?? 0);
        if ($loanId <= 0) {
            responderJson(false, 'Empréstimo inválido.', [], 400);
        }

        $stmt = mysqli_prepare($con, "UPDATE emprestimos SET data_devolucao = DATE_ADD(data_devolucao, INTERVAL 14 DAY), status = 'Renovado', renovacao_solicitada_at = NULL WHERE id = ? AND status NOT IN ('Devolvido', 'Solicitado')");
        if (!$stmt) {
            responderJson(false, 'Não foi possível processar a renovação agora.', [], 500);
        }
        mysqli_stmt_bind_param($stmt, "i", $loanId);
        $executou = mysqli_stmt_execute($stmt);
        $alteradas = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if (!$executou) {
            responderJson(false, 'Não foi possível renovar o empréstimo.', [], 500);
        }
        if ($alteradas !== 1) {
            responderJson(false, 'Empréstimo não encontrado, pendente de aprovação ou já devolvido.', [], 404);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Empréstimo renovado por mais 14 dias!', ['state' => getPublicClientState($novoEstado)]);

    // 9. Solicitar renovação: o pedido fica visível para Bibliotecário/Admin
    case 'request_renewal':
        if ($nivelAtual !== 1) {
            responderJson(false, 'Somente alunos podem solicitar renovação por este canal.', [], 403);
        }

        $loanId = (int) ($dados['loanId'] ?? 0);
        if ($loanId <= 0) {
            responderJson(false, 'Empréstimo inválido.', [], 400);
        }

        $stmt = mysqli_prepare($con, "UPDATE emprestimos SET renovacao_solicitada_at = CURRENT_TIMESTAMP WHERE id = ? AND usuario_id = ? AND status NOT IN ('Devolvido', 'Solicitado') AND renovacao_solicitada_at IS NULL");
        if (!$stmt) {
            responderJson(false, 'Não foi possível enviar o pedido agora.', [], 500);
        }
        mysqli_stmt_bind_param($stmt, "ii", $loanId, $usuarioId);
        $executou = mysqli_stmt_execute($stmt);
        $alteradas = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if (!$executou) {
            responderJson(false, 'Não foi possível enviar o pedido de renovação.', [], 500);
        }
        if ($alteradas !== 1) {
            $stmtConsulta = mysqli_prepare($con, "SELECT status, renovacao_solicitada_at FROM emprestimos WHERE id = ? AND usuario_id = ?");
            if (!$stmtConsulta) {
                responderJson(false, 'Não foi possível verificar o empréstimo.', [], 500);
            }
            mysqli_stmt_bind_param($stmtConsulta, "ii", $loanId, $usuarioId);
            if (!mysqli_stmt_execute($stmtConsulta)) {
                mysqli_stmt_close($stmtConsulta);
                responderJson(false, 'Não foi possível verificar o empréstimo.', [], 500);
            }
            $resultadoConsulta = mysqli_stmt_get_result($stmtConsulta);
            if (!$resultadoConsulta) {
                mysqli_stmt_close($stmtConsulta);
                responderJson(false, 'Não foi possível verificar o empréstimo.', [], 500);
            }
            $emprestimo = mysqli_fetch_assoc($resultadoConsulta);
            mysqli_stmt_close($stmtConsulta);

            if (!$emprestimo) {
                responderJson(false, 'Empréstimo não encontrado.', [], 404);
            }
            if ($emprestimo['status'] === 'Devolvido') {
                responderJson(false, 'Não é possível solicitar renovação de um empréstimo devolvido.', [], 409);
            }
            if ($emprestimo['status'] === 'Solicitado') {
                responderJson(false, 'Aguarde a aprovação do pedido de livro físico antes de solicitar renovação.', [], 409);
            }
            if ($emprestimo['renovacao_solicitada_at'] !== null) {
                responderJson(false, 'O pedido de renovação deste empréstimo já foi enviado.', [], 409);
            }
            responderJson(false, 'Não foi possível registrar o pedido de renovação.', [], 500);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Pedido de renovação enviado à bibliotecária.', ['state' => getPublicClientState($novoEstado)]);

    // 10. Devolver livro: somente Bibliotecário/Admin
    case 'return_loan':
        if (!in_array($nivelAtual, [2, 3], true)) {
            responderJson(false, 'Somente a bibliotecária ou o administrador pode registrar devoluções.', [], 403);
        }

        $loanId = (int) ($dados['loanId'] ?? 0);
        if ($loanId <= 0) {
            responderJson(false, 'Empréstimo inválido.', [], 400);
        }

        if (!mysqli_begin_transaction($con)) {
            responderJson(false, 'Não foi possível iniciar o registro da devolução.', [], 500);
        }
        $stmtBusca = mysqli_prepare($con, "SELECT livro_id, status FROM emprestimos WHERE id = ? FOR UPDATE");
        if (!$stmtBusca) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível verificar o empréstimo.', [], 500);
        }
        mysqli_stmt_bind_param($stmtBusca, "i", $loanId);
        $buscou = mysqli_stmt_execute($stmtBusca);
        if (!$buscou) {
            mysqli_stmt_close($stmtBusca);
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível consultar o empréstimo.', [], 500);
        }
        $resultadoBusca = mysqli_stmt_get_result($stmtBusca);
        if (!$resultadoBusca) {
            mysqli_stmt_close($stmtBusca);
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível consultar o empréstimo.', [], 500);
        }
        $emp = mysqli_fetch_assoc($resultadoBusca);
        mysqli_stmt_close($stmtBusca);

        if (!$emp) {
            mysqli_rollback($con);
            responderJson(false, 'Empréstimo não encontrado.', [], 404);
        }
        if ($emp['status'] === 'Solicitado') {
            mysqli_rollback($con);
            responderJson(false, 'Pedidos pendentes não podem ser devolvidos.', [], 409);
        }
        if ($emp['status'] === 'Devolvido') {
            mysqli_rollback($con);
            responderJson(false, 'Este exemplar já foi devolvido.', [], 409);
        }

        $stmtUpd = mysqli_prepare($con, "UPDATE emprestimos SET status = 'Devolvido', renovacao_solicitada_at = NULL WHERE id = ? AND status NOT IN ('Devolvido', 'Solicitado')");
        if (!$stmtUpd) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível registrar a devolução.', [], 500);
        }
        mysqli_stmt_bind_param($stmtUpd, "i", $loanId);
        $devolveu = mysqli_stmt_execute($stmtUpd) && mysqli_stmt_affected_rows($stmtUpd) === 1;
        mysqli_stmt_close($stmtUpd);
        if (!$devolveu) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível registrar a devolução.', [], 500);
        }

        $stmtLivro = mysqli_prepare($con, "UPDATE livros SET estoque = estoque + 1 WHERE id = ?");
        if (!$stmtLivro) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível atualizar o estoque após a devolução.', [], 500);
        }
        mysqli_stmt_bind_param($stmtLivro, "i", $emp['livro_id']);
        $atualizouEstoque = mysqli_stmt_execute($stmtLivro) && mysqli_stmt_affected_rows($stmtLivro) === 1;
        mysqli_stmt_close($stmtLivro);
        if (!$atualizouEstoque || !mysqli_commit($con)) {
            mysqli_rollback($con);
            responderJson(false, 'Não foi possível concluir a devolução e atualizar o estoque.', [], 500);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Devolução registrada e estoque atualizado.', ['state' => getPublicClientState($novoEstado)]);

    // 10. Criar coleção pessoal
    case 'create_collection':
        $nomeInformado = $dados['name'] ?? '';
        $nome = is_string($nomeInformado) ? trim($nomeInformado) : '';
        if ($nome === '' || mb_strlen($nome) > 100) {
            responderJson(false, 'Informe um nome de até 100 caracteres para a coleção.', [], 400);
        }

        $stmtCheck = mysqli_prepare($con, "SELECT id FROM colecoes WHERE usuario_id = ? AND nome = ? LIMIT 1");
        if (!$stmtCheck) {
            responderJson(false, 'Não foi possível validar o nome da coleção.', [], 500);
        }
        mysqli_stmt_bind_param($stmtCheck, "is", $usuarioId, $nome);
        if (!mysqli_stmt_execute($stmtCheck)) {
            mysqli_stmt_close($stmtCheck);
            responderJson(false, 'Não foi possível validar o nome da coleção.', [], 500);
        }
        $resultadoCheck = mysqli_stmt_get_result($stmtCheck);
        if (!$resultadoCheck) {
            mysqli_stmt_close($stmtCheck);
            responderJson(false, 'Não foi possível validar o nome da coleção.', [], 500);
        }
        $jaExiste = mysqli_fetch_assoc($resultadoCheck);
        mysqli_stmt_close($stmtCheck);
        if ($jaExiste) {
            responderJson(false, 'Você já possui uma coleção com esse nome.', [], 409);
        }

        $stmt = mysqli_prepare($con, "INSERT INTO colecoes (usuario_id, livro_id, nome) VALUES (?, NULL, ?)");
        if (!$stmt) {
            responderJson(false, 'Não foi possível criar a coleção.', [], 500);
        }
        mysqli_stmt_bind_param($stmt, "is", $usuarioId, $nome);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            responderJson(false, 'Não foi possível criar a coleção.', [], 500);
        }
        mysqli_stmt_close($stmt);

        $novoEstado = getAppState();
        responderJson(true, 'Coleção criada com sucesso!', ['state' => getPublicClientState($novoEstado)]);

    // Renomear uma coleção e preservar todos os seus livros
    case 'rename_collection':
        $colId = (int) ($dados['collectionId'] ?? 0);
        $novoNomeInformado = $dados['name'] ?? '';
        $novoNome = is_string($novoNomeInformado) ? trim($novoNomeInformado) : '';
        if ($colId <= 0 || $novoNome === '' || mb_strlen($novoNome) > 100) {
            responderJson(false, 'Selecione uma coleção e informe um nome de até 100 caracteres.', [], 400);
        }

        $stmtNome = mysqli_prepare($con, "SELECT nome FROM colecoes WHERE id = ? AND usuario_id = ? LIMIT 1");
        if (!$stmtNome) {
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        mysqli_stmt_bind_param($stmtNome, "ii", $colId, $usuarioId);
        if (!mysqli_stmt_execute($stmtNome)) {
            mysqli_stmt_close($stmtNome);
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        $resultadoNome = mysqli_stmt_get_result($stmtNome);
        if (!$resultadoNome) {
            mysqli_stmt_close($stmtNome);
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        $linha = mysqli_fetch_assoc($resultadoNome);
        mysqli_stmt_close($stmtNome);
        if (!$linha) {
            responderJson(false, 'A coleção selecionada não foi encontrada para este usuário.', [], 404);
        }

        $nomeAtual = $linha['nome'];
        if ($novoNome === $nomeAtual) {
            responderJson(true, 'O nome da coleção não foi alterado.', ['state' => getPublicClientState(getAppState())]);
        }

        $stmtCheck = mysqli_prepare($con, "SELECT id FROM colecoes WHERE usuario_id = ? AND nome = ? AND nome <> ? LIMIT 1");
        if (!$stmtCheck) {
            responderJson(false, 'Não foi possível validar o novo nome.', [], 500);
        }
        mysqli_stmt_bind_param($stmtCheck, "iss", $usuarioId, $novoNome, $nomeAtual);
        if (!mysqli_stmt_execute($stmtCheck)) {
            mysqli_stmt_close($stmtCheck);
            responderJson(false, 'Não foi possível validar o novo nome.', [], 500);
        }
        $resultadoCheck = mysqli_stmt_get_result($stmtCheck);
        if (!$resultadoCheck) {
            mysqli_stmt_close($stmtCheck);
            responderJson(false, 'Não foi possível validar o novo nome.', [], 500);
        }
        $nomeEmUso = mysqli_fetch_assoc($resultadoCheck);
        mysqli_stmt_close($stmtCheck);
        if ($nomeEmUso) {
            responderJson(false, 'Você já possui uma coleção com esse nome.', [], 409);
        }

        $stmtAtualiza = mysqli_prepare($con, "UPDATE colecoes SET nome = ? WHERE usuario_id = ? AND nome = ?");
        if (!$stmtAtualiza) {
            responderJson(false, 'Não foi possível renomear a coleção.', [], 500);
        }
        mysqli_stmt_bind_param($stmtAtualiza, "sis", $novoNome, $usuarioId, $nomeAtual);
        if (!mysqli_stmt_execute($stmtAtualiza)) {
            mysqli_stmt_close($stmtAtualiza);
            responderJson(false, 'Não foi possível renomear a coleção.', [], 500);
        }
        mysqli_stmt_close($stmtAtualiza);

        $novoEstado = getAppState();
        responderJson(true, 'Coleção renomeada com sucesso!', ['state' => getPublicClientState($novoEstado)]);

    // Excluir uma coleção e todos os seus livros
    case 'delete_collection':
        $colId = (int) ($dados['collectionId'] ?? 0);
        if ($colId <= 0) {
            responderJson(false, 'Selecione uma coleção válida.', [], 400);
        }

        $stmtNome = mysqli_prepare($con, "SELECT nome FROM colecoes WHERE id = ? AND usuario_id = ? LIMIT 1");
        if (!$stmtNome) {
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        mysqli_stmt_bind_param($stmtNome, "ii", $colId, $usuarioId);
        if (!mysqli_stmt_execute($stmtNome)) {
            mysqli_stmt_close($stmtNome);
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        $resultadoNome = mysqli_stmt_get_result($stmtNome);
        if (!$resultadoNome) {
            mysqli_stmt_close($stmtNome);
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        $linha = mysqli_fetch_assoc($resultadoNome);
        mysqli_stmt_close($stmtNome);
        if (!$linha) {
            responderJson(false, 'A coleção selecionada não foi encontrada para este usuário.', [], 404);
        }

        $nomeColecao = $linha['nome'];
        $stmtDel = mysqli_prepare($con, "DELETE FROM colecoes WHERE usuario_id = ? AND nome = ?");
        if (!$stmtDel) {
            responderJson(false, 'Não foi possível excluir a coleção.', [], 500);
        }
        mysqli_stmt_bind_param($stmtDel, "is", $usuarioId, $nomeColecao);
        if (!mysqli_stmt_execute($stmtDel)) {
            mysqli_stmt_close($stmtDel);
            responderJson(false, 'Não foi possível excluir a coleção.', [], 500);
        }
        $excluidas = mysqli_stmt_affected_rows($stmtDel);
        mysqli_stmt_close($stmtDel);
        if ($excluidas < 1) {
            responderJson(false, 'A coleção selecionada não foi encontrada para este usuário.', [], 404);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Coleção excluída com sucesso.', ['state' => getPublicClientState($novoEstado)]);

    // 11. Adicionar livro em uma coleção
    case 'add_to_collection':
        $bookId = (int) ($dados['bookId'] ?? 0);
        $colId  = (int) ($dados['collectionId'] ?? 0);
        if ($bookId <= 0 || $colId <= 0) {
            responderJson(false, 'Selecione uma obra e uma coleção válidas.', [], 400);
        }

        $stmtNome = mysqli_prepare($con, "SELECT nome FROM colecoes WHERE id = ? AND usuario_id = ? LIMIT 1");
        if (!$stmtNome) {
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        mysqli_stmt_bind_param($stmtNome, "ii", $colId, $usuarioId);
        if (!mysqli_stmt_execute($stmtNome)) {
            mysqli_stmt_close($stmtNome);
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        $resultadoNome = mysqli_stmt_get_result($stmtNome);
        if (!$resultadoNome) {
            mysqli_stmt_close($stmtNome);
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        $linha = mysqli_fetch_assoc($resultadoNome);
        mysqli_stmt_close($stmtNome);
        if (!$linha) {
            responderJson(false, 'A coleção selecionada não foi encontrada para este usuário.', [], 404);
        }
        $nomeColecao = $linha['nome'];

        // Verifica se o livro já está nessa coleção
        $stmtCheck = mysqli_prepare($con, "SELECT id FROM colecoes WHERE usuario_id = ? AND nome = ? AND livro_id = ?");
        if (!$stmtCheck) {
            responderJson(false, 'Não foi possível verificar se a obra já está na coleção.', [], 500);
        }
        mysqli_stmt_bind_param($stmtCheck, "isi", $usuarioId, $nomeColecao, $bookId);
        if (!mysqli_stmt_execute($stmtCheck)) {
            mysqli_stmt_close($stmtCheck);
            responderJson(false, 'Não foi possível verificar se a obra já está na coleção.', [], 500);
        }
        $resultadoCheck = mysqli_stmt_get_result($stmtCheck);
        if (!$resultadoCheck) {
            mysqli_stmt_close($stmtCheck);
            responderJson(false, 'Não foi possível verificar se a obra já está na coleção.', [], 500);
        }
        $jaExiste = mysqli_fetch_assoc($resultadoCheck);
        mysqli_stmt_close($stmtCheck);

        if (!$jaExiste) {
            $stmtIns = mysqli_prepare($con, "INSERT INTO colecoes (usuario_id, livro_id, nome) VALUES (?, ?, ?)");
            if (!$stmtIns) {
                responderJson(false, 'Não foi possível salvar a obra na coleção.', [], 500);
            }
            mysqli_stmt_bind_param($stmtIns, "iis", $usuarioId, $bookId, $nomeColecao);
            if (!mysqli_stmt_execute($stmtIns)) {
                mysqli_stmt_close($stmtIns);
                responderJson(false, 'Não foi possível salvar a obra na coleção.', [], 500);
            }
            mysqli_stmt_close($stmtIns);
        }

        // Mantém uma linha sem livro para que a coleção continue existindo vazia.
        $stmtVazia = mysqli_prepare($con, "SELECT id FROM colecoes WHERE usuario_id = ? AND nome = ? AND livro_id IS NULL LIMIT 1");
        if (!$stmtVazia) {
            responderJson(false, 'Não foi possível verificar a coleção.', [], 500);
        }
        mysqli_stmt_bind_param($stmtVazia, "is", $usuarioId, $nomeColecao);
        if (!mysqli_stmt_execute($stmtVazia)) {
            mysqli_stmt_close($stmtVazia);
            responderJson(false, 'Não foi possível verificar a coleção.', [], 500);
        }
        $resultadoVazia = mysqli_stmt_get_result($stmtVazia);
        if (!$resultadoVazia) {
            mysqli_stmt_close($stmtVazia);
            responderJson(false, 'Não foi possível verificar a coleção.', [], 500);
        }
        $temLinhaVazia = mysqli_fetch_assoc($resultadoVazia);
        mysqli_stmt_close($stmtVazia);
        if (!$temLinhaVazia) {
            $stmtVazia = mysqli_prepare($con, "INSERT INTO colecoes (usuario_id, livro_id, nome) VALUES (?, NULL, ?)");
            if (!$stmtVazia) {
                responderJson(false, 'Não foi possível preservar a coleção.', [], 500);
            }
            mysqli_stmt_bind_param($stmtVazia, "is", $usuarioId, $nomeColecao);
            if (!mysqli_stmt_execute($stmtVazia)) {
                mysqli_stmt_close($stmtVazia);
                responderJson(false, 'Não foi possível preservar a coleção.', [], 500);
            }
            mysqli_stmt_close($stmtVazia);
        }

        $novoEstado = getAppState();
        $msg = $jaExiste ? "Esta obra já está na coleção \"$nomeColecao\"." : "Adicionado à coleção \"$nomeColecao\"!";
        responderJson(true, $msg, ['state' => getPublicClientState($novoEstado)]);

    // 12. Remover livro de uma coleção
    case 'remove_from_collection':
        $bookId = (int) ($dados['bookId'] ?? 0);
        $colId  = (int) ($dados['collectionId'] ?? 0);
        if ($bookId <= 0 || $colId <= 0) {
            responderJson(false, 'Selecione uma obra e uma coleção válidas.', [], 400);
        }

        $stmtNome = mysqli_prepare($con, "SELECT nome FROM colecoes WHERE id = ? AND usuario_id = ? LIMIT 1");
        if (!$stmtNome) {
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        mysqli_stmt_bind_param($stmtNome, "ii", $colId, $usuarioId);
        if (!mysqli_stmt_execute($stmtNome)) {
            mysqli_stmt_close($stmtNome);
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        $resultadoNome = mysqli_stmt_get_result($stmtNome);
        if (!$resultadoNome) {
            mysqli_stmt_close($stmtNome);
            responderJson(false, 'Não foi possível validar a coleção selecionada.', [], 500);
        }
        $linha = mysqli_fetch_assoc($resultadoNome);
        mysqli_stmt_close($stmtNome);
        if (!$linha) {
            responderJson(false, 'A coleção selecionada não foi encontrada para este usuário.', [], 404);
        }

        $nome = $linha['nome'];
        $stmtVazia = mysqli_prepare($con, "SELECT id FROM colecoes WHERE usuario_id = ? AND nome = ? AND livro_id IS NULL LIMIT 1");
        if (!$stmtVazia) {
            responderJson(false, 'Não foi possível verificar a coleção.', [], 500);
        }
        mysqli_stmt_bind_param($stmtVazia, "is", $usuarioId, $nome);
        if (!mysqli_stmt_execute($stmtVazia)) {
            mysqli_stmt_close($stmtVazia);
            responderJson(false, 'Não foi possível verificar a coleção.', [], 500);
        }
        $resultadoVazia = mysqli_stmt_get_result($stmtVazia);
        if (!$resultadoVazia) {
            mysqli_stmt_close($stmtVazia);
            responderJson(false, 'Não foi possível verificar a coleção.', [], 500);
        }
        $temLinhaVazia = mysqli_fetch_assoc($resultadoVazia);
        mysqli_stmt_close($stmtVazia);
        if (!$temLinhaVazia) {
            $stmtVazia = mysqli_prepare($con, "INSERT INTO colecoes (usuario_id, livro_id, nome) VALUES (?, NULL, ?)");
            if (!$stmtVazia) {
                responderJson(false, 'Não foi possível preservar a coleção.', [], 500);
            }
            mysqli_stmt_bind_param($stmtVazia, "is", $usuarioId, $nome);
            if (!mysqli_stmt_execute($stmtVazia)) {
                mysqli_stmt_close($stmtVazia);
                responderJson(false, 'Não foi possível preservar a coleção.', [], 500);
            }
            mysqli_stmt_close($stmtVazia);
        }

        $stmtDel = mysqli_prepare($con, "DELETE FROM colecoes WHERE usuario_id = ? AND nome = ? AND livro_id = ?");
        if (!$stmtDel) {
            responderJson(false, 'Não foi possível remover a obra da coleção.', [], 500);
        }
        mysqli_stmt_bind_param($stmtDel, "isi", $usuarioId, $nome, $bookId);
        if (!mysqli_stmt_execute($stmtDel)) {
            mysqli_stmt_close($stmtDel);
            responderJson(false, 'Não foi possível remover a obra da coleção.', [], 500);
        }
        $removido = mysqli_stmt_affected_rows($stmtDel);
        mysqli_stmt_close($stmtDel);
        if ($removido < 1) {
            responderJson(false, 'A obra não foi encontrada nessa coleção.', [], 404);
        }

        $novoEstado = getAppState();
        responderJson(true, 'Obra removida da coleção; a coleção foi mantida.', ['state' => getPublicClientState($novoEstado)]);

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
