'use strict';
const assert=require('node:assert/strict');
const {format}=require('../public/assets/student-study-format.js');
const source='Grammar theory: We use it to talk about habits. The structure is the base form (for example, "I go," "he works"). A common mistake is forgetting the -s.';
const split=source.indexOf('example,');
const parts=format(source,[{text:source.slice(0,split),kind:'theory'},{text:source.slice(split),kind:'example'}]);
assert.equal(parts.map(p=>p.text).join(''),source);
assert.ok(parts.some(p=>p.text.includes('(for example,')));
assert.ok(parts.every(p=>!p.text.trim().endsWith('(for')));
const plain=format(source);
assert.equal(plain.map(p=>p.text).join(''),source);
assert.equal(plain.find(p=>p.text.includes('(for example,')).kind,'theory');
assert.equal(format('For example, I work every day.')[0].kind,'example');
assert.equal(format('Hello. ',[{text:'wrong',kind:'theory'}])[0].kind,'normal');
for(const input of ['', 'Hello!\n\nNext sentence.', '1. I work every day. 2. She works.']){
    assert.equal(format(input).map(p=>p.text).join(''),input);
}
console.log('Student study formatting tests passed.');
