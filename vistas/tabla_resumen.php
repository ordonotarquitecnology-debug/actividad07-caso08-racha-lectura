<?php $e = fn ($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8') ?>
<!-- misma informacion que el csv -->
<section class="tarjeta tabla">
    <table>
        <thead><tr><th>Código</th><th>Socio</th><th>Confirmaciones</th><th>Semanas</th><th>Premios</th><th>Puntos</th></tr></thead>
        <tbody>
        <?php foreach ($filas as $fila) : ?>
            <tr>
                <td><?= $e($fila['codigo']) ?></td>
                <td><?= $e($fila['socio']) ?></td>
                <td><?= $e($fila['confirmaciones']) ?></td>
                <td><?= $e($fila['semanas']) ?></td>
                <td><?= $e($fila['premios']) ?></td>
                <td><?= $e($fila['puntos']) ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$filas) : ?>
            <tr><td colspan="6">No hay confirmaciones en esas fechas.</td></tr>
        <?php endif ?>
        </tbody>
        <tfoot><tr><th colspan="5">Total</th><th><?= $e($total) ?></th></tr></tfoot>
    </table>
</section>
