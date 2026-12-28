'use strict';
// The graph projects the saved steps. Timing and review state belong to editorial.js.
function editorialFlow(host, file, esc) {
    const icons={
        context:'M3 5l6-2 6 2 6-2v16l-6 2-6-2-6 2z M9 3v16m6-14v16',
        plan:'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Zm-2 5 6 6M7 10h6M10 7v6',
        indu:'M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14M5 9h4m-4 4h4m6-4h4m-4 4h4',
        sword:'M5 19 19 5l2-2-1 5-11 11M4 14l6 6m-7 1 4-4M3 4l5 1 3 3-3 3L4 7zM14 16l3 3m-4 1 6-6m-2 3 4 4',
        exegesis:'M5 3h10l4 4v5M5 3v18h6M14 3v5h5M8 11h4m-4 4h2m9 1a3 3 0 1 1-6 0 3 3 0 1 1 6 0Zm-1 2 4 4',
        hermeneutics:'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0ZM16 8l-3 5-5 3 3-5z',
        theology:'M12 3v18M7 8h10M5 4l-2 2m16-2 2 2M5 15l-2-2m16 2 2-2',
        history:'M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 0 1 16 0ZM15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0Z',
        writing:'M4 16 16 4q2-2 4 0t0 4L8 20l-5 1zM14 6l4 4M4 16l4 4M13 21h8',
        options:'M5 5h14v14H5zM9 12l2 2 4-4',
        validation:'M12 2 4 5v6q0 7 8 11 8-4 8-11V5zM8 11l3 3 5-5',
        quality:'M12 2 22 12 12 22 2 12zM8 12l3 3 5-6',
        json:'M9 3H7q-2 0-2 3v3q0 3-3 3 3 0 3 3v3q0 3 2 3h2M15 3h2q2 0 2 3v3q0 3 3 3-3 0-3 3v3q0 3-2 3h-2'
    };
    const glyph=key=>`<svg viewBox="0 0 24 24" aria-hidden="true" class="wf-icon"><path d="${icons[key]}"/></svg>`;
    const stages=file.stages;
    const blocked=file.blocks.length>0;
    const tone=s=>s.type==='Fuente simulada'?'amber':s.type.includes('local')||s.type==='Local'?'mint':'blue';
    const motion=matchMedia('(prefers-reduced-motion: reduce)');
    const steps=stages.map((s,i)=>{
        const alt=s.node==='options', letter=alt?file.notes[i-9].letter:'';
        const num=String(i<9?i+1:alt?10:i-2).padStart(2,'0');
        const label=alt?'Opción '+letter:s.label;
        return `<button class="wf-node ${tone(s)} ${alt?'choice':''}" data-step="${i}" aria-label="${esc(label)}" title="${esc(s.op)}">
          ${alt?`<b>${letter}</b>`:`<span>${glyph(s.node)}</span><em>${num}</em><strong>${esc(label)}</strong>`}
          <small></small></button>`;
    });
    host.innerHTML=`<header class="wf-head"><h2>Flujo editorial</h2>
        <div role="group" aria-label="Controles del mapa">
        <button data-view="play" aria-label="Pausar"></button>
        <button data-view="out" aria-label="Alejar">−</button><button data-view="fit" title="Ajustar ancho"></button><button data-view="in" aria-label="Acercar">+</button>
        <button data-view="center" title="Centrar etapa" aria-label="Centrar etapa activa">◎</button>
        </div></header>
        <div class="wf-window" tabindex="0" aria-label="Mapa editorial. Desplázate o selecciona una etapa">
        <div class="wf-space"><div class="wf-world">
        <svg aria-hidden="true" class="wf-wires"></svg>
        <div class="wf-branch">10 · Alternativas</div>${steps.join('')}
        ${blocked?'<button class="wf-return" data-step="8">↶ Volver a redacción</button>':''}
        </div></div></div>
        <footer class="wf-key"><span>Agente simulado</span><span class="amber">Fuente simulada</span><span class="mint">Local</span></footer>`;
    const get=sel=>host.querySelector(sel);
    const view=get('.wf-window'),space=get('.wf-space'),world=get('.wf-world'),wires=get('.wf-wires');
    const nodes=[...host.querySelectorAll('.wf-node')];
    let active=0,playing=false,zoom=1,scale=1,points=[],edges=[],width=0;
    function place(el,x,y){el.style.left=x+'px';el.style.top=y+'px';}
    function layout(){
        if(!view.clientWidth)return;
        width=view.clientWidth;
        const mini=width<630,W=mini?416:888,height=mini?1124:526;
        world.classList.toggle('compact',mini);
        const path=(from,to,side='right',back=false)=>{
            const [x,y]=points[from],[u,v]=points[to];
            const horizontal=side!=='down',dir=side==='left'?-1:1;
            const dx=i=>horizontal?(stages[i].node==='options'?36:82)*dir:0;
            const dy=i=>horizontal?0:stages[i].node==='options'?20:46;
            let a=x+dx(from),b=y+dy(from),c=u-dx(to),d=v-dy(to);
            let curve=horizontal?`C${(a+c)/2} ${b} ${(a+c)/2} ${d} ${c} ${d}`:`C${a} ${(b+d)/2} ${c} ${(b+d)/2} ${c} ${d}`;
            if(back){
                if(mini){a=x+82;b=y;c=u+82;d=v;curve=`H382 Q400 ${y} 400 ${y-18} V${v+18} Q400 ${v} 382 ${v} H${c}`;}
                else{a=x-82;b=y+29;c=u;d=v+46;curve=`H680 Q666 ${b} 666 ${b+17} V480 Q666 506 640 506 H132 Q110 506 110 484 V${d}`;}
            }
            return `<g data-from="${from}" data-to="${to}" class="${back?'back':''}"><path d="M${a} ${b} ${curve}"/><path class="trail" d="M${a} ${b} ${curve}"/>
              <circle cx="${a}" cy="${b}" r="4"/><circle cx="${c}" cy="${d}" r="4"/></g>`;
        };
        points=mini?
            [[101,65],[315,65],[315,199],[101,199],[101,333],[315,333],[315,467],[101,467],
             [208,601],[52,721],[156,721],[260,721],[364,721],[208,816],[208,938],[208,1060]]:
            [[110,72],[332,72],[554,72],[776,72],[776,214],[554,214],[332,214],[110,214],
             [110,389],[332,314],[332,364],[332,414],[332,464],[554,389],[776,329],[776,461]];
        nodes.forEach((n,i)=>place(n,...points[i]));
        place(get('.wf-branch'),mini?63:332,mini?610:277);
        if(blocked)place(get('.wf-return'),mini?321:332,mini?878:506);
        const links=[];
        for(let i=0;i<8;i++){
            const cols=mini?2:4;
            const dir=(i+1)%cols===0?'down':Math.floor(i/cols)%2?'left':'right';
            links.push(path(i,i+1,dir));
        }
        for(let i=9;i<=12;i++)links.push(path(8,i,mini?'down':'right'),path(i,13,mini?'down':'right'));
        links.push(path(13,14,mini?'down':'right'),path(14,15,'down'));
        if(blocked)links.push(path(14,8,'left',true));
        wires.innerHTML=links.join('');
        edges=[...wires.children];
        for(const edge of edges){
            const line=edge.firstElementChild,len=line.getTotalLength();
            const mid=line.getPointAtLength(len/2),ahead=line.getPointAtLength(len/2+1);
            const degrees=Math.atan2(ahead.y-mid.y,ahead.x-mid.x)*180/Math.PI;
            const arrow=document.createElementNS('http://www.w3.org/2000/svg','path');
            arrow.setAttribute('transform',`translate(${mid.x} ${mid.y}) rotate(${degrees})`);
            arrow.setAttribute('d','M-3 -4 L1 0 -3 4');
            arrow.setAttribute('stroke-dasharray','none');
            edge.append(arrow);
        }
        scale=width/W*zoom;
        world.style.cssText=`width:${W}px;height:${height}px;transform:scale(${scale})`;
        space.style.cssText=`width:${width*zoom}px;height:${height*scale}px`;
        view.style.height=Math.min(mini?490:640,Math.ceil(height*width/W))+'px';
        get('[data-view=fit]').textContent=Math.round(zoom*100)+'%';
        get('[data-view=in]').disabled=zoom>=2.25;
        get('[data-view=out]').disabled=zoom<=1;
        update(active,playing,true);
    }
    function center(i,smooth){
        const [x,y]=points[i];
        view.scrollTo({top:y*scale-view.clientHeight/2,left:x*scale-width/2,behavior:smooth&&!motion.matches?'smooth':'instant'});
    }
    function update(i,running,resize=false){
        const changed=active!==i;
        active=i;playing=running;
        const last=i===stages.length-1;
        const play=get('[data-view=play]');
        play.textContent=last?'↻':running?'Ⅱ':'▷';
        play.setAttribute('aria-label',last?'Reproducir':running?'Pausar':'Continuar');
        host.classList.toggle('playing',running);
        nodes.forEach((n,k)=>{
            const here=k===i,done=k<i,alt=stages[k].node==='options';
            const issues=stages[k].alerts.length>0;
            n.setAttribute('aria-pressed',String(here));
            n.classList.toggle('done',done);
            n.classList.toggle('flag',issues&&(done||here));
            const status=here?(last?(blocked?'Corregir':'Ver expediente'):running?'En curso':'En pausa'):done?(issues?'Con alerta':'Revisado'):'Pendiente';
            n.querySelector('small').textContent=alt?(here?'●':done?(issues?'!':'✓'):'○'):status;
            n.title=stages[k].op+' · '+status;
        });
        edges.forEach(edge=>{
            const a=+edge.dataset.from,b=+edge.dataset.to,back=edge.classList.contains('back');
            const live=back?last:i===b&&!(last&&blocked);
            edge.classList.toggle('live',live);
            edge.classList.toggle('traced',!back&&b<i&&a<i);
        });
        if(points.length&&(changed||resize))center(i,!resize);
    }
    const observer=new ResizeObserver(()=>{if(width!==view.clientWidth)layout();});
    observer.observe(view);
    layout();
    host.addEventListener('click',e=>{
        const cmd=e.target.closest('button')?.dataset.view;
        if(!cmd)return;
        if(cmd==='play')return document.getElementById('toggle').click();
        if(cmd==='center')return center(active,true);
        zoom=cmd==='fit'?1:Math.min(2.25,Math.max(1,zoom+(cmd==='in' ? .25 : -.25)));
        layout();
    });
    // Native touch scrolling keeps page gestures available. Mouse capture starts after a real drag.
    let drag;
    view.onpointerdown=e=>{
        if(e.pointerType==='mouse'&&e.button===0)drag=[e.clientX,e.clientY,view.scrollLeft,view.scrollTop];
    };
    view.onpointermove=e=>{
        if(!drag||!e.buttons)return;
        const dx=e.clientX-drag[0],dy=e.clientY-drag[1];
        if(Math.abs(dx)+Math.abs(dy)<5)return;
        view.setPointerCapture(e.pointerId);
        view.scrollTo(drag[2]-dx,drag[3]-dy);
    };
    view.onpointerup=view.onpointercancel=()=>drag=null;
    return {update,glyph,destroy:()=>observer.disconnect()};
}
