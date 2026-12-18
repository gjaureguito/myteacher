<?php
declare(strict_types=1);
// Run with: php tests/dialogue_study_report.php
function env(string $name,$default=''){return $default;}
require dirname(__DIR__).'/src/dialogue_study_report.php';
function check(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
$e=['turns'=>[['role'=>'teacher','text'=>'Use the past simple for finished events.'],['role'=>'student','text'=>'I go yesterday.']],
    'errors'=>[['id'=>'e1','original'=>'I go yesterday.','corrected'=>'I went yesterday.','reason'=>'Past tense.']],
    'student'=>1,'teacher'=>1,'truncated'=>false];
$part=['title'=>'Past simple','explanation'=>'Use it for finished events.','example'=>'I went yesterday.','evidence'=>'Use the past simple for finished events.'];
$base=['title'=>'Lesson notes','summary'=>'We practised the past simple.','topics'=>[$part],
    'errors'=>[['id'=>'e1','explanation'=>'Use the past form.','practice'=>'Practise irregular verbs.']],
    'priorities'=>[['skill'=>'Past forms','action'=>'Review went.']],
    'exercises'=>[['prompt'=>'Complete: I ___ yesterday.','answer'=>'went']]];
$r=dialogue_study_validate(['en'=>$base,'es'=>$base],$e);
check($r['en']['errors'][0]['corrected']==='I went yesterday.','Correction must come from approved evidence.');
check(count($r['en']['topics'])===1,'Supported theory should be retained.');
$bad=$base;$bad['errors'][0]['id']='invented';
try{dialogue_study_validate(['en'=>$bad,'es'=>$bad],$e);throw new LogicException('Expected rejection.');}
catch(RuntimeException $expected){}
$bad=$base;$bad['topics'][0]['evidence']='A topic never taught.';
$r=dialogue_study_validate(['en'=>$bad,'es'=>$bad],$e);
check(!$r['en']['topics']&&!$r['es']['topics'],'Unsupported theory must be omitted.');
check(isset(dialogue_study_payload($e)['messages']),'Payload should contain messages.');
echo "Study report validation OK\n";
