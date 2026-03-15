<?php

use App\Http\Controllers\BusinessPipelineController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\ProfileController;
use App\Models\Business;
use App\Models\ContentSource;
use App\Services\HungerStationSearchService;
use App\Services\MenuScraperService;
use Illuminate\Support\Facades\Route;

Route::post('/menu/scrape', [MenuController::class, 'scrape']);

Route::middleware('auth')->prefix('api/pipeline')->group(function () {
    Route::post('/extract-info', [BusinessPipelineController::class, 'extractInfo'])->name('pipeline.extract-info');
    Route::post('/scrape-menu', [BusinessPipelineController::class, 'scrapeMenu'])->name('pipeline.scrape-menu');
    Route::post('/generate-brand', [BusinessPipelineController::class, 'generateBrand'])->name('pipeline.generate-brand');
});

Route::group([
    'prefix' => '{locale?}',
    'where' => ['locale' => 'ar|en'],
    'middleware' => ['set-locale', 'brand-colors'],
], function () {
    Route::get('/', function () {
        $business = auth()->check()
            ? Business::with([
                'reviews',
                'brandColor',
                'contentSources' => fn ($q) => $q->latest()->limit(1),
                'contentSources.menuCategories.items',
            ])->where('user_id', auth()->id())->first()
            : null;

        return view('template.pages.landing.landing', compact('business'));
    })->name('home');

    Route::get('/menu', function () {
        $business = auth()->check()
            ? Business::where('user_id', auth()->id())->first()
            : null;

        $contentSource = $business
            ? ContentSource::where('business_id', $business->id)
                ->with(['menuCategories' => fn ($q) => $q->orderBy('display_order')
                    ->with(['items' => fn ($q2) => $q2->orderBy('display_order')])])
                ->latest()
                ->first()
            : null;

        return view('template.pages.menu.menu', compact('business', 'contentSource'));
    })->name('menu');

    Route::get('/find-business', function () {
        $hasExisting = Business::where('user_id', auth()->id())->exists();

        return view('owner.onboarding.find-business', ['hasExistingBusiness' => $hasExisting]);
    })->middleware('auth')->name('find-business');

    Route::get('/dashboard', function () {
        $business = Business::where('user_id', auth()->id())
            ->with(['reviews', 'brandColor', 'contentSources' => fn ($q) => $q->latest()->limit(1)])
            ->first();

        $contentSource = $business
            ? ContentSource::where('business_id', $business->id)
                ->with(['menuCategories' => fn ($q) => $q->orderBy('display_order')->with(['items' => fn ($q2) => $q2->orderBy('display_order')])])
                ->latest()
                ->first()
            : null;

        $menuStats = null;
        if ($contentSource) {
            $categories = $contentSource->menuCategories;
            $allItems = $categories->flatMap->items;
            $menuStats = [
                'categories' => $categories->count(),
                'items' => $allItems->count(),
                'with_images' => $allItems->filter(fn ($i) => $i->picture_url)->count(),
                'source' => $contentSource->source_type,
            ];
        }

        return view('template.pages.dashboard', compact('business', 'contentSource', 'menuStats'));
    })->middleware(['auth', 'onboarding'])->name('dashboard');

    Route::middleware('auth')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.select');
        Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    });

    Route::middleware(['auth', 'onboarding'])->group(function () {
        Route::get('/hunger-station-test', function () {
            $businesses = Business::where('user_id', auth()->id())->orderBy('name_en')->get();

            return view('hunger-station-test', ['businesses' => $businesses]);
        })->name('hunger-station-test.show');

        Route::post('/hunger-station-test', function () {
            $business = Business::where('user_id', auth()->id())->findOrFail(request('business_id'));
            app(HungerStationSearchService::class)->findAndStoreHungerStationLinks($business);

            return redirect()->route('hunger-station-test.show')
                ->with('success', true)
                ->with('message', 'Done. Check hs_link for business #' . $business->id);
        })->name('hunger-station-test.run');

        Route::post('/hunger-station-test/scrape-hs', function () {
            set_time_limit(600);
            $business = Business::where('user_id', auth()->id())->findOrFail(request('business_id'));
            app(MenuScraperService::class)->scrapeHungerStationEnAndAr($business);

            return redirect()->route('hunger-station-test.show')
                ->with('success', true)
                ->with('message', 'Scrape HS (EN + AR) done for business #' . $business->id);
        })->name('hunger-station-test.scrape-hs');

        Route::post('/hunger-station-test/scrape-website', function () {
            set_time_limit(600);
            $business = Business::where('user_id', auth()->id())->findOrFail(request('business_id'));
            app(MenuScraperService::class)->extractOfficialWebsite($business);

            return redirect()->route('hunger-station-test.show')
                ->with('success', true)
                ->with('message', 'Official website scrape done for business #' . $business->id);
        })->name('hunger-station-test.scrape-website');

        Route::get('/menu-scraper-test', function () {
            $businesses = Business::where('user_id', auth()->id())->orderBy('name_en')->get();
            $selectedBusinessId = request('business_id', session('menu_scraper_business_id'));
            $latestContentSource = null;
            if ($selectedBusinessId && $businesses->contains('id', (int) $selectedBusinessId)) {
                $latestContentSource = \App\Models\ContentSource::where('business_id', $selectedBusinessId)
                    ->with(['menuCategories' => fn ($q) => $q->orderBy('display_order')->with('items')])
                    ->latest()
                    ->first();
            }

            return view('menu-scraper-test', [
                'businesses' => $businesses,
                'selectedBusinessId' => $selectedBusinessId ? (int) $selectedBusinessId : null,
                'latestContentSource' => $latestContentSource,
            ]);
        })->name('menu-scraper-test.show');

        Route::post('/menu-scraper-test/scrape-hs', function () {
            set_time_limit(600);
            $business = Business::where('user_id', auth()->id())->findOrFail(request('business_id'));
            $result = app(MenuScraperService::class)->scrapeHungerStationEnAndAr($business);

            return redirect()->route('menu-scraper-test.show', ['business_id' => $business->id])
                ->with('success', $result['persisted'])
                ->with('message', $result['message'])
                ->with('menu_scraper_business_id', $business->id);
        })->name('menu-scraper-test.scrape-hs');

        Route::post('/menu-scraper-test/scrape-website', function () {
            set_time_limit(600);
            $business = Business::where('user_id', auth()->id())->findOrFail(request('business_id'));
            app(MenuScraperService::class)->extractOfficialWebsite($business);

            return redirect()->route('menu-scraper-test.show')
                ->with('success', true)
                ->with('message', 'Official website scrape done for business #' . $business->id . '. Check menu items and AI-generated images below.')
                ->with('menu_scraper_business_id', $business->id);
        })->name('menu-scraper-test.scrape-website');
    });

    require __DIR__ . '/auth.php';
});

Route::get('/api/places/autocomplete', [PlaceController::class, 'autocomplete'])
    ->name('places.autocomplete');

Route::get('/api/places/{placeId}/details', [PlaceController::class, 'details'])
    ->name('places.details');
