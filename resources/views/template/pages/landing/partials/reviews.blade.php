<section class="py-4 py-lg-5" style="background-color: #f0f0f0;">
    <div class="container">
        <h2 class="fw-bold text-center mb-4" style="font-size: 1.5rem;">{{ __('messages.reviews_heading') }}</h2>

        <div class="row g-3 g-lg-4 align-items-start">
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="bg-white rounded-4 p-4 d-flex flex-column gap-2 h-100">
                    <div style="letter-spacing: 2px;">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                    <p class="reviews__text reviews__text--clamped mb-0"
                        style="font-size: 0.88rem; line-height: 1.65; color: #333;">Food, service, and spacing are
                        excellent., What sets Saffron apart is that is very attractive and well-decorated. Parking on
                        the street and free lot adjacent. We ordered vegetable samosas (2, served with sauces), Chicken
                        Tikka Masala, Saag Paneer, Naan, and raita. Saffron is BYOB and we brought a nice dry Riesling,
                        which was a good match. Everything was served hot and well-timed. Our favorite Indian
                        restaurant!</p>
                    <a href="#" class="reviews__more text-muted small"
                        style="text-decoration: underline; text-underline-offset: 2px; width: fit-content;"
                        data-collapsed="true">{{ __('messages.view_more') }}</a>
                    <div class="d-flex align-items-center gap-2 mt-auto pt-2">
                        <img src="https://i.pravatar.cc/40?img=11" alt="John D." class="rounded-circle" width="32"
                            height="32">
                        <span class="fw-semibold" style="font-size: 0.88rem;">John D.</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <div class="bg-white rounded-4 p-4 d-flex flex-column gap-2 h-100">
                    <div style="letter-spacing: 2px;">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                    <p class="reviews__text reviews__text--clamped mb-0"
                        style="font-size: 0.88rem; line-height: 1.65; color: #333;">Saffron is a haven for those
                        seeking authentic Indian cuisine, offering a rich variety of dishes that capture the essence of
                        dining in India. From their diverse biryani selection to the aromatic curries and perfectly
                        spiced appetizers, every dish is crafted with care and authenticity. The warm ambiance and
                        attentive service make every visit a memorable experience.</p>
                    <a href="#" class="reviews__more text-muted small"
                        style="text-decoration: underline; text-underline-offset: 2px; width: fit-content;"
                        data-collapsed="true">{{ __('messages.view_more') }}</a>
                    <div class="d-flex align-items-center gap-2 mt-auto pt-2">
                        <img src="https://i.pravatar.cc/40?img=32" alt="Nikki P" class="rounded-circle" width="32"
                            height="32">
                        <span class="fw-semibold" style="font-size: 0.88rem;">Nikki P</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <div class="bg-white rounded-4 p-4 d-flex flex-column gap-2 h-100">
                    <div style="letter-spacing: 2px;">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                    <p class="reviews__text reviews__text--clamped mb-0"
                        style="font-size: 0.88rem; line-height: 1.65; color: #333;">Saffron is definitely an unexpected
                        gem right on Butler Ave in downtown Ambler. I'm glad that we decided to go in person instead of
                        ordering delivery. We ate right on the street and their outdoor seating was lovely. The food was
                        absolutely delicious — flavorful, well-presented, and generous portions. The staff were
                        incredibly friendly and made great recommendations.</p>
                    <a href="#" class="reviews__more text-muted small"
                        style="text-decoration: underline; text-underline-offset: 2px; width: fit-content;"
                        data-collapsed="true">{{ __('messages.view_more') }}</a>
                    <div class="d-flex align-items-center gap-2 mt-auto pt-2">
                        <img src="https://i.pravatar.cc/40?img=53" alt="Chad M." class="rounded-circle" width="32"
                            height="32">
                        <span class="fw-semibold" style="font-size: 0.88rem;">Chad M.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
    <script>
        var viewMoreText = @json(__('messages.view_more'));
        var viewLessText = @json(__('messages.view_less'));

        document.querySelectorAll('.reviews__more').forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                var textEl = this.parentElement.querySelector('.reviews__text');
                var isCollapsed = this.getAttribute('data-collapsed') === 'true';

                if (isCollapsed) {
                    textEl.classList.remove('reviews__text--clamped');
                    this.textContent = viewLessText;
                    this.setAttribute('data-collapsed', 'false');
                } else {
                    textEl.classList.add('reviews__text--clamped');
                    this.textContent = viewMoreText;
                    this.setAttribute('data-collapsed', 'true');
                }
            });
        });
    </script>
@endpush
