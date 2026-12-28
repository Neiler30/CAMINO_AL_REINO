// Isolated worker event tests. Never connect to Firebase or production.
const {test}=require('node:test'),assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs');
const scope='https://example.test/juego/';
function fixture(rich,open=false,reject=false){
  const events={},ops=[],shown=[],links=[],ticket='a'.repeat(64);
  const clients={matchAll:async()=>open?[{frameType:'top-level',url:scope+'inicio',navigate:async url=>({focus:()=>links.push(url)})}]:[],openWindow:url=>links.push(url)};
  const self={clients,Notification:{prototype:rich?{badge:null,actions:null,image:null,vibrate:null}:{},maxActions:2},registration:{scope,
    showNotification:async(title,options)=>{if(reject&&options.image)throw Error('Unsupported');shown.push(options)}},
    addEventListener:(name,fn)=>events[name]=fn};
  const fetch=async(url,opts)=>{
    const body=JSON.parse(opts.body);ops.push(body);
    return {ok:true,json:async()=>({title:'Prueba',message:'Texto',icon:'imgs/app-192.png',image:'imgs/pic.webp',badge:'imgs/badge.png',tag:'kp-1',vibrate:true,actions:[{action:'target',title:'Ver ranking'},{action:'home',title:'Inicio'}],destination:body.action==='home'?'inicio':'ranking?kp_visit=2'})};
  };
  vm.runInNewContext(fs.readFileSync('service-worker.js','utf8'),{self,clients,URL,fetch});
  const emit=(name,data)=>new Promise(resolve=>events[name]({...data,waitUntil:p=>resolve(p)}));
  return {push:()=>emit('push',{data:{json:()=>({data:{pulse:ticket}})}}),
    click:action=>emit('notificationclick',{notification:{data:shown[0].data,close(){}},action}),ops,links,shown};
}
for(const [rich,open,reject] of [[true,true,false],[true,false,false],[false,false,false],[true,false,true]]){
  test('Push enriquecido '+rich+' ventana abierta '+open+' rechazo '+reject,async()=>{
    const f=fixture(rich,open,reject);
    await f.push();
    assert.equal(f.shown.length,1);
    assert.equal(!!f.shown[0].image,rich&&!reject);
    assert.equal(f.shown[0].actions?.length??0,rich&&!reject?2:0);
    assert.deepEqual(f.ops.map(o=>o.op),['receive','displayed']);
    await f.click(rich?'target':'');
    assert.equal(f.links[0],scope+'ranking?kp_visit=2');
    await f.click('home');
    assert.equal(f.links[1],scope+'inicio');
    assert.equal(f.ops.at(-1).action,'home');
  });
}
