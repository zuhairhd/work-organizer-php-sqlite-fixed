<?php
require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/google.php';

use App\GoogleCtx;
use App\DB;

$ctx = new GoogleCtx();
if (!isset($ctx->client)) {
    exit('Google client not available.');
}

if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_GET['code'])) {
    $appUrl = DB::env('APP_URL','http://localhost:8000');
    $ctx->client->setRedirectUri(rtrim($appUrl,'/') . '/google_oauth_callback.php');
    $token = $ctx->client->fetchAccessTokenWithAuthCode($_GET['code']);
    $_SESSION['google_access'] = $token;
    if (!is_dir(__DIR__ . '/data')) mkdir(__DIR__ . '/data', 0775, true);
    file_put_contents(__DIR__ . '/data/google_token.json', json_encode($token, JSON_PRETTY_PRINT));
    header('Location: index.php');
    exit;
}

echo "No code";
