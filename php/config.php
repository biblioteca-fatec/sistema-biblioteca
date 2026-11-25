<?php
/**
 * Configuração central, sessão e helpers do sistema.
 */

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    $savePath = session_save_path();
    if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
        $localSessionsDir = __DIR__ . DIRECTORY_SEPARATOR . 'sessions';
        if (!is_dir($localSessionsDir)) {
            @mkdir($localSessionsDir, 0775, true);
        }
        if (is_dir($localSessionsDir) && is_writable($localSessionsDir)) {
            session_save_path($localSessionsDir);
        }
    }
    session_start();
} elseif (session_status() === PHP_SESSION_NONE) {
    $localSessionsDir = __DIR__ . DIRECTORY_SEPARATOR . 'sessions';
    if (!is_dir($localSessionsDir)) {
        @mkdir($localSessionsDir, 0775, true);
    }
    if (is_dir($localSessionsDir) && is_writable($localSessionsDir)) {
        session_save_path($localSessionsDir);
        session_start();
    }
}

require_once __DIR__ . '/dados.php';

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_COVERS_DIR', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'covers');
define('UPLOAD_COVERS_WEB', 'uploads/covers/');

/**
 * Escapa saída HTML para prevenir XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Calcula o prefixo relativo correto para a pasta css/ mesmo se uma seção for aberta diretamente.
 */
function getCssBase(string $currentFile): string
{
    $script = $_SERVER['SCRIPT_FILENAME'] ?? '';
    if ($script !== '' && basename($script) === basename($currentFile)) {
        return '../css/';
    }
    return 'css/';
}

/**
 * Garante que o diretório de capas exista quando necessário.
 */
function ensureUploadDir(): void
{
    if (!is_dir(UPLOAD_COVERS_DIR)) {
        mkdir(UPLOAD_COVERS_DIR, 0775, true);
    }
}

/**
 * Retorna o estado atual salvo em sessão (ou inicializa com os dados seed).
 */
function getAppState(): array
{
    if (!isset($_SESSION['biblioteca_state']) || !is_array($_SESSION['biblioteca_state'])) {
        $_SESSION['biblioteca_state'] = getInitialLibraryData();
    }
    return $_SESSION['biblioteca_state'];
}

/**
 * Persiste o estado atualizado na sessão PHP.
 */
function saveAppState(array $state): void
{
    $_SESSION['biblioteca_state'] = $state;
}

/**
 * Restaura os dados iniciais de demonstração.
 */
function resetAppState(): array
{
    $_SESSION['biblioteca_state'] = getInitialLibraryData();
    return $_SESSION['biblioteca_state'];
}

/**
 * Retorna os dados do usuário atualmente ativo conforme o nível RBAC.
 */
function getCurrentUser(array $state): array
{
    $role = (int) ($state['currentRole'] ?? 1);
    return $state['users'][$role] ?? $state['users'][1];
}

/**
 * Conta empréstimos/reservas ativos (não devolvidos).
 */
function countActiveLoans(array $state): int
{
    $count = 0;
    foreach ($state['loans'] as $loan) {
        if (($loan['status'] ?? '') !== 'Devolvido') {
            $count++;
        }
    }
    return $count;
}

/**
 * Verifica senha usando SHA-256 + Salt.
 */
function verifySaltedPassword(string $password, array $user): bool
{
    $salt = (string) ($user['salt'] ?? '');
    $expected = (string) ($user['passwordHash'] ?? '');
    if ($salt === '' || $expected === '') {
        return false;
    }
    $calculated = hash('sha256', $salt . $password);
    return hash_equals($expected, $calculated);
}

/**
 * Retorna o estado público seguro para o front-end (sem hashes/salts de senha).
 */
function getPublicClientState(array $state): array
{
    $safeUsers = [];
    foreach ($state['users'] as $roleId => $user) {
        unset($user['salt'], $user['passwordHash']);
        $safeUsers[$roleId] = $user;
    }

    return [
        'currentRole' => (int) $state['currentRole'],
        'currentUser' => $safeUsers[(int) $state['currentRole']] ?? $safeUsers[1],
        'categories' => array_values($state['categories']),
        'courses' => $state['courses'],
        'users' => $safeUsers,
        'books' => array_values($state['books']),
        'collections' => array_values($state['collections']),
        'loans' => array_values($state['loans']),
        'reviews' => $state['reviews'],
        'highlights' => $state['highlights'],
        'glossary' => $state['glossary'],
        'supportTickets' => array_values($state['supportTickets']),
        'notifications' => array_values($state['notifications']),
        'activeLoansCount' => countActiveLoans($state),
    ];
}
