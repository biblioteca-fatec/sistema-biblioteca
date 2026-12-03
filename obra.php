<?php
require_once __DIR__ . '/php/config.php';

$state = getAppState();

// Sem sessão autenticada: manda para a tela de login
if (empty($state['authenticated'])) {
    header('Location: login.php');
    exit;
}

$publicState = getPublicClientState($state);
$currentUser = getCurrentUser($state);
$cursos = $state['courses'] ?? [];
$livros = $state['books'] ?? [];

// Busca o livro pelo ?id= da URL (se não vier ID, abre o primeiro livro do acervo)
$livroId = (int) ($_GET['id'] ?? 0);
$livro = null;

if ($livroId > 0) {
    foreach ($livros as $item) {
        if ((int) $item['id'] === $livroId) {
            $livro = $item;
            break;
        }
    }
} elseif (!empty($livros)) {
    $livro = $livros[0];
    $livroId = (int) $livro['id'];
}

$avaliacoesLivro = $livro ? ($state['reviews'][$livro['id']] ?? []) : [];

// Busca até 5 livros relacionados da mesma categoria ou mesmo curso
$relacionados = [];
if ($livro) {
    foreach ($livros as $item) {
        if ((int) $item['id'] === (int) $livro['id']) {
            continue;
        }
        if ($item['category'] === $livro['category'] || $item['course'] === $livro['course']) {
            $relacionados[] = $item;
            if (count($relacionados) >= 5) {
                break;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $livro ? e($livro['title']) . ' • ' : '' ?>Biblioteca Digital • Fatec Araraquara</title>

    <script>
        if (localStorage.getItem('biblioteca_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="js/tailwind-config.js"></script>
    <link rel="stylesheet" href="css/global.css" />
</head>
      <?php if (!empty($state['dbError'])): ?>
        <div class="px-4 py-3 rounded-xl bg-red-100 border border-red-300 text-red-900 text-xs">
          <strong>⚠️ Conexão com o Banco de Dados:</strong> <?= e($state['dbError']) ?>
        </div>
      <?php endif; ?>

      <?php if (!$livro): ?>
        <section class="bg-[#fbf8f2] dark:bg-[#1b1815] border border-[#d6c7ae] dark:border-stone-800 rounded-3xl p-8 text-center space-y-3">
          <h1 class="text-xl font-extrabold">Obra não encontrada</h1>
          <p class="text-sm text-stone-500 dark:text-stone-400">O livro solicitado não foi localizado no acervo.</p>
          <a href="index.php" class="inline-block px-5 py-2.5 rounded-xl bg-[#4a3723] text-white text-xs font-bold hover:opacity-90 transition">
            ← Voltar para a Estante
          </a>
        </section>
      <?php else: ?>
        <?php
          $semEstoque = (int) $livro['stock'] <= 0;
          $livroDigital = $livro['format'] !== 'FÍSICO';
          $emprestimoAtual = null;
          foreach ($state['loans'] ?? [] as $emprestimo) {
              if ((int) $emprestimo['bookId'] === (int) $livro['id']
                  && $emprestimo['ra'] === $currentUser['ra']
                  && $emprestimo['status'] !== 'Devolvido') {
                  $emprestimoAtual = $emprestimo;
                  break;
              }
          }
          $pedidoPendente = $emprestimoAtual && $emprestimoAtual['status'] === 'Solicitado';
          $reservaDesabilitada = $livroDigital || $semEstoque || (bool) $emprestimoAtual;
          $cursoNome = $cursos[$livro['course']] ?? $livro['course'];
          // Obra física tem exemplares e reserva; obra com PDF tem leitura online (pode ter os dois)
          $temFisico = $livro['format'] === 'FÍSICO';
          $temPdf = $livro['format'] === 'PDF' || !empty($livro['pdfUrl']);
          $rotuloFormato = ($temFisico && $temPdf) ? 'FÍSICO + PDF' : $livro['format'];
        ?>

        <!-- BLOCO 1: HERO CARD PRINCIPAL -->
        <section class="bg-[#fbf8f2] dark:bg-[#1b1815] border border-[#d6c7ae] dark:border-stone-800 rounded-3xl p-4 sm:p-6 shadow-lg">
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- COLUNA ESQUERDA: CAPA + STATUS -->
            <div class="lg:col-span-3 flex flex-col items-center">
              <?php if (!empty($livro['cover'])): ?>
                <div class="w-48 h-64 rounded-2xl shadow-xl overflow-hidden <?= e($livro['bg']) ?>">
                  <img src="<?= e($livro['cover']) ?>" alt="<?= e($livro['title']) ?>" class="w-full h-full object-cover" />
                </div>
              <?php else: ?>
                <div class="w-48 h-64 rounded-2xl shadow-xl overflow-hidden p-4 text-white flex flex-col justify-between <?= e($livro['bg']) ?>">
                  <div class="flex justify-between items-center text-[11px] font-bold">
                    <span class="px-2 py-0.5 rounded bg-black/30"><?= e($livro['course']) ?></span>
                    <span class="px-2 py-0.5 rounded bg-white text-stone-900"><?= e($rotuloFormato) ?></span>
                  </div>
                  <div>
                    <p class="text-[11px] uppercase tracking-wider opacity-85 mb-1"><?= e($livro['category']) ?></p>
                    <h2 class="text-base font-extrabold leading-snug"><?= e($livro['title']) ?></h2>
                  </div>
                  <div class="border-t border-white/20 pt-2 text-[11px] flex justify-between opacity-90">
                    <span class="truncate mr-2"><?= e($livro['author']) ?></span>
                    <span>★ <?= number_format((float) $livro['rating'], 1) ?></span>
                  </div>
                </div>
              <?php endif; ?>

              <div class="mt-3 flex flex-wrap justify-center gap-1.5 text-xs">
                <span class="px-2.5 py-1 rounded-lg bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 font-semibold">
                  Acervo Fatec
                </span>
                <span id="bookStatusBadge" class="px-2.5 py-1 rounded-lg font-semibold text-white <?= ($temFisico && $semEstoque) ? 'bg-stone-500' : 'bg-emerald-700' ?>">
                  <?= !$temFisico ? 'Leitura online' : ($semEstoque ? 'Sem estoque físico' : 'Disponível') ?>
                </span>
              </div>
            </div>

            <!-- COLUNA CENTRAL: METADADOS, SINOPSE E FICHA TÉCNICA -->
            <div class="lg:col-span-6 space-y-4">
              <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-[#b21e23]"><?= e($livro['category']) ?></p>
                <h1 class="text-2xl sm:text-3xl font-extrabold mt-1 leading-tight"><?= e($livro['title']) ?></h1>
                <p class="text-xs text-stone-500 dark:text-stone-400 mt-1.5">
                  por <strong class="text-[#2c251e] dark:text-stone-100"><?= e($livro['author']) ?></strong>
                  &nbsp;|&nbsp; Curso: <strong class="text-[#2c251e] dark:text-stone-100"><?= e($cursoNome) ?></strong>
                  &nbsp;|&nbsp; Formato: <strong class="text-[#2c251e] dark:text-stone-100"><?= e($rotuloFormato) ?></strong>
                </p>
                <div class="flex flex-wrap items-center gap-2 mt-2 text-xs">
                  <span class="text-amber-500 font-bold text-sm">★★★★★</span>
                  <span id="bookRatingText" class="font-bold"><?= number_format((float) $livro['rating'], 1) ?> / 5</span>
                  <span id="bookReviewCountText" class="text-stone-500 dark:text-stone-400">(<?= count($avaliacoesLivro) ?> avaliação(ões))</span>
                </div>
              </div>
<!-- <body class="bg-[#f7f3eb] dark:bg-[#141210] text-[#2c251e] dark:text-stone-100 min-h-screen"> -->
  <body>

    <div class="flex flex-1 min-h-screen w-full">

        <!-- SIDEBAR IGUAL AO DA PÁGINA INICIAL -->
        <?php require __DIR__ . '/php/sidebar.php'; ?>

        <!-- CONTEÚDO DA PÁGINA -->
        <div class="flex-1 flex flex-col min-w-0">

              <!-- GRADE DE ESPECIFICAÇÕES -->
              <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-1 text-xs">
                <div class="p-2.5 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
                  <p class="text-stone-500 dark:text-stone-400 text-[11px]">Acesso</p>
                  <p class="font-bold text-emerald-700 dark:text-emerald-400 mt-0.5">Gratuito (RA)</p>
                </div>
                <div class="p-2.5 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
                  <p class="text-stone-500 dark:text-stone-400 text-[11px]">Idioma</p>
                  <p class="font-bold mt-0.5">PT / EN</p>
                </div>
                <div class="p-2.5 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
                  <p class="text-stone-500 dark:text-stone-400 text-[11px]">Curso</p>
                  <p class="font-bold mt-0.5"><?= e($livro['course']) ?></p>
                </div>
                <?php if ($temFisico): ?>
                <div class="p-2.5 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
                  <p class="text-stone-500 dark:text-stone-400 text-[11px]">Estoque Físico</p>
                  <p id="bookStockValue" class="font-bold mt-0.5"><?= (int) $livro['stock'] ?> unid.</p>
                </div>
                <div class="p-2.5 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800 col-span-2 sm:col-span-1">
                  <p class="text-stone-500 dark:text-stone-400 text-[11px]">Empréstimos</p>
                  <p id="bookLoansValue" class="font-bold mt-0.5"><?= (int) $livro['loans'] ?></p>
                </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- COLUNA DIREITA: PILHA DE AÇÕES -->
            <div class="lg:col-span-3 p-4 rounded-2xl bg-[#f2eadc] dark:bg-stone-900 border border-[#d6c7ae] dark:border-stone-800 space-y-2.5 text-xs">
              <?php if ($temFisico): ?>
              <button
                type="button"
                id="reserveBookPageBtn"
                onclick="reserveBookPage()"
                <?= $reservaDesabilitada ? 'disabled' : '' ?>
                class="w-full py-3 px-4 rounded-xl bg-[#b21e23] text-white font-bold hover:opacity-90 transition flex items-center justify-center gap-2 shadow <?= $reservaDesabilitada ? 'opacity-50 cursor-not-allowed' : '' ?>">
                <span>📅</span>
                <span><?= $pedidoPendente ? 'Pedido aguardando aprovação' : ($emprestimoAtual ? 'Estoque esgotado no momento' : ($livroDigital ? 'Sem exemplar físico' : ($semEstoque ? 'Estoque esgotado no momento' : ($currentUser['role'] === 1 ? 'Pedir livro físico' : 'Reservar Exemplar Físico')))) ?></span>
              </button>
              <?php endif; ?>

              <?php if ($temFisico && $temPdf): ?>
              <div class="text-center text-[11px] text-stone-500 dark:text-stone-400">ou</div>
              <?php endif; ?>

              <?php if ($temPdf): ?>
              <button type="button" onclick="openBookPdf()" class="w-full py-3 px-4 rounded-xl bg-[#4a3723] text-white border-2 border-amber-400 font-bold flex items-center justify-center gap-2 shadow">
                <span>📖</span>
                <span>Leia Online</span>
              </button>
              <?php endif; ?>

              <button type="button" onclick="saveToCollectionPage()" class="w-full py-2.5 px-4 rounded-xl bg-[#fbf8f2] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 font-semibold hover:border-[#4a3723] transition flex items-center justify-center gap-2">
                <span>🔖</span>
                <span>Salvar na coleção</span>
              </button>

              <button type="button" onclick="shareNoDownloadPage()" class="w-full py-2 px-3 rounded-xl text-stone-600 dark:text-stone-300 hover:underline text-center font-medium">
                🔗 Compartilhar Leitura
              </button>
            <!-- CABEÇALHO SIMPLES DA PÁGINA EXTERNA 
            <?php require __DIR__ . '/php/header.php'; ?>

            <div class="flex items-center gap-2 text-xs ml-auto mr-6 mt-3">
                <a href="index.php" class="px-3 py-1.5 rounded-xl bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 font-semibold hover:opacity-85 transition">
                    ← Voltar para a Estante
                </a>
            </div>
              -->
            <main class="flex-1 px-3 sm:px-6 py-6">
                <div class="max-w-6xl mx-auto space-y-6">

                    <?php if (!empty($state['dbError'])): ?>
                        <div class="px-4 py-3 rounded-xl bg-red-100 border border-red-300 text-red-900 text-xs">
                            <strong>⚠️ Conexão com o Banco de Dados:</strong> <?= e($state['dbError']) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!$livro): ?>
                        <section class="bg-[#fbf8f2] dark:bg-[#1b1815] border border-[#d6c7ae] dark:border-stone-800 rounded-3xl p-8 text-center space-y-3">
                            <h1 class="text-xl font-extrabold">Obra não encontrada</h1>
                            <p class="text-sm text-stone-500 dark:text-stone-400">O livro solicitado não foi localizado no acervo.</p>
                            <a href="index.php" class="inline-block px-5 py-2.5 rounded-xl bg-[#4a3723] text-white text-xs font-bold hover:opacity-90 transition">
                                ← Voltar para a Estante
                            </a>
                        </section>

                    <?php else: ?>
                        <?php
                            $semEstoque = (int) $livro['stock'] <= 0;
                            $cursoNome = $cursos[$livro['course']] ?? $livro['course'];
                        ?>

                        <!-- BLOCO 1: HERO CARD PRINCIPAL -->
                        <section class="bg-[#fbf8f2] dark:bg-[#1b1815] border border-[#d6c7ae] dark:border-stone-800 rounded-3xl p-4 sm:p-6 shadow-lg">
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                                <!-- COLUNA ESQUERDA: CAPA + STATUS -->
                                <div class="lg:col-span-3 flex flex-col items-center">
                                    <?php if (!empty($livro['cover'])): ?>
                                        <div class="w-48 h-64 rounded-2xl shadow-xl overflow-hidden <?= e($livro['bg']) ?>">
                                            <img src="<?= e($livro['cover']) ?>" alt="<?= e($livro['title']) ?>" class="w-full h-full object-cover" />
                                        </div>
                                    <?php else: ?>
                                        <div class="w-48 h-64 rounded-2xl shadow-xl overflow-hidden p-4 text-white flex flex-col justify-between <?= e($livro['bg']) ?>">
                                            <div class="flex justify-between items-center text-[11px] font-bold">
                                                <span class="px-2 py-0.5 rounded bg-black/30"><?= e($livro['course']) ?></span>
                                                <span class="px-2 py-0.5 rounded bg-white text-stone-900"><?= e($livro['format']) ?></span>
                                            </div>
                                            <div>
                                                <p class="text-[11px] uppercase tracking-wider opacity-85 mb-1"><?= e($livro['category']) ?></p>
                                                <h2 class="text-base font-extrabold leading-snug"><?= e($livro['title']) ?></h2>
                                            </div>
                                            <div class="border-t border-white/20 pt-2 text-[11px] flex justify-between opacity-90">
                                                <span class="truncate mr-2"><?= e($livro['author']) ?></span>
                                                <span>★ <?= number_format((float) $livro['rating'], 1) ?></span>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="mt-3 flex flex-wrap justify-center gap-1.5 text-xs">
                                        <span class="px-2.5 py-1 rounded-lg bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 font-semibold">
                                            Acervo Fatec
                                        </span>
                                        <span id="bookStatusBadge" class="px-2.5 py-1 rounded-lg font-semibold text-white <?= $semEstoque ? 'bg-stone-500' : 'bg-emerald-700' ?>">
                                            <?= $semEstoque ? 'Sem estoque físico' : 'Disponível' ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- COLUNA CENTRAL: METADADOS, SINOPSE E FICHA TÉCNICA -->
                                <div class="lg:col-span-6 space-y-4">
                                    <div>
                                        <p class="text-xs font-extrabold uppercase tracking-wider text-[#b21e23]"><?= e($livro['category']) ?></p>
                                        <h1 class="text-2xl sm:text-3xl font-extrabold mt-1 leading-tight"><?= e($livro['title']) ?></h1>
                                        <p class="text-xs text-stone-500 dark:text-stone-400 mt-1.5">
                                            por <strong class="text-[#2c251e] dark:text-stone-100"><?= e($livro['author']) ?></strong>
                                            &nbsp;|&nbsp; Curso: <strong class="text-[#2c251e] dark:text-stone-100"><?= e($cursoNome) ?></strong>
                                            &nbsp;|&nbsp; Formato: <strong class="text-[#2c251e] dark:text-stone-100"><?= e($livro['format']) ?></strong>
                                        </p>
                                        <div class="flex flex-wrap items-center gap-2 mt-2 text-xs">
                                            <span class="text-amber-500 font-bold text-sm">★★★★★</span>
                                            <span id="bookRatingText" class="font-bold"><?= number_format((float) $livro['rating'], 1) ?> / 5</span>
                                            <span id="bookReviewCountText" class="text-stone-500 dark:text-stone-400">(<?= count($avaliacoesLivro) ?> avaliação(ões))</span>
                                        </div>
                                    </div>

                                    <div class="border-t border-[#e5dccb] dark:border-stone-800 pt-3 space-y-2">
                                        <p class="text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Sobre a obra</p>
                                        <p class="text-sm leading-relaxed"><?= e($livro['synopsis']) ?></p>

                                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
                                            <button type="button" onclick="togglePanel('reportBox')" class="text-stone-500 dark:text-stone-400 hover:text-[#b21e23] underline">
                                                ⚑ Relatar um problema com este livro
                                            </button>
                                            <span class="text-[#b21e23] font-semibold">Leitura acadêmica sem download</span>
                                        </div>

                                        <!-- Formulário rápido para relatar problema (envia para tabela suporte) -->
                                        <form id="reportBox" onsubmit="submitReportProblem(event)" class="hidden mt-2 p-3 rounded-2xl bg-[#f2eadc] dark:bg-stone-900 border border-[#d6c7ae] dark:border-stone-700 space-y-2 text-xs">
                                            <label for="reportMessageInput" class="block font-bold">Descreva o problema encontrado nesta obra:</label>
                                            <textarea id="reportMessageInput" required rows="2" placeholder="Ex.: Erro de formatação no trecho, dados do autor ou estoque..." class="w-full p-2 rounded-xl bg-white dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700"></textarea>
                                            <div class="flex justify-end gap-2">
                                                <button type="button" onclick="togglePanel('reportBox')" class="px-3 py-1.5 rounded-lg border border-[#d6c7ae] dark:border-stone-700 font-semibold">Cancelar</button>
                                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#b21e23] text-white font-bold hover:opacity-90 transition">Enviar Relato</button>
                                            </div>
                                        </form>
                                    </div>

                                    <!-- GRADE DE ESPECIFICAÇÕES -->
                                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-1 text-xs">
                                        <div class="p-2.5 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
                                            <p class="text-stone-500 dark:text-stone-400 text-[11px]">Acesso</p>
                                            <p class="font-bold text-emerald-700 dark:text-emerald-400 mt-0.5">Gratuito (RA)</p>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
                                            <p class="text-stone-500 dark:text-stone-400 text-[11px]">Idioma</p>
                                            <p class="font-bold mt-0.5">PT / EN</p>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
                                            <p class="text-stone-500 dark:text-stone-400 text-[11px]">Curso</p>
                                            <p class="font-bold mt-0.5"><?= e($livro['course']) ?></p>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
                                            <p class="text-stone-500 dark:text-stone-400 text-[11px]">Estoque Físico</p>
                                            <p id="bookStockValue" class="font-bold mt-0.5"><?= (int) $livro['stock'] ?> unid.</p>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800 col-span-2 sm:col-span-1">
                                            <p class="text-stone-500 dark:text-stone-400 text-[11px]">Empréstimos</p>
                                            <p id="bookLoansValue" class="font-bold mt-0.5"><?= (int) $livro['loans'] ?></p>
                                        </div>
                                    </div>
                                </div>

                                <!-- COLUNA DIREITA: PILHA DE AÇÕES -->
                                <div class="lg:col-span-3 p-4 rounded-2xl bg-[#f2eadc] dark:bg-stone-900 border border-[#d6c7ae] dark:border-stone-800 space-y-2.5 text-xs">
                                    <button
                                        type="button"
                                        id="reserveBookPageBtn"
                                        onclick="reserveBookPage()"
                                        <?= $semEstoque ? 'disabled' : '' ?>
                                        class="w-full py-3 px-4 rounded-xl bg-[#b21e23] text-white font-bold hover:opacity-90 transition flex items-center justify-center gap-2 shadow <?= $semEstoque ? 'opacity-50 cursor-not-allowed' : '' ?>">
                                        <span>📅</span>
                                        <span><?= $semEstoque ? 'Sem Exemplar Disponível' : 'Reservar Exemplar Físico' ?></span>
                                    </button>

                                    <div class="text-center text-[11px] text-stone-500 dark:text-stone-400">ou</div>

                                    <button type="button" onclick="openBookPdf()" class="w-full py-3 px-4 rounded-xl bg-[#4a3723] text-white border-2 border-amber-400 font-bold flex items-center justify-center gap-2 shadow">
                                        <span>📖</span>
                                        <span>Leia Online</span>
                                    </button>

                                    <div class="text-center text-[11px] text-stone-500 dark:text-stone-400">ou</div>

                                    <button type="button" onclick="toggleAudioBanner()" class="w-full py-2.5 px-4 rounded-xl bg-[#fbf8f2] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 font-semibold hover:border-amber-500 transition flex items-center justify-center gap-2">
                                        <span>🎧</span>
                                        <span id="audioActionLabel">Ouvir Audiobook (03:40)</span>
                                    </button>

                                    <button type="button" onclick="saveToCollectionPage()" class="w-full py-2.5 px-4 rounded-xl bg-[#fbf8f2] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 font-semibold hover:border-[#4a3723] transition flex items-center justify-center gap-2">
                                        <span>🔖</span>
                                        <span>Salvar nas Coleções</span>
                                    </button>

                                    <button type="button" onclick="shareNoDownloadPage()" class="w-full py-2 px-3 rounded-xl text-stone-600 dark:text-stone-300 hover:underline text-center font-medium">
                                        🔗 Compartilhar Leitura
                                    </button>
                                </div>

                            </div>
                        </section>

                        <!-- PLAYER DE AUDIOBOOK -->
                        <section id="audioBanner" class="hidden bg-[#fbf8f2] dark:bg-[#1b1815] border-2 border-amber-500/60 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs shadow">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#4a3723] text-white flex items-center justify-center text-lg shrink-0">🎧</div>
                                <div>
                                    <p class="font-bold text-sm">Audiobook — <?= e($livro['title']) ?></p>
                                    <p id="audioTime" class="text-stone-500 dark:text-stone-400 font-mono">Continua de 03:40</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button id="audioBtn" type="button" onclick="toggleAudio()" class="px-4 py-2 rounded-xl bg-[#4a3723] text-white font-bold hover:opacity-90 transition">
                                    ▶️ Reproduzir
                                </button>
                                <button type="button" onclick="toggleAudioBanner()" class="px-3 py-2 rounded-xl bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 font-semibold">
                                    Fechar
                                </button>
                            </div>
                        </section>

                        <!-- BLOCO 2: O QUE OS LEITORES DESTACARAM -->
                        <section class="bg-[#fbf8f2] dark:bg-[#1b1815] border border-[#d6c7ae] dark:border-stone-800 rounded-3xl p-4 sm:p-6 shadow">
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                                <div class="lg:col-span-4 space-y-3">
                                    <h2 class="font-bold text-base">O que os leitores destacaram</h2>

                                    <div class="grid grid-cols-2 gap-3 text-xs">
                                        <div class="flex items-center gap-2">
                                            <span class="w-8 h-8 rounded-full bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 flex items-center justify-center shrink-0">★</span>
                                            <div>
                                                <p id="statRating" class="font-bold">Nota <?= number_format((float) $livro['rating'], 1) ?></p>
                                                <p class="text-stone-500 dark:text-stone-400 text-[11px]">Média Fatec</p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <span class="w-8 h-8 rounded-full bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 flex items-center justify-center shrink-0">💬</span>
                                            <div>
                                                <p id="statReviews" class="font-bold"><?= count($avaliacoesLivro) ?> opinião(ões)</p>
                                                <p class="text-stone-500 dark:text-stone-400 text-[11px]">Avaliações</p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <span class="w-8 h-8 rounded-full bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 flex items-center justify-center shrink-0">📖</span>
                                            <div>
                                                <p class="font-bold"><?= e($livro['format']) ?></p>
                                                <p class="text-stone-500 dark:text-stone-400 text-[11px]">Formato</p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <span class="w-8 h-8 rounded-full bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 flex items-center justify-center shrink-0">📚</span>
                                            <div>
                                                <p id="statLoans" class="font-bold"><?= (int) $livro['loans'] ?> reserva(s)</p>
                                                <p class="text-stone-500 dark:text-stone-400 text-[11px]">Empréstimos</p>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="button" onclick="togglePanel('reviewFormBox')" class="w-full py-2.5 rounded-xl bg-emerald-700 text-white text-xs font-bold hover:bg-emerald-800 transition">
                                        + Escrever Avaliação
                                    </button>

                                    <form id="reviewFormBox" onsubmit="submitReviewPage(event)" class="hidden space-y-2 p-3 rounded-2xl bg-[#f2eadc] dark:bg-stone-900 border border-[#d6c7ae] dark:border-stone-700 text-xs">
                                        <select id="revStarsPage" class="w-full p-2 rounded-lg bg-white dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700">
                                            <option value="5">★★★★★ (5.0)</option>
                                            <option value="4">★★★★☆ (4.0)</option>
                                            <option value="3">★★★☆☆ (3.0)</option>
                                        </select>
                                        <input id="revCommentPage" type="text" required placeholder="Escreva sua avaliação sobre a obra..." class="w-full p-2 rounded-lg bg-white dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700" />
                                        <button type="submit" class="w-full py-2 rounded-lg bg-[#4a3723] text-white font-bold hover:opacity-90 transition">Publicar Avaliação</button>
                                    </form>
                                </div>

                                <div id="reviewsCardsGrid" class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs"></div>
                            </div>
                        </section>

                        <!-- BLOCO 4: LIVROS RELACIONADOS -->
                        <section class="bg-[#fbf8f2] dark:bg-[#1b1815] border border-[#d6c7ae] dark:border-stone-800 rounded-3xl p-4 sm:p-6 space-y-4 shadow">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="font-bold text-base">Livros relacionados (<?= e($livro['category']) ?> • <?= e($livro['course']) ?>)</h2>
                                <a href="index.php" class="text-xs font-semibold text-[#b21e23] hover:underline">Ver toda a estante →</a>
                            </div>

                            <?php if (empty($relacionados)): ?>
                                <p class="text-xs text-stone-500 dark:text-stone-400">Nenhuma outra obra relacionada encontrada no momento.</p>
                            <?php else: ?>
                                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3 text-xs">
                                    <?php foreach ($relacionados as $rel): ?>
                                        <a href="obra.php?id=<?= (int) $rel['id'] ?>" class="block p-2.5 rounded-2xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800 hover:border-[#b21e23] transition">
                                            <?php if (!empty($rel['cover'])): ?>
                                                <div class="h-36 rounded-xl overflow-hidden mb-2 <?= e($rel['bg']) ?>">
                                                    <img src="<?= e($rel['cover']) ?>" alt="<?= e($rel['title']) ?>" class="w-full h-full object-cover" />
                                                </div>
                                            <?php else: ?>
                                                <div class="h-36 rounded-xl p-3 text-white flex flex-col justify-between mb-2 <?= e($rel['bg']) ?>">
                                                    <span class="text-[11px] font-bold"><?= e($rel['course']) ?></span>
                                                    <strong class="text-xs leading-tight line-clamp-3"><?= e($rel['title']) ?></strong>
                                                </div>
                                            <?php endif; ?>
                                            <p class="font-bold truncate"><?= e($rel['title']) ?></p>
                                            <p class="text-stone-500 dark:text-stone-400 truncate"><?= e($rel['author']) ?></p>
                                            <p class="text-amber-600 dark:text-amber-400 font-bold mt-1">★ <?= number_format((float) $rel['rating'], 1) ?> • <?= e($rel['format']) ?></p>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </section>

                        <!-- BLOCO 5: PERGUNTAS FREQUENTES -->
                        <section class="bg-[#fbf8f2] dark:bg-[#1b1815] border border-[#d6c7ae] dark:border-stone-800 rounded-3xl p-4 sm:p-6 space-y-2 text-xs shadow">
                            <h2 class="font-bold text-base mb-2">Perguntas Frequentes</h2>
                            <details class="p-3 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
                                <summary class="font-bold cursor-pointer">Como funciona a reserva de exemplar físico na Fatec?</summary>
                                <p class="text-stone-600 dark:text-stone-300 mt-2">Ao clicar em "Reservar Exemplar Físico", o livro fica reservado no seu RA e aparece na aba Empréstimos da página inicial com a data de devolução.</p>
                            </details>
                        </section>

                    <?php endif; ?>

        <!-- BLOCO 2: O QUE OS LEITORES DESTACARAM -->
        <section class="bg-[#fbf8f2] dark:bg-[#1b1815] border border-[#d6c7ae] dark:border-stone-800 rounded-3xl p-4 sm:p-6 shadow">
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-4 space-y-3">
              <h2 class="font-bold text-base">O que os leitores destacaram</h2>
              <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="flex items-center gap-2">
                  <span class="w-8 h-8 rounded-full bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 flex items-center justify-center shrink-0">★</span>
                  <div>
                    <p id="statRating" class="font-bold">Nota <?= number_format((float) $livro['rating'], 1) ?></p>
                    <p class="text-stone-500 dark:text-stone-400 text-[11px]">Média Fatec</p>
                  </div>
                </div>
                <div class="flex items-center gap-2">
                  <span class="w-8 h-8 rounded-full bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 flex items-center justify-center shrink-0">💬</span>
                  <div>
                    <p id="statReviews" class="font-bold"><?= count($avaliacoesLivro) ?> opinião(ões)</p>
                    <p class="text-stone-500 dark:text-stone-400 text-[11px]">Avaliações</p>
                  </div>
                </div>
                <div class="flex items-center gap-2">
                  <span class="w-8 h-8 rounded-full bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 flex items-center justify-center shrink-0">📖</span>
                  <div>
                    <p class="font-bold"><?= e($rotuloFormato) ?></p>
                    <p class="text-stone-500 dark:text-stone-400 text-[11px]">Formato</p>
                  </div>
                </div>
                <?php if ($temFisico): ?>
                <div class="flex items-center gap-2">
                  <span class="w-8 h-8 rounded-full bg-[#f2eadc] dark:bg-stone-800 border border-[#d6c7ae] dark:border-stone-700 flex items-center justify-center shrink-0">📚</span>
                  <div>
                    <p id="statLoans" class="font-bold"><?= (int) $livro['loans'] ?> reserva(s)</p>
                    <p class="text-stone-500 dark:text-stone-400 text-[11px]">Empréstimos</p>
                  </div>
                </div>
                <?php endif; ?>
              </div>

            <!-- Estado inicial enviado pelo PHP -->
            <script id="initial-state" type="application/json"><?= json_encode($publicState, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
            <script>window.OBRA_ATUAL_ID = <?= (int) $livroId ?>;</script>

            <script src="js/app.js?v=<?= (int) filemtime(__DIR__ . '/js/app.js') ?>"></script>
            <script src="js/obra.js?v=<?= (int) filemtime(__DIR__ . '/js/obra.js') ?>"></script>

        </div>
    </div>
            <div id="reviewsCardsGrid" class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs"></div>
          </div>
        </section>

        <!-- BLOCO 4: LIVROS RELACIONADOS -->
        <section class="bg-[#fbf8f2] dark:bg-[#1b1815] border border-[#d6c7ae] dark:border-stone-800 rounded-3xl p-4 sm:p-6 space-y-4 shadow">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-bold text-base">Livros relacionados (<?= e($livro['category']) ?> • <?= e($livro['course']) ?>)</h2>
            <a href="index.php" class="text-xs font-semibold text-[#b21e23] hover:underline">Ver toda a estante →</a>
          </div>

          <?php if (empty($relacionados)): ?>
            <p class="text-xs text-stone-500 dark:text-stone-400">Nenhuma outra obra relacionada encontrada no momento.</p>
          <?php else: ?>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3 text-xs">
              <?php foreach ($relacionados as $rel): ?>
                <a href="obra.php?id=<?= (int) $rel['id'] ?>" class="block p-2.5 rounded-2xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800 hover:border-[#b21e23] transition">
                  <?php if (!empty($rel['cover'])): ?>
                    <div class="h-36 rounded-xl overflow-hidden mb-2 <?= e($rel['bg']) ?>">
                      <img src="<?= e($rel['cover']) ?>" alt="<?= e($rel['title']) ?>" class="w-full h-full object-cover" />
                    </div>
                  <?php else: ?>
                    <div class="h-36 rounded-xl p-3 text-white flex flex-col justify-between mb-2 <?= e($rel['bg']) ?>">
                      <span class="text-[11px] font-bold"><?= e($rel['course']) ?></span>
                      <strong class="text-xs leading-tight line-clamp-3"><?= e($rel['title']) ?></strong>
                    </div>
                  <?php endif; ?>
                  <p class="font-bold truncate"><?= e($rel['title']) ?></p>
                  <p class="text-stone-500 dark:text-stone-400 truncate"><?= e($rel['author']) ?></p>
                  <p class="text-amber-600 dark:text-amber-400 font-bold mt-1">★ <?= number_format((float) $rel['rating'], 1) ?> • <?= e($rel['format']) ?></p>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <?php if ($temFisico): ?>
        <!-- BLOCO 5: PERGUNTAS FREQUENTES -->
        <section class="bg-[#fbf8f2] dark:bg-[#1b1815] border border-[#d6c7ae] dark:border-stone-800 rounded-3xl p-4 sm:p-6 space-y-2 text-xs shadow">
          <h2 class="font-bold text-base mb-2">Perguntas Frequentes</h2>
          <details class="p-3 rounded-xl bg-[#f2eadc] dark:bg-stone-900 border border-[#e5dccb] dark:border-stone-800">
            <summary class="font-bold cursor-pointer">Como funciona a reserva de exemplar físico na Fatec?</summary>
            <p class="text-stone-600 dark:text-stone-300 mt-2">Ao pedir um exemplar físico, a solicitação aparece na aba Empréstimos e aguarda aprovação da bibliotecária. Após a aprovação, o empréstimo fica ativo e o aluno pode pedir renovação pela mesma aba.</p>
          </details>
        </section>
        <?php endif; ?>

      <?php endif; ?>
    </div>
  </main>

  <!-- Estado inicial enviado pelo PHP -->
  
  <script src="js/confirma_senha.js?v=<?= (int) filemtime(__DIR__ . '/js/confirma_senha.js') ?>"></script>
  <script id="initial-state" type="application/json"><?= json_encode($publicState, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
  <script>window.OBRA_ATUAL_ID = <?= (int) $livroId ?>;</script>
  <script src="js/obra.js?v=<?= (int) filemtime(__DIR__ . '/js/obra.js') ?>"></script>
</body>
</html>