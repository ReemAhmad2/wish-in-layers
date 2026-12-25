// D جاي من لارافيل (SiteData::store). كل النصوص بـ D.labels وبتتعدّل من الداشبورد.
const $=i=>document.getElementById(i),el=(t,c,x)=>{const e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e};
let L=new URLSearchParams(location.search).get('l'),cat='',sea='',home=0,custom=false;const cart={};
if(!['ar','en','fr'].includes(L))L='en';
// t: نص من الداتابيز بلغة الزبون، وإذا ناقص بياخد لغة تانية. tr: نصوص صغيرة ثابتة
const t=o=>(o&&(o[L]||(L==='ar'?o.ar||o.en:o.en||o.ar)))||'',tr=(ar,en,fr)=>({ar,en,fr})[L],s=k=>t(D.labels[k]);
const pic=(u,a)=>{const p=el('div','p');if(!u){p.classList.add('none');p.innerHTML='<svg viewBox="0 0 64 64" aria-hidden="true"><path d="M12 54h40M16 54V40h32v14M21 40V28h22v12M16 46c4 4 8-4 12 0s8-4 12 0 6-2 8 0M32 28v-9"/><path d="M32 8c5 6 3 9 0 9s-5-3 0-9z"/></svg>';p.append(el('small','',s('soon')));return p}const i=el('img');i.src=u;i.alt=a||'';i.loading='lazy';p.append(i);return p};
function change(i,d){cart[i]=(cart[i]||0)+d;if(cart[i]<1)delete cart[i];order()}
function qty(i){const q=el('div','q'),n=t(D.products[i].name),m=el('button','','−'),p=el('button','','+');m.type=p.type='button';m.setAttribute('aria-label',(tr('إنقاص ','Remove one ','Retirer un '))+n);p.setAttribute('aria-label',(tr('زيادة ','Add one ','Ajouter un '))+n);m.onclick=()=>change(i,-1);p.onclick=()=>change(i,1);q.append(m,el('span','',cart[i]),p);return q}
const off=p=>p.available===false||D.categories.some(c=>c.key===p.category&&c.available===false),na=()=>el('small','na',s('na'));
function ctl(i){if(off(D.products[i])){delete cart[i];return na()}if(cart[i])return qty(i);const b=el('button','add','+');b.setAttribute('aria-label',(tr('إضافة ','Add ','Ajouter '))+t(D.products[i].name));b.onclick=()=>change(i,1);return b}
function order(){
  const k=Object.keys(cart),n=k.reduce((a,i)=>a+cart[i],0);
  document.querySelectorAll('[data-i]').forEach(c=>c.lastChild.lastChild.replaceWith(ctl(c.dataset.i)));
  document.querySelector('.bag').textContent=s('bag')+(n?' ('+n+')':'');
  $('bar').hidden=!n;$('count').textContent=tr('في الطلب: '+n,n+(n>1?' sweets added':' sweet added'),n+(n>1?' douceurs ajoutées':' douceur ajoutée'));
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
const still=matchMedia('(prefers-reduced-motion:reduce)').matches;
const num=()=>D.contact.whatsapp.replace(/\D/g,'');
function ring(x){const i=el('span','ring'+(x.active?' lit':''));i.style.setProperty('--c',x.color);i.title=t(x.name);i.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path/></svg>';i.querySelector('path').setAttribute('d',x.icon);return i}
function rings(box,keys){const L=D.seasons.filter(x=>keys.includes(x.key));if(!L.length)return;const w=el('span','rings');w.append(...L.map(x=>{const r=ring(x);r.setAttribute('role','img');r.setAttribute('aria-label',t(x.name));return r}));box.append(w)}
// بحث بالـ3 لغات، وبلا ما تفرق الهمزة والتاء المربوطة والتشكيل
const norm=x=>x.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f\u064b-\u0655\u0670\u0640]/g,'').replace(/[أإآٱ]/g,'ا').replace(/ة/g,'ه').replace(/ى/g,'ي');
const words=o=>norm(Object.values(o||{}).join(' ')),catOf=p=>D.categories.find(c=>c.key===p.category);
function card([p,i]){const c=el('article','c'),r=el('div'),ph=pic(p.image,t(p.name));c.dataset.i=i;r.append(el('h3','',t(p.name)),el('span'));rings(ph,p.seasons);c.append(ph,r);return c}
function shelf(){
  const f=norm($('q').value.trim()).split(/\s+/).filter(Boolean),all=D.products.map((p,i)=>[p,i]),any=cat||sea||f.length;
  const L=all.filter(([p])=>{if(!any)return p.featured;const w=words(p.name)+' '+words(catOf(p)?.name);return(!cat||cat==='*'||p.category===cat)&&(!sea||p.seasons.includes(sea))&&f.every(x=>w.includes(x))});
  // اقتراحات: أول شي أصناف من نفس الأقسام، وبعدين أصناف أول الصفحة. بس المتوفر
  const shown=new Set(L.map(x=>x[1])),keys=new Set(L.map(([p])=>p.category)),more=any?all.filter(([p,i])=>!shown.has(i)&&!off(p)&&(keys.has(p.category)||p.featured)).sort(([a],[b])=>keys.has(b.category)-keys.has(a.category)).slice(0,12):[];
  $('play').hidden=still||!!any;$('gt').textContent=!any?s('tap'):L.length?(f.length?'':sea?t(D.seasons.find(x=>x.key===sea).name):cat==='*'?s('all'):t(D.categories.find(c=>c.key===cat).name))||s('tap'):s('none');
  $('grid').replaceChildren(...L.map(card));$('grid').hidden=!L.length;$('also').replaceChildren(...more.map(card));$('more').hidden=!more.length;$('grid').scrollLeft=$('also').scrollLeft=0;
  $('seas').hidden=!D.seasons.length;
  $('seas').replaceChildren(...D.seasons.filter(x=>D.products.some(p=>p.seasons.includes(x.key))).map(x=>{const b=el('button','sea');b.type='button';b.setAttribute('aria-pressed',sea===x.key);b.append(ring(x),el('b','',t(x.name)));if(!x.active)b.setAttribute('aria-label',t(x.name)+', '+s('na'));b.onclick=()=>{sea=sea===x.key?'':x.key;cat='';shelf()};return b}));
  document.querySelectorAll('.cat').forEach(b=>b.setAttribute('aria-pressed',b.dataset.k===cat));order();arrows();fit();
}
// أسهم يمين وشمال، بتبين بس إذا في شي مخبّى
function arrows(){document.querySelectorAll('.arr').forEach(a=>{const r=$(a.dataset.for),x=Math.abs(r.scrollLeft),m=r.scrollWidth-r.clientWidth;a.classList.toggle('no',m<8);a.firstChild.disabled=x<8;a.lastChild.disabled=x>m-8})}
document.querySelectorAll('.arr').forEach(a=>{
  const r=$(a.dataset.for);a.querySelectorAll('button').forEach(b=>{b.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>';b.onclick=()=>r.scrollBy({left:b.dataset.d*(document.documentElement.dir==='rtl'?-1:1)*r.clientWidth*.75,behavior:still?'auto':'smooth'})});
  r.addEventListener('scroll',arrows,{passive:true});
});
addEventListener('resize',()=>{arrows();fit()});document.fonts?.ready.then(()=>fit());
// الأقسام: سطرين بالأكتر حسب عرض الشاشة، والباقي ورا زر "المزيد". القسم المختار بيضل باين دايماً
let allCats=false;
function fit(){
  const box=$('cats'),b=box.querySelector('.more');if(!b)return;const L=[...box.children].filter(x=>x!==b),rows=()=>new Set([...box.children].filter(x=>!x.hidden).map(x=>x.offsetTop)).size;
  L.forEach(x=>x.hidden=false);b.hidden=true;if(rows()<=2)return;
  b.hidden=false;b.setAttribute('aria-expanded',allCats);b.lastChild.textContent=allCats?tr('أقل','Show less','Voir moins'):tr('المزيد','More','Plus');
  if(!allCats)for(let i=L.length-1;i>0&&rows()>2;i--)if(L[i].dataset.k!==cat)L[i].hidden=true;
  b.firstChild.textContent=allCats?'−':'+'+L.filter(x=>x.hidden).length;
}
// كاروسيل بيمشي لحاله كرت كرت، وعالآخر بيرجع بالعكس. بيوقف لما الزبون يوقف عليه أو يلمسه أو يبحث أو يفتح نافذة
let paused=still;const canHover=matchMedia('(hover:hover)').matches;
function auto(id,every){
  const r=$(id),box=r.parentElement;let dir=1,seen=false,hold=0,last=Date.now();
  new IntersectionObserver(E=>{seen=E.at(-1).isIntersecting;last=Date.now()},{threshold:.4}).observe(r);
  ['pointerdown','touchstart','wheel','keydown'].forEach(n=>box.addEventListener(n,()=>hold=Date.now()+9000,{passive:true}));
  setInterval(()=>{
    const now=Date.now(),m=r.scrollWidth-r.clientWidth;
    if(paused||!seen||document.hidden||now<hold||m<8||cat||sea||$('q').value||document.querySelector('dialog[open]')||(canHover&&r.matches(':hover'))||r.querySelector(':focus-visible')){last=now;return}
    if(now-last<every)return;last=now;
    const x=Math.abs(r.scrollLeft);if(x>m-8)dir=-1;else if(x<8)dir=1;
    r.scrollBy({left:dir*(document.documentElement.dir==='rtl'?-1:1)*(r.firstChild.offsetWidth+parseFloat(getComputedStyle(r).columnGap)),behavior:'smooth'});
  },250);
}
function playBtn(){const b=$('play');b.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="'+(paused?'M8 5.500v13l10.500-6.500Z':'M9 6v12M15 6v12')+'"/></svg>';b.setAttribute('aria-label',paused?tr('تشغيل الحركة','Play the slider','Lancer le défilement'):tr('إيقاف الحركة','Pause the slider','Arrêter le défilement'))}
$('play').onclick=()=>{paused=!paused;playBtn()};if('IntersectionObserver'in window){auto('grid',3000);auto('revs',5000)}
$('q').oninput=()=>{cat=sea='';shelf()};
// الشريط المتحرك: أسامي الأقسام
function ribbon(){const w=[...D.categories.map(c=>t(c.name)),s('made'),s('place')];$('rib').replaceChildren(...[...w,...w].map(x=>el('span','',x)));requestAnimationFrame(()=>$('rib').style.animationDuration=$('rib').scrollWidth/2/40+'s')}
const sym=h=>{const p=el('span','p sym');p.dir='ltr';p.innerHTML=h;return p};
function team(){
  $('team').hidden=$('teamL').hidden=!D.team.length;
  $('ppl').replaceChildren(...D.team.map(m=>{
    const a=el('article','who'),f=el('div','pic'+(m.cutout?' cut':''));f.style.setProperty('--c',m.color);f.append(el('span','layers'));
    if(m.image){const i=el('img');i.src=m.image;i.alt=t(m.name);i.loading='lazy';f.append(i)}
    a.append(f,el('h3','',t(m.name)),el('b','',t(m.role)));if(t(m.bio))a.append(el('p','',t(m.bio)));return a}));
}
function draw(){
  const h=document.documentElement;h.lang=L;h.dir=L==='ar'?'rtl':'ltr';document.querySelectorAll('#lang button').forEach(b=>b.setAttribute('aria-pressed',b.dataset.l===L));$('x').setAttribute('aria-label',tr('إغلاق','Close','Fermer'));
  document.querySelectorAll('[data-s]').forEach(e=>e.textContent=s(e.dataset.s));
  $('h1').textContent=t(D.hero.line1);$('h2').textContent=t(D.hero.line2);$('hp').textContent=t(D.hero.text);
  $('dt').textContent=t(D.design.title);$('dp').textContent=t(D.design.text);
  $('cats').replaceChildren(...[{key:'*',name:D.labels.all},...D.categories].map(c=>{const b=el('button','cat');b.type='button';b.dataset.k=c.key;b.append(c.key==='*'?sym('<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/></svg>'):pic(c.image),el('b','',t(c.name)));if(c.seasons)rings(b,c.seasons);if(c.available===false)b.append(na());b.onclick=()=>{cat=cat===c.key?'':c.key;sea='';$('q').value='';shelf()};return b}));
  const more=el('button','cat more');more.type='button';more.append(sym('+'),el('b'));more.onclick=()=>{allCats=!allCats;fit()};$('cats').append(more);
  $('q').placeholder=s('find');$('q').setAttribute('aria-label',s('find'));$('wsq').setAttribute('aria-label',tr('إغلاق','Close','Fermer'));document.querySelectorAll('.arr button').forEach(b=>b.setAttribute('aria-label',+b.dataset.d>0?tr('التالي','Next','Suivant'):tr('السابق','Previous','Précédent')));
  const c=D.contact;$('links').replaceChildren(...[[s('callL'),'tel:+'+num()],['Instagram',c.instagram],['Facebook',c.facebook]].filter(x=>/^(https:\/\/|tel:)/.test(x[1]||'')).map(([n,u])=>{const a=el('a','',n);a.href=u;if(u[0]==='h'){a.target='_blank';a.rel='noopener'}return a}));
  const gm='https://www.google.com/maps?q='+encodeURIComponent(D.contact.coords)+'&z=17&output=embed&hl='+L;if($('gmap').getAttribute('src')!==gm)$('gmap').src=gm;
  $('mapb').hidden=!c.map;if(c.map)$('mapb').href=c.map;
  $('about').href=$('about2').href=ABOUT+'?l='+L;$('kit').href=ABOUT+'?l='+L+'#kitchen';
  chat();menus();reviews();team();workshop();shelf();ribbon();playBtn();say();caption();reveal('.two>section,.rev,.team,.map');
}
const io='IntersectionObserver'in window&&!still?new IntersectionObserver(E=>E.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.08}):null;
function reveal(q){if(!io)return;document.querySelectorAll(q).forEach((e,i)=>{if(e.classList.contains('rv'))return;e.classList.add('rv');e.style.transitionDelay=(i%4)*90+'ms';e.addEventListener('transitionend',()=>e.style.transitionDelay='',{once:true});io.observe(e)})}
// صور أول الصفحة: الصورة الرئيسية، وبعدها أصناف أول الصفحة المتوفرة مع زر إضافة للطلب
const SL=[{u:D.hero.image},...D.products.map((p,i)=>({u:p.image,i,p})).filter(x=>x.p.featured&&x.u&&!off(x.p)).slice(0,4)].filter(x=>x.u);let at=0,turn=Date.now();
function caption(){
  const n=$('now'),x=SL[at];n.hidden=x?.i==null;n.replaceChildren();delete n.dataset.i;
  if(!n.hidden){const r=el('div');r.append(el('h3','',t(x.p.name)),el('span'));n.dataset.i=x.i;n.append(r);order()}
  $('dots').replaceChildren(...(SL.length>1?SL.map((x,i)=>{const b=el('button');b.type='button';b.setAttribute('aria-pressed',i===at);b.setAttribute('aria-label',x.p?t(x.p.name):tr('الصورة الأولى','First photo','Première photo'));b.onclick=()=>{show(i);$('dots').children[i].focus()};return b}):[]));
}
function show(i){turn=Date.now();const im=$('arch').children;im[at].classList.remove('on');at=i;im[at].classList.add('on');caption()}
function slides(){
  $('arch').replaceChildren(...SL.map(x=>{const m=el('img');m.src=x.u;m.alt='';return m}));if(!SL.length)return;
  requestAnimationFrame(()=>requestAnimationFrame(()=>$('arch').children[at].classList.add('on')));
  if(!still)setInterval(()=>{
    if(paused||document.hidden||$('show').matches(':focus-within')||(canHover&&$('show').matches(':hover'))){turn=Date.now();return}
    const n=(at+1)%SL.length;if(Date.now()-turn>5000&&$('arch').children[n].naturalWidth)show(n);
  },300);
}
function say(){const o=$('candle').classList.contains('out');$('wish').textContent=o?s('candleOut'):s('candleLit');$('candle').setAttribute('aria-label',o?(tr('إضاءة الشمعة','Relight the candle','Rallumer la bougie')):(tr('إطفاء الشمعة','Blow out the candle','Souffler la bougie')))}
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
  const off=w.available===false;$('wso').hidden=off;$('wsx').hidden=!off;$('wsx').textContent=s('na');wsLink();
}
$('wsf').oninput=wsLink;$('wsf').onsubmit=e=>e.preventDefault();
function menus(){
  const go=(label,fn)=>{const b=el('button','',label);b.type='button';b.onclick=()=>{document.querySelectorAll('.dd').forEach(d=>d.open=false);fn()};return b},to=id=>()=>$(id).scrollIntoView(),pickCat=k=>()=>{cat=k;sea='';$('q').value='';shelf();$('sweets').scrollIntoView()},has=k=>D.categories.some(c=>c.key===k);
  $('ddS').replaceChildren(...D.categories.map(c=>go(t(c.name),pickCat(c.key))));
  $('ddV').replaceChildren(go(s('wsT'),to('workshop')),go(s('svCustom'),to('design')),...(has('box')?[go(s('svBox'),pickCat('box'))]:[]),...(has('glass')?[go(s('svGlass'),pickCat('glass'))]:[]),go(s('svDel'),()=>open(custom)));
}
function reviews(){$('revs').replaceChildren(...(D.reviews||[]).filter(r=>r.text).map(r=>{const q=el('blockquote'),i=el('img');i.src=r.image;i.alt='';i.loading='lazy';q.append(i,el('p','',r.text),el('b','',r.name||''));return q}));$('revb').href=D.contact.map}
document.addEventListener('click',e=>document.querySelectorAll('.dd[open]').forEach(d=>{if(!d.contains(e.target))d.open=false}));
addEventListener('keydown',e=>{if(e.key==='Escape')document.querySelectorAll('.dd').forEach(d=>d.open=false)});
const bubble=(text,me)=>{$('clog').append(el('p',me?'me':'',text));$('clog').scrollTop=1e6};
function chat(){
  $('clog').replaceChildren();bubble(s('chatHi'));
  $('cm').placeholder=s('chatPh');$('cm').setAttribute('aria-label',$('cm').placeholder);$('cfab').setAttribute('aria-label',tr('تحدّث معنا','Chat with us','Écrivez-nous'));$('cx').setAttribute('aria-label',tr('إغلاق','Close','Fermer'));
}
const chatOpen=o=>{$('cbox').hidden=!o;$('cfab').setAttribute('aria-expanded',o)};
$('cfab').onclick=()=>chatOpen($('cbox').hidden);$('cx').onclick=()=>chatOpen(false);
addEventListener('keydown',e=>{if(e.key==='Escape')chatOpen(false)});
$('cf').onsubmit=e=>{e.preventDefault();const v=$('cm').value.trim();if(!v)return;window.open('https://wa.me/'+num()+'?text='+encodeURIComponent(v),'_blank','noopener');$('cm').value=''};
const open=c=>{custom=c;order();$('sheet').showModal()};
document.querySelectorAll('#lang button').forEach(b=>b.onclick=()=>{L=b.dataset.l;history.replaceState(null,'','?l='+L+location.hash);draw()});$('wso').onclick=()=>$('wsd2').showModal();$('wsq').onclick=()=>$('wsd2').close();$('wsd2').onclick=e=>{if(e.target===$('wsd2'))$('wsd2').close()};$('custom').onclick=()=>open(true);
document.querySelectorAll('[data-open]').forEach(b=>b.onclick=()=>open(custom));
$('x').onclick=()=>$('sheet').close();$('sheet').onclick=e=>{if(e.target===$('sheet'))$('sheet').close()};
document.querySelectorAll('[data-h]').forEach(b=>b.onclick=()=>{home=+b.dataset.h;document.querySelectorAll('[data-h]').forEach(x=>x.setAttribute('aria-pressed',x===b));$('al').hidden=!home;link()});
$('f').oninput=()=>{$('err').hidden=true;link()};$('f').onsubmit=e=>e.preventDefault();
$('send').onclick=e=>{const none=!custom&&!Object.keys(cart).length,bad=none||!$('date').value;if(!bad)return;e.preventDefault();$('err').textContent=none?s('errNone'):s('errDate');$('err').hidden=false};
const now=new Date();$('date').min=new Date(now-now.getTimezoneOffset()*6e4).toISOString().slice(0,10);
[['d1',D.design.image1],['d2',D.design.image2]].forEach(([i,u])=>{if(u)$(i).src=u;else $(i).parentNode.replaceWith(pic(''))});
$('wa').href='https://wa.me/'+num();$('tel').textContent='+'+num().replace(/^(961)(\d\d)(\d{3})(\d{3})$/,'$1 $2 $3 $4');draw();slides();
