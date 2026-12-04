<?php
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$code = is_string($_GET['code'] ?? null) ? strtolower($_GET['code']) : '';
$slug = is_string($_GET['chapter'] ?? null) ? $_GET['chapter'] : '';
if (!preg_match('/^[a-c][1-2]$/D', $code) || !preg_match('/^[a-z0-9-]+$/D', $slug)) {
    http_response_code(404);
    exit('No encontramos esa unidad.');
}
$unit = q_one('SELECT * FROM units WHERE level_code = ? AND slug = ? AND is_published = 1', [$code, $slug]);
if (!$unit) {
    http_response_code(404);
    exit('No encontramos esa unidad.');
}
if (!can_access_unit($user, $unit)) {
    flash('info', 'Esta unidad requiere acceso activo. La demo incluye la primera unidad de cada nivel.');
    redirect('/account.php');
}

// El material se consulta en línea desde el libro de estudio.
redirect('/book.php?code=' . rawurlencode($code) . '&chapter=' . rawurlencode($slug));
