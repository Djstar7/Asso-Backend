<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $title }} · ASSO</title>
<meta name="description" content="{{ $summary }}">
<link rel="canonical" href="{{ $canonicalUrl }}">
<link rel="icon" href="{{ asset('favicon.ico') }}">
<meta name="theme-color" content="#fc9141">
@if($kind === 'unavailable')
<meta name="robots" content="noindex">
@else
<meta property="og:site_name" content="ASSO">
<meta property="og:type" content="{{ $kind === 'product' ? 'product' : 'website' }}">
<meta property="og:title" content="{{ $price ? $title.' — '.$price : $title }}">
<meta property="og:description" content="{{ $summary }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
@if($image)
<meta property="og:image" content="{{ $image }}">
@endif
<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
@endif
@if($platform === 'ios' && $iosAppId)
<meta name="apple-itunes-app" content="app-id={{ $iosAppId }}, app-argument={{ $canonicalUrl }}">
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap">
<style>
@verbatim
/* Même système que l'application (AppBrandColors, AppDesign) et que la page /app. */
:root{
  --orange:#fc9141;--orange-press:#ef751f;--orange-text:#9a4108;--on-accent:#fff;
  --chip:#fff2e8;--chip-line:#ffd3b2;
  --bg:#f2f2f0;--panel:#fff;--sunk:#eaeae7;--ink:#1a1a18;--muted:#5f5f5a;--faint:#80807b;--line:#e6e6e3;
  --ok:#1f7a4d;--ok-bg:#eaf5ef;
  --shadow:26,26,24;
  --font:-apple-system,"SF Pro Text",Roboto,"Segoe UI",system-ui,sans-serif;
  --r-sm:10px;--r-md:14px;--r-lg:18px;--r-xl:24px;
}
@media (prefers-color-scheme:dark){:root{
  --orange-text:#fc9141;--chip:#32322f;--chip-line:#474743;
  --bg:#121211;--panel:#1b1b1a;--sunk:#242423;--ink:#f2f2f0;--muted:#a8a8a3;--faint:#80807b;--line:#32322f;
  --ok:#4cc483;--ok-bg:#16291f;color-scheme:dark}}

*{box-sizing:border-box}
html{-webkit-text-size-adjust:100%}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 var(--font);-webkit-font-smoothing:antialiased}
img{display:block;max-width:100%}
a{color:inherit}
h1,h2,h3,p{margin:0}
:focus-visible{outline:3px solid var(--orange);outline-offset:2px;border-radius:8px}
.wrap{max-width:1080px;margin:0 auto;padding-left:max(16px,env(safe-area-inset-left));padding-right:max(16px,env(safe-area-inset-right))}
.ic{width:18px;height:18px;flex:none}

/* Barre du haut */
.top{position:sticky;top:0;z-index:10;background:color-mix(in srgb,var(--panel) 92%,transparent);backdrop-filter:saturate(1.4) blur(12px);-webkit-backdrop-filter:saturate(1.4) blur(12px);border-bottom:1px solid var(--line);padding-top:env(safe-area-inset-top)}
.top .wrap{display:flex;align-items:center;justify-content:space-between;gap:12px;height:60px}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none;font-weight:900;font-size:1.15rem;letter-spacing:-.01em}
.brand img{width:34px;height:auto;border-radius:10px;background:#fff;padding:3px;border:1px solid var(--line)}
.pill{display:inline-flex;align-items:center;gap:8px;font-weight:700;font-size:.9rem;text-decoration:none;padding:9px 16px;border-radius:999px;background:var(--orange);color:var(--on-accent)}

main{padding-block:20px 140px}
@media (min-width:860px){main{padding-block:32px 56px}}

/* Cartes */
.card{background:var(--panel);border:1px solid var(--line);border-radius:var(--r-xl)}
.section-title{font-size:1.05rem;font-weight:700;margin-bottom:10px}

/* Fiche produit */
.product{display:grid;gap:16px}
@media (min-width:860px){.product{grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);gap:28px;align-items:start}.product .side{position:sticky;top:84px}}
.gallery{overflow:hidden}
.stage{position:relative}
.track{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none}
.track::-webkit-scrollbar{display:none}
.slide{flex:0 0 100%;scroll-snap-align:center;aspect-ratio:1;background:#fff;display:grid;place-items:center}
.slide img{width:100%;height:100%;object-fit:contain}
.noimg{aspect-ratio:1;display:grid;place-items:center;background:var(--sunk);color:var(--faint)}
.noimg svg{width:64px;height:64px}
.count{position:absolute;right:14px;bottom:14px;font-size:.8rem;font-weight:700;padding:5px 10px;border-radius:999px;background:rgba(26,26,24,.72);color:#fff;font-variant-numeric:tabular-nums}
.thumbs{display:flex;gap:8px;padding:12px;border-top:1px solid var(--line);overflow-x:auto}
.thumbs button{flex:none;width:64px;height:64px;padding:0;border-radius:var(--r-sm);border:2px solid transparent;background:#fff;overflow:hidden;cursor:pointer}
.thumbs button[aria-current="true"]{border-color:var(--orange)}
.thumbs img{width:100%;height:100%;object-fit:cover}

.info{padding:22px;display:grid;gap:14px}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{display:inline-flex;align-items:center;gap:6px;font-size:.78rem;font-weight:700;padding:5px 10px;border-radius:999px;background:var(--chip);border:1px solid var(--chip-line);color:var(--orange-text)}
.chip.ok{background:var(--ok-bg);border-color:transparent;color:var(--ok)}
.chip .ic{width:14px;height:14px}
.info h1{font-size:clamp(1.4rem,3vw,1.85rem);line-height:1.2;font-weight:700;letter-spacing:-.01em;overflow-wrap:anywhere;text-wrap:balance}
.price{font-size:clamp(1.6rem,3.6vw,2.1rem);font-weight:900;color:var(--orange-press);letter-spacing:-.01em;font-variant-numeric:tabular-nums}
.note{display:flex;gap:10px;align-items:flex-start;font-size:.88rem;color:var(--muted);padding:12px 14px;border-radius:var(--r-md);background:var(--sunk)}
.note .ic{color:var(--ok);margin-top:2px}

.seller{display:flex;align-items:center;gap:14px;padding:14px;text-decoration:none;border-radius:var(--r-lg);border:1px solid var(--line);background:var(--panel);transition:border-color .2s}
@media (any-pointer:fine){a.seller:hover{border-color:var(--chip-line)}}
.avatar{width:52px;height:52px;border-radius:50%;flex:none;object-fit:cover;background:var(--chip);color:var(--orange-text);display:grid;place-items:center;font-weight:900;font-size:1.1rem;border:1px solid var(--line)}
.seller .who{min-width:0;flex:1;display:block}
.seller small{display:block;font-size:.78rem;color:var(--faint);font-weight:500}
.seller strong{display:flex;align-items:center;gap:6px;font-size:1rem;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.seller strong .ic{color:var(--ok);width:16px;height:16px}
.seller .city{display:block;font-size:.85rem;color:var(--muted)}
.seller .go{color:var(--faint)}

.desc{padding:22px}
.desc p{white-space:pre-line;overflow-wrap:anywhere;color:var(--ink)}

/* Encart application */
.inapp{padding:22px;display:grid;gap:14px;background:var(--panel)}
.inapp h2{font-size:1.15rem;font-weight:700}
.inapp p{color:var(--muted);font-size:.93rem}
.stores{display:flex;flex-wrap:wrap;gap:10px}
.inapp .stores{flex-direction:column}
.inapp .btn{flex:none;width:100%}
.btn{flex:1 1 180px;display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:50px;padding:12px 18px;border-radius:var(--r-md);font-weight:700;font-size:.95rem;text-decoration:none;text-align:center;border:1.5px solid var(--orange);transition:background .2s,transform .15s}
.btn:active{transform:scale(.98)}
.btn.primary{background:var(--orange);color:var(--on-accent)}
.btn.secondary{background:var(--panel);color:var(--orange-text)}
@media (any-pointer:fine){.btn.primary:hover{background:var(--orange-press);border-color:var(--orange-press)}}

/* Boutique */
.shop-head{overflow:hidden;isolation:isolate}
.shop-head .band{position:relative;display:block;width:100%;height:clamp(140px,24vw,220px);background:var(--sunk);overflow:hidden}
.shop-head .cover{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.shop-head .cover[hidden]{display:none}
.shop-head .mosaic{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);height:100%}
.shop-head .mosaic img{width:100%;height:100%;min-height:0;object-fit:cover}
.shop-head .plain{height:100%;background:var(--sunk) var(--shop-placeholder) center / 100px no-repeat}
.shop-head .body{position:relative;z-index:1;padding:0 22px 22px;margin-top:-44px;display:grid;gap:12px}
.shop-head .avatar{width:92px;height:92px;font-size:2rem;border:4px solid var(--panel)}
.shop-head h1{font-size:clamp(1.5rem,3.4vw,2rem);font-weight:900;letter-spacing:-.01em;overflow-wrap:anywhere}
.meta{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:.9rem;color:var(--muted)}
.meta span{display:inline-flex;align-items:center;gap:6px}
.shop-head p.about{color:var(--muted);max-width:68ch;white-space:pre-line;overflow-wrap:anywhere}
.shop-layout{display:grid;gap:16px}
@media (min-width:860px){.shop-layout{grid-template-columns:minmax(0,1fr) 320px;gap:28px;align-items:start}.shop-layout .side{position:sticky;top:84px}}

.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
@media (min-width:620px){.grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
.item{display:flex;flex-direction:column;text-decoration:none;background:var(--panel);border:1px solid var(--line);border-radius:var(--r-lg);overflow:hidden;transition:transform .2s,box-shadow .2s}
@media (any-pointer:fine){.item:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(var(--shadow),.08)}}
.item .ph{aspect-ratio:1;background:#fff;border-bottom:1px solid var(--line)}
.item .ph img{width:100%;height:100%;object-fit:cover}
.item .ph.empty{background:var(--sunk)}
.item div.t{padding:10px 12px 12px;display:grid;gap:4px}
.item strong{font-size:.9rem;font-weight:500;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.7em}
.item span{color:var(--orange-press);font-weight:900;font-size:.95rem;font-variant-numeric:tabular-nums}
.empty-state{padding:36px 22px;text-align:center;color:var(--muted)}

/* Contenu indisponible */
.gone{max-width:460px;margin:8vh auto 0;padding:36px 26px;text-align:center;display:grid;gap:14px;justify-items:center}
.gone .badge{width:72px;height:72px;border-radius:50%;display:grid;place-items:center;background:var(--chip);color:var(--orange-text)}
.gone .badge svg{width:34px;height:34px}
.gone h1{font-size:1.45rem;font-weight:700}
.gone p{color:var(--muted)}

/* Barre d'action téléphone */
.bar{position:fixed;left:0;right:0;bottom:0;z-index:10;background:color-mix(in srgb,var(--panel) 94%,transparent);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border-top:1px solid var(--line);padding:12px max(16px,env(safe-area-inset-right)) calc(12px + env(safe-area-inset-bottom)) max(16px,env(safe-area-inset-left))}
.bar .row{max-width:640px;margin:0 auto;display:flex;gap:10px}
.bar .btn{flex:1 1 0}
.bar .price-mini{display:none}
@media (min-width:860px){.bar{display:none}main{padding-bottom:56px}}

.foot{padding-block:28px 24px;color:var(--faint);font-size:.85rem;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
.foot a{color:var(--muted);text-decoration:none;font-weight:600}
@media (prefers-reduced-motion:reduce){*{transition:none!important;scroll-behavior:auto!important}}
@endverbatim
</style>
</head>
<body>
@php
    $initial = mb_strtoupper(mb_substr((string) ($kind === 'shop' ? $title : $shopName), 0, 1));
    $isMobile = $platform !== 'desktop';
    $images = $gallery !== [] ? $gallery : array_values(array_filter([$image]));
@endphp

<header class="top">
    <div class="wrap">
        <a class="brand" href="{{ route('download') }}"><img src="{{ asset('landing/logo.webp') }}" alt="" width="34" height="47">ASSO</a>
        @if($isMobile)
            <a class="pill" href="{{ $openUrl }}" data-open>{{ __('share.open_app') }}</a>
        @else
            <a class="pill" href="{{ route('download') }}">{{ __('share.get_app') }}</a>
        @endif
    </div>
</header>

<main class="wrap">
@if($kind === 'product')
    <div class="product">
        <div class="card gallery">
            @if($images !== [])
                <div class="stage">
                <div class="track" id="track">
                    @foreach($images as $i => $src)
                        <div class="slide"><img data-media-fallback="{{ asset('images/product-placeholder.svg') }}" src="{{ $src }}" alt="{{ $title }}" @if($i > 0) loading="lazy" @endif></div>
                    @endforeach
                </div>
                @if(count($images) > 1)
                    <span class="count" id="count" aria-live="polite">1 / {{ count($images) }}</span>
                @endif
                </div>
                @if(count($images) > 1)
                    <div class="thumbs" role="tablist">
                        @foreach($images as $i => $src)
                            <button type="button" data-i="{{ $i }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}" aria-label="{{ __('share.photo', ['number' => $i + 1, 'total' => count($images)]) }}"><img data-media-fallback="{{ asset('images/product-placeholder.svg') }}" src="{{ $src }}" alt="" loading="lazy"></button>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="noimg"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/></svg></div>
            @endif
        </div>

        <div class="side" style="display:grid;gap:16px">
            <div class="card info">
                @if($isWholesale || $freeDelivery)
                    <div class="chips">
                        @if($isWholesale)
                            <span class="chip"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7l9-4 9 4-9 4-9-4zM3 12l9 4 9-4M3 17l9 4 9-4"/></svg>{{ __('share.wholesale') }}</span>
                        @endif
                        @if($freeDelivery)
                            <span class="chip ok"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg>{{ __('share.free_delivery') }}</span>
                        @endif
                    </div>
                @endif
                <h1>{{ $title }}</h1>
                @if($price)
                    <p class="price">{{ $price }}</p>
                @endif

                @if($shopName)
                    <a class="seller" href="{{ $shopUrl }}">
                        @if($shopLogo)
                            <img class="avatar" data-media-fallback="{{ asset('images/shop-placeholder.svg') }}" src="{{ $shopLogo }}" alt="" width="52" height="52">
                        @else
                            <span class="avatar" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="width:55%;height:55%"><path d="M4 9l1.5-5h13L20 9M4 9h16v11H4zM9 20v-5h6v5"/></svg></span>
                        @endif
                        <span class="who">
                            <small>{{ __('share.sold_by') }}</small>
                            <strong>{{ $shopName }}<svg class="ic" viewBox="0 0 24 24" fill="currentColor" aria-label="{{ __('share.verified_shop') }}"><path d="M12 2l2.4 1.8 3-.2.9 2.9 2.5 1.7-1 2.8 1 2.8-2.5 1.7-.9 2.9-3-.2L12 22l-2.4-1.8-3 .2-.9-2.9-2.5-1.7 1-2.8-1-2.8 2.5-1.7.9-2.9 3 .2z"/><path d="M8.5 12.2l2.3 2.3 4.7-4.8" stroke="#fff" stroke-width="2" fill="none"/></svg></strong>
                            @if($shopCity)<span class="city">{{ $shopCity }}</span>@endif
                        </span>
                        <svg class="ic go" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </a>
                @endif

                <p class="note"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>{{ __('share.protected') }}</p>
            </div>

            @if($description !== '')
                <div class="card desc">
                    <h2 class="section-title">{{ __('share.description') }}</h2>
                    <p>{{ $description }}</p>
                </div>
            @endif

            @include('public.partials.share-inapp', ['text' => __('share.in_app_text')])
        </div>
    </div>

@elseif($kind === 'shop')
    <div class="shop-layout">
        <div style="display:grid;gap:16px;min-width:0">
            <div class="card shop-head" style="--shop-placeholder:url('{{ asset('images/shop-placeholder.svg') }}')">
                <div class="band" aria-hidden="true">
                    @if($products->pluck('image')->filter()->isNotEmpty())
                        <div class="mosaic">
                            @foreach($products->pluck('image')->filter()->take(4) as $src)<img data-media-fallback="{{ asset('images/product-placeholder.svg') }}" src="{{ $src }}" alt="">@endforeach
                        </div>
                    @else
                        <div class="plain"></div>
                    @endif
                    @if($cover)
                        <img class="cover" data-cover src="{{ $cover }}" alt="">
                    @endif
                </div>
                <div class="body">
                    @if($shopLogo)
                        <img class="avatar" data-media-fallback="{{ asset('images/shop-placeholder.svg') }}" src="{{ $shopLogo }}" alt="" width="92" height="92">
                    @else
                        <span class="avatar" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="width:55%;height:55%"><path d="M4 9l1.5-5h13L20 9M4 9h16v11H4zM9 20v-5h6v5"/></svg></span>
                    @endif
                    <h1>{{ $title }}</h1>
                    <div class="meta">
                        <span class="chip ok"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>{{ __('share.verified_shop') }}</span>
                        @if($shopCity)
                            <span><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0119 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>{{ $shopCity }}</span>
                        @endif
                        <span><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 9l1.5-5h13L20 9M4 9h16v11H4z"/></svg>{{ trans_choice('share.products_count', $productCount, ['count' => $productCount]) }}</span>
                    </div>
                    @if($description !== '')
                        <p class="about">{{ $description }}</p>
                    @endif
                </div>
            </div>

            <div>
                <h2 class="section-title">{{ __('share.shop_products') }}</h2>
                @if($products->isNotEmpty())
                    <div class="grid">
                        @foreach($products as $item)
                            <a class="item" href="{{ $item['url'] }}">
                                <div class="ph"><img data-media-fallback="{{ asset('images/product-placeholder.svg') }}" src="{{ $item['image'] ?: asset('images/product-placeholder.svg') }}" alt="" loading="lazy"></div>
                                <div class="t">
                                    <strong>{{ $item['name'] }}</strong>
                                    @if($item['price'])<span>{{ $item['price'] }}</span>@endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="card empty-state">{{ __('share.no_products') }}</div>
                @endif
            </div>
        </div>
        <div class="side">
            @include('public.partials.share-inapp', ['text' => __('share.in_app_text_shop')])
        </div>
    </div>

@else
    <div class="card gone">
        <span class="badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 9l1.5-5h13L20 9M4 9h16v11H4z"/><path d="M10 14h4"/></svg></span>
        <h1>{{ $title }}</h1>
        <p>{{ $summary }}</p>
        <div class="stores" style="width:100%">
            <a class="btn primary" href="{{ route('download') }}">{{ __('share.discover') }}</a>
        </div>
    </div>
@endif

    <footer class="foot">
        <span>© {{ date('Y') }} ASSO Market Place</span>
        <a href="{{ route('download') }}">{{ __('share.discover') }}</a>
    </footer>
</main>

@if($isMobile)
    <nav class="bar">
        <div class="row">
            <a class="btn primary" id="open-app" href="{{ $openUrl }}" data-open>{{ __('share.open_app') }}</a>
            <a class="btn secondary" href="{{ $storeUrl }}">{{ __('share.get_app') }}</a>
        </div>
    </nav>
@endif

<script>
(function () {
    // Covers reveal the product mosaic on failure; other photos use a bundled icon.
    // Check complete images too: a cached error can occur before this script runs.
    function mediaFailed(img) {
        if (img.hasAttribute('data-cover')) {
            img.hidden = true;
            return;
        }
        var fallback = img.getAttribute('data-media-fallback');
        if (fallback) {
            img.removeAttribute('data-media-fallback');
            img.src = fallback;
        }
    }
    document.querySelectorAll('img[data-cover], img[data-media-fallback]').forEach(function (img) {
        img.addEventListener('error', function () { mediaFailed(img); });
        if (img.complete && img.naturalWidth === 0) mediaFailed(img);
    });
    var track = document.getElementById('track');
    if (track) {
        var thumbs = document.querySelectorAll('.thumbs button'), count = document.getElementById('count');
        var total = track.children.length;
        function current() { return Math.round(track.scrollLeft / track.clientWidth); }
        function mark(i) {
            thumbs.forEach(function (b, n) { b.setAttribute('aria-current', n === i ? 'true' : 'false'); });
            if (count) count.textContent = (i + 1) + ' / ' + total;
        }
        track.addEventListener('scroll', function () { mark(current()); }, { passive: true });
        thumbs.forEach(function (b) {
            b.addEventListener('click', function () {
                track.scrollTo({ left: track.clientWidth * Number(b.dataset.i), behavior: 'smooth' });
            });
        });
    }
@if($platform === 'ios')
    // Sans l'application, iOS reste sur la page : le magasin prend le relais.
    document.querySelectorAll('[data-open]').forEach(function (a) {
        a.addEventListener('click', function () {
            setTimeout(function () {
                if (!document.hidden) { window.location.href = @json($storeUrl); }
            }, 1500);
        });
    });
@endif
})();
</script>
</body>
</html>
