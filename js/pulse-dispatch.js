(() => {
  const key=document.currentScript.dataset.key;
  const endpoint=new URL('../api/pulse_dispatch',document.currentScript.src);
  let timer,busy=false;
  function schedule(ms){clearTimeout(timer);timer=setTimeout(processQueue,ms)}
  async function processQueue(){
    if(busy)return;
    busy=true;
    try{
      const res=await fetch(endpoint,{method:'POST',cache:'no-store',headers:{'X-Pulse':key}});
      if(res.status===403)return;
      const more=res.ok&&(await res.json()).more;
      schedule(more?600:30000);
    }catch{schedule(30000)}finally{busy=false}
  }
  document.addEventListener('submit',()=>schedule(1200),true);
  document.addEventListener('click',e=>{if(e.target.closest('button'))schedule(1800)},true);
  processQueue();
})();
