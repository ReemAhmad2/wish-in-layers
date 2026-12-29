const $=i=>document.getElementById(i),csrf=document.querySelector('meta[name=csrf-token]').content;
let timer;
function toast(text,bad){const t=$('toast');t.textContent=text;t.className='on'+(bad?' bad':'');clearTimeout(timer);timer=setTimeout(()=>t.className='',bad?5000:1600)}

// مفاتيح وحلقات بتنحفظ فوراً، وإذا ما انحفظت بترجع متل ما كانت
async function save(el,on){
  const body={on};if(el.dataset.field)body.field=el.dataset.field;
  return send(el.dataset.toggle,body);
}
async function send(url,body){
  const r=await fetch(url,{method:'PATCH',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(body)}).catch(()=>null);
  if(r?.ok)return toast('تم الحفظ'),true;
  toast(r&&[401,419].includes(r.status)?'انتهت الجلسة. حدّث الصفحة وسجّل الدخول من جديد.':'لم يتم الحفظ. تحقق من الإنترنت وحاول مرة أخرى.',true);return false;
}
document.addEventListener('change',async e=>{const el=e.target;if(!el.matches('input[data-toggle]'))return;el.disabled=true;if(!await save(el,el.checked))el.checked=!el.checked;el.disabled=false;el.focus();filter()});
document.addEventListener('click',async e=>{
  const b=e.target.closest('button[data-toggle]');
  if(b){const on=b.getAttribute('aria-pressed')!=='true';b.disabled=true;b.setAttribute('aria-pressed',on);if(!await save(b,on))b.setAttribute('aria-pressed',!on);b.disabled=false;b.focus();return}
  if(e.target.closest('[data-drop]'))e.target.closest('.item').remove();
  const add=e.target.closest('[data-add]');
  if(add){const l=add.closest('[data-list]'),rows=l.querySelector('[data-rows]');rows.insertAdjacentHTML('beforeend',l.querySelector('template').innerHTML.replaceAll('__i__','n'+Date.now()));rows.lastElementChild.querySelector('input').focus()}
});
document.addEventListener('submit',e=>{const f=e.target;if(f.dataset.confirm&&!confirm(f.dataset.confirm)){e.preventDefault();return}if(f.dataset.busy){e.preventDefault();toast('يتم تجهيز الصورة، لحظة…')}});

// الصورة بتتصغّر بالمتصفح قبل الرفع: أسرع عالموبايل، وبتضل تحت حد الاستضافة
document.querySelectorAll('[data-photo]').forEach(box=>{
  const input=box.querySelector('input[type=file]'),img=box.querySelector('img');
  input.onchange=async()=>{
    let file=input.files[0];if(!file)return;
    const form=input.form;form.dataset.busy=1;
    try{
      const png=file.type!=='image/jpeg',bmp=await createImageBitmap(file,{imageOrientation:'from-image'}),k=Math.min(1,(png?1200:1600)/Math.max(bmp.width,bmp.height));
      if(k<1||file.size>1.2e6){
        const c=document.createElement('canvas');c.width=Math.round(bmp.width*k);c.height=Math.round(bmp.height*k);
        const x=c.getContext('2d');// PNG و WebP ممكن يكون إلهم خلفية شفافة، فمنضل نحفظها
        x.drawImage(bmp,0,0,c.width,c.height);
        const blob=await new Promise(r=>c.toBlob(r,png?'image/webp':'image/jpeg',.86)),d=new DataTransfer();file=new File([blob],'photo.'+blob.type.split('/')[1],{type:blob.type});d.items.add(file);input.files=d.files;
      }
      img.src=URL.createObjectURL(file);img.hidden=false;box.querySelector('.frame span').hidden=true;
      const rm=box.querySelector('[type=checkbox]');if(rm)rm.checked=false;
    }catch{input.value='';toast('تعذّر فتح هذه الصورة. جرّب JPG أو PNG.',true)}
    delete form.dataset.busy;
  };
});

// ترتيب بالسحب. data-sort بينحفظ فوراً، ولوائح المحتوى (data-rows) بتنحفظ مع زر الحفظ
document.querySelectorAll('[data-sort],[data-rows]').forEach(box=>{
  const row=box.dataset.sort?'.row':'.item',rows=()=>[...box.children].filter(x=>x.matches(row));let last=rows(),queue=Promise.resolve();
  const commit=()=>{
    if(!box.dataset.sort)return;const now=rows();if(now.every((x,i)=>x===last[i]))return;const before=last;last=now;
    // الحفظ بالدور، حتى سحبتين ورا بعض ما يتخربطوا
    queue=queue.then(async()=>{if(!await send(box.dataset.sort,{ids:now.map(x=>+x.dataset.id)})&&last===now){last=before;before.forEach(x=>box.append(x))}});
  };
  new Sortable(box,{handle:'.grip',draggable:row,animation:180,forceFallback:true,fallbackOnBody:false,fallbackTolerance:3,ghostClass:'ghost-row',fallbackClass:'lift',scrollSensitivity:90,scrollSpeed:14,onEnd:commit});
  box.addEventListener('keydown',e=>{
    if(!e.target.matches('.grip')||!['ArrowUp','ArrowDown'].includes(e.key))return;e.preventDefault();
    const me=e.target.closest(row),list=rows().filter(x=>!x.hidden),to=list[list.indexOf(me)+(e.key==='ArrowUp'?-1:1)];if(!to)return;
    e.key==='ArrowUp'?to.before(me):to.after(me);e.target.focus();commit();
  });
});

function filter(){
  if(!$('q'))return;const q=$('q').value.trim().toLowerCase(),show=$('show').value;let any=false;
  document.querySelectorAll('.group').forEach(g=>{let n=0;
    g.querySelectorAll('.row').forEach(r=>{const ok=r.dataset.name.includes(q)&&(show!=='photo'||r.dataset.photoMissing==='1')&&(show!=='off'||!r.querySelector('.avail input').checked);r.hidden=!ok;n+=ok});
    g.hidden=(q||show)&&!n;any||=!g.hidden});
  $('none').hidden=any;
}
if($('q')){$('q').oninput=$('show').onchange=filter;$('jump').onchange=e=>{const g=$(e.target.value);if(g){$('q').value=$('show').value='';filter();g.scrollIntoView({behavior:'smooth'})}e.target.value=''}}
// عالموبايل القائمة بالعرض: منبيّن الصفحة المفتوحة
document.querySelector('.links .on')?.scrollIntoView({block:'nearest',inline:'center'});
// المبالغ: فواصل الآلاف بتنحط لحالها، حتى ما يضيع صفر بالليرة
document.addEventListener('change',e=>{if(!e.target.matches('[data-money]'))return;const m=e.target.value.replace(/[,\s]/g,'').match(/^(\d+)(\.\d+)?$/);if(m&&/^\d+(\.\d+)?$|^\d{1,3}(,\d{3})+(\.\d+)?$/.test(e.target.value.trim()))e.target.value=m[1].replace(/\B(?=(\d{3})+$)/g,',')+(m[2]||'')});
document.querySelector('[data-print]')?.addEventListener('click',()=>print());
// طلب جديد: اسم الزبون ورقمه بيبينوا بس إذا زبون جديد
const who=document.querySelector('[data-new-customer]');
if(who){const box=$('new-customer');(who.onchange=()=>{box.hidden=!!who.value;box.querySelector('[name=name]').required=!who.value})()}
// تاريخ الدفعة بيلحق تاريخ الطلب، إلا إذا تغيّر لحاله
document.querySelectorAll('[name=paid_on]').forEach(p=>{const o=p.form.elements.ordered_on;let last=o.value;o.addEventListener('change',()=>{if(p.value===last)p.value=o.value;last=o.value})});
// الدفع بالعملتين والباقي للزبون. الحساب الأكيد بالسيرفر (Till.php)
document.querySelectorAll('[data-calc]').forEach(box=>{
  const form=box.closest('form'),f=form.elements,fixed=box.dataset.due&&JSON.parse(box.dataset.due),rate=+box.dataset.rate,q=s=>box.querySelector(s),out=q('[data-result]'),back=q('[data-back]'),worth=form.querySelector('[data-worth]');
  const num=n=>+(f[n]?.value||'').replace(/[٠-٩]/g,d=>'٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/٫/g,'.').replace(/[,٬\s]/g,'')||0;
  const round=(n,usd)=>usd?Math.round(n*100)/100:Math.round(n),text=(n,usd)=>round(n,usd).toLocaleString('en-US',usd&&n%1?{minimumFractionDigits:2,maximumFractionDigits:2}:{});
  const both=v=>`<bdi dir="ltr">$${text(v.usd,1)}</bdi> أي <bdi dir="ltr">${text(v.lbp)} ل.ل</bdi>`,put=(n,v,usd)=>f[n].value=v>0?text(v,usd):'';
  let mine=!!(num('back_usd')||num('back_lbp')); // الباقي انكتب باليد؟
  const draw=e=>{
    const pay=!f.kind||f.kind.value==='payment',due=fixed?0:num('amount'),usd=!fixed&&f.currency.value==='usd';
    const price=fixed||{usd:usd?due:round(due/rate,1),lbp:usd?round(due*rate):due},paid={usd:num('paid_usd'),lbp:num('paid_lbp')},any=!!(paid.usd||paid.lbp),known=!!fixed||!!due;
    if(worth){worth.hidden=!due;worth.innerHTML='قيمة الطلب: '+both(price)}
    const left={usd:round(paid.usd+round(paid.lbp/rate,1)-price.usd,1),lbp:round(paid.lbp+round(paid.usd*rate)-price.lbp)},over=pay&&any&&known&&left.usd>=.01&&left.lbp>=1;
    out.hidden=!pay||!any||!known;out.classList.toggle('over',over);
    out.innerHTML=over?'الباقي للزبون: '+both(left):left.usd>-.01||left.lbp>-1?'المبلغ مدفوع بالكامل.':'الباقي على الزبون: '+both({usd:-left.usd,lbp:-left.lbp});
    back.hidden=!over;
    if(!over){mine=false;f.back_usd.value=f.back_lbp.value='';return}
    const name=e?.target.name;
    if(name==='back_usd'){mine=true;put('back_lbp',left.lbp-num('back_usd')*rate)}
    else if(name==='back_lbp'){mine=true;put('back_usd',round(left.usd-num('back_lbp')/rate,1),1)}
    else if(!mine||['paid_usd','paid_lbp','amount','currency','kind'].includes(name)){mine=false;const whole=paid.usd?Math.floor(left.usd):0;put('back_usd',whole,1);put('back_lbp',left.lbp-whole*rate)}
  };
  form.addEventListener('input',draw);draw();
});
