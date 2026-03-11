@php
    $locale = app()->getLocale();
    $biz = $business ?? null;
    $bizName = $biz ? ($locale === 'ar' ? ($biz->name_ar ?? $biz->name_en) : ($biz->name_en ?? $biz->name_ar)) : __('messages.restaurant_name');
    $bizCity = $biz ? ($locale === 'ar' ? ($biz->city_ar ?? $biz->city_en) : ($biz->city_en ?? $biz->city_ar)) : __('messages.restaurant_city');
    $bizAddress = $biz ? ($locale === 'ar' ? ($biz->address_ar ?? $biz->address_en) : ($biz->address_en ?? $biz->address_ar)) : null;
    $bizPhone = $biz?->phone_number;
    $bizLat = $biz?->latitude;
    $bizLng = $biz?->longitude;
    $mapsUrl = ($bizLat && $bizLng) ? "https://maps.google.com/?q={$bizLat},{$bizLng}" : 'https://maps.google.com';
    $embedUrl = ($bizLat && $bizLng)
        ? "https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d3000!2d{$bizLng}!3d{$bizLat}!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e0!3m2!1sen!2sus"
        : "https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3046.5!2d-75.2224!3d40.1545!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNDBcdTAwYjAwOScxNi4yIk4gNzVcdTAwYjAxMyc0MC42Ilc!5e0!3m2!1sen!2sus!4v1600000000000";
    $openingHours = $biz?->opening_hours;
    $formatTime = function($text) use ($locale) {
        if ($locale === 'ar') {
            return str_replace(['AM', 'am', 'PM', 'pm'], ['ص', 'ص', 'م', 'م'], $text);
        }
        return $text;
    };
@endphp

<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row rounded-4 overflow-hidden" style="background: #f7f7f7;">
            {{-- Map (hidden on mobile) --}}
            <div class="location__map d-none d-lg-block">
                <iframe
                    src="{{ $embedUrl }}"
                    title="{{ __('messages.location_map_title', ['name' => $business->name ?? config('app.name')]) }}"
                    width="100%" height="100%" style="border:0; display:block;" allowfullscreen="" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>

            {{-- Info panel --}}
            <div class="flex-grow-1 p-4 d-flex flex-column gap-3">
                {{-- View 1: Info (default) --}}
                <div class="location__view is-active flex-column gap-3" id="locationViewInfo">
                    {{-- Desktop: title + get directions in a row --}}
                    <div class="d-none d-lg-flex align-items-start justify-content-between gap-2">
                        <div>
                            <p class="text-muted mb-1" style="font-size: 0.85rem;">{{ $bizName }}</p>
                            <h3 class="fw-bold mb-0" style="font-size: 1.35rem;">{{ $bizCity }}</h3>
                        </div>
                        <a href="{{ $mapsUrl }}" target="_blank"
                            class="btn btn-outline-dark btn-sm rounded-2 fw-semibold"
                            style="font-size: 0.82rem; padding: 0.45rem 1rem;">
                            {{ __('messages.get_directions') }} &rarr;
                        </a>
                    </div>

                    {{-- Mobile: title + stacked info --}}
                    <div class="d-lg-none">
                        <p class="text-muted mb-1" style="font-size: 0.85rem;">{{ $bizName }}</p>
                        <h3 class="fw-bold mb-3" style="font-size: 1.35rem;">{{ $bizCity }}</h3>

                        @if($bizAddress)
                            <div class="mb-3">
                                <span class="d-block text-muted fw-semibold mb-1" style="font-size: 0.78rem;">{{ __('messages.address') }}</span>
                                <p class="mb-0" style="font-size: 0.88rem; line-height: 1.6;">{{ $bizAddress }}</p>
                            </div>
                        @endif

                        @if($bizPhone)
                            <div class="mb-0">
                                <span class="d-block text-muted fw-semibold mb-1" style="font-size: 0.78rem;">{{ __('messages.contacts') }}</span>
                                <p class="mb-0" style="font-size: 0.88rem; line-height: 1.6;">{{ $bizPhone }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Desktop: address + contacts side by side --}}
                    <div class="d-none d-lg-flex gap-5">
                        @if($bizAddress)
                            <div style="flex: 1; min-width: 0;">
                                <span class="d-block text-muted fw-semibold mb-1" style="font-size: 0.78rem;">{{ __('messages.address') }}</span>
                                <p class="mb-0" style="font-size: 0.88rem; line-height: 1.6;">{{ $bizAddress }}</p>
                            </div>
                        @endif
                        @if($bizPhone)
                            <div style="flex-shrink: 0;">
                                <span class="d-block text-muted fw-semibold mb-1" style="font-size: 0.78rem;">{{ __('messages.contacts') }}</span>
                                <p class="mb-0" style="font-size: 0.88rem; line-height: 1.6; white-space: nowrap;">{{ $bizPhone }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- View 2: Hours (hidden by default) --}}
                <div class="location__view flex-column gap-3" id="locationViewHours">
                    <table class="table table-borderless mb-0" style="font-size: 0.88rem; --bs-table-bg: transparent;">
                        <tbody>
                            @if($openingHours && is_array($openingHours))
                                {{-- Google returns weekdayDescriptions starting from Monday (index 0 = Mon … 6 = Sun) --}}
                                @php
                                    $dayMap = [1, 2, 3, 4, 5, 6, 0];
                                @endphp
                                @foreach($openingHours as $idx => $hours)
                                    @php
                                        $parts = explode(': ', $hours, 2);
                                        $dayName = $parts[0] ?? '';
                                        $dayHours = $parts[1] ?? $hours;
                                        $jsDayIndex = $dayMap[$idx] ?? $idx;
                                    @endphp
                                    <tr data-day="{{ $jsDayIndex }}">
                                        <td class="pe-5" style="width:140px;">{{ $dayName }}</td>
                                        <td>{{ $formatTime($dayHours) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr data-day="0"><td class="pe-5" style="width:140px;">{{ __('messages.sunday') }}</td><td>{{ $formatTime('12:00 PM - 9:00 PM') }}</td></tr>
                                <tr data-day="1"><td class="pe-5">{{ __('messages.monday') }}</td><td>{{ $formatTime('11:30 AM - 9:00 PM') }}</td></tr>
                                <tr data-day="2"><td class="pe-5">{{ __('messages.tuesday') }}</td><td>{{ $formatTime('11:30 AM - 9:00 PM') }}</td></tr>
                                <tr data-day="3"><td class="pe-5">{{ __('messages.wednesday') }}</td><td>{{ $formatTime('11:30 AM - 9:00 PM') }}</td></tr>
                                <tr data-day="4"><td class="pe-5">{{ __('messages.thursday') }}</td><td>{{ $formatTime('11:30 AM - 9:00 PM') }}</td></tr>
                                <tr data-day="5"><td class="pe-5">{{ __('messages.friday') }}</td><td>{{ $formatTime('11:30 AM - 9:00 PM') }}</td></tr>
                                <tr data-day="6"><td class="pe-5">{{ __('messages.saturday') }}</td><td>{{ $formatTime('12:00 PM - 9:00 PM') }}</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                {{-- Footer (always visible) --}}
                <div class="mt-auto pt-3 border-top">
                    {{-- Desktop: Today + See hours + Order Now in one row --}}
                    <div class="d-none d-lg-flex align-items-center justify-content-between">
                        <p class="mb-0 location__today" style="font-size: 0.88rem;"><strong>{{ __('messages.today') }}</strong> <span class="location__today-hours"></span></p>
                        <div class="d-flex align-items-center gap-3">
                            <a href="#" class="text-secondary text-decoration-none small location__toggle"
                                id="locationToggle" data-view="info">{{ __('messages.see_hours') }} <x-icon name="chevron-right" class="small" /></a>
                            <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn btn-order-online" style="padding: 0.6rem 1.5rem;">
                                {{ __('messages.order_now') }} <x-icon name="chevron-right" class="small" />
                            </a>
                        </div>
                    </div>

                    {{-- Mobile: stacked layout --}}
                    <div class="d-lg-none">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <p class="mb-0 location__today" style="font-size: 0.88rem;"><strong>{{ __('messages.today') }}</strong> <span class="location__today-hours"></span></p>
                            <a href="#" class="text-secondary text-decoration-none small location__toggle-mobile"
                                data-view="info">{{ __('messages.see_hours') }} <x-icon name="chevron-right" class="small" /></a>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <a href="{{ route('menu', ['locale' => app()->getLocale()]) }}" class="btn btn-order-online d-block w-100 text-center" style="padding: 0.7rem 1rem;">
                                {{ __('messages.order_now') }} <x-icon name="chevron-right" class="small" />
                            </a>
                            <a href="{{ $mapsUrl }}" target="_blank"
                                class="btn btn-outline-dark d-block w-100 text-center rounded-3 fw-semibold"
                                style="padding: 0.7rem 1rem; font-size: 0.88rem;">
                                {{ __('messages.get_directions') }} &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
    <script>
        (function() {
            var seeHoursText = @json(__('messages.see_hours'));
            var seeInfoText = @json(__('messages.see_info'));
            var today = new Date().getDay();
            var rows = document.querySelectorAll('#locationViewHours tr[data-day]');
            var todayHours = '';

            rows.forEach(function(row) {
                var day = parseInt(row.getAttribute('data-day'));
                var cells = row.querySelectorAll('td');
                if (day === today) {
                    row.classList.add('fw-bold', 'text-dark');
                    todayHours = cells.length > 1 ? cells[1].textContent.trim() : cells[0].textContent.trim();
                } else {
                    row.classList.add('text-secondary');
                }
            });

            document.querySelectorAll('.location__today-hours').forEach(function(el) {
                el.textContent = todayHours;
            });

            var infoView = document.getElementById('locationViewInfo');
            var hoursView = document.getElementById('locationViewHours');
            var toggles = document.querySelectorAll('#locationToggle, .location__toggle-mobile');

            function handleToggle(e) {
                e.preventDefault();
                var current = this.getAttribute('data-view');
                var newView = current === 'info' ? 'hours' : 'info';
                var chevronSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" class="small"><path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"/></svg>';
                var newLabel = newView === 'hours'
                    ? seeInfoText + ' ' + chevronSvg
                    : seeHoursText + ' ' + chevronSvg;

                if (newView === 'hours') {
                    infoView.classList.remove('is-active');
                    hoursView.classList.add('is-active');
                } else {
                    hoursView.classList.remove('is-active');
                    infoView.classList.add('is-active');
                }

                toggles.forEach(function(t) {
                    t.innerHTML = newLabel;
                    t.setAttribute('data-view', newView);
                });
            }

            toggles.forEach(function(t) {
                t.addEventListener('click', handleToggle);
            });
        })();
    </script>
@endpush
