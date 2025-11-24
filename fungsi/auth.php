<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('role_allowed')) {
    function role_allowed(array $roles): bool {
        $current = $_SESSION['admin']['role'] ?? '';
        return in_array($current, $roles);
    }
}

if (!function_exists('role_require')) {
    function role_require(array $roles): void {
        if (!role_allowed($roles)) {
            echo "<script>alert('Akses ditolak!');history.back();</script>";
            exit;
        }
    }
}
?>
