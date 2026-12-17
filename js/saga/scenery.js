window.SagaScenery = (() => {
  const NS='http://www.w3.org/2000/svg';
  function shape(name,attributes){const el=document.createElementNS(NS,name);Object.entries(attributes).forEach(([k,v])=>el.setAttribute(k,v));return el;}
  function decorate(region,element,model){
    const terrain=document.createElement('div');terrain.className='world-terrain';terrain.setAttribute('aria-hidden','true');
    const image=document.createElement('img');image.src=`imgs/mobile/world/${region.theme.world}-v2.webp`;image.alt='';image.width=768;image.height=1152;image.decoding='async';image.className='world-painting';terrain.append(image);
    // Adjacent paintings share real space. Only the incoming edge fades;    // the previous painting stays fully opaque underneath (no blank strips).    terrain.style.setProperty('--terrain-overlap',`${model.overlap}px`);    if(model.regionTop(region.index)>0)terrain.classList.add('has-previous-landscape');    if(region.stage===0){const clouds=new Image(512,180);clouds.src='imgs/mobile/world/cloud-v2.webp';clouds.alt='';clouds.className='world-origin';terrain.append(clouds);}
    element.append(terrain);
  }
  return {decorate,shape};
})();
