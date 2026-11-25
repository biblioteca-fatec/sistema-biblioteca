<?php
if (!isset($state)) {
    require_once __DIR__ . '/config.php';
    $state = getAppState();
}
$cssBase = getCssBase(__FILE__);
$currentUser = getCurrentUser($state);
?>
<link rel="stylesheet" href="<?= e($cssBase) ?>suporte.css">

<!-- ABA 4: SUPORTE INSTITUCIONAL & RECOMENDAÇÃO -->
<section id="tab-suporte" class="suporte-section hidden grid grid-cols-1 lg:grid-cols-2 gap-4">
  <div class="suporte-card bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800 space-y-4">
    <div>
      <h2 class="text-lg font-bold mb-1">✉️ Suporte Técnico via E-mail Institucional</h2>
      <p class="text-xs text-stone-500 dark:text-stone-400">Canal direto com a Biblioteca da Fatec Araraquara.</p>
    </div>
    <form onsubmit="submitSupport(event)" class="space-y-3 text-xs">
      <div>
        <label for="supportEmailInput" class="font-bold block mb-1">E-mail Institucional</label>
        <input id="supportEmailInput" type="email" required value="<?= e($currentUser['email']) ?>" class="w-full p-2.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
      </div>
      <div>
        <label for="supportMessageInput" class="font-bold block mb-1">Mensagem</label>
        <textarea id="supportMessageInput" required rows="3" placeholder="Descreva sua dúvida, reserva ou sugestão de livro..." class="w-full p-2.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700"></textarea>
      </div>
      <button type="submit" class="px-4 py-2 rounded-lg bg-[#4a3723] text-white font-bold hover:opacity-90 transition">Enviar Solicitação</button>
    </form>

    <div id="supportTicketsBox" class="hidden pt-3 border-t border-[#e5dccb] dark:border-stone-800">
      <p class="text-xs font-bold mb-2">📩 Chamados Recentes Enviados</p>
      <div id="supportTicketsList" class="space-y-2 text-xs"></div>
    </div>
  </div>

  <div class="suporte-card bg-[#fbf8f2] dark:bg-[#1b1815] p-5 rounded-2xl border border-[#e5dccb] dark:border-stone-800">
    <h2 class="text-lg font-bold mb-1">✨ Recomendação Inteligente por Tema / Curso</h2>
    <p class="text-xs text-stone-500 dark:text-stone-400 mb-3">Digite o tema do seu trabalho ou disciplina para encontrar obras no acervo.</p>
    <form onsubmit="recommendByTopic(event)" class="flex gap-2 mb-3">
      <input id="topicSearchInput" type="text" placeholder="Ex: PHP procedural, SQL, UML, Gestão..." class="flex-1 text-xs p-2.5 rounded-lg border dark:bg-stone-800 dark:border-stone-700" />
      <button type="submit" class="px-4 py-2 rounded-lg bg-[#b21e23] text-white text-xs font-bold hover:opacity-90 transition">Buscar</button>
    </form>
    <div id="topicRecommendOutput" class="p-3.5 rounded-xl bg-[#f3eadc] dark:bg-stone-800 text-xs space-y-1.5">
      <p class="font-semibold">Sugestões prontas para o seu curso (<?= e($currentUser['course']) ?>):</p>
      <button type="button" onclick="openBookModal(1)" class="block text-left hover:underline">• PHP &amp; MySQL: Desenvolvimento Web Procedural (★ 4.9)</button>
      <button type="button" onclick="openBookModal(5)" class="block text-left hover:underline">• Sistemas de Banco de Dados Relacionais (★ 4.9)</button>
    </div>
  </div>
</section>
