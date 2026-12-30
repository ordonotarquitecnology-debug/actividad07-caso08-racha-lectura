<!-- ingreso al sistema -->
<section class="tarjeta angosta">
    <h1>Iniciar sesión</h1>
    <form method="post" action="index.php" class="columna">
        <input type="hidden" name="token" value="<?= $e($token) ?>">
        <label>Usuario <input name="usuario" required autocomplete="username"></label>
        <label>Clave <input name="clave" type="password" required autocomplete="current-password"></label>
        <button class="boton" name="accion" value="ingresar">Ingresar</button>
    </form>
    <p class="nota">Cuentas de prueba: op, sup o aud + .centro o .sur · clave club123</p>
</section>
