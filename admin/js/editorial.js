'use strict';
function studioEditorial({$,esc,request,options,report}) {
const root=$('editorial');
const labels={pending:'Revisión pendiente',correction:'Volver a redacción',approved:'Aprobada',rejected:'Rechazada'};
const fields={theme:'Tema central',discipline:'Disciplina',main:'Pasaje principal',related:'Pasaje complementario',problem:'Pregunta de investigación',hypothesis:'Hipótesis',goal:'Objetivo pendiente',indu:'Indubiblia · hallazgo simulado',sword:'e‑Sword · hallazgo simulado',exegesis:'Exégesis',hermeneutics:'Hermenéutica',theology:'Teología',history:'Historia y geografía',stem:'Pregunta para el jugador',hint:'Pista'};
const answerFields=['Respuesta','Concepto','Por qué atrae','Fundamento bíblico','Justificación / error'];
let archive,file,index=0,playing=false,timeout,started,remaining,speed=1,epoch=0,busy=false;
const alertList=items=>items.map(t=>`<p class="warning">△ ${esc(t)}</p>`).join('');
const words=s=>esc(s).replaceAll('\n','<br>');
let clock,graph;
function stop(){graph?.destroy();graph=null;clearTimeout(timeout);clearInterval(clock);playing=false;epoch++;}
// Playback pace is independent of stored execution timings, including older dossiers.
function seconds(s){
    if(s.node==='json')return 0;
    if(['indu','sword'].includes(s.node))return 20;
    return Math.min(24,Math.max(s.seconds*2,12,Math.ceil((s.input+' '+s.result).split(/\s+/).length/3)));
}
function sources(interactive){
    const step=(n,heading,caption)=>interactive?
        `<button data-source="${n}"><small>0${n+1} · Simulada</small><strong>${heading}</strong><span>${caption}</span></button>`:
        `<div><small>0${n+1} · Simulada</small><strong>${heading}</strong><span>${caption}</span></div>`;
    return `<div class="source-strip"><div><small>01 – 02</small><strong>Investigación</strong><span>Contexto e hipótesis</span></div>
        ${step(2,'Indubiblia','Consulta temática') }${step(3,'e‑Sword','Concordancia y cruces')}
        <div><small>05 – 13</small><strong>Revisión</strong><span>Exégesis, alternativas y JSON</span></div></div>`;
}
function title(row){
    return `${esc(archive.books[+row.book-1])} · Nivel ${row.level_no||row.level}`;
}
async function open(page=1){
    stop();
    const generation=epoch;
    root.innerHTML='<p>Leyendo expedientes…</p>';
    const next=await request('?archive='+page);
    if(epoch!==generation)return;
    archive=next;
    root.innerHTML=sources(false)+`<article class="panel"><small>ESTUDIO DE CAMPAÑA</small><h2>Preparar una pregunta</h2>
    <p>Elige un caso guiado o prepara un guion propio para cualquier libro. La reproducción alterna análisis simulados con verificaciones del banco local.</p>
    ${archive.records.length?`<button class="shortcut" data-replay="${archive.records[0].id}">▷ Reproducir último expediente · ${esc(archive.records[0].title)}</button>`:''}
    <div class="cards">${Object.entries(archive.cases).map(([key,c])=>`<div class="case">
    <small>${title(c)} · ${esc(c.main)}</small><h3>${esc(c.theme)}</h3><p>${esc(c.problem)}</p>
    <button data-start="${key}" class="primary">▷ Crear y reproducir</button></div>`).join('')}</div>
    <button id="custom">＋ Crear expediente propio</button></article>
    <article class="panel archive"><div class="bar"><h2>Expedientes · ${archive.total}</h2><small>Página ${archive.page} de ${archive.pages}</small></div>
    ${archive.records.map(r=>`<button class="record" data-open="${r.id}"><span>${title(r)}<small>#${r.id} · v${r.revision} · ${r.updated_at} UTC</small></span>
    <span>${esc(r.title)}</span><span class="tag">${labels[r.state]}</span></button>`).join('')||'<p>Aún no hay expedientes guardados.</p>'}
    <div class="bar"><button data-archive="${page-1}" ${page===1?'disabled':''}>Anterior</button><button data-archive="${page+1}" ${page===archive.pages?'disabled':''}>Siguiente</button></div></article>`;
}
function show(p,play){
    stop();file=p;
    const q=p.question,c=p.context;
    const current=+p.revision===+p.latest;
    root.innerHTML=`<div class="bar"><button data-archive="1">‹ Expedientes</button><small>${esc(q.referencia)} · ${title(p.spec)}</small>
    <select id="revision" aria-label="Revisión">${Array.from({length:+p.latest},(_,i)=>`<option value="${i+1}" ${i+1===+p.revision?'selected':''}>Versión ${i+1}</option>`).join('')}</select>
    <span class="tag">${labels[p.state]}</span></div>
    ${sources(true)}
    <article class="panel research"><small>${esc(p.spec.main)} · ${esc(p.spec.discipline)}</small>
    <h2>${esc(p.spec.problem)}</h2><p id="hypothesis"></p>
    <div class="bar"><button id="toggle" class="primary"></button>
    <button id="rewind" aria-label="Etapa anterior">←</button><button id="advance" aria-label="Etapa siguiente">→</button>
    <select id="tempo" aria-label="Velocidad">${[.5,1,2,4].map(v=>`<option value="${v}" ${v===speed?'selected':''}>${v}×</option>`).join('')}</select>
    <span id="counter" class="hint"></span><button id="end">Ver resultado ↓</button></div>
    <progress id="meter" max="${p.stages.length}"></progress></article>
    <div class="flow"><article class="panel board" id="editorialMap"></article>
    <aside class="panel" id="stepInfo" aria-live="polite"></aside></div>
    <article class="panel archive" id="review" hidden><div class="bar"><h2>Expediente de investigación</h2><span>${esc(p.created_at)} UTC</span></div>
    ${p.note?`<p>Nota editorial · ${esc(p.note)}</p>`:''}
    <details><summary>Campaña y continuidad · ${c.total} comparaciones</summary>
    <p>${esc(Object.entries(c.topics).map(([i,t])=>i+'. '+t).join(' → '))}</p>
    <p>Previas · ${esc(c.prior.join(' / ')||'Sin antecedentes en este libro')}</p><p>Nivel actual · ${esc(c.same.join(' / ')||'Vacío')}</p>
    <p>Pasajes solapados · ${c.samePassage} · Disciplina · ${c.sameDiscipline} · Desafíos · ${c.special} de ${c.planned} previstos</p>
    <p>Similitud léxica cercana · ${esc(Object.entries(c.near||{}).map(([id,value])=>id+' · '+value+'%').join(' / ')||'Sin coincidencias en el nivel')}</p></details>
    ${p.stages.map((s,i)=>`<details><summary>${i+1}. ${esc(s.op)} · ${s.type}</summary><p>Entrada · ${words(s.input)}</p>${words(s.result)}${alertList(s.alerts)}</details>`).join('')}
    <h3>${esc(q.pregunta)}</h3>
    <div class="answers">${p.notes.map(n=>`<div class="case"><strong class="${n.correct?'ok':''}">${n.letter} · ${esc(q.opciones['ABCD'.indexOf(n.letter)])}</strong>
    <p>${words(p.stages.find(s=>s.op.startsWith('Revisar opción '+n.letter)).result)}</p></div>`).join('')}</div>
    ${alertList(p.blocks)}${alertList(p.warnings)}
    <div class="bar"><h3>JSON de campaña</h3><button id="export" ${p.blocks.length?'disabled':''}>Exportar JSON ↓</button></div>
    <pre>${esc(JSON.stringify(q,null,2))}</pre>
    ${current?`<div class="bar"><button id="edit">Editar y revalidar</button>${p.state==='pending'||p.state==='correction'?`
    <button data-decision="rejected">Rechazar</button><button class="primary" data-decision="approved" ${p.blocks.length?'disabled':''}>Revisar para aprobar</button>`:''}</div>`:'<p>Versión histórica de solo lectura.</p>'}
    <div id="verdict"></div></article>`;
    graph=editorialFlow($('editorialMap'),p,esc);
    go(play?0:p.stages.length-1,play);
    root.scrollIntoView({block:'start'});
}
function renderStep(){
    const s=file.stages[index],last=index===file.stages.length-1;
    $('hypothesis').textContent=index?'Hipótesis · '+file.spec.hypothesis:'Preparando el contexto de la campaña…';
    for(const b of root.querySelectorAll('[data-source]')) {
        const active=+b.dataset.source===index;
        b.setAttribute('aria-pressed',String(active));
        b.querySelector('small').textContent=`0${+b.dataset.source+1} · Simulada${active?' ●':+b.dataset.source<index?' ✓':''}`;
    }
    $('meter').value=index+1;
    $('toggle').textContent=last?'↻ Reproducir':playing?'Ⅱ Pausar':'▷ Continuar';
    $('rewind').disabled=index===0;$('advance').disabled=last;
    graph.update(index,playing);
    $('stepInfo').innerHTML=`<small>${graph.glyph(s.node)}${esc(s.label)} · ${s.type} ${s.time!=null?'· '+s.time+' ms':''}</small>
    <h2>${esc(s.op)}</h2><h3>Entrada recibida</h3><p>${words(s.input)}</p><h3>Resultado</h3><div class="wf-result">${words(s.result)}</div>
    ${alertList(s.alerts)}${s.node==='options'?`<div class="bar">${file.notes.map((n,j)=>`<button data-alt="${9+j}" aria-pressed="${index===9+j}">${n.letter}</button>`).join('')}</div>`:''}`;
    $('review').hidden=!last;
    const source=s.node==='indu'||s.node==='sword';
    $('stepInfo').classList.toggle('local-step',s.type.includes('local')||s.type==='Local');
    if(source){
        $('stepInfo').classList.add('source-live');
        $('stepInfo').querySelector('h2').textContent=s.label+' · '+s.op;
    }else $('stepInfo').classList.remove('source-live');
    function tick(){
        const left=playing?Math.max(0,remaining-(performance.now()-started)*speed):remaining;
        $('counter').textContent=`${index+1} / ${file.stages.length} · ${last?'Fin del recorrido':Math.ceil(left/1000/speed)+' s restantes'}`;
        if(source){
            const waiting=playing && seconds(s)*1000-left<6000;
            $('stepInfo').querySelector('h3:last-of-type').textContent=waiting?'Enviando consulta simulada…':'Hallazgo simulado · incorporado al expediente';
            $('stepInfo').querySelector('div').hidden=waiting;
        }
    }
    clearInterval(clock);
    tick();
    if(playing)clock=setInterval(tick,250);
}
function schedule(){
    started=performance.now();
    timeout=setTimeout(()=>go(index+1,true),remaining/speed);
}
function go(i,play){
    clearTimeout(timeout);index=i;
    playing=play&&index<file.stages.length-1;
    remaining=seconds(file.stages[i])*1000;
    started=performance.now();
    renderStep();
    if(playing)schedule();
}
function pause(){
    if(!playing)return;
    clearTimeout(timeout);
    remaining=Math.max(0,remaining-(performance.now()-started)*speed);
    playing=false;renderStep();
}
function editor(previous){
    stop();
    const spec=previous?.spec||{};
    const text=(name,label,value,max=700)=>`<label>${label}<textarea required name="${name}" maxlength="${max}" rows="2">${esc(value)}</textarea></label>`;
    root.innerHTML=`<form class="panel" id="draft"><h2>${previous?'Nueva revisión':'Guion de investigación'}</h2>
    <p>Solo material editorial propio. No incluyas credenciales ni datos personales. Usa citas simples, por ejemplo Rut 1:1-6.</p>
    <div class="bar"><label>Libro <select name="book" ${previous?'disabled':''}>${options(Object.fromEntries(archive.books.map((v,i)=>[i+1,v])))}</select></label>
    <label>Nivel <input name="level" type="number" min="1" max="30" required value="${spec.level||1}" ${previous?'readonly':''}></label>
    <label>Profundidad <select name="difficulty">${options(Object.fromEntries(archive.difficulties.map((k,i)=>[k,['Inicial','Intermedia','Avanzada','Experta'][i]])))}</select></label></div>
    <div id="brief"></div>
    <div class="answers">${Object.entries(fields).map(([key,label])=>text(key,label,spec[key],key==='theme'?160:700)).join('')}</div>
    ${[0,1,2,3].map(i=>`<h3>${i?'Distractor '+i:'Respuesta correcta'} · El sistema calculará la posición</h3><div class="answers">${answerFields.map((key,j)=>text('a'+i+j,key,spec.answers?.[i][j])).join('')}</div>`).join('')}
    ${previous?text('note','Motivo de la revisión','',600):''}
    <div class="bar"><button type="button" id="cancel">Cancelar</button><button class="primary">Guardar y validar</button></div></form>`;
    const form=$('draft').elements;
    form.book.value=spec.book||8;form.difficulty.value=spec.difficulty||'standard';
    form.book.onchange=form.level.onchange=brief;
    brief();
    root.scrollIntoView();
}
async function brief(){
    const el=$('brief'),form=$('draft').elements;
    const query='?context='+Number(form.book.value)+'&level='+Number(form.level.value);
    el.textContent='Consultando el banco…';el.dataset.query=query;
    try{
        const b=await request(query);
        if(el.dataset.query!==query)return;
        el.innerHTML=`<p>${esc(b.before)} → <strong>${esc(b.topic)}</strong> → ${esc(b.after)}</p>
            <p>${b.previous} preguntas anteriores · ${b.count} en este nivel. ${esc(b.refs.join(' · '))}</p>
            ${b.examples.length?`<details><summary>Consultar preguntas del nivel y del anterior</summary>${b.examples.map(item=>`<p>Nivel ${item.level} · ${esc(item.id)} · ${esc(item.question)}</p>`).join('')}</details>`:''}`;
    }catch(e){el.textContent=e.message;}
}
async function save(spec,previous,decision='draft',note='',checked=false){
    if(busy)return;
    busy=true;
    const v=epoch;
    try{
        const result=await request('',{action:'editorial',id:+previous?.dossier_id||0,revision:+previous?.revision||0,spec,decision,note,checked});
        if(v===epoch)show(result,decision==='draft');
    }finally{busy=false;}
}
function error(e){
    report(e);$('feedback').scrollIntoView({block:'center'});
}
root.onsubmit=async e=>{
    e.preventDefault();
    const f=e.target.elements;
    try{
        if(e.target.id==='reviewForm')return await save(undefined,file,f.decision.value,f.note.value,!!f.checked?.checked);
        const spec={book:+f.book.value,level:+f.level.value,difficulty:f.difficulty.value};
        for(const k of Object.keys(fields))spec[k]=f[k].value;
        spec.answers=[0,1,2,3].map(i=>answerFields.map((_,j)=>f['a'+i+j].value));
        await save(spec,file,'draft',f.note?.value);
    }catch(err){error(err);}
};
root.onchange=async e=>{
    if(e.target.id==='tempo'){const resume=playing;pause();speed=+e.target.value;if(resume){playing=true;renderStep();schedule();}}
    if(e.target.id==='revision')await load(file.dossier_id,e.target.value);
};
async function load(id,revision=0,play=false){
    stop();const v=epoch;
    try{const p=await request('?dossier='+id+'&revision='+revision);if(v===epoch)show(p,play);}catch(err){error(err);}
}
root.onclick=async e=>{
    const button=e.target.closest('button');
    if(!button||busy)return;
    const d=button.dataset;
    $('feedback').hidden=true;
    try{
        if(d.archive)return await open(+d.archive);
        if(d.replay)return await load(d.replay,0,true);
        if(d.source)return go(+d.source,true);
        if(d.start)return await save(archive.cases[d.start]);
        if(d.open)return await load(d.open);
        if(d.step||d.alt)go(+(d.step||d.alt),false);
        if(d.decision){
            const approve=d.decision==='approved';
            $('verdict').innerHTML=`<form id="reviewForm"><h3>${approve?'Aprobación editorial':'Rechazo editorial'} · Sin publicación</h3>
                <input type="hidden" name="decision" value="${d.decision}">
                ${approve?'<label><input type="checkbox" name="checked" required> He contrastado las fuentes, la continuidad y las cuatro opciones. Solo una está respaldada.</label>':''}
                <textarea name="note" required maxlength="600" placeholder="Fundamento del dictamen"></textarea>
                <button class="primary">${approve?'Confirmar aprobación':'Confirmar rechazo'}</button></form>`;
            $('verdict').scrollIntoView({block:'nearest'});
        }
        switch(button.id){
            case 'custom':file=null;editor();break;
            case 'edit':editor(file);break;
            case 'cancel':if(file)show(file,false);else await open();break;
            case 'rewind':go(index-1,false);break;
            case 'advance':go(index+1,false);break;
            case 'end':go(file.stages.length-1,false);$('review').scrollIntoView();break;
            case 'toggle':
                if(index===file.stages.length-1)go(0,true);
                else if(playing)pause();
                else {playing=true;renderStep();schedule();}
                break;
            case 'export':{
                const a=document.createElement('a');
                a.href=URL.createObjectURL(new Blob([JSON.stringify(file.question,null,2)],{type:'application/json'}));
                a.download=file.question.referencia+'-v'+file.revision+'-'+file.state+'.json';
                a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000);break;
            }
        }
    }catch(err){error(err);}
};
document.addEventListener('visibilitychange',()=>{if(document.hidden&&!root.hidden)pause();});
return {open,stop};
}
