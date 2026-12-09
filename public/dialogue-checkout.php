<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT.'/src/mercadopago.php';
$u=require_login();
header('Cache-Control: private, no-store');
flash('info','Las recargas aún no están habilitadas. No se realizó ningún cobro.');
redirect('/profesor.php');
