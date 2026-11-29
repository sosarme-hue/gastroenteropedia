<?php
// Comprueba los enlaces externos de Gastroenteropedia por tandas. Abrir en el navegador hasta ver "Faltan: 0".
@set_time_limit(120);
header('Content-Type: text/html; charset=utf-8');
$dir = __DIR__;
$urls = json_decode(@file_get_contents("$dir/enlaces.json"), true) ?: [];
$resf = "$dir/enlaces_res.json";
$res = json_decode(@file_get_contents($resf), true) ?: [];
$pend = array_values(array_filter($urls, function($u) use ($res) { return !isset($res[$u]); }));
$tanda = array_slice($pend, 0, 40);
$mh = curl_multi_init(); $hs = [];
foreach ($tanda as $u) {
  $h = curl_init($u);
  curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 8,
    CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_RANGE => '0-4095', CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
    CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,*/*;q=0.8', 'Accept-Language: es-ES,es;q=0.9,en;q=0.8']]);
  curl_multi_add_handle($mh, $h); $hs[$u] = $h;
}
do { $st = curl_multi_exec($mh, $act); if ($act) curl_multi_select($mh, 1.0); } while ($act && $st == CURLM_OK);
foreach ($hs as $u => $h) {
  $code = curl_getinfo($h, CURLINFO_HTTP_CODE); $fin = curl_getinfo($h, CURLINFO_EFFECTIVE_URL);
  $body = substr((string)curl_multi_getcontent($h), 0, 4096);
  $t = ''; if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $m)) $t = trim(html_entity_decode(strip_tags($m[1])));
  $res[$u] = ['c' => $code, 'e' => curl_errno($h), 'f' => $fin, 't' => mb_substr($t, 0, 120)];
  curl_multi_remove_handle($mh, $h); curl_close($h);
}
curl_multi_close($mh);
file_put_contents($resf, json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
$faltan = count($urls) - count($res);
echo "<p>Comprobados: " . count($res) . " de " . count($urls) . ". Faltan: $faltan</p>";
if ($faltan > 0) echo '<meta http-equiv="refresh" content="1"><p>Sigue solo; no cierres la página.</p>';
else echo '<p><b>Terminado.</b> Ya puedes cerrar esta página.</p>';
