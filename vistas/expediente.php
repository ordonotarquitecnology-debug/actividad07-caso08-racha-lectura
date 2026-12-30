<!-- cabecera del expediente -->
<p><a href="index.php">← Volver al listado</a></p>
<h1><?= $e($racha['codigo'] . ' - ' . $racha['socio']) ?></h1>
<p class="datos">
    <span class="estado <?= $e($estado->value) ?>"><?= $e($estado->etiqueta()) ?></span>
    Versión <?= $e($racha['version']) ?> · Sede <?= $e($racha['sede']) ?> · Autor: <?= $e($racha['autor']) ?>
</p>

<?php if ($racha['motivo']) : ?>
    <p class="aviso error">Motivo de devolución: <?= $e($racha['motivo']) ?></p>
<?php endif ?>
<?php if ($estado === \App\Estado::Confirmada) : ?>
    <p><a class="boton" href="index.php?ruta=resultado&amp;id=<?= $e($racha['id']) ?>">Ver comprobante</a></p>
<?php endif ?>

<!-- datos de origen: reseñas -->
<section class="tarjeta tabla">
    <h2>Reseñas</h2>
    <table<?= $puedeEditar ? ' class="editable"' : '' ?>>
        <thead><tr><th>Código</th><th>Semana</th><th>Estado</th><?php if ($puedeEditar) : ?><th></th><?php endif ?></tr></thead>
        <tbody>
        <?php foreach ($entregas as $entrega) : ?>
            <tr>
                <td><?= $e($entrega['codigo']) ?></td>
                <?php if ($puedeEditar) : ?>
                    <?php $formulario = 'r' . $entrega['id'] ?>
                    <td><input form="<?= $e($formulario) ?>" name="semana" type="number" min="1" max="8" value="<?= $e($entrega['semana']) ?>" required></td>
                    <td>
                        <select form="<?= $e($formulario) ?>" name="estado">
                            <option value="aprobada" <?= $entrega['estado'] === 'aprobada' ? 'selected' : '' ?>>aprobada</option>
                            <option value="pendiente" <?= $entrega['estado'] === 'pendiente' ? 'selected' : '' ?>>pendiente</option>
                        </select>
                    </td>
                    <td>
                        <form method="post" action="index.php" id="<?= $e($formulario) ?>" class="fila">
                            <input type="hidden" name="token" value="<?= $e($token) ?>">
                            <input type="hidden" name="id" value="<?= $e($racha['id']) ?>">
                            <input type="hidden" name="version" value="<?= $e($racha['version']) ?>">
                            <input type="hidden" name="entrega_id" value="<?= $e($entrega['id']) ?>">
                            <button class="boton claro" name="accion" value="actualizar">Guardar</button>
                            <button class="boton peligro" name="accion" value="quitar">Quitar</button>
                        </form>
                    </td>
                <?php else : ?>
                    <td><?= $e($entrega['semana']) ?></td>
                    <td><?= $e($entrega['estado']) ?></td>
                <?php endif ?>
            </tr>
        <?php endforeach ?>
        <?php if (!$entregas) : ?>
            <tr><td colspan="4">Sin reseñas todavía.</td></tr>
        <?php endif ?>
        </tbody>
    </table>
</section>

<?php if ($puedeEditar) : ?>
<!-- operador: agregar y enviar -->
<section class="tarjeta">
    <h2>Agregar reseña</h2>
    <form method="post" action="index.php" class="fila">
        <input type="hidden" name="token" value="<?= $e($token) ?>">
        <input type="hidden" name="id" value="<?= $e($racha['id']) ?>">
        <input type="hidden" name="version" value="<?= $e($racha['version']) ?>">
        <label>Código <input name="codigo" maxlength="20" required></label>
        <label>Semana <input name="semana" type="number" min="1" max="8" required></label>
        <label>Estado
            <select name="estado"><option>aprobada</option><option>pendiente</option></select>
        </label>
        <button class="boton claro" name="accion" value="agregar">Agregar</button>
    </form>
</section>
<form method="post" action="index.php">
    <input type="hidden" name="token" value="<?= $e($token) ?>">
    <input type="hidden" name="id" value="<?= $e($racha['id']) ?>">
    <input type="hidden" name="version" value="<?= $e($racha['version']) ?>">
    <button class="boton" name="accion" value="enviar">Enviar a revisión</button>
</form>
<?php endif ?>

<?php if ($puedeRevisar) : ?>
<!-- supervisor: confirmar o devolver -->
<div class="dos">
    <section class="tarjeta">
        <h2>Calcular puntos</h2>
        <form method="post" action="index.php" class="columna">
            <input type="hidden" name="token" value="<?= $e($token) ?>">
            <input type="hidden" name="id" value="<?= $e($racha['id']) ?>">
            <input type="hidden" name="version" value="<?= $e($racha['version']) ?>">
            <input type="hidden" name="clave" value="<?= $e($clave) ?>">
            <input type="hidden" name="datos" value="<?= $e($datos) ?>">
            <label>Observación (opcional) <input name="observacion" maxlength="255"></label>
            <button class="boton" name="accion" value="confirmar">Confirmar</button>
        </form>
    </section>
    <section class="tarjeta">
        <h2>Devolver</h2>
        <form method="post" action="index.php" class="columna">
            <input type="hidden" name="token" value="<?= $e($token) ?>">
            <input type="hidden" name="id" value="<?= $e($racha['id']) ?>">
            <input type="hidden" name="version" value="<?= $e($racha['version']) ?>">
            <label>Motivo <textarea name="motivo" maxlength="255" required></textarea></label>
            <button class="boton peligro" name="accion" value="devolver">Devolver al autor</button>
        </form>
    </section>
</div>
<?php endif ?>

<!-- historial de versiones -->
<section class="tarjeta tabla">
    <h2>Historial</h2>
    <table>
        <thead><tr><th>Versión</th><th>Acción</th><th>Cuenta</th><th>Fecha</th><th>Detalle conservado</th></tr></thead>
        <tbody>
        <?php foreach ($historial as $paso) : ?>
            <tr>
                <td><?= $e($paso['version']) ?></td>
                <td><?= $e($paso['accion']) ?><?= $paso['motivo'] ? ': ' . $e($paso['motivo']) : '' ?></td>
                <td><?= $e($paso['cuenta']) ?></td>
                <td><?= $e($paso['fecha']) ?></td>
                <td>
                    <details>
                        <summary>Ver</summary>
                        <?php foreach (json_decode($paso['contenido'], true)['entregas'] as $copia) : ?>
                            <div><?= $e($copia['codigo'] . ' · sem. ' . $copia['semana'] . ' · ' . $copia['estado']) ?></div>
                        <?php endforeach ?>
                    </details>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if (!$historial) : ?>
            <tr><td colspan="5">Aún no se ha enviado.</td></tr>
        <?php endif ?>
        </tbody>
    </table>
</section>
