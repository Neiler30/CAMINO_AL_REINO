// Escenario compartido por la espera, la cuenta atrás y el Centro de Sala.
window.RoomStage=(()=>{
  'use strict';
  const create=(type,cls,text)=>{
    const item=document.createElement(type);
    item.className=cls;
    if(text!=null)item.textContent=text;
    return item;
  };
  const picture=(path,cls)=>{
    const img=create('img',cls);
    img.alt='';img.src=path;img.draggable=false;
    return img;
  };

  function title(container,label){
    if(container.getAttribute('aria-label')===label)return;
    container.setAttribute('aria-label',label);
    const ns='http://www.w3.org/2000/svg';
    const svg=document.createElementNS(ns,'svg'),defs=document.createElementNS(ns,'defs');
    const path=document.createElementNS(ns,'path'),text=document.createElementNS(ns,'text');
    const curve=document.createElementNS(ns,'textPath');
    svg.setAttribute('viewBox','0 0 400 90');svg.setAttribute('aria-hidden','true');
    path.id=container.id+'-curve';path.setAttribute('d','M 49 55 Q 200 31 351 55');
    defs.append(path);
    text.setAttribute('text-anchor','middle');
    text.setAttribute('font-size',label.length>17?'26':'30');
    curve.setAttribute('href',location.href.split('#')[0]+'#'+path.id);
    curve.setAttribute('startOffset','50%');
    curve.textContent=label;text.append(curve);svg.append(defs,text);
    container.replaceChildren(svg);
  }
  function clan(el,group){
    const key=JSON.stringify(group??null);
    if(el.dataset.group===key)return;
    el.dataset.group=key;
    el.hidden=!group;
    el.replaceChildren();
    if(group){
      const name=create('strong','',group.name);
      name.title=group.name;
      el.append(picture('imgs/mobile/clans/shield-'+group.shield+'-v1.webp',''),name);
    }
  }
  function lineup(grid,players,self,mode,onSelect,onInvite){
    const count=players.length===1&&onInvite?2:players.length;
    const columns=count>4?Math.ceil(count/2):count;
    grid.style.setProperty('--seats',String(columns));
    grid.dataset.rows=count>4?'2':'1';
    grid.dataset.size=columns;
    grid.classList.toggle('face-off',count===2&&mode!=='cooperativo'&&players.length===2);
    grid.replaceChildren(...players.map((p,i)=>{
      const mine=String(p.player_id)===String(self);
      const card=create(onSelect?'button':'div','room-player');
      if(onSelect){
        card.type='button';
        card.onclick=()=>onSelect(p,i,mine);
        card.setAttribute('aria-label',p.name+(i===0?', anfitrión':'')+(mine?', tú':'')+'. Ver participante');
      }
      card.classList.toggle('is-self',mine);
      card.style.setProperty('--entry',Math.min(i,7)*42+'ms');
      const hero=picture(p.still,'room-player-art');
      const name=create('strong','room-player-name',p.name);
      name.title=p.name;
      if(onSelect){card.dataset.look=p.player_id;card.dataset.mini='1';}
      card.append(hero,name);
      if(i===0){
        const crown=picture('imgs/mobile/icons/crown-v1.webp','assembly-crown');
        crown.alt='Anfitrión';card.append(crown);
      }
      return card;
    }));
    if(players.length===1&&onInvite){
      const empty=create('button','room-player room-player-empty');
      empty.type='button';empty.onclick=onInvite;
      empty.append(create('span','assembly-plus','+'),create('strong','room-player-name','Invitar'));
      grid.append(empty);
    }
  }
  const intro=document.getElementById('assembly-data');
  if(intro){
    const data=JSON.parse(intro.textContent);
    title(document.getElementById('loadingTitle'),data.title);
    lineup(document.getElementById('countCast'),data.players,data.playerId,data.mode);
    clan(document.getElementById('countClan'),data.clan);
    clan(document.getElementById('combatClan'),data.clan);
  }
  return {title,clan,lineup};
})();
