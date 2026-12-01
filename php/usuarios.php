<?php
/**
 * Cadastro de usuários (PHP procedural).
 * Usado pelo auto-cadastro de alunos (login.php) e pelo painel do Admin (gestao.php).
 */

function resultadoCadastro($ok, $mensagem, $status = 200)
{
    return ['ok' => $ok, 'msg' => $mensagem, 'status' => $status];
}

// Valida os campos, gera salt + hash SHA-256 e grava o usuário com Prepared Statements.
// O nível NUNCA vem do navegador: quem chama esta função decide qual nível é permitido.
function cadastrarUsuario($con, $nivel, $dados)
{
    if (!in_array($nivel, ['Aluno', 'Bibliotecario', 'Admin'], true)) {
        return resultadoCadastro(false, 'Nível de acesso inválido.', 400);
    }

    $ra     = strtoupper(trim($dados['ra'] ?? ''));
    $nome   = trim($dados['name'] ?? '');
    $curso  = trim($dados['course'] ?? '');
    $email  = trim($dados['email'] ?? '');
    $senha  = (string) ($dados['password'] ?? '');
    $senha2 = (string) ($dados['password2'] ?? $senha);

    if (!preg_match('/^[A-Z0-9-]{3,30}$/', $ra)) {
        return resultadoCadastro(false, 'RA/Matrícula deve ter de 3 a 30 caracteres (letras, números e hífen).', 400);
    }
    if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120) {
        return resultadoCadastro(false, 'Informe o nome completo (3 a 120 caracteres).', 400);
    }
    if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return resultadoCadastro(false, 'Informe um e-mail válido.', 400);
    }
    if (!array_key_exists($curso, buscarCursos($con))) {
        return resultadoCadastro(false, 'Selecione um curso válido.', 400);
    }
    if (strlen($senha) < 8 || strlen($senha) > 128) {
        return resultadoCadastro(false, 'A senha deve ter de 8 a 128 caracteres.', 400);
    }
    if ($senha !== $senha2) {
        return resultadoCadastro(false, 'As senhas não conferem.', 400);
    }

    // RA e e-mail são únicos no banco
    $stmtDup = mysqli_prepare($con, "SELECT id FROM usuarios WHERE LOWER(ra) = LOWER(?) OR LOWER(email) = LOWER(?) LIMIT 1");
    if (!$stmtDup) {
        return resultadoCadastro(false, 'Não foi possível validar o cadastro agora.', 500);
    }
    mysqli_stmt_bind_param($stmtDup, "ss", $ra, $email);
    mysqli_stmt_execute($stmtDup);
    $existe = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtDup));
    mysqli_stmt_close($stmtDup);

    if ($existe) {
        return resultadoCadastro(false, 'RA/Matrícula ou e-mail já cadastrado.', 409);
    }

    // Salt derivado do login (RA) + bytes aleatórios; hash = SHA-256(salt + senha)
    $salt = hash('sha256', strtolower($ra) . bin2hex(random_bytes(16)));
    $hash = hash('sha256', $salt . $senha);

    $stmt = mysqli_prepare($con, "INSERT INTO usuarios (nivel, ra, nome, curso, email, salt, senha_hash) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        return resultadoCadastro(false, 'Não foi possível salvar o usuário agora.', 500);
    }
    mysqli_stmt_bind_param($stmt, "sssssss", $nivel, $ra, $nome, $curso, $email, $salt, $hash);
    $salvou = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if (!$salvou) {
        return resultadoCadastro(false, 'Não foi possível salvar o usuário. Verifique se o RA e o e-mail já existem.', 409);
    }

    return resultadoCadastro(true, 'Usuário cadastrado com sucesso!');
}

// Lê um campo de texto de forma segura (ignora valores que não sejam texto)
function campoTexto($dados, $chave, $padrao = '')
{
    $valor = $dados[$chave] ?? $padrao;
    return is_string($valor) ? trim($valor) : $padrao;
}

// Lista usuários com filtro, ordenação e paginação feitos no MySQL.
// Nunca envia salt nem hash. Todos os valores digitados entram por Prepared Statement;
// a coluna do ORDER BY vem de uma lista fixa (whitelist).
function listarUsuariosFiltrados($con, $f)
{
    $onde   = [];
    $tipos  = '';
    $params = [];

    $nivel = campoTexto($f, 'level', 'TODOS');
    if (in_array($nivel, ['Aluno', 'Bibliotecario', 'Admin'], true)) {
        $onde[]   = 'nivel = ?';
        $tipos   .= 's';
        $params[] = $nivel;
    } elseif ($nivel === 'FUNCIONARIOS') {
        $onde[] = "nivel <> 'Aluno'";
    }

    $curso = campoTexto($f, 'course', 'TODOS');
    if ($curso !== '' && $curso !== 'TODOS') {
        $onde[]   = 'curso = ?';
        $tipos   .= 's';
        $params[] = $curso;
    }

    $busca = campoTexto($f, 'search');
    if ($busca !== '') {
        $like     = '%' . addcslashes($busca, '\\%_') . '%';
        $onde[]   = '(nome LIKE ? OR ra LIKE ? OR email LIKE ?)';
        $tipos   .= 'sss';
        array_push($params, $like, $like, $like);
    }

    $colunas = ['name' => 'nome', 'ra' => 'ra', 'level' => 'nivel', 'course' => 'curso', 'email' => 'email'];
    $coluna  = $colunas[campoTexto($f, 'sort', 'name')] ?? 'nome';
    $direcao = campoTexto($f, 'dir', 'asc') === 'desc' ? 'DESC' : 'ASC';

    $porPagina = min(100, max(5, (int) ($f['perPage'] ?? 25)));
    $pagina    = max(1, (int) ($f['page'] ?? 1));
    $whereSql  = $onde ? 'WHERE ' . implode(' AND ', $onde) : '';

    // Total de registros (para a paginação)
    $total = 0;
    $stmtTotal = mysqli_prepare($con, "SELECT COUNT(*) AS total FROM usuarios $whereSql");
    if ($stmtTotal) {
        if ($params) {
            mysqli_stmt_bind_param($stmtTotal, $tipos, ...$params);
        }
        mysqli_stmt_execute($stmtTotal);
        $linhaTotal = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtTotal));
        $total = (int) ($linhaTotal['total'] ?? 0);
        mysqli_stmt_close($stmtTotal);
    }

    $paginas = max(1, (int) ceil($total / $porPagina));
    $pagina  = min($pagina, $paginas);
    $offset  = ($pagina - 1) * $porPagina;

    $rotulos = [
        'Aluno'         => [1, 'Aluno(a)'],
        'Bibliotecario' => [2, 'Bibliotecário'],
        'Admin'         => [3, 'Administrador'],
    ];

    $lista = [];
    $sql   = "SELECT id, nivel, ra, nome, curso, email FROM usuarios $whereSql ORDER BY $coluna $direcao, nome ASC, id ASC LIMIT ? OFFSET ?";
    $stmt  = mysqli_prepare($con, $sql);
    if ($stmt) {
        $paramsLista = array_merge($params, [$porPagina, $offset]);
        mysqli_stmt_bind_param($stmt, $tipos . 'ii', ...$paramsLista);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($linha = mysqli_fetch_assoc($res))) {
            $info = $rotulos[$linha['nivel']] ?? [1, $linha['nivel']];
            $lista[] = [
                'id'        => (int) $linha['id'],
                'name'      => $linha['nome'],
                'ra'        => $linha['ra'],
                'level'     => $info[0],
                'roleLabel' => $info[1],
                'course'    => $linha['curso'],
                'email'     => $linha['email'],
            ];
        }
        mysqli_stmt_close($stmt);
    }

    return [
        'users'   => $lista,
        'total'   => $total,
        'page'    => $pagina,
        'pages'   => $paginas,
        'perPage' => $porPagina,
    ];
}

// Exclui um aluno ou funcionário (Admin não é excluído por aqui)
function excluirUsuario($con, $alvoId, $solicitanteId)
{
    if ($alvoId <= 0) {
        return resultadoCadastro(false, 'Usuário inválido.', 400);
    }
    if ($alvoId === $solicitanteId) {
        return resultadoCadastro(false, 'Você não pode excluir a própria conta.', 400);
    }

    $stmt = mysqli_prepare($con, "SELECT nivel, nome FROM usuarios WHERE id = ?");
    if (!$stmt) {
        return resultadoCadastro(false, 'Não foi possível processar a exclusão agora.', 500);
    }
    mysqli_stmt_bind_param($stmt, "i", $alvoId);
    mysqli_stmt_execute($stmt);
    $alvo = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$alvo) {
        return resultadoCadastro(false, 'Usuário não encontrado.', 404);
    }
    if ($alvo['nivel'] === 'Admin') {
        return resultadoCadastro(false, 'Contas de administrador não podem ser excluídas.', 403);
    }

    // Não exclui quem ainda tem exemplar emprestado (senão o estoque ficaria errado)
    $stmtAtivos = mysqli_prepare($con, "SELECT COUNT(*) AS total FROM emprestimos WHERE usuario_id = ? AND status <> 'Devolvido'");
    mysqli_stmt_bind_param($stmtAtivos, "i", $alvoId);
    mysqli_stmt_execute($stmtAtivos);
    $ativos = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAtivos))['total'] ?? 0);
    mysqli_stmt_close($stmtAtivos);

    if ($ativos > 0) {
        return resultadoCadastro(false, 'Este usuário tem empréstimos ativos. Registre a devolução antes de excluir.', 409);
    }

    // Livros que ele avaliou (a nota média deles será recalculada)
    $livrosAvaliados = [];
    $stmtAval = mysqli_prepare($con, "SELECT DISTINCT livro_id FROM avaliacoes WHERE usuario_id = ?");
    mysqli_stmt_bind_param($stmtAval, "i", $alvoId);
    mysqli_stmt_execute($stmtAval);
    $resAval = mysqli_stmt_get_result($stmtAval);
    while ($resAval && ($l = mysqli_fetch_assoc($resAval))) {
        $livrosAvaliados[] = (int) $l['livro_id'];
    }
    mysqli_stmt_close($stmtAval);

    mysqli_begin_transaction($con);

    // Remove os registros vinculados e depois o usuário (tudo ou nada)
    foreach (['colecoes', 'avaliacoes', 'grifos', 'emprestimos'] as $tabela) {
        $stmtFilho = mysqli_prepare($con, "DELETE FROM $tabela WHERE usuario_id = ?");
        mysqli_stmt_bind_param($stmtFilho, "i", $alvoId);
        $okFilho = mysqli_stmt_execute($stmtFilho);
        mysqli_stmt_close($stmtFilho);
        if (!$okFilho) {
            mysqli_rollback($con);
            return resultadoCadastro(false, 'Não foi possível excluir o usuário.', 500);
        }
    }

    $stmtDel = mysqli_prepare($con, "DELETE FROM usuarios WHERE id = ?");
    mysqli_stmt_bind_param($stmtDel, "i", $alvoId);
    $okDel = mysqli_stmt_execute($stmtDel);
    mysqli_stmt_close($stmtDel);

    if (!$okDel) {
        mysqli_rollback($con);
        return resultadoCadastro(false, 'Não foi possível excluir o usuário.', 500);
    }
    mysqli_commit($con);

    // Recalcula a nota dos livros que ele avaliou (5.0 se não restar nenhuma avaliação)
    foreach ($livrosAvaliados as $livroId) {
        $stmtNota = mysqli_prepare($con, "UPDATE livros SET nota = COALESCE((SELECT ROUND(AVG(estrelas), 1) FROM avaliacoes WHERE livro_id = ?), 5.0) WHERE id = ?");
        mysqli_stmt_bind_param($stmtNota, "ii", $livroId, $livroId);
        mysqli_stmt_execute($stmtNota);
        mysqli_stmt_close($stmtNota);
    }

    return resultadoCadastro(true, 'Usuário ' . $alvo['nome'] . ' excluído com sucesso.');
}

// Troca a senha do usuário logado (confere a atual e grava novo salt + hash SHA-256)
function alterarSenha($con, $usuario, $dados)
{
    $atual = is_string($dados['currentPassword'] ?? null) ? $dados['currentPassword'] : '';
    $nova  = is_string($dados['newPassword'] ?? null) ? $dados['newPassword'] : '';
    $nova2 = is_string($dados['newPassword2'] ?? null) ? $dados['newPassword2'] : '';

    $agora = time();
    if (($_SESSION['senha_bloqueado_ate'] ?? 0) > $agora) {
        $restante = $_SESSION['senha_bloqueado_ate'] - $agora;
        return resultadoCadastro(false, "Muitas tentativas. Aguarde $restante segundo(s).", 429);
    }

    if ($atual === '' || $nova === '' || $nova2 === '') {
        return resultadoCadastro(false, 'Preencha todos os campos.', 400);
    }
    if (strlen($nova) < 8 || strlen($nova) > 128) {
        return resultadoCadastro(false, 'A nova senha deve ter de 8 a 128 caracteres.', 400);
    }
    if ($nova !== $nova2) {
        return resultadoCadastro(false, 'A confirmação não confere com a nova senha.', 400);
    }
    if ($nova === $atual) {
        return resultadoCadastro(false, 'A nova senha deve ser diferente da atual.', 400);
    }

    if (!verifySaltedPassword($atual, $usuario)) {
        $_SESSION['senha_falhas'] = ($_SESSION['senha_falhas'] ?? 0) + 1;
        if ($_SESSION['senha_falhas'] >= 5) {
            $_SESSION['senha_bloqueado_ate'] = $agora + 60;
            $_SESSION['senha_falhas'] = 0;
        }
        return resultadoCadastro(false, 'Senha atual incorreta.', 403);
    }

    $salt = hash('sha256', strtolower($usuario['ra']) . bin2hex(random_bytes(16)));
    $hash = hash('sha256', $salt . $nova);
    $id   = (int) $usuario['id'];

    $stmt = mysqli_prepare($con, "UPDATE usuarios SET salt = ?, senha_hash = ? WHERE id = ?");
    if (!$stmt) {
        return resultadoCadastro(false, 'Não foi possível alterar a senha agora.', 500);
    }
    mysqli_stmt_bind_param($stmt, "ssi", $salt, $hash, $id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if (!$ok) {
        return resultadoCadastro(false, 'Não foi possível alterar a senha agora.', 500);
    }

    unset($_SESSION['senha_falhas'], $_SESSION['senha_bloqueado_ate']);
    return resultadoCadastro(true, 'Senha alterada com sucesso!');
}
