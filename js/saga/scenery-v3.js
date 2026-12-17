/* Continuous sliced panorama, independent from topic regions and level geometry. */
window.SagaScenery=(()=>{
  const NS='http://www.w3.org/2000/svg';
  function shape(name,attrs){const el=document.createElementNS(NS,name);Object.entries(attrs).forEach(([k,v])=>el.setAttribute(k,v));return el;}
  function create(world,model){
    const layer=document.createElement('div');layer.className='world-landscapes';layer.setAttribute('aria-hidden','true');world.append(layer);
    const route=shape('svg',{class:'world-level-route','aria-hidden':'true'});world.append(route);
    const entrance=document.createElement('div');
    entrance.className='saga-cloud-entrance';
    entrance.setAttribute('aria-hidden','true');
    for(const side of ['far','left','right','front']){
      const cloud=new Image(512,180);
      cloud.src='imgs/mobile/world/cloud-v2.webp';
      cloud.className='entrance-'+side;
      cloud.alt='';
      entrance.append(cloud);
    }
    world.append(entrance);
    const mounted=new Map();let signature='',goldTop=Infinity;
    function reset(){mounted.clear();layer.replaceChildren();route.replaceChildren();signature='';}
    function render(top,height){
      const art=model.landscape,scale=model.height/art.height;
      entrance.hidden=top+height<model.height-160;
      const key=`${model.activeBook}:${model.width}:${model.current()}`;
      if(key!==signature){
        reset();signature=key;
        route.setAttribute('viewBox',`0 0 ${model.width} ${model.height}`);route.style.height=`${model.height}px`;
        for(const cls of ['shadow','edge','dots'])route.append(shape('path',{d:model.route(),class:`world-route-${cls}`}));
        const book=model.books[model.activeBook];
        goldTop=Infinity;
        if(model.current()>=book.start){
          const defs=shape('defs',{});
          const gold=shape('linearGradient',{id:'saga-route-gold',gradientUnits:'userSpaceOnUse',x1:0,y1:0,x2:55,y2:27,spreadMethod:'reflect'});
          for(const [offset,color] of [[0,'#d79016'],[.38,'#ffc445'],[.6,'#fff0a2'],[1,'#efa72c']]){
            gold.append(shape('stop',{offset,'stop-color':color}));
          }
          defs.append(gold);route.prepend(defs);
          const d=model.route(model.current());
          goldTop=model.current()>=book.start+book.count ? 0 : model.point(model.current()).y-16;
          route.append(shape('path',{d,class:'world-route-progress',stroke:'url(#saga-route-gold)'}));
          route.append(shape('path',{d,class:'world-route-reflection'}));
        }
        // Two lateral clouds per illustration join, leaving the central 28% clear.
        art.joins.forEach(y=>{
          const bank=document.createElement('div');bank.className='world-cloud-bank';bank.style.top=`${y*scale}px`;
          for(const side of ['left','right']){const cloud=new Image(512,180);cloud.src='imgs/mobile/world/cloud-v2.webp';cloud.alt='';cloud.className=`world-side-cloud is-${side}`;bank.append(cloud);}
          layer.append(bank);
        });
      }
      route.classList.toggle('gold-in-view',top+height>=goldTop);
      const keep=new Set();
      art.strips.forEach((tile,i)=>{
        const y=tile.top*scale,h=tile.height*scale;
        if(y+h<top-height||y>top+height*2)return;
        keep.add(i);if(mounted.has(i))return;
        const img=new Image();img.className='world-landscape-strip';img.src=tile.src;img.alt='';img.decoding='async';img.width=724;img.height=tile.height;
        img.style.top=`${y}px`;img.style.height=`${h+.5}px`;
        layer.prepend(img);mounted.set(i,img);
      });
      for(const [i,img] of mounted)if(!keep.has(i)){img.remove();mounted.delete(i);}
      world.dataset.mountedLandscapes=mounted.size;
    }
    return {render,reset};
  }
  return {create,shape};
})();
