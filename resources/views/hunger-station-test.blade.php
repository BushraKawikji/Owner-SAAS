    <x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Hunger Station search (test)
        </h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            <a href="{{ route('menu-scraper-test.show') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">Menu scraper & AI images test</a>
        </p>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            @if (session('message'))
                <div class="mb-4 p-4 rounded-lg {{ session('success') ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400' }}">
                    {{ session('message') }}
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                @if ($businesses->isEmpty())
                    <p class="text-gray-600 dark:text-gray-400">No businesses found. Add one from the dashboard first.</p>
                @else
                    <form method="POST" action="{{ route('hunger-station-test.run') }}" id="hs-test-form" class="space-y-4">
                        @csrf
                        <div>
                            <label for="business_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Business</label>
                            <select name="business_id" id="business_id" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($businesses as $b)
                                    <option value="{{ $b->id }}" data-has-hs="{{ ($b->hs_en_link || $b->hs_ar_link) ? '1' : '0' }}">{{ $b->name_en ?? $b->name_ar ?? 'Business #' . $b->id }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" formaction="{{ route('hunger-station-test.run') }}" class="hs-test-submit inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition disabled:opacity-50">
                                Run HS search (find links)
                            </button>
                            <button type="submit" formaction="{{ route('hunger-station-test.scrape-hs') }}" class="hs-test-submit inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition disabled:opacity-50">
                                Scrape HS (EN + AR)
                            </button>
                            <span id="official-website-btn-wrap">
                                <button type="submit" formaction="{{ route('hunger-station-test.scrape-website') }}" class="hs-test-submit inline-flex items-center px-4 py-2 bg-slate-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 transition disabled:opacity-50">
                                    Scrape official website
                                </button>
                            </span>
                        </div>
                        <div id="hs-test-loader" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
                            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl p-8 flex flex-col items-center gap-4 max-w-sm">
                                <svg class="animate-spin h-12 w-12 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <p class="text-gray-900 dark:text-gray-100 font-medium">Please wait…</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400 text-center">This may take several minutes. Do not close this page.</p>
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
                                var form = document.getElementById('hs-test-form');
                                var loader = document.getElementById('hs-test-loader');
                                if (!form || !loader) return;
                                form.addEventListener('submit', function() {
                                    form.querySelectorAll('.hs-test-submit').forEach(function(b) { b.disabled = true; });
                                    loader.classList.remove('hidden');
                                });
                            })();
                        </script>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
