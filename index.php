<?php
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/conecta.php';

$state = getAppState();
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
        <?php require __DIR__ . '/php/estantes.php'; ?>
        <?php require __DIR__ . '/php/colecoes.php'; ?>
        <?php require __DIR__ . '/php/emprestimos.php'; ?>
        <?php require __DIR__ . '/php/suporte.php'; ?>
        <?php require __DIR__ . '/php/gestao.php'; ?>
      </main>
    </div>
  </div>

  <?php require __DIR__ . '/php/modais.php'; ?>

  <!-- Estado inicial serializado pelo PHP -->
  <script id="initial-state" type="application/json"><?= json_encode($publicState, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>

  <!-- Módulos JS -->
  <script src="js/app.js"></script>
  <script src="js/estantes.js"></script>
  <script src="js/colecoes.js"></script>
  <script src="js/emprestimos.js"></script>
  <script src="js/suporte.js"></script>
  <script src="js/gestao.js"></script>
  <script src="js/modais.js"></script>
</body>
</html>
