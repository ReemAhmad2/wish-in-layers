// D جاي من لارافيل (SiteData::store). كل النصوص بـ D.labels وبتتعدّل من الداشبورد.
const $=i=>document.getElementById(i),el=(t,c,x)=>{const e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e};
let L=new URLSearchParams(location.search).get('l'),cat='',sea='',home=0,custom=false;const cart={};
if(!['ar','en','fr'].includes(L))L='en';
// t: نص من الداتابيز بلغة الزبون، وإذا ناقص بياخد لغة تانية. tr: نصوص صغيرة ثابتة
const t=o=>(o&&(o[L]||(L==='ar'?o.ar||o.en:o.en||o.ar)))||'',tr=(ar,en,fr)=>({ar,en,fr})[L],s=k=>t(D.labels[k]);
const pic=(u,a)=>{const p=el('div','p');if(!u){p.classList.add('none');p.innerHTML='<svg viewBox="0 0 64 64" aria-hidden="true"><path d="M12 54h40M16 54V40h32v14M21 40V28h22v12M16 46c4 4 8-4 12 0s8-4 12 0 6-2 8 0M32 28v-9"/><path d="M32 8c5 6 3 9 0 9s-5-3 0-9z"/></svg>';p.append(el('small','',s('soon')));return p}const i=el('img');i.src=u;i.alt=a||'';i.loading='lazy';p.append(i);return p};
function change(i,d){cart[i]=(cart[i]||0)+d;if(cart[i]<1)delete cart[i];order()}
function qty(i){const q=el('div','q'),n=t(D.products[i].name),m=el('button','','−'),p=el('button','','+');m.type=p.type='button';m.setAttribute('aria-label',(tr('نقّص ','Remove one ','Retirer un '))+n);p.setAttribute('aria-label',(tr('زيد ','Add one ','Ajouter un '))+n);m.onclick=()=>change(i,-1);p.onclick=()=>change(i,1);q.append(m,el('span','',cart[i]),p);return q}
const off=p=>p.available===false||D.categories.some(c=>c.key===p.category&&c.available===false),na=()=>el('small','na',s('na'));
function ctl(i){if(off(D.products[i])){delete cart[i];return na()}if(cart[i])return qty(i);const b=el('button','add','+');b.setAttribute('aria-label',(tr('ضيف ','Add ','Ajouter '))+t(D.products[i].name));b.onclick=()=>change(i,1);return b}
function order(){
  const k=Object.keys(cart),n=k.reduce((a,i)=>a+cart[i],0);
  document.querySelectorAll('[data-i]').forEach(c=>c.lastChild.lastChild.replaceWith(ctl(c.dataset.i)));
  document.querySelector('.bag').textContent=s('bag')+(n?' ('+n+')':'');
  $('bar').hidden=!n;$('count').textContent=tr('بالطلب: '+n,n+(n>1?' sweets added':' sweet added'),n+(n>1?' douceurs ajoutées':' douceur ajoutée'));
  $('lines').replaceChildren(...k.map(i=>{const l=el('div','line');l.append(el('b','',t(D.products[i].name)),qty(i));return l}));
  $('empty').hidden=n>0||custom;$('cust').hidden=!custom;$('err').hidden=true;link();
}
function link(){
  const m=[s('msgOrder'),...Object.keys(cart).map(i=>'• '+cart[i]+' × '+t(D.products[i].name))];
  if(custom)m.push('• '+s('msgCustom'));
  if($('name').value)m.push(s('name')+': '+$('name').value);if($('date').value)m.push((tr('التاريخ','Date','Date'))+': '+$('date').value);
  m.push(home?s('del')+($('addr').value?': '+$('addr').value:''):s('pick'));if($('notes').value)m.push(s('notes')+': '+$('notes').value);
  $('send').href='https://wa.me/'+num()+'?text='+encodeURIComponent(m.join('\n'));
}
const num=()=>D.contact.whatsapp.replace(/\D/g,'');
function ring(x){const i=el('span','ring'+(x.active?' lit':''));i.style.setProperty('--c',x.color);i.title=t(x.name);i.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path/></svg>';i.querySelector('path').setAttribute('d',x.icon);return i}
function rings(box,keys){const L=D.seasons.filter(x=>keys.includes(x.key));if(!L.length)return;const w=el('span','rings');w.append(...L.map(x=>{const r=ring(x);r.setAttribute('role','img');r.setAttribute('aria-label',t(x.name));return r}));box.append(w)}
function shelf(){
  const inCat=p=>!cat||p.category===cat,L=D.products.map((p,i)=>[p,i]).filter(([p])=>inCat(p)&&(sea?p.seasons.includes(sea):cat||p.featured));
  // المواسم اللي إلها أصناف بهالقسم (أو بالموقع كله إذا ما في قسم مختار)
  const SS=D.seasons.filter(x=>D.products.some(p=>inCat(p)&&p.seasons.includes(x.key)));$('seas').hidden=!SS.length;
  $('seas').replaceChildren(...SS.map(x=>{const b=el('button','sea'+(x.active?' lit':''));b.type='button';b.style.setProperty('--c',x.color);b.setAttribute('aria-pressed',sea===x.key);b.append(ring(x),el('b','',t(x.name)));if(!x.active)b.append(na());b.onclick=()=>{sea=sea===x.key?'':x.key;shelf()};return b}));
  $('grid').replaceChildren(...L.map(([p,i],n)=>{const c=el('article','c'+(!cat&&!sea&&!n?' big':'')),r=el('div');c.dataset.i=i;r.append(el('h3','',t(p.name)),el('span'));const ph=pic(p.image,t(p.name));rings(ph,p.seasons);c.append(ph,r);return c}));
  reveal('.c');$('all').hidden=!cat&&!sea;document.querySelectorAll('.cat').forEach(b=>b.setAttribute('aria-pressed',b.dataset.k===cat));order();
}
function team(){
  $('team').hidden=$('teamL').hidden=!D.team.length;
  $('ppl').replaceChildren(...D.team.map(m=>{
    const a=el('article','who'),f=el('div','pic'+(m.cutout?' cut':''));f.style.setProperty('--c',m.color);f.append(el('span','layers'));
    if(m.image){const i=el('img');i.src=m.image;i.alt=t(m.name);i.loading='lazy';f.append(i)}
    a.append(f,el('h3','',t(m.name)),el('b','',t(m.role)));if(t(m.bio))a.append(el('p','',t(m.bio)));return a}));
}
function draw(){
  const h=document.documentElement;h.lang=L;h.dir=L==='ar'?'rtl':'ltr';document.querySelectorAll('#lang button').forEach(b=>b.setAttribute('aria-pressed',b.dataset.l===L));$('x').setAttribute('aria-label',tr('سكّر','Close','Fermer'));
  document.querySelectorAll('[data-s]').forEach(e=>e.textContent=s(e.dataset.s));
  $('h1').textContent=t(D.hero.line1);$('h2').textContent=t(D.hero.line2);$('hp').textContent=t(D.hero.text);
  $('dt').textContent=t(D.design.title);$('dp').textContent=t(D.design.text);$('kt').textContent=t(D.kitchen.title);
  $('cats').replaceChildren(...D.categories.map(c=>{const b=el('button','cat');b.dataset.k=c.key;b.append(pic(c.image),el('b','',t(c.name)));if(c.available===false)b.append(na());rings(b.firstChild,c.seasons);b.onclick=()=>{cat=c.key;sea='';shelf();$('sweets').scrollIntoView()};return b}));
  $('steps').replaceChildren(...D.kitchen.steps.map(x=>{const l=el('li');l.append(el('b','',t(x.title)),el('span','',t(x.text)));return l}));
  const c=D.contact;$('links').replaceChildren(...[[s('callL'),'tel:+'+num()],['Instagram',c.instagram],['Facebook',c.facebook]].filter(x=>/^(https:\/\/|tel:)/.test(x[1]||'')).map(([n,u])=>{const a=el('a','',n);a.href=u;if(u[0]==='h'){a.target='_blank';a.rel='noopener'}return a}));
  const gm='https://www.google.com/maps?q='+encodeURIComponent(D.contact.coords)+'&z=17&output=embed&hl='+L;if($('gmap').getAttribute('src')!==gm)$('gmap').src=gm;
  $('mapb').hidden=!c.map;if(c.map)$('mapb').href=c.map;
  $('about').href=$('about2').href=ABOUT+'?l='+L;
  chat();menus();reviews();team();workshop();shelf();ribbon();say();reveal('.cat,.how li,.sh h2,.crave h2,.own h2,.how h2');
}
const still=matchMedia('(prefers-reduced-motion:reduce)').matches;
const io='IntersectionObserver'in window&&!still?new IntersectionObserver(E=>E.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.08}):null;
function reveal(q){if(!io)return;document.querySelectorAll(q).forEach((e,i)=>{if(e.classList.contains('rv'))return;e.classList.add('rv');e.style.transitionDelay=(i%4)*90+'ms';e.addEventListener('transitionend',()=>e.style.transitionDelay='',{once:true});io.observe(e)})}
function ribbon(){const w=[...D.categories.map(c=>t(c.name)),s('made'),s('place')];$('rib').replaceChildren(...[...w,...w,...w,...w].map(x=>el('span','',x)));requestAnimationFrame(()=>$('rib').style.animationDuration=$('rib').scrollWidth/2/35+'s')}
function slides(){
  const im=[D.hero.image,...D.products.filter(p=>p.featured&&p.image).slice(0,2).map(p=>p.image)].filter(Boolean).map((u,i)=>{const m=el('img');m.src=u;m.alt='';$('arch').append(m);return m});
  if(!im.length)return;let k=0;requestAnimationFrame(()=>requestAnimationFrame(()=>im[0].classList.add('on')));
  if(!still)setInterval(()=>{const n=(k+1)%im.length;if(!im[n].naturalWidth)return;im[k].classList.remove('on');im[n].classList.add('on');k=n},4200);
}
document.addEventListener('click',e=>{
  const b=e.target.closest('.add,.q button:last-child');if(!b||still||b.closest('dialog')||!document.body.animate)return;
  const r=b.getBoundingClientRect(),x=r.left+r.width/2,y=r.top+r.height/2,C=['#F4BFC9','#6B8035','#FFFFFF','#E9B44C','#F28CA0'];
  for(let i=0;i<22;i++){const p=el('i','bit');p.style.background=C[i%5];document.body.append(p);const a=Math.random()*6.28,d=40+Math.random()*70,dx=x+Math.cos(a)*d,dy=y+Math.sin(a)*d;
    p.animate([{transform:`translate(${x}px,${y}px) rotate(0)`,opacity:1},{transform:`translate(${dx}px,${dy-30}px) rotate(${a*90}deg)`,opacity:1,offset:.55},{transform:`translate(${dx}px,${dy+50}px) rotate(${a*180}deg)`,opacity:0}],{duration:900,easing:'cubic-bezier(.2,.7,.4,1)'}).onfinish=()=>p.remove()}
  document.querySelector('#bar .btn').animate([{transform:'scale(1)'},{transform:'scale(1.18)'},{transform:'scale(1)'}],{duration:450,delay:150});
},true);
function say(){const o=$('candle').classList.contains('out');$('wish').textContent=o?s('candleOut'):s('candleLit');$('candle').setAttribute('aria-label',o?(tr('ضوّي الشمعة','Relight the candle','Rallumer la bougie')):(tr('طفّي الشمعة','Blow out the candle','Souffler la bougie')))}
$('candle').onclick=()=>{
  const o=$('candle').classList.toggle('out'),box=$('wishbox');box.classList.toggle('night',o);$('candle').setAttribute('aria-pressed',o);say();
  box.querySelectorAll('.speck').forEach(x=>x.remove());
  if(o&&!still)for(let i=0;i<40;i++){const b=el('i','speck');b.style.cssText=`--x:${(Math.random()-.5)*340}px;--y:${60-Math.random()*260}px;animation-delay:${Math.random()*.4}s`;box.append(b)}
};
function wsLink(){$('wsb').href='https://wa.me/'+num()+'?text='+encodeURIComponent([s('msgWs'),$('wsn').value&&s('name')+': '+$('wsn').value,(tr('اليوم: ','Day: ','Jour : '))+$('wsd').selectedOptions[0]?.text,(tr('عدد الأشخاص: ','People: ','Personnes : '))+$('wsw').value,(tr('الكيك: ','Cake: ','Gâteau : '))+$('wsc').value].filter(Boolean).join('\n'))}
function workshop(){
  const w=D.workshop||{},day=+(w.day??6),d=new Date(),opt=(t,v)=>{const o=el('option','',t);if(v)o.value=v;return o};d.setDate(d.getDate()+((day-d.getDay()+7)%7||7));
  const k=[$('wsd').selectedIndex,$('wsw').selectedIndex,$('wsc').selectedIndex];
  $('wsd').replaceChildren(...[0,1,2,3,4,5].map(i=>{const x=new Date(d);x.setDate(x.getDate()+i*7);return opt(x.toLocaleDateString(tr('ar-LB','en-GB','fr-FR'),{weekday:'long',day:'numeric',month:'long'}))}));
  $('wsw').replaceChildren(...['1','2','3','4'].map(n=>opt(n)));
  $('wsc').replaceChildren(...(w.cakes||[]).map(c=>opt(t(c))));
  [$('wsd'),$('wsw'),$('wsc')].forEach((e,i)=>e.selectedIndex=Math.max(k[i],0));
  const off=w.available===false;$('wsf').hidden=$('wsb').hidden=off;$('wsx').hidden=!off;$('wsx').textContent=s('na');wsLink();
}
$('wsf').oninput=wsLink;$('wsf').onsubmit=e=>e.preventDefault();
function menus(){
  const go=(label,fn)=>{const b=el('button','',label);b.type='button';b.onclick=()=>{document.querySelectorAll('.dd').forEach(d=>d.open=false);fn()};return b},to=id=>()=>$(id).scrollIntoView(),pickCat=k=>()=>{cat=k;sea='';shelf();$('sweets').scrollIntoView()},has=k=>D.categories.some(c=>c.key===k);
  $('ddS').replaceChildren(...D.categories.map(c=>go(t(c.name),pickCat(c.key))));
  $('ddV').replaceChildren(go(s('wsT'),to('workshop')),go(s('svCustom'),to('design')),...(has('box')?[go(s('svBox'),pickCat('box'))]:[]),...(has('glass')?[go(s('svGlass'),pickCat('glass'))]:[]),go(s('svDel'),()=>open(custom)));
}
function reviews(){$('revs').replaceChildren(...(D.reviews||[]).filter(r=>r.text).map(r=>{const q=el('blockquote'),i=el('img');i.src=r.image;i.alt='';i.loading='lazy';q.append(i,el('p','',r.text),el('b','',r.name||''));return q}));$('revb').href=D.contact.map}
document.addEventListener('click',e=>document.querySelectorAll('.dd[open]').forEach(d=>{if(!d.contains(e.target))d.open=false}));
addEventListener('keydown',e=>{if(e.key==='Escape')document.querySelectorAll('.dd').forEach(d=>d.open=false)});
const bubble=(text,me)=>{$('clog').append(el('p',me?'me':'',text));$('clog').scrollTop=1e6};
function chat(){
  $('clog').replaceChildren();bubble(s('chatHi'));
  $('cm').placeholder=s('chatPh');$('cm').setAttribute('aria-label',$('cm').placeholder);$('cfab').setAttribute('aria-label',tr('احكي معنا','Chat with us','Écrivez-nous'));$('cx').setAttribute('aria-label',tr('سكّر','Close','Fermer'));
}
const chatOpen=o=>{$('cbox').hidden=!o;$('cfab').setAttribute('aria-expanded',o)};
$('cfab').onclick=()=>chatOpen($('cbox').hidden);$('cx').onclick=()=>chatOpen(false);
addEventListener('keydown',e=>{if(e.key==='Escape')chatOpen(false)});
$('cf').onsubmit=e=>{e.preventDefault();const v=$('cm').value.trim();if(!v)return;window.open('https://wa.me/'+num()+'?text='+encodeURIComponent(v),'_blank','noopener');$('cm').value=''};
const open=c=>{custom=c;order();$('sheet').showModal()};
document.querySelectorAll('#lang button').forEach(b=>b.onclick=()=>{L=b.dataset.l;history.replaceState(null,'','?l='+L+location.hash);draw()});$('all').onclick=()=>{cat=sea='';shelf()};$('custom').onclick=()=>open(true);
document.querySelectorAll('[data-open]').forEach(b=>b.onclick=()=>open(custom));
$('x').onclick=()=>$('sheet').close();$('sheet').onclick=e=>{if(e.target===$('sheet'))$('sheet').close()};
document.querySelectorAll('[data-h]').forEach(b=>b.onclick=()=>{home=+b.dataset.h;document.querySelectorAll('[data-h]').forEach(x=>x.setAttribute('aria-pressed',x===b));$('al').hidden=!home;link()});
$('f').oninput=()=>{$('err').hidden=true;link()};$('f').onsubmit=e=>e.preventDefault();
$('send').onclick=e=>{const none=!custom&&!Object.keys(cart).length,bad=none||!$('date').value;if(!bad)return;e.preventDefault();$('err').textContent=none?s('errNone'):s('errDate');$('err').hidden=false};
const now=new Date();$('date').min=new Date(now-now.getTimezoneOffset()*6e4).toISOString().slice(0,10);
[['d1',D.design.image1],['d2',D.design.image2]].forEach(([i,u])=>{if(u)$(i).src=u;else $(i).parentNode.replaceWith(pic(''))});
$('wa').href='https://wa.me/'+num();$('tel').textContent='+'+num().replace(/^(961)(\d\d)(\d{3})(\d{3})$/,'$1 $2 $3 $4');draw();slides();
