<?php
/**
 * Configuração da sessão, helpers simples e montagem do estado vindo do banco.
 */

// Inicia a sessão (usa pasta local se a pasta padrão do PHP não tiver permissão)
if (session_status() === PHP_SESSION_NONE) {
    $pastaSessao = session_save_path();
    if (PHP_SAPI === 'cli' || $pastaSessao === '' || !is_writable($pastaSessao)) {
        $pastaLocal = __DIR__ . '/sessions';
        if (!is_dir($pastaLocal)) {
            @mkdir($pastaLocal, 0775, true);
        }
        if (is_dir($pastaLocal)) {
            session_save_path($pastaLocal);
        }
    }
    // Cookie de sessão inacessível ao JavaScript e protegido contra CSRF simples
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/conecta.php';
if ($con) {
    mysqli_set_charset($con, 'utf8mb4');
}
require_once __DIR__ . '/dados.php';

define('PASTA_CAPAS_FISICA', dirname(__DIR__) . '/uploads/covers/');
define('PASTA_CAPAS_WEB', 'uploads/covers/');

// Protege textos exibidos no HTML contra XSS
function e($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// Garante que tabelas e colunas extras existam mesmo se o usuário importou a versão antiga do schema.sql
function prepararBanco($con)
{
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS categorias (id INT AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(80) NOT NULL UNIQUE)");
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS cursos (codigo VARCHAR(10) PRIMARY KEY, nome VARCHAR(120) NOT NULL)");
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS glossario (id INT AUTO_INCREMENT PRIMARY KEY, termo VARCHAR(60) NOT NULL UNIQUE, definicao TEXT NOT NULL)");
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS grifos (id INT AUTO_INCREMENT PRIMARY KEY, livro_id INT NOT NULL, usuario_id INT NOT NULL, texto TEXT NOT NULL)");

    $pedidoRenovacao = mysqli_query($con, "SHOW COLUMNS FROM emprestimos LIKE 'renovacao_solicitada_at'");
    if ($pedidoRenovacao && mysqli_num_rows($pedidoRenovacao) === 0) {
        mysqli_query($con, "ALTER TABLE emprestimos ADD COLUMN renovacao_solicitada_at DATETIME DEFAULT NULL AFTER data_devolucao");
    }

    $statusEmprestimo = mysqli_query($con, "SHOW COLUMNS FROM emprestimos LIKE 'status'");
    if ($statusEmprestimo && ($infoStatus = mysqli_fetch_assoc($statusEmprestimo)) && strpos($infoStatus['Type'], "'Solicitado'") === false) {
        mysqli_query($con, "ALTER TABLE emprestimos MODIFY status ENUM('Solicitado', 'Reservado', 'Em andamento', 'Renovado', 'Devolvido') NOT NULL DEFAULT 'Reservado'");
    }

    // Permite coleções vazias (livro_id nulo)
    $col = mysqli_query($con, "SHOW COLUMNS FROM colecoes LIKE 'livro_id'");
    if ($col && ($info = mysqli_fetch_assoc($col)) && $info['Null'] === 'NO') {
        mysqli_query($con, "ALTER TABLE colecoes MODIFY livro_id INT NULL");
    }

    // Adiciona data_envio em suporte se ainda não existir
    $sup = mysqli_query($con, "SHOW COLUMNS FROM suporte LIKE 'data_envio'");
    if ($sup && mysqli_num_rows($sup) === 0) {
        mysqli_query($con, "ALTER TABLE suporte ADD COLUMN data_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
    }

    // Adiciona colunas de trechos em livros se ainda não existirem
    $pt = mysqli_query($con, "SHOW COLUMNS FROM livros LIKE 'trecho_pt'");
    if ($pt && mysqli_num_rows($pt) === 0) {
        mysqli_query($con, "ALTER TABLE livros ADD COLUMN trecho_pt TEXT DEFAULT NULL, ADD COLUMN trecho_en TEXT DEFAULT NULL");
    }

    // Armazena o link externo do PDF sem exigir recriação do banco existente
    $pdfUrl = mysqli_query($con, "SHOW COLUMNS FROM livros LIKE 'pdf_url'");
    if ($pdfUrl && mysqli_num_rows($pdfUrl) === 0) {
        mysqli_query($con, "ALTER TABLE livros ADD COLUMN pdf_url VARCHAR(2048) DEFAULT NULL AFTER imagem_capa");
    }

    // Preenche categorias, cursos e glossário caso tenham acabado de ser criados
    $rCat = mysqli_query($con, "SELECT COUNT(*) AS total FROM categorias");
    if ($rCat && (int) mysqli_fetch_assoc($rCat)['total'] === 0) {
        mysqli_query($con, "INSERT IGNORE INTO categorias (nome) SELECT DISTINCT categoria FROM livros WHERE categoria <> ''");
    }

    $rCur = mysqli_query($con, "SELECT COUNT(*) AS total FROM cursos");
    if ($rCur && (int) mysqli_fetch_assoc($rCur)['total'] === 0) {
        mysqli_query($con, "INSERT IGNORE INTO cursos (codigo, nome) VALUES ('ADS','Análise e Desenv. de Sistemas'),('GCO','Gestão Comercial'),('GEM','Gestão Empresarial'),('SEG','Segurança da Informação')");
    }

    $rGlo = mysqli_query($con, "SELECT COUNT(*) AS total FROM glossario");
    if ($rGlo && (int) mysqli_fetch_assoc($rGlo)['total'] === 0) {
        mysqli_query($con, "INSERT IGNORE INTO glossario (termo, definicao) VALUES ('prepared','Instrução SQL pré-compilada que impede ataques de injeção de SQL.'),('normalização','Organização estrutural das tabelas para eliminar redundância de dados.'),('procedural','Estilo de programação baseado em funções e procedimentos sequenciais.'),('integridade','Garantia de consistência e validade das relações entre chaves primárias e estrangeiras.'),('tls','Protocolo criptográfico que protege a comunicação em redes e navegadores (HTTPS).'),('acid','Atomicidade, Consistência, Isolamento e Durabilidade em transações de banco de dados.'),('uml','Linguagem de Modelagem Unificada utilizada para especificar e documentar sistemas.')");
    }
}

// Ajusta o caminho da pasta css/ quando um arquivo de php/ é aberto direto
function getCssBase($arquivoAtual)
{
    $executado = $_SERVER['SCRIPT_FILENAME'] ?? '';
    if ($executado !== '' && basename($executado) === basename($arquivoAtual)) {
        return '../css/';
    }
    return 'css/';
}

// Converte uma linha da tabela usuarios para o formato usado no site
function formatarUsuario($linha)
{
    $nivelTexto = $linha['nivel'] ?? 'Aluno';
    $nivel = 1;
    if ($nivelTexto === 'Bibliotecario') {
        $nivel = 2;
    } elseif ($nivelTexto === 'Admin') {
        $nivel = 3;
    }

    $nome  = $linha['nome'];
    $ra    = $linha['ra'];
    $curso = $linha['curso'];

    $etiquetas = [
        1 => ["$nome (Aluno/Prof.)", "Nível 1 • Aluno(a)", "Leitor", "text-emerald-700", "RA: $ra • Curso: $curso", "RA: $ra • Nível 1 (Aluno)"],
        2 => ["$nome (Bibliotecário)", "Nível 2 • Bibliotecário", "Acervo", "text-amber-700", "Matrícula: $ra • Gestão Acervo", "$ra • Nível 2 (Bibliotecário)"],
        3 => ["$nome (Admin)", "Nível 3 • Admin", "Total", "text-red-700", "Matrícula: $ra • Acesso Total", "$ra • Nível 3 (Administrador)"],
    ];
    $info = $etiquetas[$nivel];

    return [
        'id'           => (int) $linha['id'],
        'role'         => $nivel,
        'name'         => $nome,
        'fullName'     => $info[0],
        'roleLabel'    => $info[1],
        'levelBadge'   => $info[2],
        'badgeClass'   => $info[3],
        'ra'           => $ra,
        'raDisplay'    => $info[4],
        'adminMeta'    => $info[5],
        'course'       => $curso,
        'email'        => $linha['email'],
        'avatar'       => strtoupper(substr($nome, 0, 1)),
        'salt'         => $linha['salt'],
        'passwordHash' => $linha['senha_hash'],
    ];
}

// Carrega todo o estado da aplicação direto do MySQL
function getAppState()
{
    global $con;

    // Se o MySQL não conectou, devolve estado vazio com a mensagem de erro
    if (!$con) {
        return [
            'dbConnected'    => false,
            'dbError'        => mysqli_connect_error() ?: 'Não foi possível conectar ao MySQL.',
            'currentRole'    => 1,
            'categories'     => [],
            'courses'        => [],
            'users'          => [1 => [
                'id' => 0, 'role' => 1, 'name' => 'Offline', 'fullName' => 'Offline (Sem banco)',
                'roleLabel' => 'Sem banco', 'levelBadge' => 'Offline', 'badgeClass' => 'text-red-700',
                'ra' => '', 'raDisplay' => 'MySQL desconectado', 'adminMeta' => 'Sem banco',
                'course' => 'ADS', 'email' => '', 'avatar' => '!',
            ]],
            'allUsers'       => [],
            'books'          => [],
            'collections'    => [],
            'loans'          => [],
            'reviews'        => [],
            'highlights'     => [],
            'glossary'       => [],
            'supportTickets' => [],
            'notifications'  => ['Erro ao conectar ao banco de dados.'],
        ];
    }

    $nivelSessao = (int) ($_SESSION['currentRole'] ?? 1);
    $idSessao    = (int) ($_SESSION['currentUserId'] ?? 0);

    prepararBanco($con);

    $dadosUsuarios = buscarUsuarios($con, $idSessao);
    $porNivel      = $dadosUsuarios['porNivel'];
    $todosUsuarios = $dadosUsuarios['todos'];

    if (empty($porNivel)) {
        return [
            'dbConnected'    => false,
            'dbError'        => 'Tabela usuarios vazia. Importe o schema.sql no banco biblioteca_fatec.',
            'currentRole'    => 1,
            'categories'     => [],
            'courses'        => [],
            'users'          => [1 => ['id' => 0, 'role' => 1, 'name' => 'Sem usuário', 'fullName' => 'Sem usuário', 'roleLabel' => 'Importe o schema.sql', 'levelBadge' => 'Vazio', 'badgeClass' => 'text-red-700', 'ra' => '', 'raDisplay' => 'Tabela usuarios vazia', 'adminMeta' => 'Tabela usuarios vazia', 'course' => 'ADS', 'email' => '', 'avatar' => '!']],
            'allUsers'       => [],
            'books'          => [],
            'collections'    => [],
            'loans'          => [],
            'reviews'        => [],
            'highlights'     => [],
            'glossary'       => [],
            'supportTickets' => [],
            'notifications'  => ['Importe o arquivo schema.sql no banco biblioteca_fatec.'],
        ];
    }

    // O usuário vem SOMENTE da sessão autenticada (nada de "primeiro usuário" por padrão)
    $usuarioAtual = null;
    foreach ($todosUsuarios as $candidato) {
        if ($idSessao > 0 && $candidato['id'] === $idSessao) {
            $usuarioAtual = $candidato;
            break;
        }
    }

    if ($usuarioAtual === null) {
        unset($_SESSION['currentUserId'], $_SESSION['currentRole']);
        return ['dbConnected' => true, 'dbError' => null, 'authenticated' => false];
    }

    $nivelSessao = $usuarioAtual['role'];
    $_SESSION['currentRole'] = $nivelSessao;

    $livros = buscarLivros($con);
    $emprestimos = buscarEmprestimos($con, $nivelSessao, $usuarioAtual['id']);
    $notificacoes = [];

    foreach ($emprestimos as $emprestimo) {
        if ($emprestimo['status'] === 'Devolvido') {
            continue;
        }

        if ($emprestimo['status'] === 'Solicitado') {
            $notificacoes[] = [
                'title' => $nivelSessao > 1 ? 'Pedido de livro físico' : 'Pedido enviado',
                'message' => $nivelSessao > 1
                    ? $emprestimo['title'] . ' • RA: ' . $emprestimo['ra'] . ' • Empréstimo #' . $emprestimo['id']
                    : $emprestimo['title'] . ' • Aguardando aprovação da bibliotecária.',
            ];
            continue;
        }

        $mensagem = $emprestimo['title'] . ' • devolução até ' . $emprestimo['due'];
        if ($nivelSessao > 1) {
            $mensagem .= ' • RA: ' . $emprestimo['ra'];
        }

        $notificacoes[] = [
            'title' => $emprestimo['status'] === 'Renovado' ? 'Reserva renovada' : 'Reserva confirmada',
            'message' => $mensagem,
        ];

        if ($nivelSessao > 1 && !empty($emprestimo['renewalRequested'])) {
            $notificacoes[] = [
                'title' => 'Pedido de renovação',
                'message' => $emprestimo['title'] . ' • RA: ' . $emprestimo['ra'] . ' • Empréstimo #' . $emprestimo['id'],
            ];
        }
    }

    if (!$notificacoes) {
        $notificacoes[] = [
            'title' => 'Nenhuma reserva ativa',
            'message' => 'As informações de devolução aparecerão aqui após uma reserva.',
        ];
    }

    return [
        'dbConnected'    => true,
        'dbError'        => null,
        'authenticated'  => true,
        'currentRole'    => $nivelSessao,
        'categories'     => buscarCategorias($con),
        'courses'        => buscarCursos($con),
        // Só o usuário logado vai para o estado; a lista completa fica restrita ao Admin
        'users'          => [$nivelSessao => $usuarioAtual],
        'allUsers'       => $nivelSessao === 3 ? $todosUsuarios : [$usuarioAtual],
        'books'          => $livros,
        'collections'    => buscarColecoes($con, $usuarioAtual['id']),
        'loans'          => $emprestimos,
        'reviews'        => buscarAvaliacoes($con),
        'highlights'     => buscarGrifos($con, $usuarioAtual['id']),
        'glossary'       => buscarGlossario($con),
        'supportTickets' => buscarSuporte($con),
        'notifications'  => $notificacoes,
    ];
}

// Retorna o usuário atualmente selecionado
function getCurrentUser($state)
{
    $role = (int) ($state['currentRole'] ?? 1);
    return $state['users'][$role] ?? reset($state['users']);
}

// Conta quantos empréstimos ainda não foram devolvidos
function countActiveLoans($state)
{
    $total = 0;
    foreach ($state['loans'] as $loan) {
        if ($loan['status'] !== 'Devolvido') {
            $total++;
        }
    }
    return $total;
}

// Verifica a senha usando SHA-256 + Salt
function verifySaltedPassword($senha, $usuario)
{
    $calculado = hash('sha256', ($usuario['salt'] ?? '') . $senha);
    return hash_equals($usuario['passwordHash'] ?? '', $calculado);
}

// Remove dados sensíveis (salt e senha) antes de enviar o estado para o JavaScript
function getPublicClientState($state)
{
    $usuariosSeguros = [];
    foreach ($state['users'] as $roleId => $u) {
        unset($u['salt'], $u['passwordHash']);
        $usuariosSeguros[$roleId] = $u;
    }

    $roleAtual = (int) ($state['currentRole'] ?? 1);

    return [
        'currentRole'      => $roleAtual,
        'currentUser'      => $usuariosSeguros[$roleAtual] ?? reset($usuariosSeguros),
        'categories'       => $state['categories'],
        'courses'          => $state['courses'],
        'users'            => $usuariosSeguros,
        'books'            => $state['books'],
        'collections'      => $state['collections'],
        'loans'            => $state['loans'],
        'reviews'          => $state['reviews'],
        'highlights'       => $state['highlights'],
        'glossary'         => $state['glossary'],
        'supportTickets'   => $state['supportTickets'],
        'notifications'    => $state['notifications'],
        'activeLoansCount' => countActiveLoans($state),
    ];
}
