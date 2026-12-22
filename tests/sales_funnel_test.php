<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/sales_funnel.php';
function app_url(string $path): string { return 'https://example.com/' . $path; }
function check_funnel(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}
$menu = mt_funnel_reply([], 'hola', true);
check_funnel(count($menu['options']) === 5, 'Menú inicial');
$goal = mt_funnel_reply($menu['state'], '1', true);
check_funnel($goal['state']['step'] === 'objetivo', 'Inicio guiado');
$recommend = mt_funnel_reply($goal['state'], '2 · Viaje', true);
check_funnel($recommend['state']['goal'] === 'viaje', 'Objetivo contextual');
$start = mt_funnel_reply($recommend['state'], 'Crear cuenta', true);
check_funnel($start['action'] === 'start', 'Registro');
$buy = mt_funnel_reply([], '5', true);
check_funnel($buy['action'] === 'checkout' && str_contains(mt_funnel_whatsapp_text($buy), 'sales-start.php'), 'Contratación');
$closed = mt_funnel_reply([], 'Contratar', false);
check_funnel($closed['action'] !== 'checkout' && !str_contains(mt_funnel_whatsapp_text($closed), 'sales-start.php'), 'Venta deshabilitada');
check_funnel(mt_funnel_reply([], 'STOP', true)['options'] === [], 'Salir');
echo "OK: menú, objetivos, registro y contratación\n";
