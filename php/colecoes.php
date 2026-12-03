<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>colecoes.css">

<!-- ABA 2: MINHAS COLEÇÕES -->
<section id="tab-colecoes" class="colecoes-section hidden bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800 space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h2 class="text-lg font-bold">⭐ Minhas Coleções Pessoais</h2>
      <p class="text-xs text-stone-500 dark:text-stone-400">Organize obras salvas para TCC, disciplinas e leitura futura.</p>
    </div>
    <form onsubmit="createCollection(event)" class="flex gap-2">
      <input id="newCollectionInput" type="text" maxlength="100" placeholder="Nome da nova coleção..." class="text-xs px-3 py-1.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
      <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#4a3723] text-white text-xs font-bold hover:opacity-90 transition">+ Criar Coleção</button>
    </form>
  </div>
  <div id="collectionsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
</section>
