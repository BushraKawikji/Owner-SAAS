<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Menu scraper & AI images (test)
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-8">
            @if (session('message'))
                <div class="p-4 rounded-lg {{ session('success') ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400' }}">
                    {{ session('message') }}
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                    Run a scrape to fetch menu + branding. Items without a picture get an AI-generated food photo (DALL-E 3). Ensure HS links or website_url are set first via
                    <a href="{{ route('hunger-station-test.show') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">Hunger Station test</a>.
                </p>
                @if ($businesses->isEmpty())
                    <p class="text-gray-600 dark:text-gray-400">No businesses found. Add one from the dashboard first.</p>
                @else
                    <form method="POST" action="{{ route('menu-scraper-test.scrape-hs') }}" id="menu-scraper-form" class="space-y-4">
                        @csrf
                        <div>
                            <label for="business_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Business</label>
                            <select name="business_id" id="business_id" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($businesses as $b)
                                    <option value="{{ $b->id }}" data-has-hs="{{ ($b->hs_en_link || $b->hs_ar_link) ? '1' : '0' }}" {{ (int) request('business_id', $selectedBusinessId) === $b->id ? 'selected' : '' }}>
                                        {{ $b->name_en ?? $b->name_ar ?? 'Business #' . $b->id }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" formaction="{{ route('menu-scraper-test.scrape-hs') }}" class="menu-scraper-submit inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition disabled:opacity-50">
                                Scrape HS (EN + AR)
                            </button>
                            <span id="official-website-btn-wrap">
                                <button type="submit" formaction="{{ route('menu-scraper-test.scrape-website') }}" class="menu-scraper-submit inline-flex items-center px-4 py-2 bg-slate-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition disabled:opacity-50">
                                    Scrape official website
                                </button>
                            </span>
                        </div>
                        <div id="scraper-loader" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
                            <div class="bg-white dark:bg-gray-800 rounded-lg p-8 shadow-xl flex flex-col items-center gap-4 max-w-sm">
                                <svg class="animate-spin h-12 w-12 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <p class="text-gray-700 dark:text-gray-300 font-medium">Scraping menu…</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400 text-center">EN then AR. This may take several minutes. Do not close this page.</p>
                            </div>
                        </div>
                        <script>
                            (function() {
                                var sel = document.getElementById('business_id');
                                var wrap = document.getElementById('official-website-btn-wrap');
                                if (!sel || !wrap) return;
                                function toggle() {
                                    var opt = sel.options[sel.selectedIndex];
                                    wrap.classList.toggle('hidden', opt && opt.getAttribute('data-has-hs') === '1');
                                }
                                sel.addEventListener('change', toggle);
                                toggle();
                            })();
                        </script>
                        <script>
                            (function() {
                                var form = document.getElementById('menu-scraper-form');
                                var loader = document.getElementById('scraper-loader');
                                if (!form || !loader) return;
                                form.addEventListener('submit', function() {
                                    var btns = form.querySelectorAll('.menu-scraper-submit');
                                    btns.forEach(function(b) { b.disabled = true; });
                                    loader.classList.remove('hidden');
                                });
                            })();
                        </script>
                    </form>
                @endif
            </div>

            @if ($latestContentSource !== null)
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                    <h3 class="font-medium text-gray-900 dark:text-gray-100 mb-2">Latest menu ({{ $latestContentSource->source_type }})</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                        Source: {{ $latestContentSource->source_url ?? '—' }}
                    </p>
                    <div class="space-y-6">
                        @foreach ($latestContentSource->menuCategories as $category)
                            <div>
                                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    {{ $category->name_en ?? $category->name_ar ?? 'Category' }}
                                </h4>
                                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($category->items as $item)
                                        <li class="border border-gray-200 dark:border-gray-600 rounded-lg p-3 flex gap-3">
                                            @if ($item->picture_url)
                                                <img
                                                    src="{{ str_starts_with($item->picture_url, 'http') ? $item->picture_url : asset($item->picture_url) }}"
                                                    alt="{{ $item->name_en ?? $item->name_ar ?? '' }}"
                                                    class="w-16 h-16 object-cover rounded shrink-0"
                                                    loading="lazy"
                                                />
                                            @else
                                                <div class="w-16 h-16 rounded bg-gray-200 dark:bg-gray-600 shrink-0 flex items-center justify-center text-xs text-gray-500">No image</div>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="font-medium text-gray-900 dark:text-gray-100 truncate">{{ $item->name_en ?? $item->name_ar ?? '—' }}</p>
                                                @if ($item->name_ar && $item->name_en)
                                                    <p class="text-xs text-gray-500 truncate">{{ $item->name_ar }}</p>
                                                @endif
                                                @if ($item->price !== null)
                                                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $item->price }} {{ $item->price_currency ?? 'SAR' }}</p>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif ($selectedBusinessId)
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                    <p class="text-gray-600 dark:text-gray-400">
                        No menu data for this business yet. Set Hunger Station links (EN and/or AR) on the
                        <a href="{{ route('hunger-station-test.show') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">Hunger Station test</a>
                        page, then run <strong>Scrape HS (EN + AR)</strong> above to retrieve and display menu items here.
                    </p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
