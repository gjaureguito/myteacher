<?php
declare(strict_types=1);
require __DIR__.'/dialogue_supervisor_test.php';
require_once ROOT.'/src/dialogue_learning.php';
check(dialogue_learning_plan(3)['mode']==='placement','unassessed student starts with placement');
$result=['sufficient'=>true,'level'=>'B1','feedback'=>'Evidence fixture','priorities'=>['past tense']];
try{dialogue_learning_record(2,$s['id'],$result);throw new LogicException('foreign assessment accepted');}catch(RuntimeException $e){check(true,'assessment ownership enforced');}
dialogue_learning_record(3,$s['id'],$result);
check(dialogue_learning_plan(3)['level']==='B1','server selects assessed level');
check(dialogue_learning_plan(3)['seconds']===900,'assessed student receives lesson');
check(dialogue_learning_plan(2)['mode']==='placement','profiles isolated');
