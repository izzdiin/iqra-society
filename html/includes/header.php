<?php
/**
 * Backward-compatible header wrapper.
 * Halaman baru disarankan langsung memanggil includes/layout/head.php & navbar.php dengan $layout_config.
 */
require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/layout/head.php';
require_once __DIR__ . '/layout/navbar.php';
