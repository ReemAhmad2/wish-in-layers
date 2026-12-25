<!doctype html><html lang="en" dir="ltr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>About us | Wish in Layers</title><meta name="theme-color" content="#6B8035"><link rel="icon" href="{{ asset('img/logo.png') }}">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700&family=El+Messiri:wght@400;700&family=Figtree:wght@500;700&family=Gloock&family=Sacramento&display=swap">
<link rel="stylesheet" href="{{ asset('assets/about.css') }}?v={{ filemtime(public_path('assets/about.css')) }}"></head><body>
<header><a class="n" id="home" href="{{ route('home') }}" dir="ltr">Wish in Layers</a><div><a id="back" href="{{ route('home') }}" data-k="back"></a><button id="lang" type="button"></button></div></header>
<div class="top"><img src="{{ asset('img/logo.png') }}" alt="Wish in Layers"><h1 data-k="title"></h1></div>
<main>
<p class="lead" data-k="lead"></p>
<div class="team" id="team" hidden><h2 data-k="teamT"></h2><p data-k="teamP"></p><div class="ppl" id="ppl"></div></div>
<section class="pink"><h2 data-k="title1"></h2><p data-k="text1"></p></section>
<section><h2 data-k="title2"></h2><ul id="list"></ul></section>
<a class="btn" href="https://wa.me/{{ $about['whatsapp'] }}" target="_blank" rel="noopener" data-k="wa"></a>
</main>
<script>
const T={{ Js::from($about['text']) }},TEAM={{ Js::from($about['team']) }},HOME={{ Js::from(route('home')) }};
const $=i=>document.getElementById(i),t=o=>(o&&(en?o.en||o.ar:o.ar||o.en))||'';
let en=/[?&]l=ar/.test(location.search)?0:1;
function draw(){
  const h=document.documentElement;h.lang=en?'en':'ar';h.dir=en?'ltr':'rtl';
  document.querySelectorAll('[data-k]').forEach(e=>e.textContent=t(T[e.dataset.k]));
  $('list').replaceChildren(...(T.list||[]).map(x=>{const l=document.createElement('li');l.textContent=t(x);return l}));
  $('team').hidden=!TEAM.length;
  $('ppl').replaceChildren(...TEAM.map(m=>{
    const el=(n,c,x)=>{const e=document.createElement(n);if(c)e.className=c;if(x)e.textContent=x;return e},a=el('article','who'),f=el('div','pic'+(m.cutout?' cut':''));
    f.style.setProperty('--c',m.color);f.append(el('span','layers'));
    if(m.image){const i=el('img');i.src=m.image;i.alt=t(m.name);i.loading='lazy';f.append(i)}
    a.append(f,el('h3','',t(m.name)),el('b','',t(m.role)));if(t(m.bio))a.append(el('p','',t(m.bio)));return a}));
  $('lang').textContent=en?'العربية':'English';
  $('back').href=$('home').href=HOME+(en?'':'?l=ar');
}
$('lang').onclick=()=>{en=1-en;draw()};draw();
</script></body></html>
