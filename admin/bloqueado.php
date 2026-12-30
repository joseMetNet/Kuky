<?php
/* Panel Kuky — módulos que se pueden activar más adelante (vista previa bloqueada) */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
requiere_login();
$mods = [
    'personal' => ['Control de ingreso de personal', 'Sepa a qué hora llega y sale cada persona de su equipo, en cada sede, sin planillas de papel.', [
        'Registro de entrada y salida desde el celular, con código QR en cada sede.',
        'Horas trabajadas por persona, por semana y por quincena, listas para la nómina.',
        'Alertas de llegadas tarde y turnos sin cubrir.',
        'Reporte descargable para contabilidad.',
    ], ['Persona', 'Sede', 'Entrada', 'Salida', 'Horas'], [['Ana M.', 'La 23', '8:52 a. m.', '5:04 p. m.', '8 h 12 min'], ['Carlos R.', 'El Pasaje', '9:10 a. m.', '7:01 p. m.', '9 h 51 min'], ['Luisa P.', 'La 23', '10:58 a. m.', '—', 'En turno']]],
    'ventas' => ['Visibilidad de ventas', 'Vea en un solo tablero cuánto vende cada sede, qué productos salen más y a qué horas, día por día.', [
        'Ventas del día, la semana y el mes por sede, comparadas con el periodo anterior.',
        'Productos más vendidos: pasteles, albóndigas, tamales, combos y congelados.',
        'Horas pico para organizar mejor los turnos y la producción.',
        'Pedidos que llegan por la página, WhatsApp y la tienda en línea, en un mismo lugar.',
    ], ['Sede', 'Hoy', 'Semana', 'Producto estrella'], [['Kuky de la 23', '$ •.•••.•••', '$ ••.•••.•••', 'Pastel de pollo'], ['Kuky del Pasaje', '$ •.•••.•••', '$ ••.•••.•••', 'Combo onces'], ['Domicilios', '$ •••.•••', '$ •.•••.•••', 'Caja de congelados']]],
];
$m = $mods[$_GET['m'] ?? ''] ?? $mods['personal'];
cabecera($m[0], 'bloqueado.php?m=' . (isset($mods[$_GET['m'] ?? '']) ? $_GET['m'] : 'personal'));
?>
<section class="bloqueo">
  <span class="sello">🔒 Módulo bloqueado · disponible para activar</span>
  <h1><?= e($m[0]) ?></h1>
  <p class="sub"><?= e($m[1]) ?></p>
  <ul><?php foreach ($m[2] as $x) echo '<li>' . e($x) . '</li>'; ?></ul>
  <p><b>¿Le interesa?</b> Escríbale a MetNet para activarlo en su panel.</p>
  <div class="vista" aria-hidden="true"><table class="tabla-ed"><thead><tr><?php foreach ($m[3] as $c) echo '<th>' . e($c) . '</th>'; ?></tr></thead><tbody>
  <?php foreach ($m[4] as $f) echo '<tr><td>' . implode('</td><td>', array_map('e', $f)) . '</td></tr>'; ?></tbody></table></div>
</section>
<?php pie();
