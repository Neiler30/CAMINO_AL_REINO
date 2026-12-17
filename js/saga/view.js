window.SagaView = (() => {

  const names={completed:'superado',current:'actual',available:'disponible',locked:'bloqueado'};

  // Environmental landmarks share the book's vertical anchor, even in preview.
  const landmarks={
    39:{asset:'burning-bush',side:'right'},
    53:{asset:'golden-calf',side:'left'}
  };

  function addLandmark(book,level,prefix=''){
    const landmark=landmarks[level];
    if(!landmark)return;
    const prop=document.createElement('div');
    prop.className='world-landmark '+landmark.asset;
    prop.style.top=book.style.top||'50%';
    prop.dataset.landmark=level;
    prop.setAttribute('aria-hidden','true');
    const image=new Image(256,256);
    image.src=prefix+'imgs/mobile/world/'+landmark.asset+'-v1.webp';
    image.alt='';image.decoding='async';image.draggable=false;
    prop.append(image);book.before(prop);

  }

  function stars(value) {

    const wrap=document.createElement('span');wrap.className='saga-stars';wrap.setAttribute('aria-label',`${value} de 3 estrellas`);

    for(let i=0;i<3;i++) {

      const star=document.createElement('span');star.className='saga-star';star.setAttribute('aria-hidden','true');

      const fill=document.createElement('span');fill.style.width=`${Math.max(0,Math.min(1,value-i))*100}%`;

      star.append(fill);wrap.append(star);

    }

    return wrap;

  }

  function avatar(name, className='saga-avatar') {

    const image=document.createElement('img');

    image.src=`imgs/mobile/characters/${name}-portrait-v1.webp`;image.alt='';image.width=44;image.height=44;image.className=className;

    return image;

  }

  function create(model, world, onLevel) {

    const mounted=new Map();
    const scenery=SagaScenery.create(world,model);

    world.style.height=`${model.height}px`;

    function node(level) {

      const p=model.point(level), state=model.status(level);

      const button=document.createElement('button');

      button.type='button';button.dataset.level=level;

      button.className=`saga-node is-${state}`;

      button.style.left=`${p.x}%`;button.style.top=`${p.localY}px`;

      button.setAttribute('aria-label',`Nivel ${level}, ${p.region.book.name}, ${names[state]}, ${model.stars(level)} estrellas`);

      const final=level===p.region.book.start+p.region.book.count-1;

      if(final)button.classList.add('is-book-finale');

      const number=document.createElement('strong');number.textContent=level;
      number.className='saga-book-cover';
      number.dataset.digits=String(level).length;

      if(final) {

        const crown=document.createElement('img');crown.src='imgs/mobile/icons/crown-v1.webp';crown.alt='';crown.width=39;crown.height=35;crown.className='saga-node-crown';button.append(crown);

      }

      button.append(number,stars(model.stars(level)));
      if (p.region.book.wisdom?.[level]) {
        const bolt = new Image(29, 34);
        bolt.src = 'imgs/mobile/icons/wisdom-bolt-v1.svg';
        bolt.className = 'wisdom-node';
        bolt.alt = '';
        button.append(bolt);
        button.setAttribute('aria-label', button.getAttribute('aria-label') + ', Desafío de Sabiduría');
      }

      if(state==='locked') {const lock=document.createElement('span');lock.className='saga-node-lock';lock.setAttribute('aria-hidden','true');button.append(lock);}

      if(state==='completed') {const check=document.createElement('span');check.className='saga-node-check';check.textContent='✓';check.setAttribute('aria-hidden','true');button.append(check);}

      if(level===model.current()) {

        button.setAttribute('aria-current','step');

        const pin=document.createElement('span');pin.className='saga-player-pin';pin.append(avatar(model.snapshot().avatar));

        const tag=document.createElement('span');
        tag.className='saga-player-tag';
        tag.textContent=level===1?'¡Tu primer paso!':'¡Tu siguiente paso!';
        if(model.snapshot().currentLevel>model.total)tag.textContent='¡Recorrido completo!';

        pin.append(tag);button.append(pin);

      }

      button.addEventListener('click',()=>onLevel(level));

      button.addEventListener('keydown',event=>{

        if(event.key==='ArrowUp'||event.key==='ArrowDown') {

          event.preventDefault();

          world.dispatchEvent(new CustomEvent('saga-focus-level',{detail:Math.max(1,Math.min(model.total,level+(event.key==='ArrowUp'?1:-1)))}));

        }

      });

      return button;

    }

    function regionElement(region) {

      const section=document.createElement('section');section.className='saga-region';section.dataset.region=region.index;

      section.setAttribute('aria-label',`${region.book.name}: ${region.title}, niveles ${region.start} a ${region.start+region.count-1}`);

      section.style.top=`${model.regionTop(region.index)}px`;section.style.height=`${region.height}px`;

      for(let level=region.start+region.count-1;level>=region.start;level--){
        const book=node(level);
        section.append(book);
        addLandmark(book,level);
      }

      const sign=document.createElement('div');sign.className='saga-region-sign';

      const small=document.createElement('small');small.textContent=region.stage===0?`LIBRO ${region.bookIndex+1} · ${region.book.testament==='nuevo'?'NUEVO':'ANTIGUO'} TESTAMENTO`:`${region.book.name} · ETAPA ${region.stage+1}`;

      const title=document.createElement('h2');title.textContent=region.stage===0?region.book.name:region.title;

      const sub=document.createElement('span');sub.textContent=region.stage===0?region.title:`Niveles ${region.start}–${region.start+region.count-1}`;

      sign.append(small,title,sub);section.append(sign);

      if(region.index===model.regions.length-1){const end=document.createElement('div');end.className='saga-world-end';end.innerHTML='<img src="imgs/mobile/icons/crown-v1.webp" width="56" height="56" alt=""><strong>Un camino de fe</strong><span>Cada paso cuenta</span>';section.append(end);}

      return section;

    }

    function render(scrollTop,height) {

      world.style.height=`${model.height}px`;
      scenery.render(scrollTop,height);

      const visible=model.visible(scrollTop,height);

      const keep=new Set(visible.map(r=>r.index));

      // Retain a keyboard-focused region until focus moves, avoiding a focus reset on scroll.

      const focused=document.activeElement?.closest('.saga-region');

      if(focused)keep.add(Number(focused.dataset.region));

      for(const [index,el] of mounted)if(!keep.has(index)){el.remove();mounted.delete(index);}

      visible.slice().reverse().forEach(region=>{

        if(mounted.has(region.index))return;

        const el=regionElement(region);mounted.set(region.index,el);

        const next=Array.from(world.querySelectorAll(':scope > .saga-region')).find(other=>Number(other.dataset.region)<region.index);

        world.insertBefore(el,next||null);

      });

      world.dataset.mountedRegions=mounted.size;

    }

    function refresh(scrollTop,height) {for(const el of mounted.values())el.remove();mounted.clear();scenery.reset();render(scrollTop,height);}

    return {render,refresh,stars,avatar};

  }

  return {create,stars,avatar,addLandmark,guestSide:level=>landmarks[level]?.side==='left'?'right':landmarks[level]?'left':null};

})();

