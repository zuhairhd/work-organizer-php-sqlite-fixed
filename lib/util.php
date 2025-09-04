<?php
namespace App;
class Util {
    public static function h(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    public static function now(): string { return (new \DateTime())->format('Y-m-d H:i:s'); }
    public static function csrfToken(): string {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
        return $_SESSION['csrf'];
    }
    public static function checkCsrf(): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) { http_response_code(400); exit('Bad CSRF'); }
    }
}
