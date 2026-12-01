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
