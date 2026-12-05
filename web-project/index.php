<?php
/**
 * Root Entrypoint — Redirects VirtualHost root (http://cis209.local/) to /public/index.php
 */
require_once __DIR__ . '/config/constants.php';
header('Location: ' . PUBLIC_URL);
exit;
