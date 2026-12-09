<?php
declare(strict_types=1);
define('ROOT',dirname(__DIR__));
$testEnv=['DB_DRIVER'=>'sqlite','SQLITE_PATH'=>':memory:','EMMA_ACCOUNT_PILOT'=>'1'];
$fixtureUser=null;
function env(string $k,?string $d=null):?string{global $testEnv;return $testEnv[$k]??$d;}
function current_user():?array{global $fixtureUser;return $fixtureUser;}
function is_https():bool{return true;}
function tutor_free_access(array $u):bool{return true;}
require ROOT.'/src/db.php';
require ROOT.'/src/voice_private_realtime.php';
function check(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('FAIL '.$label);echo "OK $label\n";}
function denied(callable $fn,string $label):void{try{$fn();}catch(RuntimeException|InvalidArgumentException $e){check(true,$label);return;}throw new RuntimeException('FAIL '.$label);}
db()->exec('CREATE TABLE voice_private_call(id TEXT PRIMARY KEY,user_id INTEGER NOT NULL)');
$a=str_repeat('a',48);$b=str_repeat('b',48);$legacy=str_repeat('c',48);
q('INSERT INTO voice_private_call VALUES(?,?)',[$a,11]);
q('INSERT INTO voice_private_call VALUES(?,?)',[$b,22]);
q('INSERT INTO voice_private_call VALUES(?,?)',[$legacy,0]);
check(!private_voice_account_pilot(),'release gate closed even with env enabled');
check(!private_voice_authenticated(),'anonymous access denied');
denied(fn()=>private_voice_assert_owner($a),'anonymous cannot read class');
$fixtureUser=['id'=>11];
private_voice_assert_owner($a);check(true,'owner can access own call');
denied(fn()=>private_voice_assert_owner($b),'other account denied');
denied(fn()=>private_voice_assert_owner($legacy),'legacy testing records not assigned to student');
$fixtureUser=['id'=>22];
private_voice_assert_owner($b);check(true,'second account can access own call');
denied(fn()=>private_voice_assert_owner($a),'first account records denied');
denied(fn()=>private_voice_assert_owner('invalid'),'invalid id denied');
denied(fn()=>private_voice_db_guard(),'production database gate closed');
echo "No provider calls or real account data used.\n";
