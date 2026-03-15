@php
    $locale = app()->getLocale();
    $hasDynamic = ($contentSource ?? null) && $contentSource->menuCategories->isNotEmpty();
    $currency = 'SAR';
@endphp

@if($hasDynamic)
    @foreach($contentSource->menuCategories as $category)
        @php
            $catName = $locale === 'ar'
                ? ($category->name_ar ?? $category->name_en ?? 'Menu')
                : ($category->name_en ?? $category->name_ar ?? 'Menu');
            $sectionId = 'section-' . Str::slug($category->name_en ?? $category->name_ar ?? 'cat-' . $category->id);
        @endphp

        <section class="menu-section" data-category="{{ $catName }}" id="{{ $sectionId }}">
            <h2 class="menu-section__title">{{ $catName }}</h2>
            <div class="menu-section__grid">
                @foreach($category->items as $item)
                    @php
                        $itemName = $locale === 'ar'
                            ? ($item->name_ar ?? $item->name_en)
                            : ($item->name_en ?? $item->name_ar);
                        $itemDesc = $locale === 'ar'
                            ? ($item->description_ar ?? $item->description_en ?? '')
                            : ($item->description_en ?? $item->description_ar ?? '');
                        $itemPrice = $item->price
                            ? number_format($item->price, 2) . ' ' . ($item->price_currency ?? $currency)
                            : '';
                        $itemImg = $item->picture_url ?? '';
                    @endphp
                    <x-template::menu-item-card
                        :name="$itemName"
                        :price="$itemPrice"
                        :description="$itemDesc"
                        :img="$itemImg"
                        :rawImg="true"
                    />
                @endforeach
            </div>
        </section>
    @endforeach
@else
    @include('template.pages.menu.partials.fallback-menu')
@endif
