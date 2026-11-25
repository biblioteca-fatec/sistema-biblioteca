<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
$currentUser = getCurrentUser($state);
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>modais.css">

<!-- WIDGET FLUTUANTE VLIBRAS -->
<div id="vlibrasWidget" class="vlibras-widget hidden fixed bottom-4 left-24 w-64 bg-blue-900 text-white rounded-2xl shadow-2xl p-4 z-50 border border-blue-400/40">
  <div class="flex items-center justify-between mb-2">
    <span class="font-bold text-xs">🤟 Acessibilidade VLibras</span>
    <button type="button" onclick="toggleLibrasWidget()" class="text-xs bg-blue-800 px-2 py-0.5 rounded hover:bg-blue-700">✕</button>
  </div>
  <div class="bg-blue-950 rounded-xl p-3 text-center">
    <div class="text-3xl mb-1">🧑‍🏫👋</div>
    <p class="text-[11px] text-blue-100">Tradução em Libras ativada para leitura e navegação na Biblioteca Fatec Araraquara.</p>
  </div>
</div>

<!-- MODAL DE DETALHES DO LIVRO + LEITOR PDF, GRIFO, DICIONÁRIO E AUDIOBOOK -->
<div id="bookModal" onclick="handleBackdropClick(event, 'bookModal', closeBookModal)" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-3 md:p-5">
  <div class="modal-card bg-[#fbf8f2] dark:bg-[#1b1815] w-full max-w-5xl max-h-[92vh] rounded-3xl shadow-2xl border border-[#d6c7ae] dark:border-stone-700 flex flex-col overflow-hidden">
    <div class="px-5 py-3.5 border-b border-[#e5dccb] dark:border-stone-800 flex items-center justify-between">
      <div class="flex items-center gap-2.5 min-w-0">
        <span id="modalCourseTag" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#4a3723] text-white shrink-0">ADS</span>
        <h3 id="modalTitle" class="font-bold text-base md:text-lg truncate">Título</h3>
      </div>
      <button type="button" onclick="closeBookModal()" class="w-8 h-8 rounded-full bg-stone-200 dark:bg-stone-800 font-bold hover:bg-[#b21e23] hover:text-white transition shrink-0">✕</button>
    </div>

    <div class="px-5 py-2 bg-[#f2eadc] dark:bg-stone-900 border-b border-[#e5dccb] dark:border-stone-800 flex flex-wrap gap-2 text-xs font-bold">
      <button type="button" onclick="setModalTab('info')" id="mtab-info" class="px-3.5 py-1.5 rounded-lg bg-[#4a3723] text-white">📖 Ficha, Reserva &amp; Avaliações</button>
      <button type="button" onclick="setModalTab('reader')" id="mtab-reader" class="px-3.5 py-1.5 rounded-lg bg-white dark:bg-stone-800">📄 Leitor PDF, Grifo, Dicionário &amp; Audiobook</button>
    </div>

    <div class="p-5 overflow-y-auto flex-1">
      <!-- TAB INFO -->
      <div id="modalTabInfo" class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="flex flex-col items-center">
          <div id="modalCoverBox" class="relative w-44 h-60 rounded-xl shadow-lg overflow-hidden flex flex-col justify-between p-4 text-white"></div>
          <div class="mt-4 w-full space-y-2 text-xs">
            <button type="button" id="reserveBookBtn" onclick="reserveBook()" class="w-full py-2.5 rounded-xl bg-[#4a3723] text-white font-bold hover:opacity-90 transition">📅 Reservar Exemplar Físico</button>
            <button type="button" onclick="saveToCollection()" class="w-full py-2 rounded-xl bg-[#efe7d8] dark:bg-stone-800 font-semibold hover:opacity-90 transition">⭐ Salvar nas Coleções</button>
            <button type="button" onclick="shareNoDownload()" class="w-full py-2 rounded-xl border border-[#d6c7ae] dark:border-stone-700 font-semibold hover:bg-[#f3eadc] dark:hover:bg-stone-800 transition">🔗 Compartilhar Leitura (Sem Download)</button>
          </div>
        </div>

        <div class="md:col-span-2 space-y-4">
          <div>
            <p class="text-xs text-stone-500 dark:text-stone-400">Autor(a): <strong id="modalAuthor" class="text-stone-800 dark:text-stone-200"></strong></p>
            <p class="text-xs text-stone-500 dark:text-stone-400 mt-1">Estoque Físico: <strong id="modalStock"></strong> • Formato: <strong id="modalFormat"></strong></p>
            <p id="modalSynopsis" class="text-sm mt-3 leading-relaxed"></p>
          </div>

          <div class="border-t border-[#e5dccb] dark:border-stone-800 pt-4">
            <h4 class="font-bold text-sm mb-2">⭐ Avaliações dos Alunos e Professores</h4>
            <form onsubmit="addReview(event)" class="flex flex-wrap gap-2 mb-3 text-xs">
              <select id="revStars" class="p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700">
                <option value="5">★★★★★ (5.0)</option>
                <option value="4">★★★★☆ (4.0)</option>
                <option value="3">★★★☆☆ (3.0)</option>
              </select>
              <input id="revComment" required type="text" placeholder="Escreva sua avaliação..." class="flex-1 min-w-[180px] p-2 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
              <button type="submit" class="px-3.5 py-2 rounded-lg bg-emerald-700 text-white font-bold hover:bg-emerald-800 transition">Avaliar</button>
            </form>
            <div id="modalReviewsBox" class="space-y-2 max-h-44 overflow-y-auto"></div>
          </div>
        </div>
      </div>

      <!-- TAB LEITOR PDF -->
      <div id="modalTabReader" class="hidden space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 bg-[#f2eadc] dark:bg-stone-900 p-3 rounded-xl text-xs">
          <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="highlightText()" class="px-3 py-1.5 rounded-lg bg-yellow-300 text-stone-900 font-bold hover:bg-yellow-400 transition">🖍️ Grifar Seleção</button>
            <button type="button" onclick="checkDictionary()" class="px-3 py-1.5 rounded-lg bg-sky-700 text-white font-bold hover:bg-sky-800 transition">📖 Dicionário</button>
            <button type="button" onclick="toggleLanguage()" id="readerLangBtn" class="px-3 py-1.5 rounded-lg bg-white dark:bg-stone-800 font-semibold">🌐 Idioma: Original (PT)</button>
          </div>
          <div class="flex items-center gap-2 bg-[#4a3723] text-white px-3 py-1.5 rounded-lg">
            <button type="button" onclick="toggleAudio()" id="audioBtn" class="font-bold">▶️ Audiobook</button>
            <span id="audioTime" class="font-mono text-[11px]">Continua de 03:40</span>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <div class="lg:col-span-2 bg-white dark:bg-stone-950 p-6 rounded-2xl border border-stone-300 dark:border-stone-800 font-serif-book text-sm leading-relaxed select-text">
            <div class="flex justify-between text-xs font-sans text-stone-400 pb-2 mb-3 border-b dark:border-stone-800">
              <span>Leitura Digital Direta na Plataforma</span>
              <span>Pág. 12 / 210</span>
            </div>
            <div id="pdfTextArea" class="space-y-3"></div>
          </div>

          <div class="space-y-3 text-xs">
            <div class="p-3.5 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800">
              <p class="font-bold text-sky-900 dark:text-sky-300 mb-1">📖 Dicionário Acadêmico</p>
              <p id="dictOutput" class="text-stone-600 dark:text-stone-300">Selecione uma palavra no texto e clique em "Dicionário".</p>
            </div>
            <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-stone-900 border border-amber-200 dark:border-stone-800">
              <p class="font-bold text-amber-900 dark:text-amber-300 mb-2">🖍️ Trechos Grifados</p>
              <div id="highlightsBox" class="space-y-1.5 max-h-48 overflow-y-auto"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- MODAL LOGIN / RECUPERAÇÃO -->
<div id="authModal" onclick="handleBackdropClick(event, 'authModal', closeAuthModal)" class="hidden fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
  <div class="bg-white dark:bg-stone-900 max-w-md w-full rounded-2xl p-6 shadow-2xl border border-stone-200 dark:border-stone-700">
    <div class="flex justify-between items-center mb-4">
      <h3 class="font-bold text-base">🔐 Login Institucional (RA &amp; Senha)</h3>
      <button type="button" onclick="closeAuthModal()" class="font-bold hover:text-[#b21e23]">✕</button>
    </div>
    <form onsubmit="submitAuthLogin(event)" class="space-y-3 text-xs">
      <div>
        <label for="authRaInput" class="font-bold block mb-1">RA / Matrícula Institucional</label>
        <input id="authRaInput" type="text" required value="<?= e($currentUser['ra']) ?>" class="w-full p-2.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
      </div>
      <div>
        <label for="authPassInput" class="font-bold block mb-1">Senha (SHA-256 + Salt no PHP)</label>
        <input id="authPassInput" type="password" required value="12345678" class="w-full p-2.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
      </div>
      <p id="authFeedback" class="hidden text-[11px] font-semibold"></p>
      <p class="text-[11px] text-stone-400">Demo: RA <code>0040482511001</code>, <code>BIB-204</code> ou <code>ADM-001</code> • Senha: <code>12345678</code></p>
      <div class="flex justify-between items-center pt-1">
        <button type="button" onclick="recoverPassword()" class="text-[#b21e23] font-semibold hover:underline">Recuperar senha</button>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#4a3723] text-white font-bold hover:opacity-90 transition">Entrar</button>
      </div>
    </form>
  </div>
</div>
