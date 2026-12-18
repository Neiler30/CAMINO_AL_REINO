<?php
// Una misma tarjeta para Inicio, el editor y la prueba a tamaño real.
function modal_card(array $row = [], string $base = ''): void {
    $h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
    $link=modal_link($row);
    ?>
    <div class="dispatch-cover">
        <img loading="lazy" src="<?= $h(modal_image($row['imagen']??'', $base)) ?>" alt="" referrerpolicy="no-referrer">
        <button class="dispatch-x" type="button" aria-label="Cerrar aviso" data-close>×</button>
        <span><?= $h($row['category']??'Aviso del Reino') ?></span>
    </div>
    <div class="dispatch-body">
        <h2><?= $h($row['titulo']??'') ?></h2>
        <p><?= $h($row['mensaje']??'') ?></p>
        <?php if ($link): ?>
            <a class="dispatch-accept dispatch-guide" href="<?= $h($link) ?>">Ver detalle</a>
        <?php else: ?>
            <button class="dispatch-accept" type="button" data-close>Entendido</button>
        <?php endif ?>
    </div>
<?php }
