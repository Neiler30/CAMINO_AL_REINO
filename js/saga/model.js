/* Pure progression/geometry. No DOM, persistence or changes to the player's save. */
(function (root, factory) {
  const model = factory();
  if (typeof module === 'object' && module.exports) module.exports = model;
  else root.SagaModel = model;
})(typeof globalThis !== 'undefined' ? globalThis : this, () => {
  'use strict';
  const REGION_HEIGHT = 1520;
  const STEP = 120;  const OVERLAP = 96;
  const clamp = (n, min, max) => Math.min(max, Math.max(min, n));
  function create(catalog, snapshot) {
    const books = catalog.books;
    const regions = [];
    const byLevel = new Map();
    books.forEach((book,bookIndex)=>{
      let offset=0;
      const segments=book.segments||book.themes.map((theme,i)=>({count:10,theme,title:book.labels[i]}));
      segments.forEach((segment,stage)=>{
        const region={index:regions.length,bookIndex,book,stage,start:book.start+offset,count:segment.count,theme:catalog.themes[segment.theme],title:segment.title,height:Math.max(660,segment.count*132+180)};
        offset+=segment.count;regions.push(region);
        for(let level=region.start;level<region.start+region.count;level++)byLevel.set(level,region);
      });
    });
    const total=Math.max(...books.map(b=>b.start+b.count-1));
    let activeBook=Math.min(books.length-1,Math.floor((Math.max(1,snapshot.currentLevel)-1)/30));
    const activeRegions=()=>regions.filter(r=>r.bookIndex===activeBook);
    const worldHeight=()=>activeRegions().reduce((sum,r)=>sum+r.height,0)-Math.max(0,activeRegions().length-1)*OVERLAP;
    let state;
    const update = next => { state = {...next, currentLevel:Math.max(1, Number(next.currentLevel)||1), progress:next.progress||{}}; };
    update(snapshot);
    const current = () => clamp(state.currentLevel, 1, total);
    const stars = level => clamp(Number(state.progress[level]) || 0, 0, 3);
    const status = level => {
      if (stars(level) > 0) return 'completed';
      if (level === state.currentLevel) return 'current';
      if (level < state.currentLevel) return 'available';
      return 'locked';
    };
    const regionTop = index => activeRegions().filter(r=>r.index>index).reduce((sum,r)=>sum+r.height-OVERLAP,0);
    const point = level => {
      const region = byLevel.get(clamp(level, 1, total));
      // Ground coordinates sampled from the painted path, top to bottom.      const coordinates = region.theme.path || [49,37,29,63,66,36,23,52,63,49,45];      const ratio=region.count===1?.5:.83-(level-region.start)*.66/(region.count-1);      const ci=ratio*(coordinates.length-1);      const lo=Math.floor(ci),hi=Math.min(coordinates.length-1,lo+1);
      const x=coordinates[lo]+(coordinates[hi]-coordinates[lo])*(ci-lo);
      const localY = region.height * ratio;
      return {x, localY, y:regionTop(region.index)+localY, region};
    };
    const regionAt = y => {const rs=activeRegions();return (rs.find(r=>y>=regionTop(r.index)&&y<regionTop(r.index)+r.height)||rs[0]).index;};
    const visible=(top,h,overscan=1)=>{const rs=activeRegions();const near=rs.filter(r=>regionTop(r.index)+r.height>=top-h*.5&&regionTop(r.index)<=top+h*1.5);return near;};
    function route(index) {
      const r=regions[index];
      const points=Array.from({length:r.count},(_,i)=>point(r.start+i));
      // Shared vertical endpoints (50%, 0/H) and tangents join neighboring regions exactly.
      let d=`M 50 ${REGION_HEIGHT}`;
      let previous={x:50,localY:REGION_HEIGHT};
      points.concat([{x:50,localY:0}]).forEach(p=>{
        const mid=(p.localY+previous.localY)/2;
        d+=` C ${previous.x} ${mid}, ${p.x} ${mid}, ${p.x} ${p.localY}`;
        previous=p;
      });
      return d;
    }
    const bookStats = book => {
      let completed=0,earned=0;
      for(let level=book.start;level<book.start+book.count;level++) {earned+=stars(level);if(stars(level)>0)completed++;}
      return {completed,stars:earned};
    };
    return {books,regions,total,overlap:OVERLAP,get height(){return worldHeight();},get activeBook(){return activeBook;},activate:index=>{activeBook=clamp(index,0,books.length-1);},current,stars,status,point,regionTop,regionAt,visible,route,bookStats,update,
      snapshot:()=>state,regionFor:level=>byLevel.get(clamp(level,1,total))};
  }
  function mix(a,b) {
    const rgb = color => color.slice(1).match(/.{2}/g).map(v=>parseInt(v,16));
    return '#'+rgb(a).map((v,i)=>Math.round((v+rgb(b)[i])/2).toString(16).padStart(2,'0')).join('');
  }
  return {create,mix,REGION_HEIGHT,STEP};
});
