<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT.'/src/dialogue_supervisor.php';
require_once ROOT.'/src/dialogue_learning.php';
$u=require_login();
if(tutor_owner_access($u)){redirect('/profesor.php');exit;}
header('Cache-Control: private, no-store');
$balance=dialogue_balance((int)$u['id']);
$enabled=DIALOGUE_STUDENT_VOICE_READY&&DIALOGUE_METER_READY&&env('DIALOGUE_VOICE_ENABLED','0')==='1'&&dialogue_supervisor_healthy();
$plan=dialogue_learning_plan((int)$u['id']);
render('student_voice',compact('u','balance','enabled','plan'),'Aula de Emma');
