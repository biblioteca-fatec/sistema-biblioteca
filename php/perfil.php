<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
$currentUser = getCurrentUser($state);
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>perfil.css">

<!-- ABA: MEU PERFIL E TROCA DE SENHA (todos os níveis) -->
<section id="tab-perfil" class="perfil-section hidden">
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="perfil-card bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800">
      <h2 class="text-lg font-bold mb-1">👤 Meu Perfil</h2>
      <p class="text-xs text-stone-500 dark:text-stone-400 mb-4">Seus dados cadastrados na Biblioteca Fatec Araraquara.</p>
      <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2.5 text-xs">
        <dt class="text-stone-500 dark:text-stone-400">Nome</dt>
        <dd id="perfilNome" class="font-bold"><?= e($currentUser['name'] ?? '') ?></dd>
        <dt class="text-stone-500 dark:text-stone-400">RA / matrícula</dt>
        <dd id="perfilRa" class="font-mono font-semibold"><?= e($currentUser['ra'] ?? '') ?></dd>
        <dt class="text-stone-500 dark:text-stone-400">Nível de acesso</dt>
        <dd id="perfilNivel" class="font-semibold"><?= e($currentUser['roleLabel'] ?? '') ?></dd>
        <dt class="text-stone-500 dark:text-stone-400">Curso</dt>
        <dd id="perfilCurso" class="font-semibold"><?= e($currentUser['course'] ?? '') ?></dd>
        <dt class="text-stone-500 dark:text-stone-400">E-mail</dt>
        <dd id="perfilEmail" class="break-all font-semibold"><?= e($currentUser['email'] ?? '') ?></dd>
      </dl>
    </div>

    <div class="perfil-card bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800">
      <h2 class="text-lg font-bold mb-1">🔑 Alterar Senha</h2>
      <p class="text-xs text-stone-500 dark:text-stone-400 mb-4">Use pelo menos 8 caracteres. A nova senha é gravada com um novo salt e hash SHA-256.</p>
      <form id="passwordForm" onsubmit="submitChangePassword(event)" class="space-y-3 text-xs">
        <div>
          <label for="perfilSenhaAtual" class="font-bold block mb-1">Senha atual</label>
          <input id="perfilSenhaAtual" type="password" required autocomplete="current-password" class="w-full p-2.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
        </div>
        <div>
          <label for="perfilSenhaNova" class="font-bold block mb-1">Nova senha</label>
          <input id="perfilSenhaNova" type="password" required minlength="8" autocomplete="new-password" class="w-full p-2.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
        </div>
        <div>
          <label for="perfilSenhaNova2" class="font-bold block mb-1">Confirmar nova senha</label>
          <input id="perfilSenhaNova2" type="password" required minlength="8" autocomplete="new-password" class="w-full p-2.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#4a3723] text-white font-bold hover:opacity-90 transition">Alterar Senha</button>
      </form>
    </div>
  </div>
</section>
