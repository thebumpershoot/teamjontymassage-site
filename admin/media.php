<?php
/* Media for the admin area (any plan, published or draft). */
require __DIR__ . '/_init.php';
require_admin();
$m = find_media((int) ($_GET['m'] ?? 0));
if (!$m) { http_response_code(404); exit('Not found'); }
header_remove('Cache-Control');
stream_media($m);
