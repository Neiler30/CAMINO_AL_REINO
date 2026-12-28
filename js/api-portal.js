(() => {
'use strict';
const $=id=>document.getElementById(id);
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function highlight(value) {
    const raw=JSON.stringify(value,null,2);
    return raw.replace(/"(?:\\.|[^"\\])*"(?=\s*:)|"(?:\\.|[^"\\])*"|-?\d+(?:\.\d+)?(?:e[+-]?\d+)?|true|false|null|[<>&]/gi,(m,i)=>{
        if(/^[<>&]$/.test(m)) return esc(m);
        const kind=m[0]==='"'?(raw[i+m.length]===':'?'key':'str'):'num';
        return `<span class="${kind}">${esc(m)}</span>`;
    });
}
const copy=id=>`<button data-copy="${id}">Copiar</button>`;
const methodTag=m=>`<b class="method ${m}">${m.toUpperCase()}</b>`;
let spec,selection=0;
async function probe() {
    const start=performance.now();
    try {
        const res=await fetch(spec.servers[0].url+'/daily_verse',{cache:'no-store',redirect:'error',signal:AbortSignal.timeout(10000)});
        const value=await res.json();
        if(!res.ok||typeof value.text!=='string'||!value.reference||!Number.isInteger(value.index)) throw Error();
        $('health').className='tag ok';
        $('health').textContent=`Lectura diaria · HTTP ${res.status} · ${Math.round(performance.now()-start)} ms`;
    } catch { $('health').textContent='Lectura diaria sin verificar'; }
}
function render() {
    const info=spec.info;
    const paths=Object.keys(spec.paths);
    $('summary').innerHTML=`<div><b>Contrato v${esc(info.version)}</b> · OpenAPI ${esc(spec.openapi)} · ${paths.length} ${paths.length===1?'ruta':'rutas'}
        <p>${esc(info.description)}</p></div><span class="tag" id="health">Verificando lectura diaria…</span>`;
    $('endpoints').innerHTML='<h2>Endpoints</h2>'+paths.map((p,i)=>{
        const m=Object.keys(spec.paths[p])[0];
        return `<button data-index="${i}">${methodTag(m)} ${esc(spec.paths[p][m].summary)}</button>`;
    }).join('');
    $('json').innerHTML=`<div class="bar"><h2>OpenAPI · JSON</h2><a href="?format=json" download="camino-api.json">Descargar</a>${copy('full')}</div><pre id="full">${highlight(spec)}</pre>`;
    const rules=Object.values(spec.components.securitySchemes||{});
    $('reference').innerHTML=`<div><h3>Autenticación</h3>${rules.map(r=>`<p>${esc(r.name)} · ${esc(r.description)}</p>`).join('')||'<p>La lectura pública se consulta sin credenciales.</p>'}</div>
        <div><h3>Límites de uso</h3><p>${esc(info['x-limits'])}</p></div>
        <div><h3>Historial</h3>${info['x-history'].map(r=>`<p>v${esc(r.version)} · ${esc(r.change)}</p>`).join('')}</div>`;
    choose(0);
    probe();
}
function choose(index,method) {
    const seq=++selection;
    const path=Object.keys(spec.paths)[index],methods=spec.paths[path];
    method=method||Object.keys(methods)[0];
    const op=methods[method],access=op.security[0]||{};
    const url=spec.servers[0].url+path;
    const [mime,body]=Object.entries(op.requestBody?.content||{})[0]||[];
    const params=body?.schema.properties||{};
    const ok=op.responses['200'].content['application/json'];
    const name=ok.schema.$ref.split('/').pop();
    const paramsDoc=Object.entries(params).map(([k,f])=>`<div class="param"><code>${esc(k)}</code> · ${esc(f.type)} · ${body.schema.required?.includes(k)?'Requerido':'Opcional'}<p>${esc(f.description)} ${esc(f.enum?.join(' / '))}</p></div>`).join('');
    for(const b of $('endpoints').querySelectorAll('button')) b.setAttribute('aria-pressed',String(+b.dataset.index===index));
    $('operation').innerHTML=`<article class="panel"><small>${access.csrf?'Sesión + CSRF':access.session?'Sesión':'Sin credenciales'}</small>
        <h2>${esc(op.summary)}</h2><code class="path">${methodTag(method)} /api${esc(path)}</code><p>${esc(op.description)}</p>
        ${paramsDoc?'<h3>Parámetros</h3><small>'+esc(mime)+'</small>'+paramsDoc:''}
        <h3>Respuestas</h3>${Object.entries(op.responses).map(([code,r])=>`<div class="param"><code class="${code==='200'?'ok':'warning'}">${code}</code> &nbsp; ${esc(r.description)}</div>`).join('')}
        <details><summary>Esquema · ${esc(name)}</summary><pre>${highlight(spec.components.schemas[name])}</pre></details>
        <div class="bar"><h3>Ejemplo de respuesta</h3>${copy('output')}</div><pre id="output">${highlight(ok.example)}</pre></article>`;
    const controls=Object.entries(params).map(([k,f])=>{
        const input=f.enum?`<select name="${k}">${f.enum.map(v=>`<option ${v===body.example[k]?'selected':''}>${esc(v)}</option>`).join('')}</select>`:
            `<input name="${k}" type="${f.type==='integer'?'number':'text'}" min="${f.minimum??''}" max="${f.maximum??''}" value="${esc(body.example[k])}">`;
        return `<label>${esc(k)}${input}</label>`;
    }).join('');
    const runnable=op['x-executable'];
    $('explorer').innerHTML=`<article class="panel"><h2>API Explorer</h2>
        <label>Método <select id="method">${Object.keys(methods).map(m=>`<option value="${m}" ${method===m?'selected':''}>${m.toUpperCase()}</option>`).join('')}</select></label>
        <form id="params">${controls||'<p>Sin parámetros de entrada.</p>'}</form>
        <button id="execute" class="primary" ${runnable?'':'disabled'}>${runnable?'▷ Ejecutar solicitud':'Solo documentación'}</button>
        <p class="hint">${runnable?(access.session?'Consulta de tu propia sesión.':'Lectura pública.'):'Puedes editar el ejemplo. La ejecución está reservada al juego.'}</p>
        <div id="result" role="status"></div><div class="bar"><h3>JavaScript</h3>${copy('example')}</div><pre id="example"></pre></article>`;
    $('method').onchange=e=>choose(index,e.target.value);
    $('params').onsubmit=e=>e.preventDefault();
    const fields=()=>Object.fromEntries([...new FormData($('params'))].map(([k,v])=>[k,params[k].type==='integer'?Number(v):v]));
    function example() {
        const lines=[`  method: '${method.toUpperCase()}'`,"  credentials: 'same-origin'"];
        if(access.csrf) lines.push(`  headers: { 'X-CSRF-Token': csrf${body?", 'Content-Type': '"+mime+"'":''} }`);
        if(body) lines.push(`  body: ${mime==='application/json'?'JSON.stringify':'new URLSearchParams'}(${JSON.stringify(fields(),null,2)})`);
        $('example').textContent=(access.csrf?'// csrf proviene de tu sesión\n':'')+`const res = await fetch('${url}', {\n${lines.join(',\n')}\n});\nconst data = await res.json();`;
    }
    $('params').oninput=example;
    example();
    $('execute').onclick=async()=>{
        const payload=fields();
        if(!runnable || !(method==='get'&&['/daily_verse','/get_adventure_progress'].includes(path)
            ||method==='post'&&path==='/progression'&&JSON.stringify(payload)==='{"action":"view"}')) return;
        const start=performance.now();
        $('execute').disabled=true;
        $('result').textContent='Consultando…';
        let status='Sin respuesta';
        try {
            const res=await fetch(url,{method,cache:'no-store',redirect:'error',signal:AbortSignal.timeout(15000),
                ...(body?{headers:{'Content-Type':mime,'X-CSRF-Token':$('request-proof').value},body:JSON.stringify(payload)}:{})});
            status='HTTP '+res.status;
            const value=JSON.parse(await res.text(),(k,v)=>/token|secret|password|csrf|cookie|email|session/i.test(k)?undefined:v);
            if(seq===selection) $('result').innerHTML=`<b class="${res.ok?'ok':'error'}">${status} · ${Math.round(performance.now()-start)} ms</b><pre>${highlight(value)}</pre>`;
        } catch {
            if(seq===selection) $('result').textContent=status+' · No se obtuvo JSON válido. Comprueba la conexión y la sesión.';
        } finally { if(seq===selection) $('execute').disabled=false; }
    };
}
document.addEventListener('click',async e=>{
    const b=e.target.closest('button');
    if(!b) return;
    const d=b.dataset;
    if(d.mode) {
        $('docs').hidden=d.mode==='json';$('json').hidden=!$('docs').hidden;
        for(const t of $('mode').children) t.setAttribute('aria-pressed',String(t===b));
    }
    if(d.index) choose(+d.index);
    if(d.copy) {
        try {await navigator.clipboard.writeText($(d.copy).textContent);b.textContent='Copiado';}
        catch {window.getSelection().selectAllChildren($(d.copy));b.textContent='Seleccionado';}
        setTimeout(()=>b.textContent='Copiar',1600);
    }
});
fetch('?format=json',{cache:'no-store',redirect:'error'}).then(res=>res.json()).then(value=>{
    spec=value;render();
}).catch(()=>{ $('feedback').hidden=false; $('feedback').textContent='No se pudo cargar el contrato. Vuelve a abrir el portal.'; });
})();
