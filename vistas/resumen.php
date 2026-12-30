<!-- auditoria: filtro por fechas y descarga -->
<h1>Puntos por socio · <?= $e($cuenta['sede']) ?></h1>
<section class="tarjeta">
    <form method="get" action="index.php" class="fila">
        <label>Desde <input type="date" name="desde" value="<?= $e($desde) ?>"></label>
        <label>Hasta <input type="date" name="hasta" value="<?= $e($hasta) ?>"></label>
        <button class="boton" name="ruta" value="resumen">Filtrar</button>
        <button class="boton claro" name="ruta" value="csv">Exportar CSV</button>
    </form>
</section>
<?= $tabla ?>
