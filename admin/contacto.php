<?php
/* Panel Kuky — número de WhatsApp (toda la página), correo e Instagram */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$D = cms_datos();
$ok = ''; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wa = preg_replace('/\D/', '', (string)($_POST['whatsapp'] ?? ''));
    if (strlen($wa) === 10 && $wa[0] === '3') $wa = '57' . $wa;   // escribieron el celular sin el 57
    $correo = trim((string)($_POST['correo'] ?? ''));
    $ig = trim(preg_replace('#^(https?://)?(www\.)?instagram\.com/#i', '', trim((string)($_POST['instagram'] ?? ''))), " @/\t");
    if (!csrf_ok()) $err[] = 'La página estuvo abierta mucho tiempo. Intente de nuevo.';
    elseif (!preg_match('/^57\d{10}$/', $wa)) $err[] = 'El WhatsApp debe ser un celular de Colombia de 10 números (por ejemplo 314 786 7851).';
    elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) $err[] = 'El correo no es válido.';
    elseif ($ig !== '' && !preg_match('/^[A-Za-z0-9._]{1,30}$/', $ig)) $err[] = 'El usuario de Instagram no es válido.';
    else {
        datos_guardar('contacto', ['whatsapp' => $wa, 'whatsapp_visible' => wa_visible($wa), 'correo' => $correo, 'instagram' => $ig ?: 'somoskuky'], $u['usuario']);
        header('Location: contacto.php?ok=1'); exit;
    }
}
if (isset($_GET['ok'])) $ok = 'Listo: el contacto se actualizó en toda la página.';
$c = cms_datos()['contacto'];
cabecera('WhatsApp y contacto', 'contacto.php');
?>
<div class="det-head"><div><h1>WhatsApp y contacto</h1><p class="sub">El número de WhatsApp se cambia en <b>todos</b> los botones de la página y del blog: pedir por WhatsApp, Arma tu caja, el botón verde flotante, las reseñas y el pie de página.</p></div></div>
<?= $ok ? aviso($ok) : '' ?><?php foreach ($err as $x) echo aviso($x, 'error'); ?>
<section class="caja angosta">
<form method="post" class="form"><?= csrf_campo() ?>
  <label>WhatsApp de pedidos<input type="tel" name="whatsapp" value="<?= e(wa_visible($c['whatsapp'])) ?>" required inputmode="tel" placeholder="314 786 7851"><small>Celular de Colombia, sin +57.</small></label>
  <label>Correo<input type="email" name="correo" value="<?= e($c['correo']) ?>" required></label>
  <label>Instagram<input type="text" name="instagram" value="@<?= e($c['instagram']) ?>" spellcheck="false"></label>
  <p class="peq"><a href="https://wa.me/<?= e($c['whatsapp']) ?>" target="_blank" rel="noopener">Probar el WhatsApp actual ↗</a></p>
  <button class="btn" type="submit">Guardar y publicar</button>
</form>
</section>
<p class="sub peq">Las direcciones de las sedes y los enlaces de «Cómo llegar» y de la tienda en línea se cambian en <a href="contenido.php?s=sedes">Textos, fotos y videos → Sedes y domicilios</a>.</p>
<?php pie();
