@extends('layouts.market')
@section('title', 'UNDC MARKET · Tienda virtual de Posgrado')
@section('marketPage', 'catalog')
@section('bodyClass', 'market-reference-home')

@section('heroes')
<style>
@import url('https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700;800&family=Inter+Tight:wght@700;800&display=swap');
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
.ref-catalog{padding:22px 0 8px}
body.market-reference-home .ref-catalog-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:24px 48px;margin:0 0 30px}
body.market-reference-home .ref-catalog-kicker{display:flex;align-items:center;gap:10px;margin:0 0 16px;color:#1d6a43;font-size:13px;font-weight:700;letter-spacing:.16em;text-transform:uppercase}
body.market-reference-home .ref-catalog-kicker:before{content:"";width:8px;height:8px;border-radius:50%;background:#1d6a43}
body.market-reference-home .ref-catalog-heading h2{display:flex;flex-direction:column;gap:5px;margin:0;color:var(--ref-ink);font:700 clamp(38px,5vw,66px)/.98 Inter,system-ui,sans-serif;letter-spacing:-.055em}
body.market-reference-home .ref-catalog-heading h2 em{color:#1d6a43;font:italic clamp(34px,4.2vw,56px)/1 'Instrument Serif',Georgia,serif;letter-spacing:-.02em}
body.market-reference-home .ref-catalog-intro{max-width:380px;margin:0;color:#3c5646;font-size:16px;line-height:1.55}
body.market-reference-home .ref-catalog-toolbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px 24px;margin:0 0 26px}
body.market-reference-home #catalogResultsTitle{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
body.market-reference-home #visibleConceptCount{color:#3c5646;font-size:14px;font-weight:600}
body.market-reference-home .catalog-office{margin:0 0 16px}
body.market-reference-home #storeCategoryChips{display:flex;flex-wrap:wrap;gap:10px;margin:0}
body.market-reference-home #storeCategoryChips a{display:inline-flex;align-items:center;min-height:42px;padding:0 18px;border:1px solid #d9dfd8;border-radius:999px;background:#fff;color:#294333;font-size:13px;font-weight:600;text-decoration:none;transition:background .18s,border-color .18s,color .18s}
body.market-reference-home #storeCategoryChips a.active{background:var(--ref-green);border-color:var(--ref-green);color:#fff}
body.market-reference-home .tusne-results{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(280px,100%),1fr));gap:20px}
body.market-reference-home .category-result-group,body.market-reference-home .category-result-group>.concept-grid{display:contents}
body.market-reference-home .catalog-product{display:flex;flex-direction:column;min-width:0;overflow:hidden;border:1px solid #dbe7d8;border-radius:24px;background:#fff;box-shadow:0 5px 22px rgb(28 55 38 / 6%);transition:transform .18s,box-shadow .18s}
body.market-reference-home .catalog-product:hover{transform:translateY(-3px);box-shadow:0 14px 30px rgb(28 55 38 / 11%)}
body.market-reference-home .catalog-product-band{position:relative;min-height:142px;display:flex;align-items:center;justify-content:center;overflow:hidden;background:var(--category-wash,#e9f1e9);color:var(--category-ink,#0b3d27)}
body.market-reference-home .catalog-product-band:after{content:"";position:absolute;width:190px;height:190px;right:-65px;top:-95px;border:1px solid currentColor;border-radius:50%;opacity:.12}
body.market-reference-home .catalog-product-category{position:absolute;top:16px;left:16px;z-index:1;display:inline-flex;align-items:center;min-height:28px;padding:0 12px;border-radius:14px;background:rgb(255 255 255 / 88%);color:#294333;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
body.market-reference-home .catalog-product-icon{position:relative;z-index:1;width:64px;height:64px;display:grid;place-items:center;border:1px solid currentColor;border-radius:20px;background:rgb(255 255 255 / 34%);color:inherit}
body.market-reference-home .catalog-product-icon svg{width:42px;height:42px;fill:none;stroke:currentColor;stroke-width:1.45;stroke-linecap:round;stroke-linejoin:round}
body.market-reference-home .catalog-product-content{display:flex;flex:1;flex-direction:column;gap:12px;padding:22px 24px 24px}
body.market-reference-home .catalog-product-link{display:block;width:100%;padding:0;border:0;background:transparent;color:inherit;text-align:left}
body.market-reference-home .catalog-product-name{display:block;min-height:54px;color:#17251c;font:700 22px/1.12 'Instrument Serif',Georgia,serif}
body.market-reference-home .catalog-product-office{display:block;color:#647268;font-size:13px;line-height:1.45}
body.market-reference-home .store-card-bottom{display:flex;flex-direction:column;gap:14px;margin-top:auto;padding-top:14px;border-top:2px dashed #dbe7d8}
body.market-reference-home .catalog-product-facts{display:flex;align-items:baseline;justify-content:space-between;gap:12px}
body.market-reference-home .catalog-product-price{color:var(--ref-green);font-size:22px;font-weight:800;font-variant-numeric:tabular-nums}
body.market-reference-home .catalog-product-code{color:#647268;font-size:11px;font-weight:700;letter-spacing:.06em;text-align:right}
body.market-reference-home .store-card-add{width:100%;min-height:50px;margin:0;border:0;border-radius:25px;background:var(--ref-green);color:#fff;font-size:14px;font-weight:700}
body.market-reference-home .store-card-add[aria-pressed="true"]{background:#e9f1e9;color:var(--ref-green);border:1px solid var(--ref-green)}
body.market-reference-home .store-cart{display:none}
body.market-reference-home .store-show-all{margin-top:30px}
body.market-reference-home #storeShowAll{min-height:52px;padding:0 28px;border:2px solid var(--ref-green);border-radius:26px;background:#fff;color:var(--ref-green);font-weight:700}
body.market-reference-home .catalog-empty{padding:40px 32px;border:1px dashed #6f8f77;border-radius:24px;background:#fff;text-align:left}
body.market-reference-home #catalogStatus{margin:0 0 12px;color:#647268;font-size:13px}
body.market-reference-home #catalogRetry{margin:0 0 12px}
body.market-reference-home .concept-dialog{max-width:min(620px,calc(100% - 28px));border:1px solid #dbe7d8;border-radius:22px;padding:28px;background:#fff;color:#17251c}
body.market-reference-home .concept-dialog::backdrop{background:rgb(8 30 18 / 55%)}
@media(max-width:900px){body.market-reference-home .tusne-results{grid-template-columns:repeat(2,minmax(0,1fr))}body.market-reference-home .ref-catalog-heading{align-items:flex-start;flex-direction:column}}
@media(max-width:600px){body.market-reference-home .tusne-results{grid-template-columns:1fr}body.market-reference-home .ref-catalog{padding-top:8px}body.market-reference-home .ref-catalog-heading h2{font-size:42px}body.market-reference-home .ref-catalog-heading h2 em{font-size:39px}body.market-reference-home .catalog-product-content{padding:20px}body.market-reference-home .catalog-product-band{min-height:126px}body.market-reference-home .catalog-product-name{min-height:0}}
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

body.market-reference-home .market-reference-hero{max-width:1366px;width:calc(100% - 48px);margin:24px auto 0;padding:0;border-radius:32px;overflow:hidden;background:#0b3d27;color:#f4f7ec}
body.market-reference-home .ref-carousel{position:relative;overflow:hidden}
body.market-reference-home .ref-carousel-track{display:flex;transition:transform .9s cubic-bezier(.77,0,.18,1)}
body.market-reference-home .ref-carousel-slide{flex:0 0 100%;min-width:0;box-sizing:border-box;min-height:560px;padding:clamp(40px,6vw,64px) clamp(20px,4vw,56px) 32px;display:grid;grid-template-columns:minmax(0,1fr) minmax(300px,.9fr);gap:40px;align-items:center;visibility:hidden;transition:visibility 0s .9s}
body.market-reference-home .ref-carousel-slide.is-active{visibility:visible;transition-delay:0s}
body.market-reference-home .ref-carousel-slide.is-active .ref-carousel-copy>*{animation:refRise .9s cubic-bezier(.2,.7,.2,1) both}
body.market-reference-home .ref-carousel-slide.is-active .ref-carousel-copy>*:nth-child(1){animation-delay:.15s}
body.market-reference-home .ref-carousel-slide.is-active .ref-carousel-copy>*:nth-child(2){animation-delay:.3s}
body.market-reference-home .ref-carousel-slide.is-active .ref-carousel-copy>*:nth-child(3){animation-delay:.45s}
body.market-reference-home .ref-carousel-slide.is-active .ref-carousel-copy>*:nth-child(4){animation-delay:.6s}
@keyframes refRise{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}
body.market-reference-home .ref-carousel-title{display:flex;flex-direction:column;gap:10px;margin:0;color:#f4f7ec;font-family:'Inter Tight',Inter,system-ui,sans-serif;font-size:clamp(2.3rem,6.2vw,5.4rem);font-weight:800;letter-spacing:-.035em;line-height:.92;text-transform:uppercase}
body.market-reference-home .ref-carousel-title em{color:var(--ref-gold);font-family:'Instrument Serif',Georgia,serif;font-size:clamp(2.2rem,5vw,4.4rem);font-style:italic;font-weight:400;letter-spacing:-.01em;line-height:1;text-transform:none}
body.market-reference-home .ref-carousel-copy{display:flex;flex-direction:column;gap:22px;min-width:0}
body.market-reference-home .ref-carousel-copy .ref-eyebrow{margin:0}
body.market-reference-home .ref-carousel-copy .ref-hero-copy{max-width:520px;margin:0;font-size:18px;line-height:1.5;color:#d4e2d4}
body.market-reference-home .ref-carousel-cta{display:inline-flex;align-items:center;gap:12px;min-height:56px;width:max-content;padding:0 28px;border-radius:28px;background:var(--ref-gold);color:#0b3d27;font-size:16px;font-weight:700;text-decoration:none}
body.market-reference-home .ref-carousel-cta span{font-size:20px}
body.market-reference-home .ref-carousel-art{position:relative;width:100%;max-width:440px;height:380px;margin:0 auto;display:flex;align-items:center;justify-content:center}
body.market-reference-home .ref-ring{position:absolute;width:320px;height:320px;border:1px solid rgb(217 244 60 / 28%);border-radius:50%}
body.market-reference-home .ref-ring-b{width:410px;height:410px;border-color:rgb(217 244 60 / 16%)}
body.market-reference-home .ref-ticket{position:relative;width:min(320px,100%);min-height:150px;padding:26px;display:flex;align-items:center;gap:20px;border-radius:20px;background:#f6f4e8;color:#0b3d27;box-shadow:0 30px 60px rgb(0 0 0 / 35%);transform:rotate(-5deg)}
body.market-reference-home .ref-ticket-icon{width:76px;height:90px;flex:none;display:grid;place-items:center;border-right:2px dashed rgb(11 61 39 / 35%);font-size:40px}
body.market-reference-home .ref-ticket strong{display:block;font-size:23px;line-height:1.1}
body.market-reference-home .ref-ticket small{display:block;margin-top:8px;color:#647268;font-size:11px;letter-spacing:.1em}
body.market-reference-home .ref-ticket-lime{background:#d9f43c}
body.market-reference-home .ref-ticket-mint{background:#c5ead8}
body.market-reference-home .ref-ticket-cream{background:#f6f4e8}
body.market-reference-home .ref-carousel-note{position:absolute;right:0;bottom:12px;padding:12px 16px;border-radius:12px 0 0 0;background:var(--ref-gold);color:#0b3d27;font-size:12px;font-weight:700;letter-spacing:.08em}
body.market-reference-home .ref-steps-art .ref-steps-ticket{position:relative;display:flex;gap:10px;padding:22px;border:1px solid rgb(217 244 60 / 50%);border-radius:20px;background:rgb(255 255 255 / 10%);transform:rotate(-5deg)}
body.market-reference-home .ref-steps-ticket b{width:48px;height:72px;display:grid;place-items:center;border-radius:10px;background:#f6f4e8;color:#0b3d27;font-size:22px}
body.market-reference-home .ref-carousel-controls{position:absolute;right:clamp(20px,4vw,56px);bottom:20px;display:flex;align-items:center;gap:12px}
body.market-reference-home .ref-carousel-controls>button{width:38px;height:38px;border:1px solid rgb(244 247 236 / 45%);border-radius:50%;background:transparent;color:#fff;font-size:18px;cursor:pointer}
body.market-reference-home .ref-carousel-dots{display:flex;align-items:center;gap:7px}
body.market-reference-home .ref-carousel-dots button{width:7px;height:7px;padding:0;border:0;border-radius:50%;background:rgb(244 247 236 / 42%);cursor:pointer}
body.market-reference-home .ref-carousel-dots button[aria-current=true]{width:24px;border-radius:8px;background:var(--ref-gold)}
body.market-reference-home .ref-carousel-counter{color:#f4f7ec;font-size:11px;font-variant-numeric:tabular-nums;letter-spacing:.08em}
body.market-reference-home .ref-catalog-preview{padding:28px 0 8px}
body.market-reference-home .ref-preview-heading{display:flex;align-items:end;justify-content:space-between;gap:20px;margin-bottom:22px}
body.market-reference-home .ref-preview-heading h2{margin:0;color:var(--ref-ink);font:700 clamp(32px,4vw,48px)/1 Inter,system-ui,sans-serif;letter-spacing:-.05em}
body.market-reference-home .ref-preview-heading p{margin:0;color:#647268;font-size:15px}
body.market-reference-home #homeFeaturedCards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
body.market-reference-home .home-featured-link{min-height:164px;display:flex;flex-direction:column;justify-content:space-between;gap:18px;padding:22px;border:1px solid #e0e5db;border-radius:18px;background:#fff;color:#17251c;text-decoration:none;box-shadow:0 5px 20px rgb(28 55 38 / 5%);transition:transform .18s,box-shadow .18s}
body.market-reference-home .home-featured-link:hover{transform:translateY(-3px);box-shadow:0 12px 28px rgb(28 55 38 / 10%)}
body.market-reference-home .home-featured-link h3{margin:0;font:600 18px/1.35 Inter,system-ui,sans-serif}
body.market-reference-home .home-featured-link span{color:#1d6a43;font-size:13px;font-weight:700}
body.market-reference-home .ref-preview-more{display:flex;justify-content:center;margin-top:24px}
body.market-reference-home .ref-preview-more a{display:inline-flex;align-items:center;gap:12px;min-height:50px;padding:0 26px;border:1px solid var(--ref-green);border-radius:26px;color:var(--ref-green);font-weight:700;text-decoration:none}
@media(max-width:900px){body.market-reference-home .ref-carousel-slide{grid-template-columns:1fr;min-height:0;padding-bottom:84px}body.market-reference-home .ref-carousel-art{height:250px;max-width:360px}body.market-reference-home #homeFeaturedCards{grid-template-columns:repeat(2,minmax(0,1fr))}body.market-reference-home .ref-carousel-controls{left:20px;right:20px;justify-content:flex-end}}
@media(max-width:600px){body.market-reference-home .market-reference-hero{width:calc(100% - 20px);margin-top:12px;border-radius:18px}body.market-reference-home .ref-carousel-slide{padding:34px 20px 82px;gap:12px}body.market-reference-home .ref-carousel-title{font-size:2.5rem}body.market-reference-home .ref-carousel-title em{font-size:2.45rem}body.market-reference-home .ref-carousel-art{height:210px}body.market-reference-home .ref-ring{width:210px;height:210px}body.market-reference-home .ref-ring-b{width:270px;height:270px}body.market-reference-home #homeFeaturedCards{grid-template-columns:1fr}body.market-reference-home .ref-preview-heading{align-items:flex-start;flex-direction:column}body.market-reference-home .ref-carousel-controls{gap:8px}body.market-reference-home .ref-carousel-counter{display:none}}
</style>
<section class="market-reference-hero" id="inicio" aria-roledescription="carousel" aria-label="Trámites destacados">
  <div class="ref-carousel" data-ref-carousel>
    <div class="ref-carousel-track" data-carousel-track aria-live="off">
      <article class="ref-carousel-slide is-active" data-carousel-slide aria-roledescription="slide" aria-label="1 de 5">
        <div class="ref-carousel-copy">
          <p class="ref-eyebrow">Posgrado / UNDC</p>
          <h1 class="ref-carousel-title"><span>Tus metas avanzan.</span><em>Tus trámites también.</em></h1>
          <p class="ref-hero-copy">Encuentra y paga tus trámites de posgrado en un solo lugar.</p>
          <form class="ref-search" action="/tienda/catalogo" method="GET" role="search">
            <input type="search" name="q" placeholder="Buscar trámite" aria-label="Buscar trámite">
            <button type="submit" aria-label="Buscar trámite">→</button>
          </form>
          <nav class="ref-quick-links" aria-label="Búsquedas rápidas">
            <a href="/tienda/catalogo?q=matrícula">Matrícula</a>
            <a href="/tienda/catalogo?q=pensiones">Pensiones</a>
            <a href="/tienda/catalogo?q=constancias">Constancias</a>
          </nav>
        </div>
        <div class="ref-carousel-art" aria-hidden="true"><span class="ref-ring"></span><span class="ref-ring ref-ring-b"></span><div class="ref-ticket"><span class="ref-ticket-icon">▤</span><span><strong>UNDC<br>MARKET</strong><small>POSGRADO · TRÁMITES</small></span></div><span class="ref-carousel-note">SERVICIOS UNIVERSITARIOS</span></div>
      </article>
      <article class="ref-carousel-slide" data-carousel-slide aria-roledescription="slide" aria-label="2 de 5" aria-hidden="true">
        <div class="ref-carousel-copy"><p class="ref-eyebrow">Concepto / Matrícula</p><h2 class="ref-carousel-title"><span>Matrícula.</span><em>Empieza tu ciclo.</em></h2><p class="ref-hero-copy">Paga tu matrícula en línea y sigue el estado de tu pedido.</p><a class="ref-carousel-cta" href="/tienda/catalogo?q=matrícula">Pagar matrícula <span>→</span></a></div>
        <div class="ref-carousel-art" aria-hidden="true"><span class="ref-ring"></span><span class="ref-ring ref-ring-b"></span><div class="ref-ticket ref-ticket-lime"><span class="ref-ticket-icon">✦</span><span><strong>MATRÍCULA</strong><small>INICIA TU CICLO</small></span></div><span class="ref-carousel-note">POSGRADO UNDC</span></div>
      </article>
      <article class="ref-carousel-slide" data-carousel-slide aria-roledescription="slide" aria-label="3 de 5" aria-hidden="true">
        <div class="ref-carousel-copy"><p class="ref-eyebrow">Concepto / Pensiones</p><h2 class="ref-carousel-title"><span>Pensiones.</span><em>Al día, sin filas.</em></h2><p class="ref-hero-copy">Cancela tus pensiones desde cualquier dispositivo.</p><a class="ref-carousel-cta" href="/tienda/catalogo?q=pensiones">Pagar pensión <span>→</span></a></div>
        <div class="ref-carousel-art" aria-hidden="true"><span class="ref-ring"></span><span class="ref-ring ref-ring-b"></span><div class="ref-ticket ref-ticket-mint"><span class="ref-ticket-icon">▣</span><span><strong>PENSIONES</strong><small>CONTINÚA TU CAMINO</small></span></div><span class="ref-carousel-note">PAGOS ACADÉMICOS</span></div>
      </article>
      <article class="ref-carousel-slide" data-carousel-slide aria-roledescription="slide" aria-label="4 de 5" aria-hidden="true">
        <div class="ref-carousel-copy"><p class="ref-eyebrow">Concepto / Constancias</p><h2 class="ref-carousel-title"><span>Constancias.</span><em>Cuando las necesites.</em></h2><p class="ref-hero-copy">Solicita y paga tus constancias sin ir a ventanilla.</p><a class="ref-carousel-cta" href="/tienda/catalogo?q=constancias">Pedir constancia <span>→</span></a></div>
        <div class="ref-carousel-art" aria-hidden="true"><span class="ref-ring"></span><span class="ref-ring ref-ring-b"></span><div class="ref-ticket ref-ticket-cream"><span class="ref-ticket-icon">▤</span><span><strong>CONSTANCIAS</strong><small>DOCUMENTOS EN UN LUGAR</small></span></div><span class="ref-carousel-note">TRÁMITES DIGITALES</span></div>
      </article>
      <article class="ref-carousel-slide" data-carousel-slide aria-roledescription="slide" aria-label="5 de 5" aria-hidden="true">
        <div class="ref-carousel-copy"><p class="ref-eyebrow">Cómo funciona</p><h2 class="ref-carousel-title"><span>Cinco pasos.</span><em>Un solo camino.</em></h2><p class="ref-hero-copy">Sigue el recorrido de tu trámite, desde elegirlo hasta recibir tu constancia.</p><a class="ref-carousel-cta" href="#como-funciona">Ver cómo funciona <span>→</span></a></div>
        <div class="ref-carousel-art ref-steps-art" aria-hidden="true"><span class="ref-ring"></span><span class="ref-ring ref-ring-b"></span><div class="ref-steps-ticket"><b>01</b><b>02</b><b>03</b><b>04</b><b>05</b></div><span class="ref-carousel-note">TU POSGRADO, MÁS CERCA</span></div>
      </article>
    </div>
    <div class="ref-carousel-controls" aria-label="Controles del carrusel">
      <button type="button" data-carousel-prev aria-label="Anterior diapositiva">←</button>
      <div class="ref-carousel-dots" role="group" aria-label="Elegir diapositiva">
        <button type="button" data-carousel-dot="0" aria-label="Ir a la diapositiva 1" aria-current="true"></button>
        <button type="button" data-carousel-dot="1" aria-label="Ir a la diapositiva 2"></button>
        <button type="button" data-carousel-dot="2" aria-label="Ir a la diapositiva 3"></button>
        <button type="button" data-carousel-dot="3" aria-label="Ir a la diapositiva 4"></button>
        <button type="button" data-carousel-dot="4" aria-label="Ir a la diapositiva 5"></button>
      </div>
      <span class="ref-carousel-counter" data-carousel-counter>01 / 05</span>
      <button type="button" data-carousel-toggle aria-label="Pausar carrusel">Ⅱ</button>
      <button type="button" data-carousel-next aria-label="Siguiente diapositiva">→</button>
    </div>
  </div>
</section>
<script>
(()=> {
  const root=document.querySelector('[data-ref-carousel]');
  if(!root)return;
  const slides=[...root.querySelectorAll('[data-carousel-slide]')];
  const track=root.querySelector('[data-carousel-track]');
  const dots=[...root.querySelectorAll('[data-carousel-dot]')];
  const counter=root.querySelector('[data-carousel-counter]');
  const toggle=root.querySelector('[data-carousel-toggle]');
  const reduced=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let index=0,paused=reduced,timer=null,hover=false,focused=false;
  const paint=()=>{
    if(track)track.style.transform='translateX(-'+(index*100)+'%)';
    slides.forEach((slide,i)=>{const active=i===index;slide.classList.toggle('is-active',active);slide.setAttribute('aria-hidden',String(!active));slide.setAttribute('aria-label',(i+1)+' de '+slides.length);});
    dots.forEach((dot,i)=>{if(i===index)dot.setAttribute('aria-current','true');else dot.removeAttribute('aria-current');});
    if(counter)counter.textContent=String(index+1).padStart(2,'0')+' / '+String(slides.length).padStart(2,'0');
  };
  const stop=()=>{if(timer)window.clearTimeout(timer);timer=null;};
  const schedule=()=>{stop();if(paused||hover||focused||reduced)return;timer=window.setTimeout(()=>{index=(index+1)%slides.length;paint();schedule();},7000);};
  const go=next=>{index=(next+slides.length)%slides.length;paint();schedule();};
  root.querySelector('[data-carousel-prev]')?.addEventListener('click',()=>go(index-1));
  root.querySelector('[data-carousel-next]')?.addEventListener('click',()=>go(index+1));
  dots.forEach((dot,i)=>dot.addEventListener('click',()=>go(i)));
  toggle?.addEventListener('click',()=>{paused=!paused;toggle.textContent=paused?'▶':'Ⅱ';toggle.setAttribute('aria-label',paused?'Reanudar carrusel':'Pausar carrusel');schedule();});
  root.addEventListener('pointerenter',event=>{if(event.pointerType==='touch')return;hover=true;stop();});
  root.addEventListener('pointerleave',event=>{if(event.pointerType==='touch')return;hover=false;schedule();});
  root.addEventListener('focusin',()=>{focused=true;stop();});
  root.addEventListener('focusout',event=>{if(!root.contains(event.relatedTarget)){focused=false;schedule();}});
  let touchX=null;
  root.addEventListener('touchstart',event=>{touchX=event.touches[0]?.clientX??null;},{passive:true});
  root.addEventListener('touchend',event=>{if(touchX===null)return;const delta=event.changedTouches[0].clientX-touchX;touchX=null;if(Math.abs(delta)>50)go(index+(delta<0?1:-1));},{passive:true});
  paint();schedule();
})();
</script>
@endsection

@section('content')
<section class="ref-catalog-shell" id="marketHome" aria-label="Trámites destacados de Posgrado">
  <div class="ref-catalog-preview">
    <div class="ref-preview-heading"><div><p class="ref-catalog-kicker">Catálogo institucional</p><h2>Trámites destacados</h2></div><p>Una vista rápida de los conceptos disponibles.</p></div>
    <div id="homeFeaturedCards" aria-live="polite"><p>Cargando trámites disponibles…</p></div>
    <div class="ref-preview-more"><a href="/tienda/catalogo">Ver los otros trámites <span aria-hidden="true">→</span></a></div>
  </div>
  <div class="sr-only" aria-hidden="true">
    <div class="catalog-office" id="catalogOfficeControls"><label for="catalogOffice">Oficina responsable</label><select id="catalogOffice" disabled><option value="">Cargando oficinas…</option></select></div>
    <button class="detail-button" id="catalogRetry" type="button" hidden>Reintentar</button>
    <p id="catalogStatus" role="status" aria-live="polite">Cargando catálogo…</p>
    <nav id="storeCategoryChips"></nav>
  </div>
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
