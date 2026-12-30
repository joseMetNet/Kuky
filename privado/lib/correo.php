<?php
/* Kuky — correo de aviso cuando llega una reseña desde la página.
   Envío por SMTP autenticado con un buzón del hosting (sin librerías externas). */
declare(strict_types=1);

final class SmtpKuky {
    private $s;
    private string $log = '';
    private bool $ocultar = false;

    public function __construct(private array $c) {}

    private function leer(): string {
        $r = '';
        while (($l = fgets($this->s, 515)) !== false) {
            $r .= $l;
            if (strlen($l) < 4 || $l[3] === ' ') break;
        }
        $this->log .= 'S: ' . $r;
        return $r;
    }
    private function cmd(string $c, array $ok): string {
        fwrite($this->s, $c . "\r\n");
        $this->log .= 'C: ' . (str_starts_with($c, 'AUTH') || $this->ocultar ? '***' : $c) . "\n";
        $this->ocultar = false;
        $r = $this->leer();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException('SMTP respondió: ' . trim($r));
        return $r;
    }

    public function enviar(array $para, string $asunto, string $html, string $texto, string $responderA = ''): void {
        $c = $this->c;
        $host = $c['host']; $puerto = (int)$c['puerto'];
        $seg = $c['seguridad'] ?? 'ssl';   // 'ssl', 'tls' o 'ninguna' (solo pruebas locales)
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $this->s = @stream_socket_client(($seg === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $puerto, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$this->s) throw new RuntimeException("No se pudo conectar a $host:$puerto ($errstr)");
        stream_set_timeout($this->s, 20);
        $this->leer();
        $yo = parse_url(kuky_sitio(), PHP_URL_HOST) ?: 'localhost';
        $this->cmd('EHLO ' . $yo, [250]);
        if ($seg === 'tls') {
            $this->cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($this->s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT))
                throw new RuntimeException('No se pudo iniciar TLS');
            $this->cmd('EHLO ' . $yo, [250]);
        }
        if (($c['usuario'] ?? '') !== '' && $seg !== 'ninguna') {
            $this->cmd('AUTH LOGIN', [334]);
            $this->ocultar = true; $this->cmd(base64_encode($c['usuario']), [334]);
            $this->ocultar = true; $this->cmd(base64_encode($c['clave']), [235]);
        }
        $de = $c['de'] ?? $c['usuario'];
        $this->cmd('MAIL FROM:<' . $de . '>', [250]);
        foreach ($para as $p) $this->cmd('RCPT TO:<' . $p . '>', [250, 251]);
        $this->cmd('DATA', [354]);

        $limite = '=_kuky_' . bin2hex(random_bytes(8));
        $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $cab = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $enc($c['de_nombre'] ?? 'Página web Kuky') . ' <' . $de . '>',
            'To: ' . implode(', ', $para),
            'Subject: ' . $enc($asunto),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $yo . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $limite . '"',
        ];
        if ($responderA !== '') $cab[] = 'Reply-To: ' . $responderA;
        $cuerpo = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($texto))
            . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html)) . "--$limite--\r\n";
        fwrite($this->s, implode("\r\n", $cab) . "\r\n\r\n" . $cuerpo . "\r\n.\r\n");
        $r = $this->leer();
        if ((int)substr($r, 0, 3) !== 250) throw new RuntimeException('El servidor no aceptó el mensaje: ' . trim($r));
        $this->cmd('QUIT', [221]);
        fclose($this->s);
    }
}

/* A quién le llega el aviso de cada reseña (kuky-config.php → correo → para) */
function correo_destinatarios(): array {
    $ok = [];
    foreach ((array)(kuky_config()['correo']['para'] ?? ['info@somoskuky.com', 'marianamezanaranjo@gmail.com']) as $p) {
        $p = trim((string)$p);
        if (filter_var($p, FILTER_VALIDATE_EMAIL)) $ok[strtolower($p)] = $p;
    }
    return array_values($ok);
}

function aviso_resena(array $r): bool {
    $c = kuky_config()['correo'] ?? [];
    if (empty($c['activo']) || empty($c['host'])) return false;
    $para = correo_destinatarios();
    if (!$para) return false;
    $est = (int)$r['estrellas'];
    $estrellas = str_repeat('★', $est) . str_repeat('☆', 5 - $est);
    $datos = ['Sede' => $r['sede'] ?: '—', 'Calificación' => $estrellas . ' (' . $est . ' de 5)',
        '¿Nos recomendaría?' => $r['recomienda'] === null ? '—' : $r['recomienda'] . ' de 10',
        'Comentario' => $r['comentario'] ?: '(sin comentario)', 'Nombre' => $r['nombre'] ?: '(no lo dejó)', 'Fecha' => date('d/m/Y g:i a')];
    $filas = ''; $txt = '';
    foreach ($datos as $k => $v) {
        $filas .= '<tr><td style="padding:7px 14px 7px 0;color:#6B5A45;vertical-align:top;white-space:nowrap">' . e($k) . '</td><td style="padding:7px 0">' . nl2br(e((string)$v)) . '</td></tr>';
        $txt .= $k . ': ' . $v . "\n";
    }
    $url = kuky_sitio() . '/admin/resenas.php';
    $html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#3E2A14">'
        . '<div style="background:#3E2A14;color:#fff;padding:18px 22px;border-radius:12px 12px 0 0;border-bottom:4px solid #F6EB16">'
        . '<div style="font-size:12px;letter-spacing:.14em;color:#F6EB16">NUEVA RESEÑA EN LA PÁGINA</div>'
        . '<div style="font-size:26px;font-weight:bold;margin-top:4px;color:#F6EB16">' . $estrellas . '</div></div>'
        . '<div style="border:1px solid #EADFC2;border-top:0;padding:18px 22px;border-radius:0 0 12px 12px;background:#FFF8DF">'
        . '<table style="width:100%;border-collapse:collapse;font-size:15px">' . $filas . '</table>'
        . '<p style="margin:20px 0 0"><a href="' . e($url) . '" style="background:#F26822;color:#fff;font-weight:bold;padding:12px 20px;border-radius:999px;text-decoration:none;display:inline-block">Ver todas las reseñas</a></p>'
        . '<p style="font-size:12px;color:#6B5A45;margin-top:16px">Aviso automático de somoskuky.com.</p></div></div>';
    $asunto = 'Nueva reseña ' . $estrellas . ' · ' . ($r['sede'] ?: 'Kuky');
    try {
        (new SmtpKuky($c))->enviar($para, $asunto, $html, "Nueva reseña en la página\n\n" . $txt . "\nVer en el panel: $url\n");
        return true;
    } catch (Throwable $ex) {
        registrar_error('Correo de reseña: ' . $ex->getMessage());
        return false;
    }
}
