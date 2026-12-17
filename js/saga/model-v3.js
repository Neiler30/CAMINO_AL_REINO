/* Read-only geometry. Browsing never changes the player's progression. */
(function(root,factory){const api=factory();if(typeof module==='object'&&module.exports)module.exports=api;else root.SagaModel=api;})(globalThis,()=>{
  const clamp=(n,a,b)=>Math.min(b,Math.max(a,n));
  function create(catalog,snapshot){
    const books=catalog.books,regions=[],byLevel=new Map();
    let width=390,state,activeBook=clamp(Math.floor((Math.max(1,snapshot.currentLevel)-1)/30),0,books.length-1);
    const update=next=>{state={...next,currentLevel:Math.max(1,Number(next.currentLevel)||1),progress:next.progress||{}};};
    update(snapshot);
    books.forEach((book,bookIndex)=>{
      let offset=0;
      const segments=book.segments||book.themes.map((theme,i)=>({count:10,theme,title:book.labels[i]}));
      segments.forEach((s,stage)=>{
        const region={index:regions.length,bookIndex,book,stage,start:book.start+offset,count:s.count,theme:catalog.themes[s.theme],title:s.title};
        regions.push(region);offset+=s.count;
        for(let n=region.start;n<region.start+region.count;n++)byLevel.set(n,region);
      });
    });
    const total=Math.max(...books.map(b=>b.start+b.count-1));
    const landscape=index=>catalog.landscapes.profiles[books[index].landscape];
    const heightFor=index=>Math.max(2800,landscape(index).height/catalog.landscapes.width*width);
    const step=index=>(heightFor(index)-300)/(books[index].count-1);
    const levelY=(level,index)=>heightFor(index)-150-(level-books[index].start)*step(index);
    function resize(nextWidth){
      width=Math.max(280,Number(nextWidth)||390);
      regions.forEach(r=>{
        const bookEnd=r.book.start+r.book.count;
        r.top=r.start+r.count===bookEnd?0:levelY(r.start+r.count-1,r.bookIndex)-step(r.bookIndex)/2;
        const bottom=r.start===r.book.start?heightFor(r.bookIndex):levelY(r.start,r.bookIndex)+step(r.bookIndex)/2;
        r.height=bottom-r.top;
      });
    }
    resize(width);
    const current=()=>clamp(state.currentLevel,1,total);
    const stars=level=>clamp(Number(state.progress[level])||0,0,3);
    const status=level=>stars(level)>0?'completed':level===state.currentLevel?'current':level<state.currentLevel?'available':'locked';
    const point=level=>{
      const r=byLevel.get(clamp(level,1,total)),ordinal=level-r.book.start,y=levelY(level,r.bookIndex);
      return {x:50+22*Math.sin(ordinal*Math.PI/2),y,localY:y-r.top,region:r};
    };
    const activeRegions=()=>regions.filter(r=>r.bookIndex===activeBook);
    const regionTop=index=>regions[index].top;
    const regionAt=y=>(activeRegions().find(r=>y>=r.top&&y<r.top+r.height)||activeRegions()[0]).index;
    const visible=(top,h)=>activeRegions().filter(r=>r.top+r.height>=top-h*.5&&r.top<=top+h*1.5);
    function route(until = Infinity) {
      const book = books[activeBook];
      const lastLevel = book.start + book.count - 1;
      // Both books meet on the same vertical tangent at the edge of the panorama.
      const seamX = width * .42;
      const entranceY = heightFor(activeBook) + 28;
      let previous = {x: seamX, y: heightFor(activeBook) - 20};
      let path = `M ${seamX} ${entranceY} L ${seamX} ${previous.y}`;
      function connect(x, y) {
        const middle = (previous.y + y) / 2;
        path += ` C ${previous.x} ${middle}, ${x} ${middle}, ${x} ${y}`;
        previous = {x, y};
      }
      for (let n = book.start; n <= Math.min(until, lastLevel); n++) {
        const station = point(n);
        connect(station.x / 100 * width, station.y);
      }
      if (until > lastLevel && activeBook < books.length - 1) {
        connect(seamX, 20);
        path += ` L ${seamX} -28`;
      }
      return path;
    }
    const bookStats=book=>{let completed=0,earned=0;for(let n=book.start;n<book.start+book.count;n++){earned+=stars(n);completed+=stars(n)>0?1:0;}return {completed,stars:earned};};
    return {books,regions,total,current,stars,status,point,regionTop,regionAt,visible,route,bookStats,update,resize,
      get height(){return heightFor(activeBook);},get width(){return width;},get activeBook(){return activeBook;},get landscape(){return landscape(activeBook);},
      activate:index=>{activeBook=clamp(index,0,books.length-1);},snapshot:()=>state,regionFor:level=>byLevel.get(clamp(level,1,total))};
  }
  return {create};
});
