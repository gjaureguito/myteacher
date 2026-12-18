<?php
declare(strict_types=1);
require __DIR__.'/dialogue_supervisor_test.php';
require_once ROOT.'/src/dialogue_live_observation.php';
$x=dialogue_voice_reserve(3,300);
dialogue_provider_bind(3,$x['id'],'call_observed');
$t=time();
dialogue_observe_connected('call_observed',$t);
dialogue_observe_connected('call_observed',$t+3);
dialogue_observe_connected('call_observed',$t+3);
dialogue_observe_connected('call_observed',$t+20);
dialogue_observe_connected('call_observed',$t+22);
check(dialogue_observed_seconds($x['id'])===5,'server observations exclude duplicates and gaps');
dialogue_provider_request_stop(3,$x['id']);
dialogue_observe_connected('call_observed',$t+24);
check(dialogue_observed_seconds($x['id'])===5,'no observations after stop');
