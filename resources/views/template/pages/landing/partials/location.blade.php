@php
    $locale = app()->getLocale();
    $biz = $business ?? null;
    $bizName = $biz
        ? ($locale === 'ar' ? ($biz->name_ar ?? $biz->name_en) : ($biz->name_en ?? $biz->name_ar))
        : __('messages.restaurant_name');
    $bizCity = $biz
        ? ($locale === 'ar' ? ($biz->city_ar ?? $biz->city_en) : ($biz->city_en ?? $biz->city_ar))
        : __('messages.restaurant_city');
    $bizAddress = $biz
        ? ($locale === 'ar' ? ($biz->address_ar ?? $biz->address_en) : ($biz->address_en ?? $biz->address_ar))
        : null;
    $bizPhone = $biz?->phone_number;
    $bizLat = $biz?->latitude;
    $bizLng = $biz?->longitude;
    $mapsUrl = ($bizLat && $bizLng) ? "https://maps.google.com/?q={$bizLat},{$bizLng}" : 'https://maps.google.com';
    $embedUrl = ($bizLat && $bizLng)
        ? "https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d3000!2d{$bizLng}!3d{$bizLat}!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e0!3m2!1sen!2sus"
        : "https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3046.5!2d-75.2224!3d40.1545!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNDBcdTAwYjAwOScxNi4yIk4gNzVcdTAwYjAxMyc0MC42Ilc!5e0!3m2!1sen!2sus!4v1600000000000";
    $openingHours = $biz?->opening_hours;
    $menuUrl = route('menu', ['locale' => $locale]);
    $formatTime = function ($text) use ($locale) {
        if ($locale === 'ar') {
            return str_replace(['AM', 'am', 'PM', 'pm'], ['ص', 'ص', 'م', 'م'], $text);
        }
        return $text;
    };
@endphp

<section class="location">
    <div class="location__container">
        <div class="location__card">
            <div class="location__map">
                <iframe
                    src="{{ $embedUrl }}"
                    title="{{ __('messages.location_map_title', ['name' => $biz->name ?? config('app.name')]) }}"
                    width="100%" height="100%" allowfullscreen="" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>

            <div class="location__panel">
                {{-- View 1: Info (default) --}}
                <div class="location__view is-active" id="locationViewInfo">
                    <div class="location__title-row">
                        <div>
                            <p class="location__biz-name">{{ $bizName }}</p>
                            <h3 class="location__city">{{ $bizCity }}</h3>
                        </div>
                        <a href="{{ $mapsUrl }}" target="_blank" class="location__directions-btn location__directions-btn--desktop">
                            {{ __('messages.get_directions') }} &rarr;
                        </a>
                    </div>

                    <div class="location__details">
                        @if($bizAddress)
                            <div class="location__detail">
                                <span class="location__detail-label">{{ __('messages.address') }}</span>
                                <p class="location__detail-value">{{ $bizAddress }}</p>
                            </div>
                        @endif
                        @if($bizPhone)
                            <div class="location__detail location__detail--phone">
                                <span class="location__detail-label">{{ __('messages.contacts') }}</span>
                                <p class="location__detail-value">{{ $bizPhone }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- View 2: Hours (hidden by default) --}}
                <div class="location__view" id="locationViewHours">
                    <table class="location__hours-table">
                        <tbody>
                            @if($openingHours && is_array($openingHours))
                                @php $dayMap = [1, 2, 3, 4, 5, 6, 0]; @endphp
                                @foreach($openingHours as $idx => $hours)
                                    @php
                                        $parts = explode(': ', $hours, 2);
                                        $dayName = $parts[0] ?? '';
                                        $dayHours = $parts[1] ?? $hours;
                                        $jsDayIndex = $dayMap[$idx] ?? $idx;
                                    @endphp
                                    <tr data-day="{{ $jsDayIndex }}">
                                        <td class="location__hours-day">{{ $dayName }}</td>
                                        <td>{{ $formatTime($dayHours) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr data-day="0"><td class="location__hours-day">{{ __('messages.sunday') }}</td><td>{{ $formatTime('12:00 PM - 9:00 PM') }}</td></tr>
                                <tr data-day="1"><td class="location__hours-day">{{ __('messages.monday') }}</td><td>{{ $formatTime('11:30 AM - 9:00 PM') }}</td></tr>
                                <tr data-day="2"><td class="location__hours-day">{{ __('messages.tuesday') }}</td><td>{{ $formatTime('11:30 AM - 9:00 PM') }}</td></tr>
                                <tr data-day="3"><td class="location__hours-day">{{ __('messages.wednesday') }}</td><td>{{ $formatTime('11:30 AM - 9:00 PM') }}</td></tr>
                                <tr data-day="4"><td class="location__hours-day">{{ __('messages.thursday') }}</td><td>{{ $formatTime('11:30 AM - 9:00 PM') }}</td></tr>
                                <tr data-day="5"><td class="location__hours-day">{{ __('messages.friday') }}</td><td>{{ $formatTime('11:30 AM - 9:00 PM') }}</td></tr>
                                <tr data-day="6"><td class="location__hours-day">{{ __('messages.saturday') }}</td><td>{{ $formatTime('12:00 PM - 9:00 PM') }}</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                {{-- Footer: desktop = one row (Today | See hours + Order Now); mobile = Today+See hours row, then Order + Directions --}}
                <div class="location__footer">
                    <div class="location__footer-row">
                        <p class="location__today">
                            <strong>{{ __('messages.today') }}</strong>
                            <span class="location__today-hours"></span>
                        </p>
                        <div class="location__footer-right">
                            <a href="#" class="location__toggle" data-view="info">
                                <span class="location__toggle-label">{{ __('messages.see_hours') }}</span>
                                <x-icon name="chevron-right" class="small" />
                            </a>
                            <a href="{{ $menuUrl }}" class="btn-order-online location__order-btn location__order-btn--desktop">
                                {{ __('messages.order_now') }} <x-icon name="chevron-right" class="small" />
                            </a>
                        </div>
                    </div>
                    <div class="location__footer-actions">
                        <a href="{{ $menuUrl }}" class="btn-order-online location__order-btn location__order-btn--mobile">
                            {{ __('messages.order_now') }} <x-icon name="chevron-right" class="small" />
                        </a>
                        <a href="{{ $mapsUrl }}" target="_blank" class="location__directions-btn location__directions-btn--mobile">
                            {{ __('messages.get_directions') }} &rarr;
                        </a>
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
                    row.classList.add('location__hours-row--today');
                    todayHours = cells.length > 1 ? cells[1].textContent.trim() : cells[0].textContent.trim();
                } else {
                    row.classList.add('location__hours-row--other');
                }
            });

            document.querySelectorAll('.location__today-hours').forEach(function(el) {
                el.textContent = todayHours;
            });

            var infoView = document.getElementById('locationViewInfo');
            var hoursView = document.getElementById('locationViewHours');
            var toggles = document.querySelectorAll('.location__toggle');

            function handleToggle(e) {
                e.preventDefault();
                var current = this.getAttribute('data-view');
                var newView = current === 'info' ? 'hours' : 'info';

                if (newView === 'hours') {
                    infoView.classList.remove('is-active');
                    hoursView.classList.add('is-active');
                } else {
                    hoursView.classList.remove('is-active');
                    infoView.classList.add('is-active');
                }

                var label = newView === 'hours' ? seeInfoText : seeHoursText;
                toggles.forEach(function(t) {
                    var labelEl = t.querySelector('.location__toggle-label');
                    if (labelEl) labelEl.textContent = label;
                    t.setAttribute('data-view', newView);
                });
            }

            toggles.forEach(function(t) {
                t.addEventListener('click', handleToggle);
            });
        })();
    </script>
@endpush
