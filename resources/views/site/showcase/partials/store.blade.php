<section class="pt-16 md:pt-24" aria-labelledby="t-preview">
    <div class="mx-auto max-w-6xl px-4">
        <h2 id="t-preview" class="font-display text-3xl font-extrabold text-ink md:text-4xl">{{ __('site.showcase.store.preview') }}</h2>
        <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4">
            @foreach($products as $product)
                <a href="{{ route('store.products.show', $product->slug) }}" class="site-card group block overflow-hidden transition hover:-translate-y-1 hover:shadow-lg">
                    @if($product->imageUrl())
                        <img src="{{ $product->imageUrl() }}" alt="" class="h-44 w-full object-cover" loading="lazy">
                    @else
                        <div class="flex h-44 items-center justify-center bg-gradient-to-br from-brand-900 to-brand-800 font-display text-4xl font-bold text-white/80" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</div>
                    @endif
                    <div class="space-y-1 p-4">
                        @if($product->category)<p class="text-xs font-semibold uppercase text-slate-500">{{ $product->category->name }}</p>@endif
                        <p class="font-display font-bold text-brand-900 group-hover:text-brand-600">{{ $product->name }}</p>
                        <p class="text-sm font-bold text-brand-800">{{ $product->priceLabel() }}</p>
                    </div>
                </a>
            @endforeach
        </div>
        <p class="mt-6 text-center"><a href="{{ route('store.index') }}" class="inline-block rounded-xl bg-brand-600 px-6 py-3 text-sm font-bold text-white hover:bg-brand-800">{{ __('site.showcase.store.cta_all') }}</a></p>
    </div>
</section>
