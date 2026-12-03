<?php
$cssBase = getCssBase(__FILE__);
?>

<link rel="stylesheet" href="<?= e($cssBase) ?>footer.css?v=<?= (int) filemtime(dirname(__DIR__) . '/css/footer.css') ?>">

<footer class="library-footer">

    <div class="library-footer__main">

        <!-- Identificação da biblioteca -->
        <section class="library-footer__brand">
            <div class="library-footer__brand-title">
                <span class="library-footer__brand-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 7v14"/>
                        <path d="M3 18V5a2 2 0 0 1 2-2h3a4 4 0 0 1 4 4 4 4 0 0 1 4-4h3a2 2 0 0 1 2 2v13a1 1 0 0 1-1 1h-4a4 4 0 0 0-4 2 4 4 0 0 0-4-2H4a1 1 0 0 1-1-1Z"/>
                    </svg>
                </span>

                <span>Biblioteca Digital</span>
            </div>

            <span class="library-footer__institution">Fatec Araraquara</span>

            <p>Conhecimento, tecnologia e aprendizado em um só lugar.</p>
        </section>

        <!-- Informações institucionais da Fatec -->
        <section class="library-footer__column">
            <h2>Fatec Araraquara</h2>

            <p>
                Rua Precide Scarpino Martim, 126 - Jd. Santa Clara -
                Araraquara/SP - CEP: 14811-380
            </p>

            <p>Telefone: (16) 3305-9600</p>

            <h3>Funcionamento:</h3>

            <p>Seg. a Sex.: 08h–22h30</p>
            <p>Sáb.: 08h–13h</p>
        </section>

        <!-- Contato da biblioteca -->
        <section class="library-footer__column">
            <h2>Atendimento da biblioteca</h2>

            <p>Bibliotecária responsável: Isis Alfonso Silva Fernandez</p>
            <p>CRB-8/10381 · Ramal: 9614</p>
            <p>f288bibli@cps.sp.gov.br</p>
        </section>

    </div>

    <!-- Créditos -->
    <div class="library-footer__bottom">
        <span>© <?= date('Y') ?> Biblioteca Digital — Fatec Araraquara</span>
        <span>Desenvolvido por Ana Carolina M. dos Santos, Gabriella S. Ribeirro, Larissa Rodrigues e Manasses Z. Filho</span>
    </div>

</footer>
