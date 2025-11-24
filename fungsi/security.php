<?php

if (!function_exists('require_role')) {
    function require_role($roles) {
        $roles = (array)$roles;

        if (!isset($_SESSION['admin']['role']) ||
            !in_array($_SESSION['admin']['role'], $roles)) {

            echo '<script>alert("Akses ditolak!"); window.location="index.php";</script>';
            exit;
        }
    }
}
