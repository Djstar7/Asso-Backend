<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Télécharger l'application ASSO</title>
<meta name="description" content="Vends et achète au Cameroun et partout ailleurs dans le monde. Crée ton compte ASSO gratuitement sur Google Play ou l'App Store.">
<link rel="canonical" href="{{ $pageUrl }}">
<link rel="icon" href="{{ asset('favicon.ico') }}">
<meta name="theme-color" content="#f57a38">
<meta property="og:site_name" content="ASSO">
<meta property="og:type" content="website">
<meta property="og:title" content="Rejoins-moi sur ASSO">
<meta property="og:description" content="Vends et achète au Cameroun et partout ailleurs dans le monde. Crée ton compte gratuitement.">
<meta property="og:url" content="{{ $pageUrl }}">
<meta property="og:image" content="{{ asset('landing/bann2.webp') }}">
<meta name="twitter:card" content="summary_large_image">
@if($platform === 'ios' && $iosAppId)
<meta name="apple-itunes-app" content="app-id={{ $iosAppId }}">
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap">
<style>
@verbatim
/* Layout : bandeau orange plein cadre avec téléphones en éventail qui débordent sur la page, puis sections larges alternant photo réelle et écrans réels de l'app. */
:root{
  /* Jetons repris de l'application (AppBrandColors, AppDesign) */
  --orange:#fc9141;      /* AppBrandColors.primary */
  --ember:#9a4108;       /* AppBrandColors.text : liens et libellés orange sur fond clair */
  --hover:#f7832c;       /* AppBrandColors.hover */
  --on-orange:#1a1a18;   /* neutral900 : texte posé sur l'orange */
  --on-accent:#ffffff;   /* texte des boutons orange, comme dans l'app */
  --bg:#f2f2f0;          /* neutral50 : fond des écrans */
  --surface:#eaeae7;     /* neutral100 : bande alternée */
  --panel:#ffffff;       /* cartes */
  --ink:#1a1a18;         /* neutral900 */
  --muted:#5f5f5a;       /* neutral600 */
  --line:#e6e6e3;        /* neutral200 */
  --chip:#fff2e8;        /* AppBrandColors.subtle */
  --chip-line:#ffd3b2;   /* AppBrandColors.border */
  --dark:#1b1b1a;        /* neutralDark800 : bande des liens */
  --on-dark:#f2f2f0;
  --on-dark-muted:#a8a8a3;
  --ok:#1f7a4d;          /* AppDesign.success */
  --shadow:26,26,24;
  /* Police système, comme l'application : SF Pro sur iPhone et Mac, Roboto sur Android et ailleurs */
  --display:-apple-system,"SF Pro Display","SF Pro Text",Roboto,"Segoe UI",system-ui,sans-serif;
  --body:-apple-system,"SF Pro Text",Roboto,"Segoe UI",system-ui,sans-serif;
  --mono:ui-monospace,"SFMono-Regular","Roboto Mono",Menlo,Consolas,monospace;
  /* Rayons de l'application : radiusMd 14, radiusLg 18, radiusXl 24 */
  --r-md:14px;--r-lg:18px;--r-xl:24px;
  --wrap:1180px;
}
@media (prefers-color-scheme:dark){:root:not([data-theme="light"]){
  --ember:#fc9141;--on-orange:#1a1a18;--bg:#121211;--surface:#1b1b1a;--panel:#242423;--ink:#f2f2f0;--muted:#a8a8a3;
  --line:#32322f;--chip:#32322f;--chip-line:#474743;--dark:#0c0c0b;--on-dark:#f2f2f0;--on-dark-muted:#a8a8a3;--ok:#4cc483;color-scheme:dark}}
:root[data-theme="dark"]{
  --ember:#fc9141;--on-orange:#1a1a18;--bg:#121211;--surface:#1b1b1a;--panel:#242423;--ink:#f2f2f0;--muted:#a8a8a3;
  --line:#32322f;--chip:#32322f;--chip-line:#474743;--dark:#0c0c0b;--on-dark:#f2f2f0;--on-dark-muted:#a8a8a3;--ok:#4cc483;color-scheme:dark}

*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:var(--body);font-size:17px;line-height:1.55;-webkit-font-smoothing:antialiased;overflow-x:hidden}
img{max-width:100%;display:block}
a{color:inherit}
h1,h2,h3{font-family:var(--display);margin:0;text-wrap:balance;letter-spacing:-.01em}
p{margin:0}
.wrap{max-width:var(--wrap);margin:0 auto;padding-left:max(20px,env(safe-area-inset-left,0px));padding-right:max(20px,env(safe-area-inset-right,0px))}
.eyebrow{font-size:.78rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--ember)}
:focus-visible{outline:3px solid var(--ember);outline-offset:3px;border-radius:8px}

/* ---------- Hero ---------- */
.hero{background:var(--orange);color:var(--on-orange);margin-top:calc(-1 * env(safe-area-inset-top,0px));padding-top:calc(env(safe-area-inset-top,0px) + 18px);position:relative;overflow:hidden}
.topbar{display:flex;align-items:center;justify-content:space-between;gap:16px}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none;font-family:var(--display);font-weight:700;font-size:1.35rem;letter-spacing:-.02em}
.brand img{width:38px;height:auto;background:#fff;border-radius:12px;padding:4px}
.topbar .mini{font-weight:700;font-size:.92rem;text-decoration:none;padding:10px 16px;border-radius:999px;background:var(--on-orange);color:#fff}
.hero-grid{display:grid;grid-template-columns:1.05fr .95fr;gap:40px;align-items:center;padding-block:56px 72px;position:relative;z-index:1}
.hero h1{font-size:clamp(2.4rem,5.2vw,4.2rem);line-height:1.04;font-weight:900;letter-spacing:-.02em}
.hero h1 em{font-style:normal}
.hero .lead{margin-top:22px;font-size:1.15rem;max-width:34ch;font-weight:500}
.stores{display:flex;flex-wrap:wrap;gap:12px;margin-top:30px}
.store{display:flex;align-items:center;gap:12px;min-width:200px;padding:12px 20px 12px 16px;border-radius:var(--r-md);background:var(--on-orange);color:#fff;text-decoration:none;border:2px solid var(--on-orange);transition:transform .2s ease,box-shadow .2s ease}
.store svg{width:28px;height:28px;flex:none}
.store small{display:block;font-size:.72rem;font-weight:600;opacity:.8;letter-spacing:.02em}
.store strong{display:block;font-family:var(--display);font-size:1.2rem;line-height:1.1;font-weight:700}
.store.alt{background:transparent;color:var(--on-orange)}
.store.mine{box-shadow:0 0 0 4px #fff}
@media (any-pointer:fine){.store:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(var(--shadow),.25)}}
.open-app{margin-top:16px;font-size:.95rem;font-weight:600}
.open-app a{font-weight:700}
.trust{display:flex;flex-wrap:wrap;gap:8px 18px;margin-top:26px;font-size:.9rem;font-weight:600}
.trust span{display:flex;align-items:center;gap:6px}
.trust svg{width:18px;height:18px}

/* Téléphones */
.phones{position:relative;height:560px}
.phone{position:absolute;width:236px;aspect-ratio:390/844;border-radius:38px;background:#1a1a18;padding:9px;box-shadow:0 30px 60px rgba(var(--shadow),.35),0 0 0 1px rgba(255,255,255,.08) inset}
.phone::before{content:"";position:absolute;top:16px;left:50%;width:70px;height:18px;margin-left:-35px;border-radius:12px;background:#1a1a18;z-index:2}
.phone img{width:100%;height:100%;object-fit:cover;object-position:top;border-radius:30px;background:#fff}
.phone.p1{left:2%;top:70px;transform:rotate(-8deg)}
.phone.p2{left:50%;margin-left:-118px;top:0;z-index:3}
.phone.p3{right:2%;top:70px;transform:rotate(8deg)}
.phones .bubble{position:absolute;z-index:4;background:var(--panel);color:var(--ink);border-radius:var(--r-md);padding:12px 14px;font-size:.85rem;font-weight:600;box-shadow:0 14px 30px rgba(var(--shadow),.22);display:flex;gap:10px;align-items:center}
.bubble b{font-family:var(--display);font-size:1.05rem;color:var(--ember)}
.bubble .dot{width:10px;height:10px;border-radius:50%;background:var(--ok);flex:none}
.bubble.b1{left:-4%;bottom:70px}
.bubble.b2{right:-2%;top:20px}
@media (prefers-reduced-motion:no-preference){
  .phone.p2{animation:rise 1s cubic-bezier(.2,.8,.2,1) both}
  .phone.p1{animation:fanL 1.1s .15s cubic-bezier(.2,.8,.2,1) both}
  .phone.p3{animation:fanR 1.1s .15s cubic-bezier(.2,.8,.2,1) both}
  .bubble{animation:pop .6s .9s both}
}
@keyframes rise{from{transform:translateY(40px)}to{transform:none}}
@keyframes fanL{from{transform:rotate(0) translateX(80px)}to{transform:rotate(-8deg)}}
@keyframes fanR{from{transform:rotate(0) translateX(-80px)}to{transform:rotate(8deg)}}
@keyframes pop{from{transform:scale(.85)}to{transform:none}}

/* ---------- Ruban catégories ---------- */
.ribbon{overflow:hidden;border-block:1px solid var(--line);background:var(--bg)}
.ribbon-track{display:flex;gap:0;width:max-content;padding-block:16px}
.ribbon span{font-family:var(--display);font-weight:700;font-size:1.25rem;white-space:nowrap;padding-inline:22px;display:flex;align-items:center;gap:22px}
.ribbon span::after{content:"";width:8px;height:8px;border-radius:50%;background:var(--orange)}
@media (prefers-reduced-motion:no-preference){.ribbon-track{animation:slide 40s linear infinite}}
@keyframes slide{to{transform:translateX(-50%)}}

/* ---------- Sections ---------- */
section.block{padding-block:88px}
.head{display:grid;gap:14px;max-width:720px;margin-bottom:44px}
.head h2{font-size:clamp(2rem,4vw,3.1rem);line-height:1.02;font-weight:700}
.head p{color:var(--muted);font-size:1.08rem;max-width:58ch}

/* Services */
.bento{display:grid;grid-template-columns:repeat(12,1fr);gap:16px}
.svc{grid-column:span 4;background:var(--panel);border:1px solid var(--line);border-radius:var(--r-xl);padding:26px;display:flex;flex-direction:column;gap:12px;min-width:0;position:relative;overflow:hidden}
.svc h3{font-size:1.4rem;font-weight:700}
.svc p{color:var(--muted);font-size:.98rem}
.svc .ic{width:48px;height:48px;border-radius:var(--r-md);background:var(--chip);border:1px solid var(--chip-line);color:var(--ember);display:grid;place-items:center}
.svc .ic svg{width:26px;height:26px}
.svc .tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:auto;padding-top:6px}
.svc .tags i{font-style:normal;font-size:.78rem;font-weight:600;padding:5px 10px;border-radius:999px;background:var(--panel);border:1px solid var(--line)}
.svc.wide{grid-column:span 8}
.svc.photo{padding:0;display:grid;grid-template-columns:1fr 1fr}
.svc.photo .txt{padding:28px;display:flex;flex-direction:column;gap:12px;min-width:0}
.svc.photo img{width:100%;height:100%;object-fit:cover;min-height:280px}
.svc.hot{background:var(--orange);border-color:var(--orange);color:var(--on-orange)}
.svc.hot p{color:var(--on-orange)}
.svc.hot .ic{background:rgba(255,255,255,.35);color:var(--on-orange)}
.svc.hot .tags i{background:rgba(255,255,255,.3);border-color:transparent}
.badge{position:absolute;top:22px;right:22px;font-size:.7rem;font-weight:700;letter-spacing:.12em;padding:5px 10px;border-radius:999px;background:var(--on-orange);color:#fff}

/* Création de compte */
.signup-grid{display:grid;grid-template-columns:.8fr 1.2fr;gap:56px;align-items:center}
.signup .stage{min-height:560px}
.howto{list-style:none;margin:0;padding:0;display:grid;gap:14px;counter-reset:h}
.howto li{display:grid;grid-template-columns:52px 1fr;gap:16px;padding:20px;border-radius:var(--r-lg);background:var(--surface);border:1px solid var(--line)}
.howto li::before{counter-increment:h;content:counter(h);width:52px;height:52px;border-radius:var(--r-md);display:grid;place-items:center;font-family:var(--display);font-weight:700;font-size:1.4rem;background:var(--orange);color:var(--on-orange)}
.howto h3{font-size:1.2rem;font-weight:700}
.howto p{color:var(--muted);font-size:.96rem;margin-top:4px}
.howto .k{font-weight:700;color:var(--ink)}
.howto .mini-stores{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.howto .mini-stores a{font-weight:700;font-size:.88rem;color:var(--ember);text-decoration:none;padding:7px 12px;border-radius:999px;border:1.5px solid var(--ember)}

/* Parcours d'achat */
.journey{background:var(--surface);border-block:1px solid var(--line)}
.journey-grid{display:grid;grid-template-columns:1fr 1fr;gap:56px;align-items:center}
.steps{list-style:none;margin:0;padding:0;display:grid;gap:10px;counter-reset:s}
.step{display:grid;grid-template-columns:52px 1fr;gap:16px;padding:18px;border-radius:var(--r-lg);cursor:pointer;border:1px solid transparent;transition:background .2s,border-color .2s}
.step::before{counter-increment:s;content:counter(s);width:52px;height:52px;border-radius:var(--r-md);display:grid;place-items:center;font-family:var(--display);font-weight:700;font-size:1.4rem;background:var(--panel);border:1px solid var(--line);color:var(--muted)}
.step h3{font-size:1.2rem;font-weight:700}
.step p{color:var(--muted);font-size:.96rem;margin-top:4px}
.step[aria-current="true"]{background:var(--panel);border-color:var(--line);box-shadow:0 12px 30px rgba(var(--shadow),.07)}
.step[aria-current="true"]::before{background:var(--orange);border-color:var(--orange);color:var(--on-orange)}
.pay-logos{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap}
.pay-logos img{height:28px;width:auto;background:#fff;border-radius:6px;padding:3px 6px;border:1px solid var(--line)}
.stage{display:grid;place-items:center;position:relative;min-height:600px}
.stage .glow{position:absolute;width:420px;max-width:100%;aspect-ratio:1;border-radius:50%;background:radial-gradient(circle,var(--chip),transparent 70%)}
.stage .phone{position:relative;width:270px;left:auto;top:auto;transform:none;animation:none}
.stage .phone img{transition:opacity .35s ease}

/* Vendeurs */
.sell{display:grid;grid-template-columns:1.1fr .9fr;gap:56px;align-items:center}
.sell-visual{position:relative;min-width:0}
.sell-visual .photo{border-radius:var(--r-xl);width:100%;aspect-ratio:4/3.4;object-fit:cover}
.sell-visual .card{position:absolute;right:-18px;bottom:-34px;width:min(330px,78%);border-radius:var(--r-lg);overflow:hidden;box-shadow:0 24px 50px rgba(var(--shadow),.25);border:1px solid var(--line);background:#fff}
.ticks{list-style:none;padding:0;margin:26px 0 0;display:grid;gap:14px}
.ticks li{display:grid;grid-template-columns:28px 1fr;gap:12px;align-items:start}
.ticks svg{width:28px;height:28px;color:var(--ember)}
.ticks b{display:block}
.ticks span{color:var(--muted);font-size:.95rem}

/* ---------- Liens à partager ---------- */
.links{background:var(--dark);color:var(--on-dark)}
.links .head p{color:var(--on-dark-muted)}
.links .eyebrow{color:var(--orange)}
.links-grid{display:grid;grid-template-columns:1fr 1.15fr;gap:20px}
.tool{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:var(--r-xl);padding:28px;display:flex;flex-direction:column;gap:18px;min-width:0}
.tool h3{font-size:1.45rem;font-weight:700}
.tool > p{color:var(--on-dark-muted);font-size:.97rem}
.field{display:flex;gap:8px;align-items:stretch;flex-wrap:wrap}
.url{flex:1 1 220px;min-width:0;font-family:var(--mono);font-size:.9rem;color:var(--on-dark);background:rgba(0,0,0,.35);border:1px solid rgba(255,255,255,.14);border-radius:var(--r-md);padding:14px 16px;overflow-wrap:anywhere;user-select:all}
.url .ph{color:var(--on-dark-muted)}
.url .hl{color:var(--orange)}
.btn{font:inherit;font-weight:700;font-size:.95rem;border:0;border-radius:var(--r-md);padding:13px 18px;cursor:pointer;background:var(--orange);color:var(--on-accent);display:inline-flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;transition:transform .15s ease,opacity .2s}
.btn svg{width:18px;height:18px}
.btn:active{transform:scale(.97)}
.btn[aria-disabled="true"]{opacity:.35;pointer-events:none}
.btn.ghost{background:transparent;color:var(--on-dark);border:1px solid rgba(255,255,255,.22)}
.nets{display:grid;grid-template-columns:repeat(auto-fill,minmax(118px,1fr));gap:8px}
.net{display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:12px;border:1px solid rgba(255,255,255,.14);text-decoration:none;font-weight:600;font-size:.92rem;color:var(--on-dark);transition:background .2s,border-color .2s}
.net i{width:10px;height:10px;border-radius:50%;flex:none}
.net[aria-disabled="true"]{opacity:.35;pointer-events:none}
@media (any-pointer:fine){.net:hover{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.3)}}
.seg{display:inline-flex;padding:4px;border-radius:var(--r-md);background:rgba(0,0,0,.35);border:1px solid rgba(255,255,255,.12);align-self:flex-start}
.seg button{font:inherit;font-weight:700;font-size:.92rem;border:0;background:transparent;color:var(--on-dark-muted);padding:9px 16px;border-radius:10px;cursor:pointer}
.seg button[aria-pressed="true"]{background:var(--orange);color:var(--on-accent)}
.input{width:100%;font:inherit;font-size:1rem;color:var(--on-dark);background:rgba(0,0,0,.35);border:1px solid rgba(255,255,255,.18);border-radius:var(--r-md);padding:14px 16px}
.input::placeholder{color:var(--on-dark-muted)}
.input:focus{outline:none;border-color:var(--orange)}
label.lbl{font-size:.85rem;font-weight:700;color:var(--on-dark-muted);display:block;margin-bottom:8px}
.msg{font-size:.88rem;min-height:1.3em;color:var(--on-dark-muted)}
.msg.err{color:#ffb38a}
.flow{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:4px}
.flow div{border-radius:var(--r-md);padding:14px;background:rgba(255,255,255,.05);font-size:.85rem;color:var(--on-dark-muted)}
.flow b{display:block;color:var(--on-dark);font-size:.92rem;margin-bottom:4px}
.toast{position:fixed;left:50%;bottom:calc(24px + env(safe-area-inset-bottom,0px));transform:translate(-50%,20px);opacity:0;background:var(--ink);color:var(--bg);font-weight:700;padding:12px 20px;border-radius:999px;transition:all .25s ease;z-index:20;pointer-events:none}
.toast.on{opacity:1;transform:translate(-50%,0)}

/* ---------- Fin ---------- */
.final{padding-block:90px 70px;text-align:center}
.final .box{background:var(--orange);color:var(--on-orange);border-radius:var(--r-xl);padding:64px 24px;display:grid;justify-items:center;gap:18px;position:relative;overflow:hidden}
.final .box img.logo{width:96px;background:#fff;border-radius:var(--r-xl);padding:10px}
.final h2{font-size:clamp(2rem,4.4vw,3.4rem);font-weight:700;line-height:1}
.final p{max-width:46ch;font-weight:500}
.final .stores{justify-content:center;margin-top:8px}
footer{padding-block:28px 40px;color:var(--muted);font-size:.88rem;display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px}

/* ---------- Responsive ---------- */
@media (max-width:960px){
  .signup-grid{grid-template-columns:1fr}
  .signup .stage{order:2;min-height:auto}
  .hero-grid,.journey-grid,.sell,.links-grid{grid-template-columns:1fr}
  .phones{height:470px;max-width:520px;margin:0 auto;width:100%}
  .phone{width:200px}
  .phone.p2{margin-left:-100px}
  .svc,.svc.wide{grid-column:span 6}
  .svc.photo{grid-column:span 12}
  .stage{min-height:auto;padding-block:10px}
  .sell-visual{margin-bottom:40px}
}
@media (max-width:620px){
  body{font-size:16px}
  .hero-grid{padding-block:36px 30px;gap:24px}
  .phones{height:380px}
  .phone{width:160px;border-radius:30px;padding:7px}
  .phone img{border-radius:var(--r-xl)}
  .phone::before{width:50px;margin-left:-25px;height:14px;top:12px}
  .phone.p2{margin-left:-80px}
  .phone.p1{left:-2%;top:56px}.phone.p3{right:-2%;top:56px}
  .bubble.b1{left:0;bottom:30px}.bubble.b2{right:0;top:0}
  .svc,.svc.wide{grid-column:span 12}
  .svc.photo{grid-template-columns:1fr}
  .svc.photo img{min-height:200px;max-height:240px}
  section.block{padding-block:64px}
  .store{flex:1 1 100%}
  .flow{grid-template-columns:1fr}
  .sell-visual .card{right:8px;bottom:-30px}
  .stage .phone{width:230px}
}
@endverbatim
</style>
</head>
<body>


<header class="hero">
  <div class="wrap">
    <div class="topbar">
      <a class="brand" href="#top" id="top"><img src="{{ asset('landing/logo.webp') }}" alt="" width="38" height="52">ASSO</a>
      <a class="mini" href="#compte">Créer mon compte</a>
    </div>
    <div class="hero-grid">
      <div>
        <h1>Vends et achète au Cameroun <em>et partout dans le monde.</em></h1>
        <p class="lead">Mode, immobilier, voitures, électronique, agriculture, élevage et bien plus. Téléchargez l'application et créez votre compte gratuitement en une minute.</p>
        <div class="stores" id="telecharger">
          <a class="store" id="android" href="{{ $androidStoreUrl }}" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 3.2v17.6c0 .5.5.8 1 .6l14.6-8.5c.5-.3.5-.9 0-1.2L6 3.2c-.5-.3-1 0-1 .5z"/></svg>
            <span><small>Télécharger sur</small><strong>Google Play</strong></span>
          </a>
          <a class="store alt" id="ios" href="{{ $iosStoreUrl }}" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10.5 18.5h3"/></svg>
            <span><small>Télécharger dans</small><strong>l’App Store</strong></span>
          </a>
        </div>
        @if($openAppUrl)
        <p class="open-app">Déjà installée ? <a href="{{ $openAppUrl }}">Ouvrir ASSO</a></p>
        @endif
        <div class="trust">
          <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>Boutiques vérifiées</span>
          <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/></svg>Paiement protégé</span>
          <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg>Livraison suivie</span>
        </div>
      </div>
      <div class="phones" aria-label="Écrans de l'application ASSO">
        <div class="phone p1"><img src="{{ asset('landing/s_pref.webp') }}" alt="Choix des centres d'intérêt : mode, électronique, alimentation, beauté" loading="eager"></div>
        <div class="phone p2"><img src="{{ asset('landing/s_chat.webp') }}" alt="Discussion avec une boutique avant la commande" loading="eager"></div>
        <div class="phone p3"><img src="{{ asset('landing/s_courier.webp') }}" alt="Suivi de la livraison par le livreur" loading="eager"></div>
        <div class="bubble b1"><span class="dot"></span><span>Commande #42<br><b>120 000 FCFA</b></span></div>
        <div class="bubble b2"><span>Livraison<br><b>4,2 km</b></span></div>
      </div>
    </div>
  </div>
</header>

<div class="ribbon" aria-hidden="true">
  <div class="ribbon-track">
    <span>Mode</span><span>Immobilier</span><span>Voitures</span><span>Électronique</span><span>Agriculture</span><span>Élevage</span><span>Alimentation</span><span>Beauté</span><span>Livres</span><span>Fabriqué au Cameroun</span>
    <span>Mode</span><span>Immobilier</span><span>Voitures</span><span>Électronique</span><span>Agriculture</span><span>Élevage</span><span>Alimentation</span><span>Beauté</span><span>Livres</span><span>Fabriqué au Cameroun</span>
  </div>
</div>

<main>
<section class="block signup" id="compte">
  <div class="wrap signup-grid">
    <div class="stage">
      <div class="glow"></div>
      <div class="phone"><img src="{{ asset('landing/s_register.webp') }}" alt="Écran « Créer votre compte » de l'application ASSO" loading="lazy"></div>
    </div>
    <div>
      <div class="head">
        <span class="eyebrow">Créer votre compte</span>
        <h2>Votre compte ASSO en trois étapes.</h2>
        <p>L'inscription est gratuite. Elle se fait dans l'application, sur Android comme sur iPhone.</p>
      </div>
      <ol class="howto">
        <li><div><h3>Téléchargez l'application</h3><p>Sur Google Play ou sur l'App Store, cherchez <span class="k">ASSO Market Place</span>.</p>
          <div class="mini-stores"><a href="{{ $androidStoreUrl }}" target="_blank" rel="noopener">Google Play</a><a href="{{ $iosStoreUrl }}" target="_blank" rel="noopener">App Store</a></div></div></li>
        <li><div><h3>Touchez « Créer mon compte »</h3><p>Saisissez votre adresse e-mail et un mot de passe d'au moins 6 caractères, ou continuez avec Google ou Apple.</p></div></li>
        <li><div><h3>Confirmez votre e-mail</h3><p>Entrez le code à 6 chiffres reçu par e-mail. Votre compte est prêt : achetez, vendez, envoyez vos colis.</p></div></li>
      </ol>
    </div>
  </div>
</section>

<section class="block journey" id="services">
  <div class="wrap">
    <div class="head">
      <span class="eyebrow">Nos services</span>
      <h2>Tout ce que vous cherchez, dans une seule application.</h2>
      <p>Acheter au détail ou en gros, envoyer un colis par un voyageur, trouver un logement : ASSO réunit vos achats et vos services du quotidien.</p>
    </div>
    <div class="bento">
      <article class="svc wide photo">
        <div class="txt">
          <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 9l1.5-5h13L20 9M4 9h16v11H4zM9 13h6"/></svg></div>
          <h3>La place de marché</h3>
          <p>Des milliers de produits de boutiques vérifiées. Discutez avec le vendeur, comparez, commandez en quelques gestes.</p>
          <div class="tags"><i>Mode</i><i>Électronique</i><i>Beauté</i><i>Alimentation</i><i>Fabriqué au Cameroun</i></div>
        </div>
        <img src="{{ asset('landing/bann2.webp') }}" alt="Client souriant avec ses sacs d'achats" loading="lazy">
      </article>
      <article class="svc hot">
        <span class="badge">NOUVEAU</span>
        <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2.5 19h19M3 14l5 1 9-8.5c1-1 2.6-.9 3 .2.3.7 0 1.5-.6 2L11 17l-6-1-2-2z"/></svg></div>
        <h3>Diaspo Exchange</h3>
        <p>Achetez ou vendez des kilos de bagage. Envoyez vos colis par un voyageur, en avion ou par bateau, avec une assurance.</p>
        <div class="tags"><i>Avion</i><i>Maritime</i><i>Colis assurés</i></div>
      </article>
      <article class="svc">
        <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18M5 21V8l7-5 7 5v13M10 21v-6h4v6"/></svg></div>
        <h3>Immobilier</h3>
        <p>Locations, maisons et terrains en vente, vérifiés par ASSO avant leur publication.</p>
        <div class="tags"><i>Location</i><i>Vente</i><i>Terrains</i></div>
      </article>
      <article class="svc">
        <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7l9-4 9 4-9 4-9-4zM3 12l9 4 9-4M3 17l9 4 9-4"/></svg></div>
        <h3>Grossiste</h3>
        <p>Achetez en gros avec des prix qui baissent selon la quantité. Payez un acompte, réglez le reste à la livraison.</p>
        <div class="tags"><i>Prix par palier</i><i>Acompte</i><i>Import</i></div>
      </article>
      <article class="svc">
        <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2zM4 5v16M8 7h7"/></svg></div>
        <h3>Bibliothèque</h3>
        <p>Romans, jeunesse, scolaire : trouvez votre prochain livre chez les libraires de l'application.</p>
        <div class="tags"><i>Romans</i><i>Jeunesse</i><i>Scolaire</i></div>
      </article>
      <article class="svc">
        <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg></div>
        <h3>Livraison suivie</h3>
        <p>Des livreurs partenaires, à domicile ou en agence. Suivez votre colis étape par étape jusqu'à votre porte.</p>
        <div class="tags"><i>Domicile</i><i>Agence</i><i>Suivi en direct</i></div>
      </article>
      <article class="svc">
        <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg></div>
        <h3>Paiement protégé</h3>
        <p>Votre argent n'est versé au vendeur qu'une fois la commande reçue et confirmée. Un souci ? Ouvrez une réclamation.</p>
        <div class="tags"><i>Orange Money</i><i>MTN MoMo</i><i>Carte</i><i>Wallet</i></div>
      </article>
    </div>
  </div>
</section>

<section class="block" id="achat">
  <div class="wrap journey-grid">
    <div>
      <div class="head">
        <span class="eyebrow">Comment acheter</span>
        <h2>De la vitrine à votre porte.</h2>
        <p>Une fois votre compte créé, voici comment se passe un achat. Touchez une étape pour voir l'écran.</p>
      </div>
      <ol class="steps" id="steps">
        <li class="step" aria-current="true" tabindex="0" data-shot="s_pref"><div><h3>Choisissez ce qui vous intéresse</h3><p>ASSO met en avant les produits qui vous parlent sur votre accueil.</p></div></li>
        <li class="step" tabindex="0" data-shot="s_chat"><div><h3>Discutez, commandez, payez</h3><p>Posez vos questions au vendeur, puis payez en Mobile Money ou par carte.</p>
          <div class="pay-logos"><img src="{{ asset('landing/orange-money.webp') }}" alt="Orange Money"><img src="{{ asset('landing/mtn-money.webp') }}" alt="MTN Mobile Money"><img src="{{ asset('landing/visa.webp') }}" alt="Visa"><img src="{{ asset('landing/mastercard.webp') }}" alt="Mastercard"></div></div></li>
        <li class="step" tabindex="0" data-shot="s_courier"><div><h3>Suivez la livraison</h3><p>Retrait chez la boutique, puis livraison chez vous. Vous voyez où en est votre colis.</p></div></li>
      </ol>
    </div>
    <div class="stage">
      <div class="glow"></div>
      <div class="phone"><img id="stageImg" src="{{ asset('landing/s_pref.webp') }}" alt="Écran de l'application ASSO"></div>
    </div>
  </div>
</section>

<section class="block" id="vendeurs">
  <div class="wrap sell">
    <div class="sell-visual">
      <img class="photo" src="{{ asset('landing/bann1.webp') }}" alt="Deux vendeuses préparent des colis devant leur ordinateur" loading="lazy">
      <img class="card" src="{{ asset('landing/s_orders.webp') }}" alt="Commande reçue par un vendeur, à valider ou annuler" loading="lazy">
    </div>
    <div>
      <div class="head" style="margin-bottom:0">
        <span class="eyebrow">Pour les vendeurs</span>
        <h2>Ouvrez votre boutique et vendez dès aujourd'hui.</h2>
        <p>Particulier, commerçant ou grossiste : ASSO vous donne une vitrine et des clients au Cameroun et dans la diaspora.</p>
      </div>
      <ul class="ticks">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg><div><b>Recevez et validez vos commandes</b><span>Une notification à chaque commande, la discussion avec le client à portée de main.</span></div></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg><div><b>Montrez vos produits en photo et en vidéo</b><span>Prix au détail, prix de gros par palier, livraison offerte si vous le souhaitez.</span></div></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg><div><b>Suivez vos visites et vos ventes</b><span>Les statistiques de votre boutique, jour après jour.</span></div></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg><div><b>Encaissez sur votre Wallet ASSO</b><span>Retirez ensuite vers votre compte Mobile Money ou bancaire.</span></div></li>
      </ul>
    </div>
  </div>
</section>

<section class="block links" id="partager">
  <div class="wrap">
    <div class="head">
      <span class="eyebrow">Partager</span>
      <h2>Invitez vos proches en un lien.</h2>
      <p>Copiez un lien et envoyez-le sur WhatsApp, Facebook, Instagram, TikTok, par SMS ou par e-mail. Avec l'application installée, le lien l'ouvre directement. Sinon, il mène au téléchargement.</p>
    </div>
    <div class="links-grid">
      <div class="tool">
        <h3>Inviter un proche sur ASSO</h3>
        <p>Le lien de cette page : la personne découvre ASSO, télécharge l'application et crée son compte.</p>
        <div class="field">
          <div class="url" id="pageUrl"></div>
          <button class="btn" type="button" id="copyPage"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2.5"/><path d="M16 8V6a2 2 0 00-2-2H6a2 2 0 00-2 2v8a2 2 0 002 2h2"/></svg>Copier</button>
        </div>
        <div class="nets" id="pageNets"></div>
        <button class="btn ghost" type="button" id="copyPageMsg">Copier le message complet</button>
        <p class="msg">Pour Instagram, TikTok, SMS ou e-mail : copiez le message, puis collez-le dans la conversation.</p>
      </div>

      <div class="tool">
        <h3>Envoyer un produit ou une boutique</h3>
        <div class="seg" role="group" aria-label="Type de lien">
          <button type="button" id="kindP" aria-pressed="true">Produit</button>
          <button type="button" id="kindB" aria-pressed="false">Boutique</button>
        </div>
        <div>
          <label class="lbl" for="target">Numéro ou lien copié depuis l'application</label>
          <input class="input" id="target" inputmode="url" autocomplete="off" spellcheck="false" placeholder="ex. 1284 ou {{ $shareBase }}/p/1284">
          <p class="msg" id="targetMsg">Le numéro se trouve à la fin du lien partagé par l'application.</p>
        </div>
        <div class="field">
          <div class="url" id="deepUrl"></div>
          <button class="btn" type="button" id="copyDeep" aria-disabled="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2.5"/><path d="M16 8V6a2 2 0 00-2-2H6a2 2 0 00-2 2v8a2 2 0 002 2h2"/></svg>Copier</button>
        </div>
        <div class="nets" id="deepNets"></div>
        <div class="flow">
          <div><b>Application installée</b>La fiche s'ouvre directement dans ASSO.</div>
          <div><b>Sans l'application</b>La vitrine montre la photo, le nom et le prix.</div>
          <div><b>Dans WhatsApp</b>L'aperçu du lien affiche le produit.</div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="final">
  <div class="wrap">
    <div class="box">
      <img class="logo" src="{{ asset('landing/logo.webp') }}" alt="ASSO" width="96" height="132">
      <h2>Le marché dans votre poche.</h2>
      <p>Téléchargez ASSO, créez votre compte gratuitement et commencez à acheter ou à vendre dès aujourd'hui.</p>
      <div class="stores">
        <a class="store" href="{{ $androidStoreUrl }}" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 3.2v17.6c0 .5.5.8 1 .6l14.6-8.5c.5-.3.5-.9 0-1.2L6 3.2c-.5-.3-1 0-1 .5z"/></svg>
          <span><small>Télécharger sur</small><strong>Google Play</strong></span>
        </a>
        <a class="store" href="{{ $iosStoreUrl }}" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10.5 18.5h3"/></svg>
          <span><small>Télécharger dans</small><strong>l’App Store</strong></span>
        </a>
      </div>
    </div>
  </div>
</section>
</main>

<div class="wrap"><footer><span>ASSO Market Place</span><span>Cameroun · Diaspora</span></footer></div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
(function(){
  var PAGE_URL = @json($pageUrl);
  /* Liens profonds de PublicShareController : /p/{id} et /b/{id}. */
  var SHARE_BASE = @json($shareBase);
  var PAGE_TEXT = "Rejoins-moi sur ASSO : télécharge l'application et crée ton compte gratuitement pour vendre et acheter au Cameroun et partout dans le monde.";
  var SHOTS = {
    s_pref: @json(asset('landing/s_pref.webp')),
    s_chat: @json(asset('landing/s_chat.webp')),
    s_courier: @json(asset('landing/s_courier.webp'))
  };

  var $ = function(id){return document.getElementById(id)};

  /* Plateforme : le magasin du téléphone passe en premier. */
  var ua = navigator.userAgent;
  var os = /android/i.test(ua) ? "android"
    : (/iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1)) ? "ios" : null;
  if (os) {
    var mine = $(os), other = $(os === "android" ? "ios" : "android");
    mine.classList.add("mine"); mine.classList.remove("alt"); other.classList.add("alt");
    mine.parentNode.insertBefore(mine, mine.parentNode.firstChild);
  }

  /* Parcours d'achat : l'étape choisie change l'écran. */
  var steps = document.querySelectorAll(".step"), img = $("stageImg");
  function pick(s){
    steps.forEach(function(x){x.setAttribute("aria-current", x === s ? "true" : "false")});
    img.style.opacity = 0;
    setTimeout(function(){ img.src = SHOTS[s.dataset.shot]; img.style.opacity = 1; }, 180);
  }
  steps.forEach(function(s){
    s.addEventListener("click", function(){pick(s)});
    s.addEventListener("keydown", function(e){ if (e.key === "Enter" || e.key === " ") { e.preventDefault(); pick(s); } });
  });

  /* Copie et partage */
  var toastTimer;
  function toast(t){ var el = $("toast"); el.textContent = t; el.classList.add("on"); clearTimeout(toastTimer); toastTimer = setTimeout(function(){el.classList.remove("on")}, 2200); }
  function selectEl(el){ var r = document.createRange(); r.selectNodeContents(el); var s = getSelection(); s.removeAllRanges(); s.addRange(r); }
  function copy(text, fallbackEl, done){
    function manual(){ if (fallbackEl) selectEl(fallbackEl); toast("Texte sélectionné : faites Copier"); }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function(){ toast(done || "Lien copié"); }, manual);
    } else manual();
  }
  var NETS = [
    ["WhatsApp", "#25d366", function(u,t){return "https://wa.me/?text=" + encodeURIComponent(t + " " + u)}],
    ["Facebook", "#1877f2", function(u){return "https://www.facebook.com/sharer/sharer.php?u=" + encodeURIComponent(u)}],
    ["Telegram", "#29a9eb", function(u,t){return "https://t.me/share/url?url=" + encodeURIComponent(u) + "&text=" + encodeURIComponent(t)}],
    ["X", "#9a9a9a", function(u,t){return "https://x.com/intent/post?text=" + encodeURIComponent(t) + "&url=" + encodeURIComponent(u)}],
    ["LinkedIn", "#0a66c2", function(u){return "https://www.linkedin.com/sharing/share-offsite/?url=" + encodeURIComponent(u)}]
  ];
  function renderNets(box, url, text){
    box.innerHTML = "";
    NETS.forEach(function(n){
      var a = document.createElement("a");
      a.className = "net"; a.target = "_blank"; a.rel = "noopener";
      a.innerHTML = '<i style="background:' + n[1] + '"></i>' + n[0];
      if (url) a.href = n[2](url, text); else { a.setAttribute("aria-disabled","true"); a.removeAttribute("href"); }
      box.appendChild(a);
    });
  }

  $("pageUrl").textContent = PAGE_URL;
  renderNets($("pageNets"), PAGE_URL, PAGE_TEXT);
  $("copyPage").addEventListener("click", function(){ copy(PAGE_URL, $("pageUrl")); });
  $("copyPageMsg").addEventListener("click", function(){ copy(PAGE_TEXT + " " + PAGE_URL, $("pageUrl"), "Message copié"); });

  /* Générateur de lien profond */
  var kind = "p", current = null;
  function parse(v){
    v = (v || "").trim();
    if (!v) return null;
    var m = v.match(/\/(p|b|produit)\/(\d{1,18})\b/i);
    if (m) return {kind: m[1].toLowerCase() === "b" ? "b" : "p", id: m[2].replace(/^0+/, "")};
    if (/^#?\d{1,18}$/.test(v)) return {kind: kind, id: v.replace(/^#?0*/, "")};
    return {error: true};
  }
  function update(){
    var r = parse($("target").value), out = $("deepUrl"), msg = $("targetMsg");
    msg.classList.remove("err");
    if (r && !r.error && r.id) {
      if (r.kind !== kind) setKind(r.kind, true);
      current = SHARE_BASE + "/" + r.kind + "/" + r.id;
      out.innerHTML = "";
      out.append(SHARE_BASE + "/");
      var s = document.createElement("span"); s.className = "hl"; s.textContent = r.kind + "/" + r.id; out.append(s);
      msg.textContent = r.kind === "p" ? "Lien vers le produit n° " + r.id + "." : "Lien vers la boutique n° " + r.id + ".";
    } else {
      current = null;
      out.innerHTML = "";
      var ph = document.createElement("span"); ph.className = "ph"; ph.textContent = SHARE_BASE + "/" + kind + "/"; out.append(ph);
      var dots = document.createElement("span"); dots.className = "hl"; dots.textContent = "…"; out.append(dots);
      if (r && r.error) { msg.textContent = "Collez un numéro (ex. 1284) ou un lien qui contient /p/ ou /b/."; msg.classList.add("err"); }
      else msg.textContent = "Le numéro se trouve à la fin du lien partagé par l'application.";
    }
    $("copyDeep").setAttribute("aria-disabled", current ? "false" : "true");
    renderNets($("deepNets"), current, kind === "p" ? "Regarde ce produit sur ASSO :" : "Découvre cette boutique sur ASSO :");
  }
  function setKind(k, silent){
    kind = k;
    $("kindP").setAttribute("aria-pressed", k === "p"); $("kindB").setAttribute("aria-pressed", k === "b");
    if (!silent) update();
  }
  $("kindP").addEventListener("click", function(){ setKind("p"); });
  $("kindB").addEventListener("click", function(){ setKind("b"); });
  $("target").addEventListener("input", update);
  $("copyDeep").addEventListener("click", function(){ if (current) copy(current, $("deepUrl")); });
  update();
})();
</script>

</body>
</html>
