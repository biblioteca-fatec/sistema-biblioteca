<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>emprestimos.css">

<!-- ABA 3: EMPRÉSTIMOS E RESERVAS -->
<section id="tab-emprestimos" class="emprestimos-section hidden bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800 space-y-4">
  <div>
    <h2 class="text-lg font-bold">🕒 Meus Empréstimos &amp; Reservas Online</h2>
    <p class="text-xs text-stone-500 dark:text-stone-400">Acompanhe prazos, pedidos de renovação e solicitações de exemplares físicos nesta tela.</p>
  </div>
  <div class="overflow-x-auto">
    <table class="loans-table w-full text-left text-xs">
      <thead class="bg-[#efe7d8] dark:bg-stone-800 font-bold uppercase">
        <tr>
          <th class="p-3 rounded-l-lg">Obra</th>
          <th class="p-3">RA Solicitante</th>
          <th class="p-3">Data</th>
          <th class="p-3">Devolução</th>
          <th class="p-3">Status</th>
          <th class="p-3 rounded-r-lg">Ação</th>
        </tr>
      </thead>
      <tbody id="loansTableBody" class="divide-y divide-stone-200 dark:divide-stone-800"></tbody>
    </table>
  </div>
</section>
