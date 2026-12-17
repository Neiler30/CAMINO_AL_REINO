// Encounters pass their own official atlas metadata, so the map never has to fetch the player's collection.
const loadCatalog=()=>import('./catalog.js?v=3');

// Only the visible renderer runs. A shared cache keeps the two most recent atlases.
const cache = new Map();
const posters = new Map();
export async function preloadPoster(id,source) {
  const path=source||(await loadCatalog()).art(id);id=path;
  if(!posters.has(id)){
    const image=new Image();image.decoding='async';image.src=path;
    const promise=image.decode().then(()=>image).catch(error=>{posters.delete(id);throw error;});
    posters.set(id,promise);while(posters.size>4)posters.delete(posters.keys().next().value);
  }
  return posters.get(id);
}
async function sheet(id,source) {
  const path=source||(await loadCatalog()).art(id,'idle');id=path;
  if (cache.has(id)) { const value=cache.get(id);cache.delete(id);cache.set(id,value);return value; }
  const image=new Image();image.decoding='async';image.src=path;
  const promise=image.decode().then(()=>image).catch(error=>{cache.delete(id);throw error;});
  cache.set(id,promise);
  while(cache.size>2) cache.delete(cache.keys().next().value);
  return promise;
}
export class IdleStage {
  constructor(element,options={}) {
    this.options=options;
    this.element=element;this.canvas=element.querySelector('canvas');this.poster=element.querySelector('img');
    this.ctx=this.canvas.getContext('2d');this.canvas.width=320;this.canvas.height=440;
    this.active=false;this.visible=true;this.reduced=matchMedia('(prefers-reduced-motion: reduce)');
    this.onVisibility=()=>this.sync();
    this.reduced.addEventListener('change',this.onVisibility);
    document.addEventListener('visibilitychange',this.onVisibility);
    this.observer=new IntersectionObserver(([entry])=>{this.visible=entry.isIntersecting;this.sync();});
    this.observer.observe(element);
    this.tick=this.tick.bind(this);
  }
  async select(id) {
    const ticket=this.ticket=(this.ticket||0)+1;
    this.stop();this.id=id;
    const standalone=this.options.poster&&this.options.atlas&&this.options.motion?.times?.length===8;
    const catalog=standalone?null:await loadCatalog();
    if(ticket!==this.ticket)return;
    this.character={...(catalog?catalog.characterById(id):{name:this.options.name||''}),...this.options.motion};this.image=null;this.failed=null;this.preparing=true;
    // Keep the previous pose visible until the next small poster is decoded.
    try{await preloadPoster(id,this.options.poster);}catch{/* The image element retains an accessible fallback. */}
    if(ticket!==this.ticket)return;
    this.preparing=false;this.poster.src=this.options.poster||catalog.art(id);this.poster.alt=this.character.name;
    this.poster.hidden=false;this.canvas.hidden=true;this.element.dataset.character=id;
    this.element.classList.remove('character-arrive');
    requestAnimationFrame(()=>this.element.classList.add('character-arrive'));
    this.start=performance.now();this.sync();
  }
  async ensureImage() {
    const id=this.id;if(!id || this.loading===id || this.image || this.failed===id)return;
    this.loading=id;
    try {const image=await sheet(id,this.options.atlas);if(this.id!==id)return;this.image=image;this.sync();}
    catch {if(this.id===id){this.failed=id;this.poster.hidden=false;this.canvas.hidden=true;}}
    finally {if(this.loading===id)this.loading=null;}
  }
  setActive(value){this.active=value;if(!value)this.image=null;this.sync();}
  destroy(){this.active=false;this.ticket=(this.ticket||0)+1;this.stop();this.observer.disconnect();this.reduced.removeEventListener('change',this.onVisibility);document.removeEventListener('visibilitychange',this.onVisibility);this.image=null;}
  stop(){cancelAnimationFrame(this.raf);this.raf=null;}
  sync(){
    this.stop();
    const running=this.active&&this.visible&&!document.hidden&&!this.reduced.matches&&!navigator.connection?.saveData;
    if(this.preparing)return;
    if(!running){this.poster.hidden=false;this.canvas.hidden=true;return;}
    if(!this.image){this.ensureImage();return;}
    this.poster.hidden=true;this.canvas.hidden=false;this.raf=requestAnimationFrame(this.tick);
  }
  tick(now){
    const c=this.character,elapsed=now-this.start,total=c.times.reduce((a,b)=>a+b,0);
    let phase=elapsed%total,index=0;while(phase>=c.times[index])phase-=c.times[index++];
    const prev=(index+7)%8;
    // Brief dissolves soften small generated pose differences; blinks stay crisp.
    const blend=Math.min(1,phase/(this.options.motion?.blend??(index===2||index===3?40:120)));
    const ease=blend*blend*(3-2*blend),breath=Math.sin(elapsed/c.period*Math.PI*2)*c.breath;
    const ctx=this.ctx;ctx.clearRect(0,0,320,440);ctx.save();
    ctx.translate(160,426);ctx.scale(1-breath*.25,1+breath);ctx.translate(-160,-426);
    const draw=(frame,opacity)=>{
      ctx.globalAlpha=opacity;
      const pose=this.options.frameArt?.(this.image,frame);
      if(pose)ctx.drawImage(pose,0,0);
      else ctx.drawImage(this.image,frame%4*320,Math.floor(frame/4)*440,320,440,0,0,320,440);
    };
    if(ease<1){ctx.globalCompositeOperation='lighter';draw(prev,1-ease);}draw(index,ease);ctx.restore();
    this.element.dataset.frame=String(index);this.raf=requestAnimationFrame(this.tick);
  }
}
