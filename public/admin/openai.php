<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/src/bootstrap.php';
$admin=require_admin();
header('Cache-Control: private, no-store');
require_once ROOT.'/src/openai_admin_costs.php';
$costs=openai_admin_month_costs();
$voiceModels=[];$voiceStatus='not_checked';
if(is_post()){
    csrf_check();
    $key=env('OPENAI_API_KEY');
    if(!$key){$voiceStatus='missing';}
    else{
        $ch=curl_init('https://api.openai.com/v1/models');
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>10,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key]]);
        $raw=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        $data=is_string($raw)?json_decode($raw,true):null;
        $voiceStatus=$http===200&&is_array($data['data']??null)?'ok':'HTTP '.$http;
        if($voiceStatus==='ok')foreach($data['data'] as $m){$id=$m['id']??'';if(is_string($id)&&preg_match('/realtime|transcrib|gpt-live/i',$id))$voiceModels[]=$id;}
        sort($voiceModels);
    }
}
render('admin_openai',compact('admin','costs','voiceStatus','voiceModels'),'Saldo OpenAI');
