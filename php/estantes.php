<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>estantes.css?v=<?= (int) filemtime(dirname(__DIR__) . '/css/estantes.css') ?>">

<!-- ABA 1: ESTANTE DE MADEIRA COM PLAQUINHAS POR PRATELEIRA -->
<section id="tab-estantes">
  <div id="shelfFilterStatus" class="hidden mb-3 px-4 py-2 rounded-xl bg-[#efe3ce] dark:bg-stone-800 border border-[#dfd5c3] dark:border-stone-700 flex flex-wrap items-center justify-between gap-2 text-xs">
    <span id="shelfFilterStatusText" class="font-semibold text-[#4a3723] dark:text-amber-200"></span>
    <button type="button" onclick="resetShelfFiltersAndShow()" class="font-bold text-[#b21e23] dark:text-amber-300 hover:underline">Limpar filtros</button>
  </div>
  <div id="shelfWrapper" class="shelf-backwall rounded-2xl border-[6px] border-[#c4a67d] dark:border-[#3c2d22] shadow-xl overflow-hidden">
    <!-- Prateleiras renderizadas via JS com dados do PHP -->
  </div>
</section>
