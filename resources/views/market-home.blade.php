@extends('layouts.market')
@section('title', 'UNDC Market · Tienda de trámites de posgrado')
@section('marketPage', 'catalog')
@section('bodyClass', 'market-reference-home')

@section('heroes')
<style>
body.market-reference-home{margin:0!important;padding:0!important;background:#f3f7ef!important;color:#0b3d27;font-family:'Inter',system-ui,sans-serif}
body.market-reference-home .site-header,body.market-reference-home .footer,body.market-reference-home .market-with-social-rail>.social-rail{display:none!important}
body.market-reference-home a{color:inherit}
body.market-reference-home .disp{font-family:'Inter',system-ui,sans-serif;font-weight:800;letter-spacing:-.035em;text-transform:uppercase;line-height:.92}
body.market-reference-home .serif{font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;letter-spacing:-.01em}
body.market-reference-home .sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
body.market-reference-home .export-market{--accent:#d9f43c;background:#f3f7ef;color:#0b3d27;min-width:0;overflow:hidden;position:relative}
body.market-reference-home .export-header{background:#fff;border-bottom:1px solid #dbe7d8}
body.market-reference-home .export-header-inner{max-width:1320px;margin:0 auto;padding:16px 24px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px 32px}
body.market-reference-home .export-brand{display:flex;align-items:center;gap:12px;text-decoration:none;color:#0b3d27;min-height:44px}
body.market-reference-home .export-nav{display:flex;flex-wrap:wrap;gap:0 28px;font-weight:600;font-size:15px}
body.market-reference-home .export-nav a{text-decoration:none;padding:0;min-height:44px;display:flex;align-items:center}
body.market-reference-home .export-actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
body.market-reference-home .export-lang{min-width:44px;height:44px;box-sizing:border-box;border:1px solid #6f8f77;border-radius:10px;background:#fff;color:#0b3d27;font:inherit;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;cursor:pointer}
body.market-reference-home .export-cart{display:flex;align-items:center;gap:10px;height:44px;padding:0 20px 0 8px;border-radius:22px;background:#0b3d27;color:#fff;text-decoration:none;font-weight:700}
body.market-reference-home .export-cart-count{min-width:28px;height:28px;border-radius:14px;background:#1d5a3b;display:flex;align-items:center;justify-content:center;font-size:13px}
body.market-reference-home .export-cart #cartBadge{position:static;inset:auto;display:flex;flex:0 0 28px;align-items:center;justify-content:center;width:28px;min-width:28px;height:28px;padding:0;border:0;border-radius:50%;background:#1d5a3b;color:#fff;font-size:13px;line-height:1;}
body.market-reference-home .export-login{display:flex;align-items:center;gap:8px;height:44px;text-decoration:none;font-weight:600}
body.market-reference-home .track{display:flex;width:100%;transition:transform .2s cubic-bezier(.2,.7,.2,1)}
body.market-reference-home .slide{flex:0 0 100%;min-width:0}
body.market-reference-home .slide.on .rise{animation:rise .2s cubic-bezier(.2,.7,.2,1) both}
body.market-reference-home .slide.on .r1{animation-delay:.03s}
body.market-reference-home .slide.on .r2{animation-delay:.06s}
body.market-reference-home .slide.on .r3{animation-delay:.09s}
body.market-reference-home .slide.on .r4{animation-delay:.12s}
@keyframes rise{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}
body.market-reference-home .ring{position:absolute;inset:0;margin:auto;width:340px;height:340px;border:1px solid var(--accent);border-radius:50%;opacity:0;animation:ring 4.5s ease-out infinite}
body.market-reference-home .ring.b{animation-delay:1.5s}
body.market-reference-home .ring.c{animation-delay:3s}
@keyframes ring{0%{transform:scale(.55);opacity:.55}100%{transform:scale(1.4);opacity:0}}
body.market-reference-home .float{animation:float 5s ease-in-out infinite}
body.market-reference-home .float.slow{animation-duration:7s;animation-delay:-2s}
@keyframes float{0%,100%{transform:translateY(0) rotate(var(--r))}50%{transform:translateY(-16px) rotate(var(--r))}}
body.market-reference-home .t-lime .tkicon{background:var(--accent)}
body.market-reference-home .t-mint .tkicon{background:#bfe3bb}
body.market-reference-home .t-cream .tkicon{background:#e6e0c6}
body.market-reference-home .step{animation:glow 5s infinite}
@keyframes glow{0%,16%{background:var(--accent);color:#0b3d27}22%,100%{background:rgba(244,247,236,.09);color:#f4f7ec}}
body.market-reference-home .dot{flex:1 1 0;max-width:80px;min-width:44px;min-height:44px;height:44px;border:0;background:none;padding:0;cursor:pointer;display:flex;align-items:center}
body.market-reference-home .dot .bar{display:block;width:100%;height:6px;border-radius:6px;background:#f4f7ec;overflow:hidden}
body.market-reference-home .fill{display:block;height:100%;background:#0b3d27;transform-origin:left;transform:scaleX(0)}
body.market-reference-home .fill.run{animation:fill linear forwards}
body.market-reference-home .fill.static{transform:scaleX(1)}
body.market-reference-home .hero.paused .fill,body.market-reference-home .hero.paused .ring,body.market-reference-home .hero.paused .float,body.market-reference-home .hero.paused .step{animation-play-state:paused!important}
@keyframes fill{from{transform:scaleX(0)}to{transform:scaleX(1)}}
body.market-reference-home .ctl{width:48px;height:48px;border-radius:50%;border:2px solid #f4f7ec;background:transparent;color:#f4f7ec;display:flex;align-items:center;justify-content:center;cursor:pointer;padding:0;transition:background .2s,color .2s,transform .2s}
body.market-reference-home .ctl:hover{background:var(--accent);color:#0b3d27;border-color:var(--accent);transform:scale(1.06)}
body.market-reference-home :focus-visible{outline:3px solid #0b3d27;outline-offset:3px}
body.market-reference-home .hero :focus-visible{outline-color:var(--accent)}
body.market-reference-home .hero form button:focus-visible{outline-color:#0b3d27}
body.market-reference-home .hero form input:focus-visible{outline:none}
body.market-reference-home .hero form:focus-within{box-shadow:0 0 0 3px #0b3d27,0 0 0 6px var(--accent)}
body.market-reference-home .foot :focus-visible{outline-color:var(--accent)}
body.market-reference-home #contenido:focus,body.market-reference-home #pagos-titulo:focus{outline:none}
body.market-reference-home .skip{position:absolute;left:16px;top:-80px;z-index:100;background:#0b3d27;color:#fff;padding:12px 20px;border-radius:12px;font-weight:700;text-decoration:none;min-height:44px;box-sizing:border-box}
body.market-reference-home .skip:focus{top:12px;outline-color:var(--accent)}
body.market-reference-home .still .ring,body.market-reference-home .still .float,body.market-reference-home .still .step{animation-play-state:paused}
body.market-reference-home .marq{display:flex;flex-wrap:wrap;justify-content:center;padding:0 16px;gap:4px 0}
body.market-reference-home .pay{transition:transform .35s cubic-bezier(.2,.7,.2,1),box-shadow .35s}
body.market-reference-home .pay:hover{transform:translateY(-8px);box-shadow:0 24px 48px rgba(11,61,39,.16)}
body.market-reference-home .btn{transition:background .2s,transform .2s}
body.market-reference-home .btn:hover{transform:translateX(3px)}
body.market-reference-home .pay .btn:hover{background:#176b43}
body.market-reference-home .chip{height:44px;padding:0 22px;border-radius:22px;border:1px solid #6f8f77;background:#fff;color:#0b3d27;font:inherit;font-weight:600;font-size:15px;cursor:pointer;transition:background .2s,color .2s;text-decoration:none;display:inline-flex;align-items:center}
body.market-reference-home .chip:hover{background:#e4f2df}
body.market-reference-home .chip.on{background:#0b3d27;color:#fff;border-color:#0b3d27}
body.market-reference-home .pv{height:150px;display:flex;align-items:center;justify-content:center;position:relative;color:#0b3d27}
body.market-reference-home .pv.m{background:var(--accent)}
body.market-reference-home .pv.p{background:#bfe3bb}
body.market-reference-home .pv.c{background:#e6e0c6}
body.market-reference-home .pay:hover .pvi{transform:scale(1.12) rotate(-4deg)}
body.market-reference-home .pvi{transition:transform .4s cubic-bezier(.2,.7,.2,1)}
body.market-reference-home .prod{animation:rise .6s cubic-bezier(.2,.7,.2,1) both}
body.market-reference-home input::placeholder{color:#4a6455;opacity:1}
body.market-reference-home .foot a{text-underline-offset:4px}
body.market-reference-home .market-hero{max-width:1366px;margin:0 auto;padding:24px 24px 0}
body.market-reference-home .hero{position:relative;overflow:hidden;overflow:clip;border-radius:32px;background:#0b3d27;color:#f4f7ec}
body.market-reference-home .slide-inner{box-sizing:border-box;padding:clamp(40px,6vw,64px) clamp(20px,4vw,56px) 32px;min-height:460px;display:flex;align-items:center}
body.market-reference-home .slide-grid{width:100%;max-width:1240px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(340px,100%),1fr));gap:40px;align-items:center}
body.market-reference-home .slide-copy{display:flex;flex-direction:column;gap:22px;min-width:0}
body.market-reference-home .slide-kicker{margin:0;display:flex;align-items:center;gap:10px;font-size:13px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--accent)}
body.market-reference-home .slide-kicker i{width:8px;height:8px;border-radius:50%;background:var(--accent)}
body.market-reference-home .slide-title{margin:0;display:flex;flex-direction:column;gap:10px}
body.market-reference-home .slide-title .disp{font-size:clamp(2.3rem,6.2vw,5.4rem)}
body.market-reference-home .slide-title .serif{font-size:clamp(2.2rem,5vw,4.4rem);line-height:1;color:var(--accent)}
body.market-reference-home .slide-description{margin:0;max-width:520px;font-size:18px;line-height:1.5;color:#d4e2d4}
body.market-reference-home .hero-search{display:flex;align-items:center;gap:10px;background:#fff;border-radius:32px;padding:6px 6px 6px 22px;min-height:56px;box-sizing:border-box;margin:0;max-width:520px}
body.market-reference-home .hero-search input{flex:1;min-width:0;border:0;background:transparent;font:inherit;font-size:16px;color:#0b3d27;height:44px;outline:0}
body.market-reference-home .hero-search button{width:44px;height:44px;border:0;padding:0;border-radius:50%;background:var(--accent);color:#0b3d27;display:flex;align-items:center;justify-content:center;flex:none;cursor:pointer}
body.market-reference-home .hero-quick{display:flex;flex-wrap:wrap;gap:0 24px;font-weight:700;font-size:15px}
body.market-reference-home .hero-quick a{min-height:44px;display:flex;align-items:center;text-underline-offset:4px}
body.market-reference-home .hero-art{position:relative;width:100%;max-width:440px;height:380px;margin:0 auto}
body.market-reference-home .hero-ticket-layer{position:absolute;inset:0}
body.market-reference-home .hero-ticket-back{position:absolute;left:6%;top:34px;width:70%;height:112px;border-radius:20px;background:rgba(244,247,236,.16)}
body.market-reference-home .hero-ticket-back.second{right:2%;left:auto;top:auto;bottom:34px;background:rgba(244,247,236,.1)}
body.market-reference-home .hero-ticket-wrap{position:absolute;inset:0;display:flex;align-items:center;justify-content:center}
body.market-reference-home .hero-ticket{display:flex;width:min(320px,100%);box-sizing:border-box;border-radius:20px;overflow:hidden;background:#f6f4e8;color:#0b3d27;box-shadow:0 30px 60px rgba(0,0,0,.35)}
body.market-reference-home .hero-ticket{display:flex;width:min(320px,100%);box-sizing:border-box;border-radius:20px;overflow:hidden;background:#f6f4e8;color:#0b3d27;box-shadow:0 30px 60px rgba(0,0,0,.35)}
body.market-reference-home .hero-ticket .tkicon{width:clamp(56px,20vw,88px);flex:none;display:flex;align-items:center;justify-content:center;border-right:2px dashed rgba(11,61,39,.35)}
body.market-reference-home .hero-ticket-copy{padding:clamp(12px,4vw,22px);display:flex;flex-direction:column;gap:6px;min-width:0;overflow-wrap:anywhere}
body.market-reference-home .hero-ticket-copy strong{font-size:clamp(18px,5.5vw,24px);font-weight:800;letter-spacing:-.02em}
body.market-reference-home .hero-ticket-copy small{font-size:13px;font-weight:700;letter-spacing:.08em;color:#4a6455}
body.market-reference-home .hero-ticket-copy strong{font-size:clamp(18px,5.5vw,24px);font-weight:800;letter-spacing:-.02em}
body.market-reference-home .hero-ticket-copy small{font-size:13px;font-weight:700;letter-spacing:.08em;color:#4a6455}
body.market-reference-home .hero-steps{list-style:none;margin:0;padding:0;height:100%;display:flex;flex-direction:column;justify-content:center;gap:10px}
body.market-reference-home .hero-steps li{display:flex;align-items:center;gap:16px;padding:10px 18px;border-radius:18px}
body.market-reference-home .hero-steps li>span:first-child{width:36px;height:36px;box-sizing:border-box;border:2px solid currentColor;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;flex:none}
body.market-reference-home .hero-steps li>span:last-child{font-size:22px;font-weight:700;letter-spacing:-.01em}
body.market-reference-home .hero-controls{padding:0 clamp(16px,3vw,40px) 24px;display:flex;flex-wrap:wrap;align-items:center;gap:12px 24px}
body.market-reference-home .hero-progress{flex:1 1 240px;display:flex;gap:8px;align-items:center}
body.market-reference-home .hero-counter{font-size:14px;font-weight:700;letter-spacing:.12em;color:#d4e2d4}
body.market-reference-home .band{margin-top:24px;background:var(--accent);color:#0b3d27;overflow:hidden;padding:14px 0}
body.market-reference-home .catalog-section{max-width:1320px;margin:0 auto;padding:72px 24px 80px}
body.market-reference-home .catalog-heading{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:24px 48px;margin-bottom:32px}
body.market-reference-home .catalog-heading-copy{display:flex;flex-direction:column;gap:18px}
body.market-reference-home .catalog-kicker{margin:0;display:flex;align-items:center;gap:10px;font-size:13px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#1d6a43}
body.market-reference-home .catalog-kicker i{width:8px;height:8px;border-radius:50%;background:#1d6a43}
body.market-reference-home .catalog-heading h2{margin:0;display:flex;flex-direction:column;gap:8px}
body.market-reference-home .catalog-heading h2 .disp{font-size:clamp(2.4rem,5vw,4.4rem)}
body.market-reference-home .catalog-heading h2 .serif{font-size:clamp(2rem,4vw,3.6rem);line-height:1;color:#1d6a43}
body.market-reference-home .catalog-intro{margin:0;max-width:380px;font-size:17px;line-height:1.5;color:#3c5646}
body.market-reference-home .catalog-toolbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;margin-bottom:28px}
body.market-reference-home .catalog-office-controls{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
body.market-reference-home .catalog-office-controls label{font-size:14px;font-weight:700}
body.market-reference-home .catalog-office-controls select{min-height:44px;max-width:100%;padding:0 34px 0 14px;border:1px solid #6f8f77;border-radius:12px;background:#fff;color:#0b3d27;font:inherit}
body.market-reference-home .catalog-retry{min-height:44px;padding:0 18px;border:1px solid #0b3d27;border-radius:22px;background:#fff;color:#0b3d27;font:inherit;font-weight:700;cursor:pointer}
body.market-reference-home .catalog-retry:focus-visible,body.market-reference-home .catalog-office-controls select:focus-visible{outline:3px solid #0b3d27;outline-offset:3px}
body.market-reference-home .catalog-office-controls[hidden],body.market-reference-home .catalog-retry[hidden],body.market-reference-home .catalog-status[hidden]{display:none!important}

body.market-reference-home .catalog-filters{display:flex;flex-wrap:wrap;gap:10px}
body.market-reference-home .home-persistent-search{max-width:1320px;margin:0 auto;padding:14px 24px 18px;}
body.market-reference-home .home-persistent-search .hero-search{display:flex;max-width:720px;margin:0 auto;}
body.market-reference-home .home-persistent-search .hero-search input{min-width:0;flex:1;}
body.market-reference-home .home-persistent-search .hero-search button{flex:0 0 52px;}
body.market-reference-home .catalog-filters a{min-height:44px;display:inline-flex;align-items:center;padding:0 16px;border:1px solid #6f8f77;border-radius:22px;background:#fff;color:#0b3d27;text-decoration:none;font-weight:600;}
body.market-reference-home .catalog-filters a.active{background:#0b3d27;color:#fff;border-color:#0b3d27;}
body.market-reference-home .catalog-count{margin:0;font-size:15px;font-weight:600;color:#3c5646}
body.market-reference-home .featured-grid{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(min(280px,100%),1fr));gap:20px}
body.market-reference-home .featured-grid>li{display:flex;min-width:0}
body.market-reference-home .featured-grid .pay{display:flex;flex-direction:column;width:100%;border-radius:24px;background:#fff;border:1px solid #dbe7d8;overflow:hidden}
body.market-reference-home .featured-grid .pv-label{position:absolute;top:16px;left:16px;min-height:28px;padding:0 12px;border-radius:14px;background:rgba(255,255,255,.85);font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;display:flex;align-items:center}
body.market-reference-home .featured-grid .pvi{display:flex}
body.market-reference-home .featured-grid .card-content{display:flex;flex-direction:column;gap:14px;padding:22px 24px 24px;flex:1}
body.market-reference-home .featured-grid .card-copy{display:flex;flex-direction:column;gap:6px}
body.market-reference-home .featured-grid .card-copy h3{margin:0;font-size:26px;line-height:1}
body.market-reference-home .featured-grid .card-office{font-size:14px;color:#3c5646}
body.market-reference-home .featured-grid .card-facts{display:flex;align-items:baseline;justify-content:space-between;gap:12px;padding-top:14px;border-top:2px dashed #dbe7d8;margin-top:auto}
body.market-reference-home .featured-grid .card-price{font-size:22px;font-weight:800}
body.market-reference-home .featured-grid .card-code{font-size:13px;font-weight:700;letter-spacing:.08em;color:#4a6455;text-align:right}
body.market-reference-home .featured-grid .card-add{display:flex;align-items:center;justify-content:center;gap:10px;height:52px;border:0;border-radius:26px;background:#0b3d27;color:#fff;font:inherit;font-weight:700;font-size:16px;cursor:pointer}
body.market-reference-home .featured-grid .card-add[aria-pressed="true"]{background:#176b43}
body.market-reference-home .catalog-more{display:flex;justify-content:center;margin-top:36px}
body.market-reference-home .catalog-more a{display:inline-flex;align-items:center;gap:12px;height:56px;padding:0 32px;border:2px solid #0b3d27;border-radius:28px;background:#fff;color:#0b3d27;font:inherit;font-weight:700;font-size:16px;text-decoration:none}
body.market-reference-home .catalog-loading{margin:0;padding:30px 24px;border:1px dashed #6f8f77;border-radius:24px;background:#fff;color:#3c5646}
body.market-reference-home .foot{background:#0b3d27;color:#f4f7ec}
body.market-reference-home .foot-inner{max-width:1320px;margin:0 auto;padding:48px 24px;display:flex;flex-wrap:wrap;justify-content:space-between;gap:32px 48px}
body.market-reference-home .foot-brand{display:flex;flex-direction:column;gap:12px;max-width:360px}
body.market-reference-home .foot-brand p{margin:0}
body.market-reference-home .foot-brand .disp{font-size:24px}
body.market-reference-home .foot-brand .foot-copy{font-size:15px;line-height:1.5;color:#d4e2d4}
body.market-reference-home .foot-links{display:flex;flex-wrap:wrap;gap:0 32px;font-weight:600;font-size:15px;align-content:flex-start}
body.market-reference-home .foot-links a{min-height:44px;display:flex;align-items:center}
@media(max-width:900px){body.market-reference-home .export-header-inner{gap:12px 20px}body.market-reference-home .export-nav{order:4;flex-basis:100%;justify-content:flex-start}body.market-reference-home .slide-grid{grid-template-columns:1fr}body.market-reference-home .slide-inner{min-height:0;padding-bottom:84px}body.market-reference-home .hero-art{height:300px}body.market-reference-home .featured-grid{grid-template-columns:repeat(2,minmax(0,1fr))}body.market-reference-home .catalog-heading{align-items:flex-start;flex-direction:column}}
@media(max-width:600px){body.market-reference-home .export-header-inner{padding:12px 16px}body.market-reference-home .export-nav{gap:0 16px;font-size:13px}body.market-reference-home .export-actions{gap:8px}body.market-reference-home .export-login{font-size:13px}body.market-reference-home .market-hero{padding:12px 10px 0}body.market-reference-home .hero{border-radius:18px}body.market-reference-home .slide-inner{padding:34px 20px 82px}body.market-reference-home .slide-title .disp{font-size:2.5rem}body.market-reference-home .slide-title .serif{font-size:2.45rem}body.market-reference-home .hero-art{height:250px}body.market-reference-home .hero-art .ring{width:240px;height:240px}body.market-reference-home .hero-controls{gap:8px}body.market-reference-home .hero-counter{display:none}body.market-reference-home .catalog-section{padding:48px 16px 56px}body.market-reference-home .catalog-heading h2 .disp{font-size:2.4rem}body.market-reference-home .catalog-heading h2 .serif{font-size:2rem}body.market-reference-home .featured-grid{grid-template-columns:1fr}body.market-reference-home .featured-grid .card-content{padding:22px 20px 24px}}
@media(prefers-reduced-motion:reduce){body.market-reference-home *{animation:none!important;transition-duration:.01s!important;transition-delay:0s!important}body.market-reference-home .fill.run{transform:scaleX(1)}}
</style>

<div class="export-market" style="--accent:#d9f43c">
  <header class="export-header">
    <div class="export-header-inner">
      <a class="export-brand" href="/tienda" aria-label="UNDC Market, inicio">
        <img src="{{ asset('logo-undc-128.png') }}" srcset="{{ asset('logo-undc-128.png') }} 1x, {{ asset('logo-undc-256.png') }} 2x" alt="Escudo de la Universidad Nacional de Cañete" width="40" height="40" style="object-fit:contain">
        <span class="disp" style="font-size:24px">UNDC Market</span>
      </a>
      <nav class="export-nav" aria-label="Principal">
        <a href="#pagos">Explorar trámites</a>
        <a href="#pagos">Explorar categorías</a>
        <a href="/tienda/mis-pedidos">Mis pedidos</a>
        <a href="#ayuda">Ayuda</a>
      </nav>
      <div class="export-actions">
        <button class="export-lang" type="button" aria-label="Cambiar idioma a inglés">ES</button>
        <a class="export-cart" href="/tienda/carrito" aria-label="Mi carrito, 0 trámites">
          <span class="export-cart-count" id="cartBadge">0</span>
          Mi carrito
        </a>
        <a class="export-login" href="/tienda/login">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21c0-4 4-6 8-6s8 2 8 6"></path></svg>
          Inicia sesión
        </a>
      </div>
    </div>
  </header>

  <div id="homePersistentSearch" class="home-persistent-search" role="region" aria-label="Búsqueda de trámites">
    <form class="header-search" id="headerSearch" role="search" method="get" action="/tienda/catalogo" hidden>
      <svg class="search-icon" aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
      <input id="search" name="q" type="search" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="searchSuggestions" placeholder="¿Qué trámite necesitas?" aria-label="Buscar trámite">
      <button type="submit" aria-label="Buscar trámite"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"></path></svg></button>
      <div id="searchSuggestions" class="search-suggestions" role="listbox" aria-label="Productos sugeridos" hidden></div>
    </form>
  </div>

  <main id="contenido" tabindex="-1">
    <h1 class="sr">UNDC Market, tienda virtual de pagos de posgrado</h1>

    <section id="inicio" class="market-hero" aria-roledescription="carousel" aria-label="Categorías de Posgrado">
      <div class="hero" data-export-carousel>
        <div class="track" data-export-track aria-live="off">

          <article class="slide on" data-export-slide role="group" aria-roledescription="slide" aria-label="1 de 6">
            <div class="slide-inner"><div class="slide-grid">
              <div class="slide-copy">
                <p class="slide-kicker rise r1"><i aria-hidden="true"></i>Admisión</p>
                <h2 class="slide-title rise r2"><span class="disp">Admisión.</span><span class="serif">Da el siguiente paso.</span></h2>
                <p class="slide-description rise r3">Explora los conceptos publicados para los procesos de admisión de Posgrado.</p>
                <div class="rise r4"><a class="btn" href="/tienda/catalogo?category=admision#catalogo" style="display:inline-flex;align-items:center;gap:12px;height:56px;padding:0 28px;border-radius:28px;background:var(--accent);color:#0b3d27;font-weight:700;font-size:16px;text-decoration:none">Explorar Admisión <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a></div>
              </div>
              <div class="hero-art rise r2" aria-hidden="true">
                <span class="ring"></span><span class="ring b"></span><span class="ring c"></span>
                <div class="float slow hero-ticket-back" style="--r:-9deg"></div>
                <div class="float slow hero-ticket-back second" style="--r:7deg"></div>
                <div class="hero-ticket-wrap"><div class="float tk hero-ticket t-lime" style="--r:-3deg">
                  <div class="tkicon"><span style="font-size:28px;font-weight:800;color:#0b3d27">1</span></div>
                  <div class="hero-ticket-copy"><strong>ADMISIÓN</strong><small>POSGRADO · UNDC</small></div>
                </div></div>
              </div>
            </div></div>
          </article>

          <article class="slide" data-export-slide role="group" aria-roledescription="slide" aria-label="2 de 6" aria-hidden="true">
            <div class="slide-inner"><div class="slide-grid">
              <div class="slide-copy">
                <p class="slide-kicker rise r1"><i aria-hidden="true"></i>Matrícula y pensiones</p>
                <h2 class="slide-title rise r2"><span class="disp">Matrícula y pensiones.</span><span class="serif">Continúa tu ciclo.</span></h2>
                <p class="slide-description rise r3">Consulta los conceptos de matrícula y pensiones disponibles en el catálogo.</p>
                <div class="rise r4"><a class="btn" href="/tienda/catalogo?category=matricula_pensiones#catalogo" style="display:inline-flex;align-items:center;gap:12px;height:56px;padding:0 28px;border-radius:28px;background:var(--accent);color:#0b3d27;font-weight:700;font-size:16px;text-decoration:none">Ver matrícula y pensiones <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a></div>
              </div>
              <div class="hero-art rise r2" aria-hidden="true">
                <span class="ring"></span><span class="ring b"></span><span class="ring c"></span>
                <div class="float slow hero-ticket-back" style="--r:-9deg"></div>
                <div class="float slow hero-ticket-back second" style="--r:7deg"></div>
                <div class="hero-ticket-wrap"><div class="float tk hero-ticket t-mint" style="--r:4deg">
                  <div class="tkicon"><span style="font-size:28px;font-weight:800;color:#0b3d27">2</span></div>
                  <div class="hero-ticket-copy"><strong>MATRÍCULA Y PENSIONES</strong><small>POSGRADO · UNDC</small></div>
                </div></div>
              </div>
            </div></div>
          </article>

          <article class="slide" data-export-slide role="group" aria-roledescription="slide" aria-label="3 de 6" aria-hidden="true">
            <div class="slide-inner"><div class="slide-grid">
              <div class="slide-copy">
                <p class="slide-kicker rise r1"><i aria-hidden="true"></i>Trámites académicos</p>
                <h2 class="slide-title rise r2"><span class="disp">Trámites académicos.</span><span class="serif">Gestiona tu recorrido.</span></h2>
                <p class="slide-description rise r3">Encuentra los trámites académicos publicados para Posgrado.</p>
                <div class="rise r4"><a class="btn" href="/tienda/catalogo?category=tramites#catalogo" style="display:inline-flex;align-items:center;gap:12px;height:56px;padding:0 28px;border-radius:28px;background:var(--accent);color:#0b3d27;font-weight:700;font-size:16px;text-decoration:none">Ver trámites académicos <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a></div>
              </div>
              <div class="hero-art rise r2" aria-hidden="true">
                <span class="ring"></span><span class="ring b"></span><span class="ring c"></span>
                <div class="float slow hero-ticket-back" style="--r:-9deg"></div>
                <div class="float slow hero-ticket-back second" style="--r:7deg"></div>
                <div class="hero-ticket-wrap"><div class="float tk hero-ticket t-lime" style="--r:-5deg">
                  <div class="tkicon"><span style="font-size:28px;font-weight:800;color:#0b3d27">3</span></div>
                  <div class="hero-ticket-copy"><strong>TRÁMITES ACADÉMICOS</strong><small>POSGRADO · UNDC</small></div>
                </div></div>
              </div>
            </div></div>
          </article>

          <article class="slide" data-export-slide role="group" aria-roledescription="slide" aria-label="4 de 6" aria-hidden="true">
            <div class="slide-inner"><div class="slide-grid">
              <div class="slide-copy">
                <p class="slide-kicker rise r1"><i aria-hidden="true"></i>Certificados y constancias</p>
                <h2 class="slide-title rise r2"><span class="disp">Certificados y constancias.</span><span class="serif">Solicita tus documentos.</span></h2>
                <p class="slide-description rise r3">Revisa los certificados y constancias disponibles en el catálogo de Posgrado.</p>
                <div class="rise r4"><a class="btn" href="/tienda/catalogo?category=certificados_constancias#catalogo" style="display:inline-flex;align-items:center;gap:12px;height:56px;padding:0 28px;border-radius:28px;background:var(--accent);color:#0b3d27;font-weight:700;font-size:16px;text-decoration:none">Ver certificados y constancias <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a></div>
              </div>
              <div class="hero-art rise r2" aria-hidden="true">
                <span class="ring"></span><span class="ring b"></span><span class="ring c"></span>
                <div class="float slow hero-ticket-back" style="--r:-9deg"></div>
                <div class="float slow hero-ticket-back second" style="--r:7deg"></div>
                <div class="hero-ticket-wrap"><div class="float tk hero-ticket t-mint" style="--r:3deg">
                  <div class="tkicon"><span style="font-size:28px;font-weight:800;color:#0b3d27">4</span></div>
                  <div class="hero-ticket-copy"><strong>CERTIFICADOS Y CONSTANCIAS</strong><small>POSGRADO · UNDC</small></div>
                </div></div>
              </div>
            </div></div>
          </article>

          <article class="slide" data-export-slide role="group" aria-roledescription="slide" aria-label="5 de 6" aria-hidden="true">
            <div class="slide-inner"><div class="slide-grid">
              <div class="slide-copy">
                <p class="slide-kicker rise r1"><i aria-hidden="true"></i>Tesis y grados</p>
                <h2 class="slide-title rise r2"><span class="disp">Tesis y grados.</span><span class="serif">Avanza hacia tu grado.</span></h2>
                <p class="slide-description rise r3">Consulta los conceptos publicados relacionados con tesis y grados.</p>
                <div class="rise r4"><a class="btn" href="/tienda/catalogo?category=tesis_grados#catalogo" style="display:inline-flex;align-items:center;gap:12px;height:56px;padding:0 28px;border-radius:28px;background:var(--accent);color:#0b3d27;font-weight:700;font-size:16px;text-decoration:none">Ver tesis y grados <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a></div>
              </div>
              <div class="hero-art rise r2" aria-hidden="true">
                <span class="ring"></span><span class="ring b"></span><span class="ring c"></span>
                <div class="float slow hero-ticket-back" style="--r:-9deg"></div>
                <div class="float slow hero-ticket-back second" style="--r:7deg"></div>
                <div class="hero-ticket-wrap"><div class="float tk hero-ticket t-lime" style="--r:-2deg">
                  <div class="tkicon"><span style="font-size:28px;font-weight:800;color:#0b3d27">5</span></div>
                  <div class="hero-ticket-copy"><strong>TESIS Y GRADOS</strong><small>POSGRADO · UNDC</small></div>
                </div></div>
              </div>
            </div></div>
          </article>

          <article class="slide" data-export-slide role="group" aria-roledescription="slide" aria-label="6 de 6" aria-hidden="true">
            <div class="slide-inner"><div class="slide-grid">
              <div class="slide-copy">
                <p class="slide-kicker rise r1"><i aria-hidden="true"></i>Servicios administrativos</p>
                <h2 class="slide-title rise r2"><span class="disp">Servicios administrativos.</span><span class="serif">Resuelve tus gestiones.</span></h2>
                <p class="slide-description rise r3">Explora los servicios administrativos disponibles para Posgrado.</p>
                <div class="rise r4"><a class="btn" href="/tienda/catalogo?category=servicios_administrativos#catalogo" style="display:inline-flex;align-items:center;gap:12px;height:56px;padding:0 28px;border-radius:28px;background:var(--accent);color:#0b3d27;font-weight:700;font-size:16px;text-decoration:none">Ver servicios administrativos <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a></div>
              </div>
              <div class="hero-art rise r2" aria-hidden="true">
                <span class="ring"></span><span class="ring b"></span><span class="ring c"></span>
                <div class="float slow hero-ticket-back" style="--r:-9deg"></div>
                <div class="float slow hero-ticket-back second" style="--r:7deg"></div>
                <div class="hero-ticket-wrap"><div class="float tk hero-ticket t-mint" style="--r:5deg">
                  <div class="tkicon"><span style="font-size:28px;font-weight:800;color:#0b3d27">6</span></div>
                  <div class="hero-ticket-copy"><strong>SERVICIOS ADMINISTRATIVOS</strong><small>POSGRADO · UNDC</small></div>
                </div></div>
              </div>
            </div></div>
          </article>
        </div>

        <div class="hero-controls" role="group" aria-label="Controles del carrusel">
          <button class="ctl" type="button" data-export-toggle aria-label="Pausar animaciones y rotación">
            <svg data-icon-pause width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M8 5v14M16 5v14"></path></svg>
            <svg data-icon-play width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round" aria-hidden="true" hidden><path d="M7 4l13 8-13 8z"></path></svg>
          </button>
          <div class="hero-progress" role="group" aria-label="Elegir diapositiva">
            <button class="dot" type="button" data-export-dot="0" aria-label="Ir a la diapositiva 1" aria-current="true"><span class="bar"><span class="fill run" style="animation-duration:7000ms"></span></span></button>
            <button class="dot" type="button" data-export-dot="1" aria-label="Ir a la diapositiva 2"><span class="bar"><span class="fill"></span></span></button>
            <button class="dot" type="button" data-export-dot="2" aria-label="Ir a la diapositiva 3"><span class="bar"><span class="fill"></span></span></button>
            <button class="dot" type="button" data-export-dot="3" aria-label="Ir a la diapositiva 4"><span class="bar"><span class="fill"></span></span></button>
            <button class="dot" type="button" data-export-dot="4" aria-label="Ir a la diapositiva 5"><span class="bar"><span class="fill"></span></span></button>
            <button class="dot" type="button" data-export-dot="5" aria-label="Ir a la diapositiva 6"><span class="bar"><span class="fill"></span></span></button>
          </div>>
          <span class="hero-counter" data-export-counter aria-hidden="true">01 / 06</span>
          <div style="display:flex;gap:10px">
            <button class="ctl" type="button" data-export-prev aria-label="Diapositiva anterior"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"></path></svg></button>
            <button class="ctl" type="button" data-export-next aria-label="Diapositiva siguiente"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"></path></svg></button>
          </div>
        </div>
      </div>
    </section>

    <section id="pagos" class="catalog-section" aria-labelledby="pagos-titulo">
      <div class="catalog-heading">
        <div class="catalog-heading-copy">
          <p class="catalog-kicker"><i aria-hidden="true"></i>Catálogo de trámites</p>
          <h2 id="pagos-titulo" tabindex="-1"><span class="disp">Elige tu trámite.</span><span class="serif">Y págalo aquí.</span></h2>
        </div>
        <p class="catalog-intro">Cada trámite muestra la información disponible y la oficina responsable. Los datos se consultan en el catálogo institucional.</p>
      </div>

      <div class="catalog-toolbar">
        <nav id="homeCatalogCategories" class="catalog-filters" aria-label="Categorías de trámites"></nav>
        <div class="catalog-office-controls" id="catalogOfficeControls" hidden>
          <label for="catalogOffice">Oficina responsable</label>
          <select id="catalogOffice" disabled><option value="">Cargando oficinas…</option></select>
        </div>
        <p class="catalog-count" id="homeFeaturedCount" role="status" aria-live="polite">Cargando trámites disponibles…</p>
        <p class="catalog-count catalog-status" id="catalogStatus" role="status" aria-live="polite">Cargando catálogo…</p>
        <button class="catalog-retry" id="catalogRetry" type="button" hidden>Reintentar</button>
      </div>

      <ul id="homeFeaturedCards" class="featured-grid">
        <li><p class="catalog-loading">Cargando trámites disponibles…</p></li>
      </ul>

      <div class="catalog-more">
        <a href="/tienda/catalogo">Ver los otros trámites <span aria-hidden="true">→</span></a>
      </div>
    </section>
  </main>

  <footer id="ayuda" class="foot">
    <div class="foot-inner">
      <div class="foot-brand">
        <p class="disp">UNDC Market</p>
        <p class="foot-copy">Tienda virtual de trámites de posgrado. La información de los trámites se consulta en el catálogo institucional.</p>
      </div>
      <nav class="foot-links" aria-label="Ayuda y normas">
        <a href="mailto:oficina.oti@undc.edu.pe">Centro de ayuda</a>
        <a href="https://portal.undc.edu.pe/terminos-y-condiciones/" target="_blank" rel="noopener noreferrer">Términos y condiciones <span class="sr"> (abre en una pestaña nueva)</span></a>
        <a href="https://portal.undc.edu.pe/pdatospersonales/" target="_blank" rel="noopener noreferrer">Política de privacidad <span class="sr"> (abre en una pestaña nueva)</span></a>
        <a href="/tienda/accesibilidad">Declaración de accesibilidad</a>
        <a href="https://reclamos.servicios.gob.pe/?institution_id=234" target="_blank" rel="noopener noreferrer">Libro de Reclamaciones <span class="sr"> (abre en una pestaña nueva)</span></a>
      </nav>
    </div>
  </footer>
</div>


<script>
(()=> {
  const root=document.querySelector('[data-export-carousel]');
  if(!root)return;
  const slides=[...root.querySelectorAll('[data-export-slide]')];
  const track=root.querySelector('[data-export-track]');
  const dots=[...root.querySelectorAll('[data-export-dot]')];
  const counter=root.querySelector('[data-export-counter]');
  const toggle=root.querySelector('[data-export-toggle]');
  const pauseIcon=root.querySelector('[data-icon-pause]');
  const playIcon=root.querySelector('[data-icon-play]');
  const reduced=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let index=0,paused=reduced,hover=false,focused=false,userPaused=reduced,timer=null;
  const duration=7000;
  const stop=()=>{if(timer)window.clearTimeout(timer);timer=null;};
  const schedule=()=>{stop();if(paused||hover||focused||reduced)return;timer=window.setTimeout(()=>{index=(index+1)%slides.length;paint();schedule();},duration);};
  const paint=()=>{
    if(track){
      track.style.transform='translate3d(-'+(index*100)+'%,0,0)';
      track.setAttribute('aria-live',(paused||hover||focused||reduced)?'polite':'off');
    }
    slides.forEach((slide,i)=>{const active=i===index;slide.classList.toggle('on',active);slide.setAttribute('aria-hidden',String(!active));slide.setAttribute('aria-label',(i+1)+' de '+slides.length);});
    dots.forEach((dot,i)=>{const fill=dot.querySelector('.fill');if(i===index){dot.setAttribute('aria-current','true');if(fill){fill.className='fill '+(paused?'static':'run');fill.style.animationDuration=duration+'ms';}}else{dot.removeAttribute('aria-current');if(fill)fill.className='fill';}});
    if(counter)counter.textContent=String(index+1).padStart(2,'0')+' / '+String(slides.length).padStart(2,'0');
    if(toggle){toggle.setAttribute('aria-label',paused?'Reanudar animaciones y rotación':'Pausar animaciones y rotación');if(pauseIcon)pauseIcon.hidden=paused;if(playIcon)playIcon.hidden=!paused;}
    root.classList.toggle('paused',paused||hover||focused);
  };
  const go=next=>{index=(next+slides.length)%slides.length;paint();schedule();};
  root.querySelector('[data-export-prev]')?.addEventListener('click',()=>go(index-1));
  root.querySelector('[data-export-next]')?.addEventListener('click',()=>go(index+1));
  dots.forEach((dot,i)=>dot.addEventListener('click',()=>go(i)));
  toggle?.addEventListener('click',()=>{paused=!paused;userPaused=paused;paint();schedule();});
  root.addEventListener('pointerenter',event=>{if(event.pointerType==='touch')return;hover=true;stop();paint();});
  root.addEventListener('pointerleave',event=>{if(event.pointerType==='touch')return;hover=false;paint();schedule();});
  root.addEventListener('focusin',()=>{focused=true;stop();paint();});
  root.addEventListener('focusout',event=>{if(!root.contains(event.relatedTarget)){focused=false;paint();schedule();}});
  let touchX=null;
  root.addEventListener('touchstart',event=>{touchX=event.touches[0]?.clientX??null;},{passive:true});
  root.addEventListener('touchend',event=>{if(touchX===null)return;const delta=event.changedTouches[0].clientX-touchX;touchX=null;if(Math.abs(delta)>50)go(index+(delta<0?1:-1));},{passive:true});
  // El encuadre lo gobierna solo el transform de la pista: ningún foco, scrollIntoView,
  // ancla ni herramienta externa debe poder desplazar el contenedor (respaldo para navegadores sin overflow:clip).
  root.addEventListener('scroll',()=>{if(root.scrollLeft!==0)root.scrollLeft=0;},{passive:true});
  window.addEventListener('resize',()=>{paint();},{passive:true});
  paint();schedule();
})();
</script>
@endsection

@section('content')
@endsection
