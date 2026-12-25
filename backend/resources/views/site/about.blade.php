<!doctype html><html lang="en" dir="ltr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>About us | Wish in Layers</title><meta name="theme-color" content="#6B8035"><link rel="icon" href="{{ asset('img/logo.png') }}">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700&family=El+Messiri:wght@500;700&family=Figtree:wght@500;700&family=Gloock&family=Sacramento&display=swap">
<link rel="stylesheet" href="{{ asset('assets/about.css') }}?v={{ filemtime(public_path('assets/about.css')) }}"></head><body>
<header><a class="n" id="home" href="{{ route('home') }}" dir="ltr">Wish in Layers</a><div><a id="back" href="{{ route('home') }}" data-k="back"></a><div class="lang" id="lang" role="group" aria-label="Language"><button type="button" data-l="ar" lang="ar" aria-label="العربية">ع</button><button type="button" data-l="en" lang="en" aria-label="English">EN</button><button type="button" data-l="fr" lang="fr" aria-label="Français">FR</button></div></div></header>
<main>
<h1 data-k="title"></h1>
<p class="lead" data-k="lead"></p>
<section class="pink"><h2 data-k="title1"></h2><p data-k="text1"></p></section>
<section><h2 data-k="title2"></h2><ul id="list"></ul></section>
<section class="how" id="kitchen"><h2 data-k="kitchen"></h2><ol id="steps"></ol></section>
<a class="btn" href="https://wa.me/{{ $about['whatsapp'] }}" target="_blank" rel="noopener" data-k="wa"></a>
</main>
<script>
const T={{ Js::from($about['text']) }},STEPS={{ Js::from($about['steps']) }},HOME={{ Js::from(route('home')) }};
const $=i=>document.getElementById(i),t=o=>(o&&(o[L]||(L==='ar'?o.ar||o.en:o.en||o.ar)))||'';
let L=new URLSearchParams(location.search).get('l');if(!['ar','en','fr'].includes(L))L='en';
function draw(){
  const h=document.documentElement;h.lang=L;h.dir=L==='ar'?'rtl':'ltr';
  document.querySelectorAll('[data-k]').forEach(e=>e.textContent=t(T[e.dataset.k]));
  $('list').replaceChildren(...(T.list||[]).map(x=>{const l=document.createElement('li');l.textContent=t(x);return l}));
  document.querySelectorAll('#lang button').forEach(b=>b.setAttribute('aria-pressed',b.dataset.l===L));
  $('steps').replaceChildren(...STEPS.map(x=>{const l=document.createElement('li'),b=document.createElement('b'),p=document.createElement('span');b.textContent=t(x.title);p.textContent=t(x.text);l.append(b,p);return l}));
  $('back').href=$('home').href=HOME+'?l='+L;
}
document.querySelectorAll('#lang button').forEach(b=>b.onclick=()=>{L=b.dataset.l;history.replaceState(null,'','?l='+L);draw()});draw();if(location.hash==='#kitchen')$('kitchen').scrollIntoView();
</script></body></html>
