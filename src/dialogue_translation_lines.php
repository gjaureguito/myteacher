<?php
declare(strict_types=1);

/** Split on written line breaks and sentence boundaries, keeping the English
 * source on the server so translated lines cannot change its wording. */
function dialogue_translation_lines(string $source):array {
    $lines=[];
    foreach(preg_split('/\R/u',$source)?:[] as $paragraph){
        $paragraph=trim($paragraph);if($paragraph==='')continue;
        $parts=preg_split('/(?<=[.!?])\h+(?=[\p{Lu}\p{N}“"‘])/u',$paragraph)?:[$paragraph];
        $group=[];
        foreach($parts as $part){
            $part=trim($part);if($part==='')continue;
            $last=count($group)-1;
            if($last>=0&&preg_match('/\b(?:Mr|Mrs|Ms|Dr|Prof|St|Sr|Jr|vs|e\.g|i\.e)\.$/iu',$group[$last]))
                $group[$last].=' '.$part;
            else $group[]=$part;
        }
        foreach($group as $part)$lines[]=$part;
    }
    // Reattach list numbers separated by sentence or line splitting.
    $joined=[];$marker='';
    foreach($lines as $line){
        if(preg_match('/^(.*?)(?:\h+|^)([0-9]{1,3}[.)]|[A-Za-z][.)]|[•])$/u',$line,$m)){
            $prefix=trim($m[1]);
            if($prefix!==''){
                $joined[]=($marker!==''?$marker.' ':'').$prefix;
                $marker='';
            }
            if($marker!=='')$joined[]=$marker;
            $marker=$m[2];
            continue;
        }
        $joined[]=($marker!==''?$marker.' ':'').$line;
        $marker='';
    }
    if($marker!=='')$joined[]=$marker;
    $lines=$joined;
    // Bound the provider response while preserving the remaining text.
    if(count($lines)>100)$lines=array_merge(array_slice($lines,0,99),[implode("\n",array_slice($lines,99))]);
    return $lines;
}
function dialogue_translation_pairs(array $lines,array $translations):array {
    $pairs=[];
    foreach($lines as $i=>$line)$pairs[]=['source'=>$line,'translation'=>$translations[$i]];
    return $pairs;
}
