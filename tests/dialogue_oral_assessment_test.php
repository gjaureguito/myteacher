<?php
declare(strict_types=1);
require __DIR__.'/dialogue_learning_test.php';
require_once ROOT.'/src/dialogue_oral_assessment.php';
check(str_contains(dialogue_realtime_config('A1',true)['instructions'],'placement interview'),'placement-specific interview');
for($i=0;$i<3;$i++){
    dialogue_evidence_ingest('call_open',['type'=>'conversation.item.input_audio_transcription.completed','event_id'=>'student_'.$i,'transcript'=>'I usually study English in the morning.']);
    dialogue_evidence_ingest('call_open',['type'=>'response.output_audio_transcript.done','event_id'=>'emma_'.$i,'transcript'=>'Tell me about your routine.']);
}
dialogue_evidence_ingest('call_open',['type'=>'conversation.item.input_audio_transcription.completed','event_id'=>'student_0','transcript'=>'Duplicate event']);
check((int)q_val("SELECT COUNT(*) FROM dialogue_oral_evidence WHERE reservation_id=(SELECT reservation_id FROM dialogue_provider_sessions WHERE provider_id='call_open')")===6,'provider evidence deduplicated');
$row=q_one("SELECT reservation_id FROM dialogue_provider_sessions WHERE provider_id='call_open'");
dialogue_assessment_run(2,$row['reservation_id'],static fn($payload)=>['sufficient'=>true,'level'=>'A2','feedback'=>'Fixture','priorities'=>['Vocabulary']]);
check(dialogue_learning_plan(2)['level']==='A2','verified transcript assessment stored');
