(() => {
'use strict';
const $ = id => document.getElementById(id);
const esc = s => String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const options = obj => Object.entries(obj).map(([k,v])=>`<option value="${esc(k)}">${esc(v)}</option>`).join('');
const states = {planned:'Planificado', configured:'Configurado', ok:'Completada', skipped:'Omitida', warning:'Advertencia', error:'Error'};
const badge = (label,kind='')=>`<span class="tag ${kind}">${esc(label)}</span>`;
const date = s => s ? s.slice(0,19)+' UTC' : 'Sin actividad';
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const inspector = 'Inspector de campaña';
const sources = {indu:'Indubiblia',sword:'e‑Sword'};
let demo=false, tab='map', version=0, data, history=[], filters={}, timer, active, busy=false;
let book=7, tool='campaign_validate', nodes, edges, selected='agent';
function notice(s='') {
    $('feedback').hidden=!s;
    $('feedback').textContent=s;
}
async function request(query='',body) {
    const res=await fetch('operations-api'+query,{cache:'no-store',redirect:'error',...(body?{
        method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':$('request-proof').value},body:JSON.stringify(body)
    }:{})});
    const json=await res.json();
    if(!res.ok) throw new Error(json.error || 'Acceso no disponible');
    return json;
}

function overview() {
    const {stats:s,available,server,tools}=data;
    const values=[
        ['Agentes disponibles',+available,'ok'],
        ['Servidores MCP',server?'1 local':'0'],
        ['Herramientas',available?Object.keys(tools).length:0],
        ['Operaciones',s.total],['Exitosas',s.success,'ok'],['Fallidas',s.failed,'error'],
        ['Tiempo medio',s.average==null?'—':Number(s.average)+' ms']
    ];
    $('metrics').innerHTML=values.map(([k,v,c])=>`<div>${k}<strong class="${c||''}">${v}</strong></div>`).join('');
    $('launch').innerHTML=(
        `<label>Herramienta <select id="tool">${options(tools)}</select></label>
        <label>Libro <select id="book">${options(Object.fromEntries(data.books.map((b,i)=>[i+1,b])))}</select></label>`)+
        `<button class="primary" id="run">▷ &nbsp;Ejecutar</button>
        <span class="hint">Solo lectura del banco · UTC</span>`;
    { $('tool').value=tool; $('book').value=book; }
    $('recent').innerHTML='<div class="bar"><h2>Actividad reciente</h2><button data-tab="log">Ver historial →</button></div>'+entries(data.history.slice(0,4));
    const days=Array.from({length:7},(_,i)=>{
        const day=new Date(Date.parse(data.today+'T00:00:00Z')-(6-i)*864e5).toISOString().slice(0,10);
        return data.activity.find(a=>a.day===day)||{day,total:0,failed:0};
    });
    const max=Math.max(1,...days.map(d=>Number(d.total)));
    $('chart').innerHTML=`<h2>Últimos 7 días</h2><div class="bars">${days.map(d=>`<div title="${d.day} · ${d.failed} fallidas"><b>${d.total}</b><i style="height:${100*d.total/max}px;--fail:${100*d.failed/(d.total||1)}%"></i>${d.day.slice(8)}/${d.day.slice(5,7)}</div>`).join('')}</div><p class="hint">Total de operaciones · <span class="error">Fallidas en rojo</span></p>`;
    network();
    directory();
}
function entries(list) {
    return list.map(r=>`<button class="record" data-id="${r.id}">
        <span><b>#${r.id} · ${esc(data.tools[r.tool])}</b><small>${date(r.started)} · ${esc(r.agent)} · ${r.transport}</small></span>
        <span>${esc(data.books[r.book-1])}<small>${esc(r.result)}</small></span>
        <span>${badge(states[r.status],r.status)} <small>${Number(r.duration_ms)} ms · Ver ↗</small></span></button>`).join('')||'<p>Sin operaciones para mostrar.</p>';
}
async function log(page=1) {
    const v=++version;
    const query={...filters,page};
    let result;
    result=await request('?'+new URLSearchParams(query));
    if(v!==version) return;
    history=result.history;
    $('history').innerHTML=entries(history);
    $('pager').innerHTML=`<span>${result.total} operaciones · Página ${result.page} de ${result.pages}</span>
        <button data-page="${result.page-1}" ${result.page===1?'disabled':''}>Anterior</button>
        <button data-page="${result.page+1}" ${result.page===result.pages?'disabled':''}>Siguiente</button>`;
}
function show(section) {
    tab=section;
    for(const b of $('tabs').children) {
        $(b.dataset.tab).hidden=b.dataset.tab!==tab;
        b.setAttribute('aria-pressed',String(!$(b.dataset.tab).hidden));
    }
    if(tab==='log') {
        const agents={[inspector]:inspector};
        $('filters').innerHTML=Object.entries({agent:['Agentes',agents],tool:['Herramientas',data.tools],
            transport:['Origen',{panel:'Panel',stdio:'MCP local'}],status:['Estados',{ok:'Éxito',error:'Error'}]})
            .map(([k,[label,list]])=>`<select data-field="${k}" aria-label="${label}">${options({'':label,...list})}</select>`).join('');
        for(const select of $('filters').children) select.value=filters[select.dataset.field]||'';
        return log();
    }
}
const paths={
    agent:'M5 8h14v12H5z M12 8V4m-2 0h4M9 13v2m6-2v2M2 12v4m20-4v4',
    tool:'M8 6l-6 6 6 6m8-12 6 6-6 6M14 4l-4 16',
    server:'M3 4h18v6H3zM3 14h18v6H3zM6 7h1m-1 10h1',
    book:'M12 6Q6 3 2 5v14q4-2 10 1 6-3 10-1V5q-4-2-10 1v14',
    db:'M3 6c0-5 18-5 18 0S3 11 3 6v12c0 5 18 5 18 0V6M3 12c0 5 18 5 18 0'
};
function network() {
    const live=data.available?'Disponible':'Indisponible';
    const last=data.stats.lastRun;
    // id, column, row, icon, name, kind, status, most recent use
    nodes=[
        ['mcp',0,1,'server','MCP · stdio','Servidor local',data.server?'Implementado':'Ausente',data.stats.lastMcp],
        ['panel',0,3,'server','Panel','Administración','Disponible',data.stats.lastPanel],
        ['agent',1,2,'agent','Inspector','Agente local',live,last],
        ['campaign_inventory',2,1,'tool','Inventario','Herramienta',live,data.usage.campaign_inventory],
        ['campaign_validate',2,3,'tool','Validación','Herramienta',live,data.usage.campaign_validate],
        ['repo',3,1,'db','Banco JSON','Repositorio',live,last],['index',3,2,'book','Versificación','Fuente local',live,last],
        ['log',3,3,'db','Telemetría','MySQL','Disponible',last]
    ];
    edges=
        ['panel agent','mcp agent',...Object.keys(data.tools).flatMap(t=>['agent '+t,t+' repo',t+' index',t+' log'])];
    const loc=id=>nodes.find(n=>n[0]===id);
    const compact=$('canvas').clientWidth<660;
    $('net').setAttribute('viewBox',compact?'0 0 342 426':'0 0 840 400');
    const x=n=>compact?5+(n[2]-1)*113:16+n[1]*211;
    const y=n=>compact?12+n[1]*101:n[2]*113-63;
    const wires=edges.map(pair=>{
        const [a,b]=pair.split(' ').map(loc);
        const l=x(a)+175,r=x(b),ay=y(a)+31,by=y(b)+31;
        const curve=a[1]===b[1]?`M${l-88} ${ay}V${by}`:`M${l} ${ay}C${l+25} ${ay} ${r-25} ${by} ${r} ${by}`;
        const mobile=a[1]===b[1]?`M${x(a)+52} ${ay}H${x(b)+52}`:
            `M${x(a)+52} ${y(a)+62} C${x(a)+52} ${y(a)+90} ${x(b)+52} ${y(b)-28} ${x(b)+52} ${y(b)}`;
        return `<path data-link="${pair}" d="${compact?mobile:curve}"/>`;
    }).join('');
    $('net').innerHTML=wires+nodes.map(n=>{
        const [id,,,icon,name,type]=n;
        return `<g role="button" aria-label="${name}" tabindex="0" data-node="${id}" class="${icon}" transform="translate(${x(n)} ${y(n)})">
            <rect width="${compact?104:175}" height="62" rx="12"/><path transform="translate(${compact?'40 8':'12 19'})" d="${paths[icon]}"/>
            ${compact?`<text x="52" y="49" text-anchor="middle">${name}</text>`:
              `<text x="44" y="24">${name}</text><text x="44" y="44">${type}</text>`}</g>`;
    }).join('');
    $('focus').innerHTML=options({'':'Todos los nodos',...Object.fromEntries(nodes.map(n=>[n[0],n[4]]))});
    selectNode(selected);
}
function selectNode(id) {
    selected=id;
    const node=nodes.find(n=>n[0]===id);
    const related=edges.flatMap(edge=>edge.split(' ').includes(id)?edge.split(' ').filter(k=>k!==id):[]);
    const f=$('focus').value;
    for(const g of $('net').querySelectorAll('g')) {
        g.classList.toggle('selected',g.dataset.node===id);
        g.classList.toggle('dim',!!f && !related.includes(g.dataset.node) && g.dataset.node!==id);
    }
    for(const path of $('net').querySelectorAll('[data-link]')) path.classList.toggle('dim',!!f&&!path.dataset.link.split(' ').includes(id));
    const title=data.tools[id]||(id==='agent'?inspector:node[4]);
    const last=node[7];
    $('detail').innerHTML=`<strong>${esc(title)}</strong> ${badge(node[6])}
        <p>Conexiones · ${related.map(k=>nodes.find(n=>n[0]===k)[4]).join(' / ')}</p>
        <span class="hint">Última operación · ${date(last)}</span>`;
}

function directory() {
    const names=Object.values(data.tools).join(' · ');
    const card=(name,state,desc,when,kind='')=>`<article class="panel"><h3>${esc(name)}</h3>${badge(state,kind)}<p>${esc(desc)}</p><small>${date(when)}</small></article>`;
    const agents=
        [card(inspector,data.available?'Implementado · Disponible':'Implementado · Indisponible','Rutina determinista · '+names,data.stats.lastRun,data.available?'ok':'error'),
        ...data.agents.map(a=>card(a.alias,states[a.state],data.categories[a.specialty]+' · Sin herramientas autorizadas'))];
    const resources=[
        card('MCP · stdio',data.server?'Servidor local instalado':'Ausente',names+'. Sin conexión permanente. '+data.connections.length+' conexiones externas configuradas.',data.stats.lastMcp),
        card('Banco de campaña y versificación',data.available?'Archivos locales':'Revisar acceso',names,data.stats.lastRun),
        card('Telemetría','MySQL','Registro de resultados y tiempos de las dos herramientas.',data.stats.lastRun),
        ...[...Object.values(sources),'Biblias y versiones','Fuentes documentales externas'].map(label=>card(label,'Sin conector','Sin herramientas autorizadas'))
    ];
    $('agents').innerHTML=`<h2>Agentes</h2><div class="cards">${agents.join('')}</div>
        <form class="panel" id="register"><h3>Registrar agente</h3><p>Usa un alias funcional sin datos personales. El registro no concede acceso ni ejecuta código.</p>
        <div class="bar"><input aria-label="Alias" placeholder="Alias del agente" name="alias" minlength="3" maxlength="40" required>
        <select aria-label="Especialidad" name="specialty">${options(data.categories)}</select>
        <select aria-label="Estado" name="state">${options({planned:states.planned,configured:states.configured})}</select>
        <button class="primary">Registrar</button></div></form>
        <h2>Conexiones y recursos</h2><div class="cards">${resources.join('')}</div>`;
}
function illuminate(ids=[]) {
    for(const n of $('net').querySelectorAll('[data-link],g')) {
        n.classList.toggle('running', (n.dataset.link||n.dataset.node).split(' ').every(id=>ids.includes(id)));
    }
}
function workflow(row,play=false) {
    clearTimeout(timer);
    illuminate();
    active=row;
    const target=$('workflow');
    target.innerHTML='<div class="bar"><h2>Flujo de producción</h2>'+(row?`<button id="play">▷ Reproducir</button>`:'')+'</div>';
    if(!row) {
        target.innerHTML+='<p>Ejecuta una herramienta o abre una operación del historial.</p>';
        return;
    }
    target.innerHTML+=`<p class="hint">#${row.id} · ${esc(data.books[row.book-1])} · ${Number(row.duration_ms)} ms</p>`+
        row.stages.map(s=>`<details class="stage ${s.state}"><summary>${data.steps[s.step]}<span>${s.state==='skipped'?'Omitida':s.ms+' ms'}</span></summary>
        ${badge(states[s.state],s.state)} <small>+${s.offset} ms</small><p>${esc(s.agent||'Sin agente')} · ${esc(s.tool)}</p>${esc(s.result)}</details>`).join('')+
        `<div class="outcome">${badge(states[row.status],row.status)} ${esc(row.result)}</div>`;
    if(!play||reduced.matches) return;
    const list=target.querySelectorAll('details');
    const route=
    Array.from({length:8},(_,i)=>[row.transport==='stdio'?'mcp':'panel','agent',row.tool,i===1?'index':i===7?'log':'repo']);
    function tick(i) {
        list.forEach((el,j)=>{el.classList.toggle('current',i===j);el.classList.toggle('pending',i<j);});
        const s=row.stages[i];
        illuminate(s&&s.state!=='skipped'?route[i]:[]);
        if(s) timer=setTimeout(()=>tick(i+1),s.state==='skipped'?150:Math.max(600,Math.min(1600,s.ms)));
    }
    tick(0);
}
async function refresh(change=false) {
    const v=++version;
    const next=await request();
    if(v!==version) return;
    data=next;
    overview();
    workflow(data.history[0],change);
    await show(tab);
}
async function switchMode(value) {
    clearTimeout(timer);
    ++version;
    editorial.stop();
    demo=value;
    filters={};history=[];selected='agent';data=null;active=null;
    tab='map';
    reset();
    notice();
    for(const id of ['map','agents','log']) $(id).hidden=true;
    $('demo-note').hidden=!demo;
    for(const btn of $('mode').children) btn.setAttribute('aria-pressed',String(+btn.dataset.demo===+demo));
    $('tabs').hidden=demo;
    $('editorial').hidden=!demo;
    if(demo) return editorial.open();
    await refresh();
}
function report(e) { notice(e instanceof SyntaxError||e instanceof TypeError?'No se pudo consultar el servicio. Revisa tu sesión.':e.message); }
async function perform(body) {
    if(busy) return;
    busy=true;
    notice();
    document.querySelectorAll('#mode button,#tabs button,#run,#register button').forEach(b=>b.disabled=true);
    try {
        if(!demo) await request('',body);
        await refresh(true);
        if(body.action==='register') notice('Agente registrado sin permisos de ejecución.');
    } finally {
        busy=false;
        document.querySelectorAll('#mode button,#tabs button,#run,#register button').forEach(b=>b.disabled=false);
    }
}

const canvas=$('canvas');
new ResizeObserver(()=>{
    if(!data||!canvas.clientWidth||!nodes) return;
    if((canvas.clientWidth<660)!==($('net').viewBox.baseVal.width===342)) network();
}).observe(canvas);
let scale=1,dx=0,dy=0,grab,dragged=false;
function draw() {
    const limit=scale*.47;
    dx=Math.max(-limit,Math.min(limit,dx));
    dy=Math.max(-limit,Math.min(limit,dy));
    $('net').style.transform=`translate(${dx*100}%,${dy*100}%) scale(${scale})`;
}
function reset(){scale=1;dx=dy=0;draw();}
canvas.onwheel=e=>{
    if(!e.ctrlKey&&!e.shiftKey) return;
    e.preventDefault();
    scale=Math.min(4,Math.max(1,scale-Math.sign(e.deltaY)*.25));
    draw();
};
canvas.onpointerdown=e=>{
    if(e.target.closest('button')) return;
    dragged=false;
    grab={x:e.clientX,y:e.clientY,dx,dy};
};
canvas.onpointermove=e=>{
    if(!grab) return;
    const x=e.clientX-grab.x,y=e.clientY-grab.y;
    if(Math.abs(x)+Math.abs(y)<5) return;
    canvas.setPointerCapture(e.pointerId);
    dragged=true;
    dx=grab.dx+x/canvas.clientWidth;dy=grab.dy+y/canvas.clientHeight;
    draw();
};
canvas.onpointerup=canvas.onpointercancel=canvas.onpointerleave=()=>grab=null;
canvas.onkeydown=e=>{
    if(['Enter',' '].includes(e.key)&&e.target.dataset.node) {e.preventDefault();selectNode(e.target.dataset.node);}
    if(!e.key.startsWith('Arrow')) return;
    e.preventDefault();
    dx+=({ArrowLeft:.12,ArrowRight:-.12}[e.key]||0);
    dy+=({ArrowUp:.12,ArrowDown:-.12}[e.key]||0);
    draw();
};
document.addEventListener('click',async e=>{
    const el=e.target.closest('button,[data-node]');
    if(!el||busy) return;
    const d=el.dataset;
    try {
        if(d.demo) {
            window.history.replaceState(null,'',d.demo==='1'?'#produccion':'#operaciones');
            return await switchMode(d.demo==='1');
        }
        if(!data) return;
        if(d.tab) { await show(d.tab); $('tabs').scrollIntoView({block:'nearest'}); }
        if(d.page) await log(+d.page);
        if(d.node&&!dragged) { $('focus').value='';selectNode(d.node); }
        if(d.zoom) {
            if(d.zoom==='fit') reset();
            else {scale=Math.max(1,Math.min(4,scale+(d.zoom==='in'?.5:-.5)));draw();}
        }
        if(d.id) {
            const row=(tab==='log'?history:data.history).find(r=>String(r.id)===d.id);
            show('map'); reset(); $('focus').value='';selectNode('agent');
            workflow(row,true);
            canvas.scrollIntoView({block:'center'});
        }
        if(el.id==='play') workflow(active,true);
        if(el.id==='run') await perform({action:'run',book,tool});
    } catch(err){report(err);}
});
document.addEventListener('change',e=>{
    const {id,value,dataset}=e.target;
    if(id==='book') book=+value;
    if(id==='tool') tool=value;
    if(id==='focus') selectNode(value||'agent');
    if(dataset.field) {filters[dataset.field]=value;log().catch(report);}
});
$('agents').onsubmit=e=>{
    e.preventDefault();
    if(!demo) perform({action:'register',...Object.fromEntries(new FormData(e.target))}).catch(report);
};
setInterval(async()=>{
    if(demo||document.hidden||tab!=='map'||busy||!data) return;
    const v=version;
    try {
        const check=await request('?since='+(data.stats.latest||0));
        if(check.changed&&version===v&&!busy&&tab==='map'&&!demo) await refresh(true);
    } catch(e){if(v===version) report(e);}
},12000);
const editorial=studioEditorial({$,esc,request,options,report,reduced});
switchMode(location.hash!=='#operaciones').catch(report);
})();
