<?php

function require_auth(): void {
    if (!empty($_SESSION['isAdmin'])) return;
    header('Location: /admin/login');
    exit;
}
