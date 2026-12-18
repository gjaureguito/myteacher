(function(root,factory){
    const api=factory();
    if(typeof module==='object'&&module.exports)module.exports=api;
    else root.StudentStudyFormat=api;
})(typeof globalThis!=='undefined'?globalThis:this,function(){
    'use strict';
    const kinds=new Set(['normal','theory','example','correction','concept']);
    function sentences(text){
        let parts=[];
        if(typeof Intl!=='undefined'&&typeof Intl.Segmenter==='function'){
            parts=Array.from(new Intl.Segmenter('en',{granularity:'sentence'}).segment(text),s=>s.segment);
        }else{
            const boundary=/[.!?]+["'”’)]*\s+/gu;let cursor=0,m;
            while((m=boundary.exec(text))!==null){const end=m.index+m[0].length;parts.push(text.slice(cursor,end));cursor=end;}
            if(cursor<text.length)parts.push(text.slice(cursor));
        }
        // A list number and its sentence should share the same highlight.
        const joined=[];let prefix='';
        for(const part of parts){
            if(/^\s*(?:\d{1,3}|[A-Za-z])[.)]\s*$/u.test(part)){prefix+=part;continue;}
            joined.push(prefix+part);prefix='';
        }
        if(prefix)joined.push(prefix);
        return joined;
    }
    function inferKind(sentence){
        const s=sentence.trim().replace(/^(?:\d{1,3}|[A-Za-z])[.)]\s+/u,'');
        if(/^(?:for example|for instance|examples?\s*:|e\.?g\.?\s|por ejemplo|ejemplos?\s*:)/iu.test(s))return 'example';
        if(/^(?:a common mistake|common mistakes?|correction\s*:|remember|be careful|correcci[oó]n\s*:|un error com[uú]n)/iu.test(s))return 'correction';
        if(/^(?:grammar (?:theory|rule|review)|the (?:grammar )?rule|grammatical theory|teor[ií]a gramatical|we use|the structure|the present (?:simple|continuous)|la regla)\b/iu.test(s))return 'theory';
        return 'normal';
    }
    function format(text,segments){
        text=String(text||'');
        const valid=Array.isArray(segments)&&segments.every(p=>p&&typeof p.text==='string'&&kinds.has(p.kind))&&segments.map(p=>p.text).join('')===text;
        let offset=0;const ranges=[];
        if(valid)for(const p of segments){ranges.push({start:offset,end:offset+p.text.length,kind:p.kind});offset+=p.text.length;}
        let cursor=0;
        return sentences(text).map(sentence=>{
            const end=cursor+sentence.length;
            let kind='normal';
            if(valid){
                const scores={};
                for(const r of ranges){
                    const start=Math.max(cursor,r.start),stop=Math.min(end,r.end);
                    if(stop<=start)continue;
                    const weight=text.slice(start,stop).replace(/\s/gu,'').length;
                    scores[r.kind]=(scores[r.kind]||0)+weight;
                }
                // Highlight only when a meaningful part of the sentence is annotated.
                let best=0;
                for(const k of ['normal','theory','example','correction','concept']){
                    if((scores[k]||0)>best){best=scores[k];kind=k;}
                }
            }else kind=inferKind(sentence);
            cursor=end;
            return {text:sentence,kind};
        });
    }
    return {format};
});
