<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require_once ROOT . '/src/whatsapp_sales.php';
header('Cache-Control: private, no-store');
if (!myteacher_sales_dialogue_available()) {
    flash('info', 'Las recargas todavía no están habilitadas. Consultá la disponibilidad de las clases.');
    redirect('/clases-ia.php');
}
if (current_user()) redirect('/dialogue-checkout.php');
$_SESSION['after_login'] = '/dialogue-checkout.php';
redirect('/register.php');
