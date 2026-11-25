<?php
/**
 * API PHP procedural para operações da Biblioteca Digital.
 */

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(bool $ok, string $message = '', array $extra = [], int $status = 200): void
{
    http_response_code($status);
    echo json_encode(
        array_merge(['ok' => $ok, 'message' => $message], $extra),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

function getRequestPayload(): array
{
    if (!empty($_POST)) {
        return $_POST;
    }
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return [];
}

function removeUploadedCoverFile(?string $coverPath): void
{
    if (!$coverPath || !str_starts_with($coverPath, UPLOAD_COVERS_WEB)) {
        return;
    }
    $fileName = basename($coverPath);
    $fullPath = UPLOAD_COVERS_DIR . DIRECTORY_SEPARATOR . $fileName;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

$state = getAppState();
$payload = getRequestPayload();
$action = (string) ($payload['action'] ?? ($_GET['action'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'state') {
    jsonResponse(true, '', ['state' => getPublicClientState($state)]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Método HTTP não permitido.', [], 405);
}

$currentRole = (int) ($state['currentRole'] ?? 1);
$currentUser = getCurrentUser($state);

switch ($action) {
    case 'switch_role': {
        $role = (int) ($payload['role'] ?? 1);
        if (!isset($state['users'][$role])) {
            jsonResponse(false, 'Nível de acesso inválido.', [], 400);
        }
        $state['currentRole'] = $role;
        saveAppState($state);
        jsonResponse(true, 'Perfil alterado com sucesso.', ['state' => getPublicClientState($state)]);
    }

    case 'login': {
        $ra = trim((string) ($payload['ra'] ?? ''));
        $password = (string) ($payload['password'] ?? '');

        if ($ra === '' || $password === '') {
            jsonResponse(false, 'Informe o RA/Matrícula e a senha.', [], 400);
        }

        $matchedRole = null;
        foreach ($state['users'] as $roleId => $user) {
            if (strcasecmp($user['ra'], $ra) === 0 && verifySaltedPassword($password, $user)) {
                $matchedRole = (int) $roleId;
                break;
            }
        }

        if ($matchedRole === null) {
            jsonResponse(false, 'RA/Matrícula ou senha inválidos (verificação SHA-256 + Salt).', [], 401);
        }

        $state['currentRole'] = $matchedRole;
        saveAppState($state);
        $logged = getCurrentUser($state);
        jsonResponse(true, 'Sessão autenticada como ' . $logged['name'] . '!', [
            'state' => getPublicClientState($state),
        ]);
    }

    case 'recover_password': {
        $ra = trim((string) ($payload['ra'] ?? ''));
        $targetEmail = $currentUser['email'];
        foreach ($state['users'] as $user) {
            if ($ra !== '' && strcasecmp($user['ra'], $ra) === 0) {
                $targetEmail = $user['email'];
                break;
            }
        }
        jsonResponse(true, 'E-mail de redefinição enviado para ' . $targetEmail . '.');
    }

    case 'save_book': {
        if ($currentRole < 2) {
            jsonResponse(false, 'Permissão negada. Acesso restrito a Bibliotecário ou Admin.', [], 403);
        }

        $id = (int) ($payload['id'] ?? 0);
        $title = trim((string) ($payload['title'] ?? ''));
        $author = trim((string) ($payload['author'] ?? ''));
        $category = trim((string) ($payload['category'] ?? ''));
        $course = trim((string) ($payload['course'] ?? ''));
        $format = trim((string) ($payload['format'] ?? 'PDF'));
        $stock = max(0, (int) ($payload['stock'] ?? 0));
        $synopsis = trim((string) ($payload['synopsis'] ?? ''));

        if ($title === '' || $author === '') {
            jsonResponse(false, 'Título e autor são obrigatórios.', [], 400);
        }
        if (!in_array($category, $state['categories'], true)) {
            $category = $state['categories'][0];
        }
        if (!array_key_exists($course, $state['courses'])) {
            $course = 'ADS';
        }
        if (!in_array($format, ['PDF', 'FÍSICO'], true)) {
            $format = 'PDF';
        }

        $uploadedCoverPath = null;
        if (isset($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
                jsonResponse(false, 'Erro no upload da imagem de capa.', [], 400);
            }
            if ($_FILES['cover']['size'] > 3 * 1024 * 1024) {
                jsonResponse(false, 'A imagem de capa deve ter no máximo 3 MB.', [], 400);
            }

            $allowedExt = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['cover']['tmp_name']);
            if (!isset($allowedExt[$mime])) {
                jsonResponse(false, 'Formato de imagem inválido. Use JPG, PNG, WEBP ou GIF.', [], 400);
            }

            ensureUploadDir();
            $fileName = 'capa_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowedExt[$mime];
            $dest = UPLOAD_COVERS_DIR . DIRECTORY_SEPARATOR . $fileName;
            if (!move_uploaded_file($_FILES['cover']['tmp_name'], $dest)) {
                jsonResponse(false, 'Não foi possível salvar a imagem enviada.', [], 500);
            }
            $uploadedCoverPath = UPLOAD_COVERS_WEB . $fileName;
        }

        if ($id > 0) {
            $updated = false;
            foreach ($state['books'] as &$book) {
                if ((int) $book['id'] === $id) {
                    $book['title'] = $title;
                    $book['author'] = $author;
                    $book['category'] = $category;
                    $book['course'] = $course;
                    $book['format'] = $format;
                    $book['stock'] = $stock;
                    if ($synopsis !== '') {
                        $book['synopsis'] = $synopsis;
                    }
                    if ($uploadedCoverPath !== null) {
                        removeUploadedCoverFile($book['cover'] ?? '');
                        $book['cover'] = $uploadedCoverPath;
                    }
                    $updated = true;
                    break;
                }
            }
            unset($book);

            if (!$updated) {
                if ($uploadedCoverPath !== null) {
                    removeUploadedCoverFile($uploadedCoverPath);
                }
                jsonResponse(false, 'Obra não encontrada para edição.', [], 404);
            }
        } else {
            $maxId = 0;
            foreach ($state['books'] as $b) {
                $maxId = max($maxId, (int) $b['id']);
            }
            $newId = $maxId + 1;
            $palette = ['bg-[#2b579a]', 'bg-[#0d7a6f]', 'bg-[#9e2622]', 'bg-[#0e7c47]', 'bg-[#4a3723]', 'bg-[#5b21b6]'];
            $bg = $palette[$newId % count($palette)];
            $finalSynopsis = $synopsis !== '' ? $synopsis : 'Obra cadastrada no acervo da Fatec Araraquara.';

            array_unshift($state['books'], [
                'id' => $newId,
                'title' => $title,
                'author' => $author,
                'category' => $category,
                'course' => $course,
                'format' => $format,
                'stock' => $stock,
                'loans' => 0,
                'rating' => 5.0,
                'bg' => $bg,
                'cover' => $uploadedCoverPath ?? '',
                'synopsis' => $finalSynopsis,
                'excerptPt' => [
                    '1. Visão Geral da Obra: ' . $finalSynopsis,
                    'Material catalogado no sistema da Biblioteca Digital Fatec Araraquara para consulta acadêmica.'
                ],
                'excerptEn' => [
                    '1. Book Overview (Translated): ' . $finalSynopsis,
                    'Material cataloged in the Fatec Araraquara Digital Library for academic reference.'
                ],
            ]);
        }

        saveAppState($state);
        jsonResponse(true, 'Obra salva com sucesso!', ['state' => getPublicClientState($state)]);
    }

    case 'remove_cover': {
        if ($currentRole < 2) {
            jsonResponse(false, 'Permissão negada.', [], 403);
        }
        $id = (int) ($payload['id'] ?? 0);
        foreach ($state['books'] as &$book) {
            if ((int) $book['id'] === $id) {
                removeUploadedCoverFile($book['cover'] ?? '');
                $book['cover'] = '';
                break;
            }
        }
        unset($book);
        saveAppState($state);
        jsonResponse(true, 'Capa removida com sucesso.', ['state' => getPublicClientState($state)]);
    }

    case 'delete_book': {
        if ($currentRole < 2) {
            jsonResponse(false, 'Permissão negada.', [], 403);
        }
        $id = (int) ($payload['id'] ?? 0);
        $newBooks = [];
        foreach ($state['books'] as $book) {
            if ((int) $book['id'] === $id) {
                removeUploadedCoverFile($book['cover'] ?? '');
                continue;
            }
            $newBooks[] = $book;
        }
        $state['books'] = $newBooks;
        foreach ($state['collections'] as &$col) {
            $col['ids'] = array_values(array_filter($col['ids'], fn($bid) => (int) $bid !== $id));
        }
        unset($col);
        saveAppState($state);
        jsonResponse(true, 'Obra removida do acervo.', ['state' => getPublicClientState($state)]);
    }

    case 'reserve_book': {
        $bookId = (int) ($payload['bookId'] ?? 0);
        $foundIndex = null;
        foreach ($state['books'] as $idx => $book) {
            if ((int) $book['id'] === $bookId) {
                $foundIndex = $idx;
                break;
            }
        }
        if ($foundIndex === null) {
            jsonResponse(false, 'Obra não encontrada.', [], 404);
        }
        if ((int) $state['books'][$foundIndex]['stock'] <= 0) {
            jsonResponse(false, 'Sem exemplares físicos disponíveis no momento.', [], 400);
        }

        $state['books'][$foundIndex]['stock'] -= 1;
        $state['books'][$foundIndex]['loans'] += 1;

        $today = date('d/m/Y');
        $due = date('d/m/Y', strtotime('+14 days'));
        array_unshift($state['loans'], [
            'id' => (int) (microtime(true) * 1000),
            'bookId' => $bookId,
            'title' => $state['books'][$foundIndex]['title'],
            'ra' => $currentUser['ra'],
            'date' => $today,
            'due' => $due,
            'status' => 'Reservado',
        ]);

        saveAppState($state);
        jsonResponse(true, 'Reserva realizada! Notificação enviada para ' . $currentUser['email'] . '.', [
            'state' => getPublicClientState($state),
        ]);
    }

    case 'renew_loan': {
        $loanId = (int) ($payload['loanId'] ?? 0);
        $updated = false;
        foreach ($state['loans'] as &$loan) {
            if ((int) ($loan['id'] ?? 0) === $loanId) {
                if (($loan['status'] ?? '') === 'Devolvido') {
                    jsonResponse(false, 'Empréstimo já devolvido não pode ser renovado.', [], 400);
                }
                $parsed = DateTime::createFromFormat('d/m/Y', (string) $loan['due']);
                $baseDate = $parsed ?: new DateTime();
                $baseDate->modify('+14 days');
                $loan['due'] = $baseDate->format('d/m/Y');
                $loan['status'] = 'Renovado';
                $updated = true;
                break;
            }
        }
        unset($loan);

        if (!$updated) {
            jsonResponse(false, 'Empréstimo não encontrado.', [], 404);
        }
        saveAppState($state);
        jsonResponse(true, 'Empréstimo renovado por mais 14 dias!', ['state' => getPublicClientState($state)]);
    }

    case 'return_loan': {
        $loanId = (int) ($payload['loanId'] ?? 0);
        $bookIdToRestore = 0;
        $updated = false;
        foreach ($state['loans'] as &$loan) {
            if ((int) ($loan['id'] ?? 0) === $loanId) {
                if (($loan['status'] ?? '') === 'Devolvido') {
                    jsonResponse(false, 'Este exemplar já foi devolvido.', [], 400);
                }
                $loan['status'] = 'Devolvido';
                $bookIdToRestore = (int) ($loan['bookId'] ?? 0);
                $updated = true;
                break;
            }
        }
        unset($loan);

        if (!$updated) {
            jsonResponse(false, 'Empréstimo não encontrado.', [], 404);
        }

        if ($bookIdToRestore > 0) {
            foreach ($state['books'] as &$book) {
                if ((int) $book['id'] === $bookIdToRestore) {
                    $book['stock'] += 1;
                    break;
                }
            }
            unset($book);
        }

        saveAppState($state);
        jsonResponse(true, 'Devolução registrada e estoque atualizado.', ['state' => getPublicClientState($state)]);
    }

    case 'create_collection': {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            jsonResponse(false, 'Informe o nome da coleção.', [], 400);
        }
        $state['collections'][] = [
            'id' => (int) (microtime(true) * 1000),
            'name' => $name,
            'ids' => [],
        ];
        saveAppState($state);
        jsonResponse(true, 'Coleção criada com sucesso!', ['state' => getPublicClientState($state)]);
    }

    case 'add_to_collection': {
        $bookId = (int) ($payload['bookId'] ?? 0);
        $collectionId = (int) ($payload['collectionId'] ?? 0);

        if (empty($state['collections'])) {
            $state['collections'][] = ['id' => 1, 'name' => 'Minhas Leituras', 'ids' => []];
        }

        $targetName = '';
        $alreadyExists = false;
        foreach ($state['collections'] as &$col) {
            if ($collectionId === 0 || (int) $col['id'] === $collectionId) {
                $targetName = $col['name'];
                if (in_array($bookId, $col['ids'], true)) {
                    $alreadyExists = true;
                } else {
                    $col['ids'][] = $bookId;
                }
                break;
            }
        }
        unset($col);

        saveAppState($state);
        $msg = $alreadyExists
            ? 'Esta obra já está na coleção "' . $targetName . '".'
            : 'Adicionado à coleção "' . $targetName . '"!';
        jsonResponse(true, $msg, ['state' => getPublicClientState($state)]);
    }

    case 'remove_from_collection': {
        $bookId = (int) ($payload['bookId'] ?? 0);
        $collectionId = (int) ($payload['collectionId'] ?? 0);
        foreach ($state['collections'] as &$col) {
            if ((int) $col['id'] === $collectionId) {
                $col['ids'] = array_values(array_filter($col['ids'], fn($bid) => (int) $bid !== $bookId));
                break;
            }
        }
        unset($col);
        saveAppState($state);
        jsonResponse(true, 'Obra removida da coleção.', ['state' => getPublicClientState($state)]);
    }

    case 'add_review': {
        $bookId = (int) ($payload['bookId'] ?? 0);
        $stars = max(1, min(5, (int) ($payload['stars'] ?? 5)));
        $text = trim((string) ($payload['text'] ?? ''));

        if ($text === '') {
            jsonResponse(false, 'Escreva um comentário para avaliar.', [], 400);
        }

        if (!isset($state['reviews'][$bookId]) || !is_array($state['reviews'][$bookId])) {
            $state['reviews'][$bookId] = [];
        }

        array_unshift($state['reviews'][$bookId], [
            'user' => $currentUser['name'] . ' (' . $currentUser['course'] . ')',
            'stars' => $stars,
            'text' => $text,
        ]);

        // Recalcula nota média ponderada com a nota base da obra
        foreach ($state['books'] as &$book) {
            if ((int) $book['id'] === $bookId) {
                $list = $state['reviews'][$bookId];
                $sum = array_sum(array_map(fn($r) => (int) $r['stars'], $list));
                $book['rating'] = round(($book['rating'] + ($sum / count($list))) / 2, 1);
                break;
            }
        }
        unset($book);

        saveAppState($state);
        jsonResponse(true, 'Avaliação publicada!', ['state' => getPublicClientState($state)]);
    }

    case 'add_highlight': {
        $bookId = (int) ($payload['bookId'] ?? 0);
        $text = trim((string) ($payload['text'] ?? ''));
        if ($text === '') {
            jsonResponse(false, 'Selecione um trecho do texto primeiro.', [], 400);
        }
        if (!isset($state['highlights'][$bookId]) || !is_array($state['highlights'][$bookId])) {
            $state['highlights'][$bookId] = [];
        }
        if (!in_array($text, $state['highlights'][$bookId], true)) {
            $state['highlights'][$bookId][] = $text;
        }
        saveAppState($state);
        jsonResponse(true, 'Trecho grifado e salvo!', ['state' => getPublicClientState($state)]);
    }

    case 'submit_support': {
        $email = trim((string) ($payload['email'] ?? ''));
        $message = trim((string) ($payload['message'] ?? ''));
        if ($email === '' || $message === '') {
            jsonResponse(false, 'Preencha o e-mail institucional e a mensagem.', [], 400);
        }
        array_unshift($state['supportTickets'], [
            'id' => (int) (microtime(true) * 1000),
            'email' => $email,
            'message' => $message,
            'date' => date('d/m/Y H:i'),
            'status' => 'Enviado',
        ]);
        saveAppState($state);
        jsonResponse(true, 'Chamado enviado para o suporte institucional da Fatec Araraquara!', [
            'state' => getPublicClientState($state),
        ]);
    }

    case 'reset_demo': {
        $state = resetAppState();
        jsonResponse(true, 'Dados de demonstração restaurados.', ['state' => getPublicClientState($state)]);
    }

    default:
        jsonResponse(false, 'Ação desconhecida.', [], 400);
}
