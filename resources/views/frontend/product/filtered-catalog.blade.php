@extends('frontend.layouts.app')

@section('title', $title)

@push('header_script')
    <link rel="stylesheet" href="{{ asset_v('frontend/assets/vendor/ion-rangeslider/css/ion.rangeSlider.css') }}">
    <style>
        .catalog-filter-panel { background: #fff; }
        .catalog-filter-section { border-bottom: 1px solid #e8e8e8; margin-bottom: 1.25rem; padding-bottom: 1.25rem; }
        .catalog-filter-list { max-height: 260px; overflow-y: auto; }
        .catalog-category-list { max-height: none; overflow: visible; }
        .catalog-filter-option { align-items: baseline; display: flex; gap: .5rem; margin-bottom: .45rem; }
        .catalog-filter-option input { flex: 0 0 auto; }
        .catalog-category-row { align-items: flex-start; display: flex; gap: .5rem; justify-content: space-between; }
        .catalog-category-row .catalog-filter-option { flex: 1; }
        .catalog-category-toggle { background: transparent; border: 0; color: #767676; cursor: pointer; line-height: 1; padding: 2px 6px; }
        .catalog-category-toggle::before { content: '+'; }
        .catalog-category-toggle[aria-expanded="true"]::before { content: '-'; }
        .catalog-subcategories { border-left: 1px solid #e5e5e5; margin: 4px 0 0 8px; padding-left: 10px; }
        .catalog-price-card { background: linear-gradient(145deg, #fff 0%, #fff8f9 100%); border: 1px solid #eee; border-radius: 10px; padding: 16px; }
        .catalog-price-heading { align-items: center; display: flex; gap: 10px; margin-bottom: 12px; }
        .catalog-price-icon { align-items: center; background: #fff0f2; border-radius: 9px; color: #dd3445; display: inline-flex; flex: 0 0 36px; height: 36px; justify-content: center; width: 36px; }
        .catalog-price-heading h3 { color: #252525; font-size: 15px; font-weight: 700; margin: 0; }
        .catalog-price-heading p { color: #858585; font-size: 12px; margin: 2px 0 0; }
        .catalog-price-card .irs { margin: 2px 5px 0; }
        .catalog-price-card .irs-line, .catalog-price-card .irs-bar { height: 5px; }
        .catalog-price-card .irs-line { background: #e6e8ed; }
        .catalog-price-card .irs-bar { background: #dd3445; }
        .catalog-price-card .irs-slider { background: #fff; border: 2px solid #dd3445; box-shadow: 0 1px 5px rgba(0,0,0,.18); height: 18px; width: 18px; }
        .catalog-price-values { align-items: center; display: flex; gap: 8px; justify-content: space-between; margin: 12px 0 14px; }
        .catalog-price-value { background: #fff; border: 1px solid #eee; border-radius: 7px; display: flex; flex: 1; flex-direction: column; gap: 3px; min-width: 0; padding: 7px 9px; }
        .catalog-price-value span { color: #858585; font-size: 11px; }
        .catalog-price-input { align-items: center; color: #292929; display: flex; font-size: 14px; font-weight: 700; gap: 3px; }
        .catalog-price-value input { border: 0; color: inherit; font: inherit; min-width: 0; outline: 0; padding: 0; width: 100%; }
        .catalog-price-separator { color: #aaa; font-size: 18px; }
        .catalog-price-apply { background: #dd3445; border: 0; border-radius: 6px; color: #fff; cursor: pointer; flex: 1; font-size: 13px; font-weight: 700; min-height: 38px; }
        .catalog-price-apply:hover, .catalog-price-apply:focus { background: #bf2637; color: #fff; }
        .catalog-filter-backdrop { display: none; }
        .catalog-results[aria-busy="true"] { opacity: .55; pointer-events: none; }
        @media (max-width: 1199px) {
            .catalog-ready .catalog-filter-panel { bottom: 0; left: 0; max-width: 90vw; overflow-y: auto; padding: 1.25rem; position: fixed; top: 0; transform: translateX(-105%); transition: transform .2s, visibility .2s; visibility: hidden; width: 320px; z-index: 1051; }
            .catalog-ready .catalog-filter-panel.is-open { transform: translateX(0); visibility: visible; }
            .catalog-filter-backdrop.is-open { background: rgba(0,0,0,.45); display: block; inset: 0; position: fixed; z-index: 1050; }
        }
    </style>
@endpush

@section('content')
    <div class="container">
        <nav aria-label="breadcrumb" class="my-md-3">
            <ol class="breadcrumb mb-3">
                <li class="breadcrumb-item"><a href="{{ route('index') }}">Home</a></li>
                @if ($parentCategory)
                    <li class="breadcrumb-item"><a href="{{ route('category', $parentCategory->slug) }}">{{ $parentCategory->name }}</a></li>
                @endif
                <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
            </ol>
        </nav>

        <div class="row mb-8">
            <div class="col-12 col-xl-3">
                <button type="button" class="btn btn-outline-primary d-xl-none w-100 mb-3" id="catalog-open"
                    aria-controls="catalog-filters" aria-expanded="false">
                    <i class="fas fa-filter mr-2" aria-hidden="true"></i> Filters
                </button>
                <div class="catalog-filter-backdrop" id="catalog-backdrop"></div>
                <aside id="catalog-filters" class="catalog-filter-panel p-3" aria-label="Product filters">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-4">
                        <h2 class="font-size-18 mb-0">Filters</h2>
                        <button type="button" class="btn btn-sm d-xl-none" id="catalog-close" aria-label="Close filters">&times;</button>
                    </div>
                    <form id="catalog-filter-form" method="get" action="{{ request()->url() }}">
                        <input type="hidden" name="filters_active" value="1">
                        <a href="{{ request()->url() }}?filters_active=1" class="btn btn-sm btn-outline-secondary mb-4" id="catalog-reset">Reset filters</a>
                        <section class="catalog-filter-section">
                            <h3 class="font-size-14 font-weight-bold mb-3">Categories</h3>
                            <div class="catalog-category-list catalog-filter-tree">
                                @foreach ($categories as $categoryItem)
                                    @php
                                        $expanded = in_array($categoryItem->id, $filters['category_ids'])
                                            || $categoryItem->subcategories->contains(fn ($item) => in_array($item->id, $filters['subcategory_ids']));
                                    @endphp
                                    <div class="mb-2" data-category-group>
                                        <div class="catalog-category-row">
                                            <label class="catalog-filter-option">
                                                <input type="checkbox" name="category_ids[]" value="{{ $categoryItem->id }}"
                                                    data-category @checked(in_array($categoryItem->id, $filters['category_ids']))>
                                                <span>{{ $categoryItem->name }} <small class="text-muted">({{ $categoryItem->products_count }})</small></span>
                                            </label>
                                            @if ($categoryItem->subcategories->isNotEmpty())
                                                <button type="button" class="catalog-category-toggle" data-category-toggle
                                                    aria-expanded="{{ $expanded ? 'true' : 'false' }}"
                                                    aria-label="Toggle {{ $categoryItem->name }} subcategories"></button>
                                            @endif
                                        </div>
                                        @if ($categoryItem->subcategories->isNotEmpty())
                                            <div class="catalog-subcategories {{ $expanded ? '' : 'd-none' }}" data-subcategory-list>
                                                    @foreach ($categoryItem->subcategories as $subcategoryItem)
                                                        <label class="catalog-filter-option">
                                                            <input type="checkbox" name="subcategory_ids[]" value="{{ $subcategoryItem->id }}"
                                                                data-subcategory @checked(in_array($subcategoryItem->id, $filters['subcategory_ids']))>
                                                            <span>{{ $subcategoryItem->name }} <small class="text-muted">({{ $subcategoryItem->products_count }})</small></span>
                                                        </label>
                                                    @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </section>
                        <section class="catalog-filter-section">
                            <h3 class="font-size-14 font-weight-bold mb-3">Brands</h3>
                            <div class="catalog-filter-list">
                                @foreach ($brands as $brandItem)
                                    <label class="catalog-filter-option">
                                        <input type="checkbox" name="brand_ids[]" value="{{ $brandItem->id }}"
                                            @checked(in_array($brandItem->id, $filters['brand_ids']))>
                                        <span>{{ $brandItem->name }} <small class="text-muted">({{ $brandItem->products_count }})</small></span>
                                    </label>
                                @endforeach
                            </div>
                        </section>
                        <section class="catalog-price-card">
                            <div class="catalog-price-heading">
                                <span class="catalog-price-icon" aria-hidden="true"><i class="fas fa-tag"></i></span>
                                <div><h3>Price range</h3><p>Choose your budget</p></div>
                            </div>
                            <input type="text" id="catalog-price-slider" aria-label="Product price range">
                            <div class="catalog-price-values">
                                <label class="catalog-price-value mb-0"><span>Minimum</span>
                                    <div class="catalog-price-input">৳
                                        <input type="number" name="min_price" min="0"
                                            step="any" value="{{ $filters['min_price'] ?? 0 }}" placeholder="0">
                                    </div>
                                </label>
                                <span class="catalog-price-separator" aria-hidden="true">–</span>
                                <label class="catalog-price-value mb-0"><span>Maximum</span>
                                    <div class="catalog-price-input">৳
                                        <input type="number" name="max_price" min="0"
                                            step="any" value="{{ $filters['max_price'] ?? $priceMax }}" placeholder="{{ $priceMax }}">
                                    </div>
                                </label>
                            </div>
                            @error('max_price') <p class="text-danger small mt-2">{{ $message }}</p> @enderror
                            <button type="submit" class="catalog-price-apply">Apply filter</button>
                        </section>
                        <noscript><button type="submit" class="btn btn-primary btn-sm text-white">Apply filters</button></noscript>
                    </form>
                </aside>
            </div>
            <div class="col-12 col-xl-9">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h1 class="font-size-25 mb-0">{{ $title }}</h1>
                    <label class="mb-0">
                        <span class="sr-only">Sort products</span>
                        <select name="sort" form="catalog-filter-form" class="form-control form-control-sm" id="catalog-sort">
                            <option value="">Sort by</option>
                            <option value="low" @selected($filters['sort'] === 'low')>Price: Low to High</option>
                            <option value="high" @selected($filters['sort'] === 'high')>Price: High to Low</option>
                            <option value="aToz" @selected($filters['sort'] === 'aToz')>Name: A to Z</option>
                            <option value="zToa" @selected($filters['sort'] === 'zToa')>Name: Z to A</option>
                            <option value="pop" @selected($filters['sort'] === 'pop')>Popular</option>
                        </select>
                    </label>
                </div>
                <div id="catalog-error" class="alert alert-danger d-none" role="alert">
                    <span></span> <button type="button" class="btn btn-link p-0" id="catalog-retry">Try again</button>
                </div>
                <div id="catalog-results" class="catalog-results" aria-live="polite">
                    @include('frontend.product.partials.catalog-results')
                </div>
            </div>
        </div>
        @if ($banner)
            <div class="mb-4">
                <a href="{{ $banner->url }}" class="d-block text-gray-90">
                    <img src="{{ asset($banner->image) }}" alt="Banner" class="img-fluid w-100 banner-image" loading="lazy">
                </a>
            </div>
        @endif
    </div>
@endsection

@push('footer_script')
    <script src="{{ asset_v('frontend/assets/vendor/ion-rangeslider/js/ion.rangeSlider.min.js') }}"></script>
    <script>
        (function () {
            const form = document.getElementById('catalog-filter-form');
            const results = document.getElementById('catalog-results');
            const error = document.getElementById('catalog-error');
            const open = document.getElementById('catalog-open');
            const panel = document.getElementById('catalog-filters');
            const backdrop = document.getElementById('catalog-backdrop');
            const min = form.elements.min_price;
            const max = form.elements.max_price;
            let controller;
            let retryUrl;

            function togglePanel(show) {
                panel.classList.toggle('is-open', show);
                backdrop.classList.toggle('is-open', show);
                open.setAttribute('aria-expanded', show ? 'true' : 'false');
                if (show) document.getElementById('catalog-close').focus();
                else open.focus();
            }
            open.addEventListener('click', () => togglePanel(true));
            document.getElementById('catalog-close').addEventListener('click', () => togglePanel(false));
            backdrop.addEventListener('click', () => togglePanel(false));
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && panel.classList.contains('is-open')) togglePanel(false);
            });

            $('#catalog-price-slider').ionRangeSlider({
                type: 'double', min: 0, max: {{ $priceMax }}, prefix: '৳',
                from: {{ (float) ($filters['min_price'] ?? 0) }},
                to: {{ (float) ($filters['max_price'] ?? $priceMax) }},
                onFinish: function (data) { min.value = data.from; max.value = data.to; }
            });
            const slider = $('#catalog-price-slider').data('ionRangeSlider');
            document.documentElement.classList.add('catalog-ready');
            panel.querySelectorAll('[data-category-toggle]').forEach(button => {
                button.addEventListener('click', () => {
                    const expanded = button.getAttribute('aria-expanded') === 'true';
                    button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                    button.closest('[data-category-group]').querySelector('[data-subcategory-list]').classList.toggle('d-none', expanded);
                });
            });
            [min, max].forEach(input => input.addEventListener('change', () => {
                const lower = min.value === '' ? 0 : Number(min.value);
                const upper = max.value === '' ? {{ $priceMax }} : Number(max.value);
                if (lower >= 0 && upper >= lower) {
                    slider.update({ max: Math.max({{ $priceMax }}, upper), from: lower, to: upper });
                }
            }));

            function formUrl() {
                const params = new URLSearchParams(new FormData(form));
                for (const key of ['min_price', 'max_price', 'sort']) {
                    if (!params.get(key)) params.delete(key);
                }
                return form.action + '?' + params.toString();
            }

            async function refresh(url) {
                if (controller) controller.abort();
                controller = new AbortController();
                const current = controller;
                retryUrl = url;
                error.classList.add('d-none');
                results.setAttribute('aria-busy', 'true');
                try {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        signal: current.signal
                    });
                    if (!response.ok) {
                        const body = await response.json().catch(() => null);
                        throw new Error(body && body.message ? body.message : 'Could not update products.');
                    }
                    const data = await response.json();
                    if (current !== controller) return;
                    results.innerHTML = data.html;
                    history.pushState({}, '', url);
                } catch (exception) {
                    if (exception.name !== 'AbortError' && current === controller) {
                        error.querySelector('span').textContent = exception.message;
                        error.classList.remove('d-none');
                    }
                } finally {
                    if (current === controller) results.removeAttribute('aria-busy');
                }
            }
            form.addEventListener('submit', event => { event.preventDefault(); refresh(formUrl()); });
            form.addEventListener('change', event => {
                if (event.target.type !== 'checkbox') return;
                const group = event.target.closest('[data-category-group]');
                if (group && event.target.matches('[data-category]') && !event.target.checked) {
                    group.querySelectorAll('[data-subcategory]').forEach(item => { item.checked = false; });
                }
                if (group && event.target.matches('[data-subcategory]') && event.target.checked) {
                    group.querySelector('[data-category]').checked = true;
                }
                refresh(formUrl());
            });
            document.getElementById('catalog-sort').addEventListener('change', () => refresh(formUrl()));
            document.getElementById('catalog-reset').addEventListener('click', event => {
                event.preventDefault();
                form.querySelectorAll('input[type="checkbox"]').forEach(item => { item.checked = false; });
                min.value = 0; max.value = {{ $priceMax }};
                document.getElementById('catalog-sort').value = '';
                slider.update({ from: 0, to: {{ $priceMax }} });
                refresh(formUrl());
            });
            document.getElementById('catalog-retry').addEventListener('click', () => refresh(retryUrl));
            results.addEventListener('click', event => {
                const link = event.target.closest('nav a');
                if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                refresh(link.href);
            });
            window.addEventListener('popstate', () => window.location.reload());
        }());
    </script>
@endpush
