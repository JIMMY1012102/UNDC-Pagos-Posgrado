@extends('layouts.market')
@section('title', 'UNDC MARKET · Tienda virtual de Posgrado')
@section('marketPage', 'catalog')
@section('bodyClass', 'market-reference-home')

@section('heroes')
<style>
@import url('https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700;800&display=swap');
body.market-reference-home{--ref-green:#0b3d27;--ref-green-2:#15583a;--ref-gold:#e6c36f;--ref-cream:#faf9f5;--ref-ink:#17251c;--ref-muted:#647268;background:var(--ref-cream);color:var(--ref-ink);font-family:Inter,system-ui,sans-serif}
body.market-reference-home .site-header{position:sticky;top:0;z-index:50;background:#fff;border-bottom:1px solid #e8e7df;box-shadow:none}
body.market-reference-home .site-header .top{height:auto;background:#fff}
body.market-reference-home .top-inner{width:min(1320px,calc(100% - 48px));max-width:1320px;min-height:76px;height:auto;margin:auto;padding:10px 0;display:flex;align-items:center;gap:20px;flex-wrap:nowrap}
body.market-reference-home .brand{margin:0;gap:10px;flex-shrink:0}
body.market-reference-home .crest{width:42px;height:42px}
body.market-reference-home .brand-title,body.market-reference-home .brand-title b,body.market-reference-home .brand-title em{font:700 21px 'Instrument Serif',Georgia,serif;letter-spacing:-.02em;color:var(--ref-green)}
body.market-reference-home .brand-title em{color:#9a6b19}
body.market-reference-home .payment-header-context{display:none}
body.market-reference-home .utility-controls{margin-left:auto}
body.market-reference-home .nav-actions{gap:10px}
body.market-reference-home .market-reference-nav{display:flex;align-items:center;justify-content:center;gap:clamp(12px,2vw,28px);flex:1;min-width:0}
body.market-reference-home .market-reference-nav a{color:#294333;font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap}
body.market-reference-home .immersive-orders-link,body.market-reference-home .market-home-link,body.market-reference-home .store-posgrado-menu{display:none!important}

body.market-reference-home .payment-orders-link{display:none}
body.market-reference-home .immersive-orders-link,body.market-reference-home .market-home-link{color:#294333;font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap}
body.market-reference-home .store-posgrado-menu>summary{min-height:40px;display:flex;align-items:center;cursor:pointer;color:#294333;font-size:13px;font-weight:600;white-space:nowrap}
body.market-reference-home .store-posgrado-menu[open]{position:relative}
body.market-reference-home #storeHeaderCategories{position:absolute;top:calc(100% + 10px);left:0;z-index:70;min-width:220px;padding:14px;border:1px solid #e2e5dc;border-radius:12px;background:#fff;box-shadow:0 16px 40px rgb(0 0 0 / 12%)}
body.market-reference-home #storeHeaderCategories a{display:block;padding:9px 8px;color:#294333;font-size:13px;text-decoration:none}
body.market-reference-home .login-button{min-height:42px;border-radius:10px;background:var(--ref-green);color:#fff;padding:0 15px}
body.market-reference-home .subheader{display:none}
body.market-reference-home .header-search{display:none!important}
body.market-reference-home .market-reference-hero{max-width:1320px;margin:24px auto 0;width:calc(100% - 48px);min-height:430px;border-radius:28px;overflow:hidden;background:var(--ref-green);color:#f5f7ef;position:relative;isolation:isolate}
body.market-reference-home .market-reference-hero:before,body.market-reference-home .market-reference-hero:after{content:"";position:absolute;border:1px solid rgb(230 195 111 / 25%);border-radius:50%;width:440px;height:440px;right:7%;top:-190px;z-index:-1}
body.market-reference-home .market-reference-hero:after{width:560px;height:560px;right:2%;top:-245px}
body.market-reference-home .ref-hero-inner{min-height:430px;padding:56px clamp(28px,6vw,84px);display:grid;grid-template-columns:minmax(0,1.1fr) minmax(280px,.9fr);gap:36px;align-items:center}
body.market-reference-home .ref-eyebrow{display:flex;align-items:center;gap:10px;margin:0 0 20px;color:var(--ref-gold);font-size:12px;font-weight:700;letter-spacing:.16em;text-transform:uppercase}
body.market-reference-home .ref-eyebrow:before{content:"";width:28px;height:2px;background:var(--ref-gold)}
body.market-reference-home .ref-hero-title{max-width:680px;margin:0;font-size:clamp(42px,5.8vw,76px);line-height:.98;letter-spacing:-.055em;font-weight:700}
body.market-reference-home .ref-hero-title em{display:block;margin-top:8px;color:var(--ref-gold);font:italic clamp(42px,5.6vw,72px)/1 'Instrument Serif',Georgia,serif;letter-spacing:-.025em}
body.market-reference-home .ref-hero-copy{max-width:540px;margin:20px 0 24px;color:#d7e5d9;font-size:16px;line-height:1.65}
body.market-reference-home .ref-search{max-width:530px;display:flex;align-items:center;gap:10px;padding:6px 6px 6px 18px;border-radius:999px;background:#fff;box-shadow:0 12px 34px rgb(0 0 0 / 16%)}
body.market-reference-home .ref-search input{width:100%;min-width:0;height:44px;border:0;outline:0;background:transparent;color:#183626;font:500 15px Inter,system-ui,sans-serif}
body.market-reference-home .ref-search button{width:44px;height:44px;flex:none;border:0;border-radius:50%;background:var(--ref-gold);color:var(--ref-green);font-size:22px;font-weight:700;cursor:pointer}
body.market-reference-home .ref-quick-links{display:flex;flex-wrap:wrap;gap:10px 22px;margin-top:18px}
body.market-reference-home .ref-quick-links a{color:#f5f7ef;font-size:14px;font-weight:600;text-underline-offset:4px}
body.market-reference-home .ref-art{position:relative;min-height:300px;display:grid;place-items:center}
body.market-reference-home .ref-ticket{position:absolute;width:min(340px,90%);min-height:150px;padding:24px;display:flex;align-items:center;gap:18px;border-radius:18px;background:#f7f4e9;color:var(--ref-green);box-shadow:0 28px 65px rgb(0 0 0 / 28%);transform:rotate(-5deg)}
body.market-reference-home .ref-ticket:after{content:"";position:absolute;inset:12px;border:1px dashed rgb(11 61 39 / 25%);border-radius:12px;pointer-events:none}
body.market-reference-home .ref-ticket-icon{width:72px;height:72px;flex:none;display:grid;place-items:center;border-right:1px dashed #9cae9f;padding-right:16px;font-size:42px}
body.market-reference-home .ref-ticket strong{display:block;font-size:23px;line-height:1.1}
body.market-reference-home .ref-ticket small{display:block;margin-top:8px;color:#647268;font-size:12px;letter-spacing:.1em}
body.market-reference-home .ref-ticket-back{position:absolute;width:min(340px,90%);height:132px;border-radius:18px;background:rgb(255 255 255 / 13%);transform:translate(20px,24px) rotate(5deg)}
body.market-reference-home .ref-hero-note{position:absolute;right:0;bottom:0;padding:12px 16px;border-radius:12px 0 0 0;background:var(--ref-gold);color:var(--ref-green);font-size:12px;font-weight:700}
body.market-reference-home main.wrap{width:min(1320px,calc(100% - 48px));max-width:1320px;margin:0 auto;padding:48px 0 64px}
body.market-reference-home .store-layout{display:block}
body.market-reference-home .tusne-catalog{width:100%}
body.market-reference-home .catalog-results-heading{display:flex;align-items:end;justify-content:space-between;gap:18px;margin:0 0 12px}
body.market-reference-home .catalog-results-heading h3{font:400 clamp(30px,3vw,42px)/1.1 'Instrument Serif',Georgia,serif;color:var(--ref-green)}
body.market-reference-home #visibleConceptCount{color:#647268;font-size:13px}
body.market-reference-home .catalog-office{margin:0 0 16px}
body.market-reference-home .store-category-chips .nav-links,body.market-reference-home #storeCategoryChips{display:flex;flex-wrap:wrap;gap:9px;margin:16px 0 24px}
body.market-reference-home #storeCategoryChips a,body.market-reference-home .store-category-chips a{min-height:42px;padding:0 17px;border:1px solid #d9dfd8;border-radius:999px;background:#fff;color:#294333;font-size:13px;font-weight:600}
body.market-reference-home #storeCategoryChips a.active,body.market-reference-home .store-category-chips a.active{background:var(--ref-green);border-color:var(--ref-green);color:#fff}
body.market-reference-home .tusne-results{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
body.market-reference-home .catalog-product{overflow:hidden;border:1px solid #e4e5dc;border-radius:16px;background:#fff;box-shadow:0 5px 20px rgb(28 55 38 / 5%)}
body.market-reference-home .catalog-product-image{aspect-ratio:5/2;border-radius:10px}
body.market-reference-home .catalog-product-copy{padding:15px 16px}
body.market-reference-home .catalog-product-name{color:#1c3023;font-size:15px;font-weight:600;line-height:1.45}
body.market-reference-home .catalog-product-price{color:var(--ref-green);font-size:22px;font-weight:800}
body.market-reference-home .store-card-add{min-height:44px;border-radius:10px;background:var(--ref-green);color:#fff;font-weight:700}
body.market-reference-home .store-cart{display:none}
body.market-reference-home .store-show-all{margin-top:24px}
body.market-reference-home #storeShowAll{min-height:46px;padding:0 24px;border:1px solid var(--ref-green);border-radius:10px;background:transparent;color:var(--ref-green);font-weight:700}
body.market-reference-home .catalog-empty{padding:36px;border:1px dashed #cdd8ce;border-radius:16px;background:#fff;text-align:center}
body.market-reference-home .ref-steps{margin:56px 0 0;padding:34px;border-radius:22px;background:#f0efe7}
body.market-reference-home .ref-steps h2{margin:0 0 22px;color:var(--ref-green);font:400 34px 'Instrument Serif',Georgia,serif}
body.market-reference-home .ref-step-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
body.market-reference-home .ref-step{padding:20px;border:1px solid #e0e1d7;border-radius:14px;background:#fff}
body.market-reference-home .ref-step b{display:block;margin-bottom:8px;color:#9a6b19;font-size:12px;letter-spacing:.1em;text-transform:uppercase}
body.market-reference-home .ref-step strong{display:block;margin-bottom:6px;color:var(--ref-green);font:400 23px 'Instrument Serif',Georgia,serif}
body.market-reference-home .ref-step p{color:#647268;font-size:13px;line-height:1.55}
body.market-reference-home .footer{margin:0;background:var(--ref-green);color:#e4eee5;text-align:center;padding:22px}
body.market-reference-home :is(a,button,input):focus-visible{outline:3px solid #bd8b31;outline-offset:3px}
@media(max-width:900px){body.market-reference-home .market-reference-nav{order:6;flex-basis:100%;justify-content:flex-start;overflow-x:auto;padding:6px 0}body.market-reference-home .ref-hero-inner{grid-template-columns:1fr;padding:42px 28px;gap:12px}body.market-reference-home .ref-art{min-height:230px}body.market-reference-home .tusne-results{grid-template-columns:repeat(2,minmax(0,1fr))}body.market-reference-home .top-inner{width:calc(100% - 24px);flex-wrap:wrap}.ref-hero-title{font-size:clamp(40px,8vw,64px)}}
@media(max-width:600px){body.market-reference-home .market-reference-hero{width:calc(100% - 20px);margin-top:12px;border-radius:18px}body.market-reference-home .ref-hero-inner{padding:34px 20px 24px;min-height:0}body.market-reference-home .ref-hero-title{font-size:42px}body.market-reference-home .ref-hero-title em{font-size:40px}body.market-reference-home .ref-art{min-height:190px}body.market-reference-home main.wrap{width:calc(100% - 24px);padding:34px 0}.ref-step-grid{grid-template-columns:1fr!important}body.market-reference-home .tusne-results{grid-template-columns:1fr}body.market-reference-home .catalog-results-heading{align-items:start;flex-direction:column}body.market-reference-home .ref-steps{padding:22px}}
</style>
<section class="market-reference-hero" id="inicio" aria-labelledby="refHeroTitle">
  <div class="ref-hero-inner">
    <div>
      <p class="ref-eyebrow">Universidad Nacional de Cañete · Posgrado</p>
      <h1 class="ref-hero-title" id="refHeroTitle">Tus trámites,<em>en un solo lugar.</em></h1>
      <p class="ref-hero-copy">Encuentra tus conceptos de Posgrado, revisa la información y organiza tu carrito de forma sencilla.</p>
      <form class="ref-search" action="/tienda/catalogo" method="GET" role="search">
        <input type="search" name="q" placeholder="¿Qué trámite necesitas?" aria-label="Buscar trámite">
        <button type="submit" aria-label="Buscar">→</button>
      </form>
      <nav class="ref-quick-links" aria-label="Búsquedas rápidas">
        <a href="/tienda/catalogo?q=matrícula">Matrícula</a>
        <a href="/tienda/catalogo?q=pensiones">Pensiones</a>
        <a href="/tienda/catalogo?q=constancias">Constancias</a>
      </nav>
    </div>
    <div class="ref-art" aria-hidden="true">
      <div class="ref-ticket-back"></div>
      <div class="ref-ticket"><span class="ref-ticket-icon">▤</span><span><strong>UNDC<br>MARKET</strong><small>POSGRADO · TRÁMITES</small></span></div>
      <span class="ref-hero-note">SERVICIOS UNIVERSITARIOS</span>
    </div>
  </div>
</section>
@endsection

@section('content')
<section aria-labelledby="refCatalogTitle">
  <div class="catalog-results-heading"><div><p class="ref-eyebrow" style="color:#9a6b19;margin-bottom:8px">Catálogo institucional</p><h3 id="refCatalogTitle">Elige tu trámite.</h3></div><strong id="refCatalogIntro">Conceptos oficiales de Posgrado</strong></div>
  @include('modules.tienda.partials.catalog')
  <aside class="store-cart" aria-label="Carrito" hidden>
    <div class="store-cart-heading"><h2>Tu carrito</h2><span id="storeCartCount">0</span></div>
    <p id="storeCartEmpty">Aún no agregaste conceptos.</p><div id="storeCartLines"></div>
    <div class="store-cart-total"><span>Total referencial</span><strong id="storeCartTotal">S/ 0.00</strong></div>
    <button id="storeCartContinue" type="button" disabled>Revisar carrito</button>
  </aside>
</section>
<section class="ref-steps" id="como-funciona" aria-labelledby="refStepsTitle">
  <h2 id="refStepsTitle">Cinco pasos. Un solo camino.</h2>
  <div class="ref-step-grid">
    <article class="ref-step"><b>Paso 01</b><strong>Encuentra</strong><p>Busca el concepto que necesitas en el catálogo institucional.</p></article>
    <article class="ref-step"><b>Paso 02</b><strong>Selecciona</strong><p>Agrega los trámites a tu carrito y revisa el resumen.</p></article>
    <article class="ref-step"><b>Paso 03</b><strong>Continúa</strong><p>Identifícate para continuar con el proceso habilitado por la universidad.</p></article>
  </div>
</section>
@endsection
