<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/src/bootstrap.php';
$admin=require_admin();
header('Cache-Control: private, no-store');
require_once ROOT.'/src/openai_admin_costs.php';
$costs=openai_admin_month_costs();
render('admin_openai',compact('admin','costs'),'Saldo OpenAI');
