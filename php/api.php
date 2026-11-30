<?php
/**
 * API em PHP procedural: recebe ações do JavaScript, altera o MySQL e devolve JSON.
 */

require_once __DIR__ . '/config.php';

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

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $acao === 'state') {
    responderJson(true, '', ['state' => getPublicClientState($estado)]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(false, 'Método HTTP não permitido.', [], 405);
}

$nivelAtual   = (int) $estado['currentRole'];
$usuarioAtual = getCurrentUser($estado);
$usuarioId    = (int) $usuarioAtual['id'];

switch ($acao) {

    // 1. Trocar perfil rápido (Nível 1, 2 ou 3)
    case 'switch_role':
        $role = (int) ($dados['role'] ?? 1);
        if (!isset($estado['users'][$role])) {
            responderJson(false, 'Nível de acesso inválido.', [], 400);
        }
        $_SESSION['currentRole']   = $role;
        $_SESSION['currentUserId'] = $estado['users'][$role]['id'];
        $novoEstado = getAppState();
        responderJson(true, 'Perfil alterado com sucesso.', ['state' => getPublicClientState($novoEstado)]);

    // 2. Login com RA e senha (SHA-256 + Salt)
    case 'login':
        $ra    = trim($dados['ra'] ?? '');
        $senha = $dados['password'] ?? '';

        if ($ra === '' || $senha === '') {
            responderJson(false, 'Informe o RA/Matrícula e a senha.', [], 400);
        }

        $stmt = mysqli_prepare($con, "SELECT * FROM usuarios WHERE LOWER(ra) = LOWER(?) LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $ra);
        mysqli_stmt_execute($stmt);
        $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$linha) {
            responderJson(false, 'RA/Matrícula ou senha inválidos.', [], 401);
        }

        $usuario = formatarUsuario($linha);
        if (!verifySaltedPassword($senha, $usuario)) {
            responderJson(false, 'RA/Matrícula ou senha inválidos.', [], 401);
        }

        $_SESSION['currentRole']   = $usuario['role'];
        $_SESSION['currentUserId'] = $usuario['id'];
        $novoEstado = getAppState();
        responderJson(true, 'Sessão autenticada como ' . $usuario['name'] . '!', ['state' => getPublicClientState($novoEstado)]);

    // 3. Recuperar senha (busca o e-mail pelo RA)
    case 'recover_password':
        $ra = trim($dados['ra'] ?? '');
        $emailDestino = $usuarioAtual['email'];

        if ($ra !== '') {
            $stmt = mysqli_prepare($con, "SELECT email FROM usuarios WHERE LOWER(ra) = LOWER(?) LIMIT 1");
            mysqli_stmt_bind_param($stmt, "s", $ra);
            mysqli_stmt_execute($stmt);
            $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if ($linha) {
                $emailDestino = $linha['email'];
            }
        }
        responderJson(true, 'E-mail de redefinição enviado para ' . $emailDestino . '.');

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

            $stmt = mysqli_prepare($con, "UPDATE livros SET titulo=?, autor=?, categoria=?, curso=?, formato=?, estoque=?, sinopse=?, imagem_capa=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "sssssissi", $titulo, $autor, $categoria, $curso, $formato, $estoque, $sinopse, $capaFinal, $id);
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

            $stmt = mysqli_prepare($con, "INSERT INTO livros (titulo, autor, categoria, curso, formato, estoque, cor_capa, imagem_capa, sinopse, trecho_pt, trecho_en) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssssisssss", $titulo, $autor, $categoria, $curso, $formato, $estoque, $cor, $novaCapa, $sinopse, $pt, $en);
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
        responderJson(true, 'Reserva realizada! Notificação enviada para ' . $usuarioAtual['email'] . '.', ['state' => getPublicClientState($novoEstado)]);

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

    default:
        responderJson(false, 'Ação desconhecida.', [], 400);
}
