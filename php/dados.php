<?php
/**
 * Funções simples que buscam os dados do sistema direto do banco MySQL.
 */

// Busca todas as categorias cadastradas
function buscarCategorias($con)
{
    $lista = [];
    $res = mysqli_query($con, "SELECT nome FROM categorias ORDER BY id ASC");

    if ($res) {
        while ($linha = mysqli_fetch_assoc($res)) {
            $lista[] = $linha['nome'];
        }
    }

    return $lista;
}

// Busca os cursos no formato ['ADS' => 'Análise e Desenv. de Sistemas', ...]
function buscarCursos($con)
{
    $cursos = [];
    $res = mysqli_query($con, "SELECT codigo, nome FROM cursos ORDER BY codigo ASC");

    if ($res) {
        while ($linha = mysqli_fetch_assoc($res)) {
            $cursos[$linha['codigo']] = $linha['nome'];
        }
    }

    return $cursos;
}

// Busca os termos do dicionário acadêmico
function buscarGlossario($con)
{
    $glossario = [];
    $res = mysqli_query($con, "SELECT termo, definicao FROM glossario ORDER BY id ASC");

    if ($res) {
        while ($linha = mysqli_fetch_assoc($res)) {
            $glossario[$linha['termo']] = $linha['definicao'];
        }
    }

    return $glossario;
}

// Busca os usuários e organiza por nível (1 = Aluno, 2 = Bibliotecário, 3 = Admin)
function buscarUsuarios($con, $idPreferido = 0)
{
    $porNivel = [];
    $todos = [];
    $res = mysqli_query($con, "SELECT * FROM usuarios ORDER BY id ASC");

    if ($res) {
        while ($linha = mysqli_fetch_assoc($res)) {
            $usuario = formatarUsuario($linha);
            $todos[] = $usuario;

            $nivel = $usuario['role'];
            // Guarda 1 usuário por nível para o menu rápido, priorizando o usuário logado
            if (!isset($porNivel[$nivel]) || $usuario['id'] == $idPreferido) {
                $porNivel[$nivel] = $usuario;
            }
        }
    }

    ksort($porNivel);
    return ['porNivel' => $porNivel, 'todos' => $todos];
}

// Busca todos os livros do acervo
function buscarLivros($con)
{
    $livros = [];
    $res = mysqli_query($con, "SELECT * FROM livros ORDER BY id ASC");

    if ($res) {
        while ($linha = mysqli_fetch_assoc($res)) {
            $sinopse = $linha['sinopse'] ?? '';
            $pt = trim($linha['trecho_pt'] ?? '');
            $en = trim($linha['trecho_en'] ?? '');

            // Separa os parágrafos por linha em branco; se não houver trecho, usa a sinopse
            $trechoPt = $pt !== '' ? explode("\n\n", $pt) : [$sinopse];
            $trechoEn = $en !== '' ? explode("\n\n", $en) : [$sinopse];

            $livros[] = [
                'id'        => (int) $linha['id'],
                'title'     => $linha['titulo'],
                'author'    => $linha['autor'],
                'category'  => $linha['categoria'],
                'course'    => $linha['curso'],
                'format'    => $linha['formato'],
                'stock'     => (int) $linha['estoque'],
                'loans'     => (int) $linha['emprestimos'],
                'rating'    => (float) $linha['nota'],
                'bg'        => $linha['cor_capa'],
                'cover'     => $linha['imagem_capa'] ?? '',
                'pdfUrl'    => $linha['pdf_url'] ?? '',
                'synopsis'  => $sinopse,
                'excerptPt' => $trechoPt,
                'excerptEn' => $trechoEn,
            ];
        }
    }

    return $livros;
}

// Busca as coleções de um usuário agrupadas pelo nome
function buscarColecoes($con, $usuarioId)
{
    $grupos = [];
    $stmt = mysqli_prepare($con, "SELECT id, livro_id, nome FROM colecoes WHERE usuario_id = ? ORDER BY livro_id ASC, id ASC");
    if (!$stmt) return [];

    mysqli_stmt_bind_param($stmt, "i", $usuarioId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    while ($res && ($linha = mysqli_fetch_assoc($res))) {
        $nome = $linha['nome'];
        if (!isset($grupos[$nome])) {
            $grupos[$nome] = [
                'id'   => (int) $linha['id'],
                'name' => $nome,
                'ids'  => [],
            ];
        }
        if ($linha['livro_id'] !== null) {
            $grupos[$nome]['ids'][] = (int) $linha['livro_id'];
        }
    }

    mysqli_stmt_close($stmt);
    return array_values($grupos);
}

// Busca os empréstimos (Aluno vê só os seus; Bibliotecário/Admin vê todos)
function buscarEmprestimos($con, $nivel, $usuarioId)
{
    $lista = [];
    $sql = "SELECT e.id, e.livro_id, l.titulo, u.ra,
                   DATE_FORMAT(e.data_emprestimo, '%d/%m/%Y') AS data_fmt,
                   DATE_FORMAT(e.data_devolucao, '%d/%m/%Y') AS devolucao_fmt,
                   e.renovacao_solicitada_at,
                   e.status
            FROM emprestimos e
            INNER JOIN livros l ON l.id = e.livro_id
            INNER JOIN usuarios u ON u.id = e.usuario_id";

    if ($nivel == 1) {
        $stmt = mysqli_prepare($con, $sql . " WHERE e.usuario_id = ? ORDER BY e.id DESC");
        if (!$stmt) return [];
        mysqli_stmt_bind_param($stmt, "i", $usuarioId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
    } else {
        $stmt = null;
        $res = mysqli_query($con, $sql . " ORDER BY e.id DESC");
    }

    while ($res && ($linha = mysqli_fetch_assoc($res))) {
        $lista[] = [
            'id'     => (int) $linha['id'],
            'bookId' => (int) $linha['livro_id'],
            'title'  => $linha['titulo'],
            'ra'     => $linha['ra'],
            'date'   => $linha['data_fmt'],
            'due'    => $linha['devolucao_fmt'],
            'status' => $linha['status'],
            'renewalRequested' => $linha['renovacao_solicitada_at'] !== null,
        ];
    }

    if ($stmt) {
        mysqli_stmt_close($stmt);
    }

    return $lista;
}

// Busca as avaliações agrupadas por ID do livro
function buscarAvaliacoes($con)
{
    $avaliacoes = [];
    $sql = "SELECT a.livro_id, a.estrelas, a.comentario, u.nome, u.curso
            FROM avaliacoes a
            INNER JOIN usuarios u ON u.id = a.usuario_id
            ORDER BY a.id DESC";
    $res = mysqli_query($con, $sql);

    if ($res) {
        while ($linha = mysqli_fetch_assoc($res)) {
            $livroId = (int) $linha['livro_id'];
            $avaliacoes[$livroId][] = [
                'user'  => $linha['nome'] . ' (' . $linha['curso'] . ')',
                'stars' => (int) $linha['estrelas'],
                'text'  => $linha['comentario'],
            ];
        }
    }

    return $avaliacoes;
}

// Busca os trechos grifados pelo usuário atual
function buscarGrifos($con, $usuarioId)
{
    $grifos = [];
    $stmt = mysqli_prepare($con, "SELECT livro_id, texto FROM grifos WHERE usuario_id = ? ORDER BY id ASC");
    if (!$stmt) return [];

    mysqli_stmt_bind_param($stmt, "i", $usuarioId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    while ($res && ($linha = mysqli_fetch_assoc($res))) {
        $livroId = (int) $linha['livro_id'];
        $grifos[$livroId][] = $linha['texto'];
    }

    mysqli_stmt_close($stmt);
    return $grifos;
}

// Busca os chamados de suporte enviados
function buscarSuporte($con)
{
    $chamados = [];
    $sql = "SELECT id, email, mensagem, status, DATE_FORMAT(data_envio, '%d/%m/%Y %H:%i') AS data_fmt
            FROM suporte ORDER BY id DESC";
    $res = mysqli_query($con, $sql);

    if ($res) {
        while ($linha = mysqli_fetch_assoc($res)) {
            $chamados[] = [
                'id'      => (int) $linha['id'],
                'email'   => $linha['email'],
                'message' => $linha['mensagem'],
                'date'    => $linha['data_fmt'],
                'status'  => $linha['status'],
            ];
        }
    }

    return $chamados;
}
