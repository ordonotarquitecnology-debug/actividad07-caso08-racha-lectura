<!-- expedientes de la sede -->
<h1>Expedientes · <?= $e($cuenta['sede']) ?></h1>

<?php if ($socios) : ?>
<section class="tarjeta">
    <h2>Nueva solicitud</h2>
    <form method="post" action="index.php" class="fila">
        <input type="hidden" name="token" value="<?= $e($token) ?>">
        <label>Socio
            <select name="socio_id">
                <?php foreach ($socios as $socio) : ?>
                    <option value="<?= $e($socio['id']) ?>"><?= $e($socio['codigo'] . ' - ' . $socio['nombre']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <button class="boton" name="accion" value="crear">Crear</button>
    </form>
</section>
<?php endif ?>

<section class="tarjeta tabla">
    <table>
        <thead><tr><th>Socio</th><th>Autor</th><th>Estado</th><th>Versión</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rachas as $item) : ?>
            <tr>
                <td><?= $e($item['codigo'] . ' - ' . $item['socio']) ?></td>
                <td><?= $e($item['autor']) ?></td>
                <td><span class="estado <?= $e($item['estado']) ?>"><?= $e(\App\Estado::from($item['estado'])->etiqueta()) ?></span></td>
                <td><?= $e($item['version']) ?></td>
                <td><a class="boton claro" href="index.php?ruta=expediente&amp;id=<?= $e($item['id']) ?>">Abrir</a></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$rachas) : ?>
            <tr><td colspan="5">Aún no hay expedientes en esta sede.</td></tr>
        <?php endif ?>
        </tbody>
    </table>
</section>
