<?php
// Javeria Store — access sentinel.
// This directory must never be browsed or fetched directly over HTTP.
http_response_code(403);
header('Content-Type: text/plain');
header('X-Content-Type-Options: nosniff');
echo '403 Forbidden';
exit;
