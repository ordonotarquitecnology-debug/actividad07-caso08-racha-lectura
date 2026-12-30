<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Racha · Club de lectura</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="barra">
    <a class="marca" href="index.php">Racha <span>club de lectura</span></a>
    <?php if (isset($cuenta)) : ?>
        <div class="sesion">
            <span><?= $e($cuenta['nombre']) ?> · <?= $e($cuenta['sede']) ?></span>
            <form method="post" action="index.php">
                <input type="hidden" name="token" value="<?= $e($token) ?>">
                <button class="boton claro" name="accion" value="salir">Salir</button>
            </form>
        </div>
    <?php endif ?>
</header>
<main>
<?php if ($aviso) : ?>
    <p class="aviso <?= $e($aviso[0]) ?>" role="status"><?= $e($aviso[1]) ?></p>
<?php endif ?>
