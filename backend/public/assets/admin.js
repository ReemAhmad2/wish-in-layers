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
document.querySelector('.side nav .on')?.scrollIntoView({block:'nearest',inline:'center'});
// المبالغ: فواصل الآلاف بتنحط لحالها، حتى ما يضيع صفر بالليرة
document.addEventListener('change',e=>{if(!e.target.matches('[data-money]'))return;const m=e.target.value.replace(/[,\s]/g,'').match(/^(\d+)(\.\d+)?$/);if(m&&/^\d+(\.\d+)?$|^\d{1,3}(,\d{3})+(\.\d+)?$/.test(e.target.value.trim()))e.target.value=m[1].replace(/\B(?=(\d{3})+$)/g,',')+(m[2]||'')});
document.querySelector('[data-print]')?.addEventListener('click',()=>print());
// طلب جديد: اسم الزبون ورقمه بيبينوا بس إذا زبون جديد
const who=document.querySelector('[data-new-customer]');
if(who){const box=$('new-customer');(who.onchange=()=>{box.hidden=!!who.value;box.querySelector('[name=name]').required=!who.value})()}
// تاريخ الدفعة بيلحق تاريخ الطلب، إلا إذا تغيّر لحاله
document.querySelectorAll('[name=paid_on]').forEach(p=>{const o=p.form.elements.ordered_on;let last=o.value;o.addEventListener('change',()=>{if(p.value===last)p.value=o.value;last=o.value})});
// الدفع بالعملتين: منفرجي قديش بيسوى المجموع بعملة الدين. الحساب الأكيد بالسيرفر
document.querySelectorAll('[data-mixed]').forEach(box=>{
  const f=box.closest('form').elements,out=box.querySelector('[data-equals]');
  const num=n=>+(f[n]?.value||'').replace(/[٠-٩]/g,d=>'٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[,٬\s]/g,'')||0,fmt=n=>n.toLocaleString('en-US',{maximumFractionDigits:2});
  const draw=()=>{
    const kind=f.kind?.value||f.type?.value;box.hidden=box.disabled=!!kind&&!['payment','refund_cash','refund'].includes(kind)||!!f.reduces_debt?.checked;
    const order=box.dataset.mixed==='order',cur=order?f.currency.value:box.dataset.mixed,usd=cur==='usd';
    const same=order?num('paid_'+cur):num('amount'),other=order?num(usd?'paid_lbp':'paid_usd'):num('other_amount'),rate=num('rate');
    if(!other||!rate)return out.textContent='';
    const total=same+(usd?Math.round(other/rate*100)/100:Math.round(other*rate));
    out.textContent='المجموع: '+(usd?fmt(total)+' دولار':fmt(total)+' ليرة');
  };
  box.closest('form').addEventListener('input',draw);box.closest('form').addEventListener('change',draw);draw();
});
