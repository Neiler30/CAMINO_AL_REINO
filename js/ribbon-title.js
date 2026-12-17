// Accessible live text following the curve of the illustrated ribbon.
let serial=0;
export function ribbonTitle(element,label){
 const ns='http://www.w3.org/2000/svg',make=(tag,attrs)=>{const e=document.createElementNS(ns,tag);for(const [k,v] of Object.entries(attrs))e.setAttribute(k,v);return e;};
 const id='realm-ribbon-'+(++serial),svg=make('svg',{viewBox:'0 0 400 100','aria-hidden':'true',focusable:'false',class:'realm-ribbon-text'});
 const defs=make('defs',{}),path=make('path',{id,d:'M 48 64 Q 200 37 352 64'});defs.append(path);
 const text=make('text',{'text-anchor':'middle','font-size':label.length>23?'22':label.length>18?'25':'29'}),curve=make('textPath',{href:'#'+id,startOffset:'50%'});curve.textContent=label;text.append(curve);svg.append(defs,text);
 element.setAttribute('aria-label',label);element.replaceChildren(svg);
}
