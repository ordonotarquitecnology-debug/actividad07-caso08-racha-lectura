<!-- comprobante de la confirmacion -->
<p><a href="index.php?ruta=expediente&amp;id=<?= $e($racha['id']) ?>">← Volver al expediente</a></p>
<h1>Comprobante N° <?= $e($comprobante['numero']) ?></h1>
<p class="datos">
    <?= $e($racha['codigo'] . ' - ' . $racha['socio']) ?> · Confirmó <?= $e($comprobante['cuenta']) ?>
    el <?= $e($comprobante['fecha']) ?>
</p>

<section class="cifras">
    <div><strong><?= $e($comprobante['semanas_validas']) ?></strong>semanas válidas</div>
    <div><strong><?= $e($comprobante['puntos_base']) ?></strong>puntos base</div>
    <div><strong><?= $e($comprobante['puntos_premio']) ?></strong>premio (<?= $e($comprobante['premios']) ?>)</div>
    <div class="total"><strong><?= $e($comprobante['puntos_total']) ?></strong>puntos</div>
</section>

<section class="tarjeta tabla">
    <h2><?= $comprobante['rama'] === 'con_premio' ? 'Con premio' : 'Sin premio' ?></h2>
    <table>
        <thead><tr><th>Código</th><th>Semana</th><th>Estado</th><th>Puntos</th></tr></thead>
        <tbody>
        <?php foreach ($comprobante['detalle'] as $linea) : ?>
            <tr>
                <td><?= $e($linea['codigo']) ?></td>
                <td><?= $e($linea['semana']) ?></td>
                <td><?= $e($linea['estado']) ?></td>
                <td><?= $e($linea['puntos']) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</section>
