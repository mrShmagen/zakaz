import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';

const currentUrl = 'https://example.test/zakaz/index.php?page=preview&key=old';
const nextUrl = 'https://example.test/zakaz/index.php?page=preview&key=new';
const field = {value:'8', validity:{valid:true}, addEventListener() {}};
const feedback = {textContent:''};
const handlers = {};
const editor = {querySelectorAll:()=>[], addEventListener() {}};
let replaced = false, navigated = false, fetchUrl, payload;
const main = {querySelectorAll:()=>[], setAttribute(){}, removeAttribute(){}, replaceWith(){replaced=true;}};
const form = {
    action: {name:'action',value:'preview_days'}, // native named-property shadowing
    querySelector(selector) {
        if(selector.includes('coverage_days')) return field;
        if(selector.includes('feedback')) return feedback;
        return null;
    },
    addEventListener(event, callback){handlers[event]=callback;},
    closest:()=>main
};
const nextField = {focus(){}};
const nextFeedback = {textContent:''};
const replacement = {
    querySelectorAll:()=>[],
    querySelector(selector){
        if(selector.includes('coverage_days')) return nextField;
        if(selector.includes('feedback')) return nextFeedback;
        return null;
    }
};
const responseMain = {querySelector:()=>({})};
const document = {
    querySelectorAll:()=>[],
    querySelector(selector){return selector==='[data-preview-coverage]'?form:editor;},
    importNode:()=>replacement
};
const sandbox = {
    document, window:{location:{href:currentUrl,assign(){navigated=true;}}},
    clearTimeout(){}, setTimeout(){},
    history:{replaceState(_state,_title,url){assert.equal(url,nextUrl);}},
    FormData:class{constructor(actualForm){assert.equal(actualForm,form);this.days=field.value;} set(){}},
    DOMParser:class{parseFromString(){return {querySelector:()=>responseMain};}},
    fetch:async(url,options)=>{
        fetchUrl=url;payload=options.body;
        assert.equal(options.method,'POST');
        return {ok:true,redirected:true,url:nextUrl,status:200,text:async()=>'<main></main>'};
    }
};
vm.runInNewContext(readFileSync(new URL('../public/ui.js',import.meta.url),'utf8'),sandbox);
field.value='9';
await handlers.submit({preventDefault(){},submitter:null});
assert.equal(fetchUrl,currentUrl,'POST must target the current URL, not the named action control');
assert.equal(payload.days,'9','New day count is sent');
assert.equal(replaced,true,'Successful response updates the preview');
assert.equal(navigated,false,'No full navigation on success');
assert.equal(nextFeedback.textContent,'Заявка обновлена.');
console.log('OK: preview recalculation targets actual URL and updates the result');
