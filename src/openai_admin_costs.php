<?php
declare(strict_types=1);
/** Read-only, server-side cost lookup. Never expose credentials or infer prepaid balance. */
function openai_admin_month_costs():array {
    $key=env('OPENAI_ADMIN_KEY','');
    if(!$key)return ['state'=>'missing','total'=>null];
    $start=strtotime(gmdate('Y-m-01').' 00:00:00 UTC');
    $end=time();
    $total=0.0;$cursor=null;$seen=[];
    for($i=0;$i<5;$i++){
        $params=['start_time'=>$start,'end_time'=>$end,'bucket_width'=>'1d','limit'=>31];
        if($cursor!==null)$params['page']=$cursor;
        $ch=curl_init('https://api.openai.com/v1/organization/costs?'.http_build_query($params));
        curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Accept: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>6,CURLOPT_FOLLOWLOCATION=>false]);
        try{$raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);}finally{curl_close($ch);}
        if($status!==200||!is_string($raw))return ['state'=>'unavailable','total'=>null];
        $body=json_decode($raw,true);
        if(!is_array($body)||!is_array($body['data']??null))return ['state'=>'unavailable','total'=>null];
        foreach($body['data'] as $bucket){
            if(!is_array($bucket['results']??null))return ['state'=>'unavailable','total'=>null];
            foreach($bucket['results'] as $row){
                $a=$row['amount']??null;
                if(!is_array($a)||strtolower((string)($a['currency']??''))!=='usd'||!is_numeric($a['value']??null)||!is_finite((float)$a['value']))return ['state'=>'unavailable','total'=>null];
                $total+=(float)$a['value'];
            }
        }
        if(($body['has_more']??false)===false)return ['state'=>'ok','total'=>$total,'checked'=>gmdate('Y-m-d H:i:s').' UTC'];
        $cursor=$body['next_page']??null;
        if(!is_string($cursor)||$cursor===''||isset($seen[$cursor]))break;
        $seen[$cursor]=true;
    }
    return ['state'=>'unavailable','total'=>null];
}
