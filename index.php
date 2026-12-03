<?php
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/conecta.php';

$state = getAppState();

// Sem sessão autenticada: manda para a tela de login
if (empty($state['authenticated'])) {
    header('Location: login.php');
    exit;
}

$publicState = getPublicClientState($state);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Biblioteca Digital • Fatec Araraquara</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="js/tailwind-config.js"></script>
  <link rel="stylesheet" href="css/global.css" />
</head>
<body class="bg-[#f7f3eb] dark:bg-[#141210] text-[#2c251e] dark:text-stone-100 min-h-screen flex flex-col">

  <!-- LAYOUT PRINCIPAL: BARRA LATERAL ESQUERDA FIXA + ÁREA DA ESTANTE -->
  <div class="flex flex-1 min-h-screen w-full">

    <?php require __DIR__ . '/php/sidebar.php'; ?>

    <!-- COLUNA DIREITA: CABEÇALHO SUPERIOR + CONTEÚDO -->
    <div class="flex-1 flex flex-col min-w-0">

      <?php require __DIR__ . '/php/header.php'; ?>

      <!-- CONTEÚDO PRINCIPAL -->
      <main class="flex-1 p-3 md:p-5">
        <?php if (!empty($state['dbError'])): ?>
          <div class="mb-4 px-4 py-3 rounded-xl bg-red-100 border border-red-300 text-red-900 text-xs flex flex-wrap items-center justify-between gap-2">
            <span><strong>⚠️ Conexão com o Banco de Dados:</strong> <?= e($state['dbError']) ?> (Verifique se o MySQL do XAMPP está ativo na porta 3308 e se o <code>schema.sql</code> foi importado).</span>
          </div>
        <?php endif; ?>
        <?php require __DIR__ . '/php/estantes.php'; ?>
        <?php require __DIR__ . '/php/colecoes.php'; ?>
        <?php require __DIR__ . '/php/emprestimos.php'; ?>
        <?php require __DIR__ . '/php/suporte.php'; ?>
        <?php require __DIR__ . '/php/gestao.php'; ?>
        <?php require __DIR__ . '/php/gestao_usuarios.php'; ?>
        <?php require __DIR__ . '/php/perfil.php'; ?>
      </main>
    </div>
  </div>
  
  <?php require __DIR__ . '/php/footer.php'; ?>

  <?php require __DIR__ . '/php/modais.php'; ?>

  <!-- Estado inicial serializado pelo PHP -->
  <script id="initial-state" type="application/json"><?= json_encode($publicState, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>

  <!-- Módulos JS (?v= evita usar versão antiga em cache do navegador) -->
   <script src="js/confirma_senha.js?v=<?= (int) filemtime(__DIR__ . '/js/confirma_senha.js') ?>"></script>
  <script src="js/app.js?v=<?= (int) filemtime(__DIR__ . '/js/app.js') ?>"></script>
  <script src="js/estantes.js?v=<?= (int) filemtime(__DIR__ . '/js/estantes.js') ?>"></script>
  <script src="js/colecoes.js?v=<?= (int) filemtime(__DIR__ . '/js/colecoes.js') ?>"></script>
  <script src="js/emprestimos.js?v=<?= (int) filemtime(__DIR__ . '/js/emprestimos.js') ?>"></script>
  <script src="js/suporte.js?v=<?= (int) filemtime(__DIR__ . '/js/suporte.js') ?>"></script>
  <script src="js/gestao.js?v=<?= (int) filemtime(__DIR__ . '/js/gestao.js') ?>"></script>
  <script src="js/gestao_usuarios.js?v=<?= (int) filemtime(__DIR__ . '/js/gestao_usuarios.js') ?>"></script>
  <script src="js/perfil.js?v=<?= (int) filemtime(__DIR__ . '/js/perfil.js') ?>"></script>
  <script src="js/modais.js?v=<?= (int) filemtime(__DIR__ . '/js/modais.js') ?>"></script>
  
</body>
</html>
