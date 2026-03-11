<section class="py-4 py-lg-5 bg-white">
    <div class="container">
        <h2 class="fw-bold mb-4" style="font-size: 1.35rem;">{{ __('messages.faq_heading') }}</h2>

        <div class="faq__list border-bottom">
            <div class="faq__item">
                <button
                    class="faq__question btn btn-link w-100 d-flex justify-content-between align-items-center text-dark text-decoration-none text-start fw-medium py-3 px-0"
                    type="button" aria-expanded="false" style="font-size: 1.1rem;">
                    <span>{{ __('messages.faq_q1') }}</span>
                    <x-icon name="chevron-down" class="faq__icon text-secondary" style="font-size: 0.8rem;" />
                </button>
                <div class="faq__answer">
                    <p class="mb-3 ms-0 ps-3 border-start border-2"
                        style="font-size: 0.88rem; line-height: 1.75; color: #444;">{{ __('messages.faq_a1') }}</p>
                </div>
            </div>

            <div class="faq__item border-top">
                <button
                    class="faq__question btn btn-link w-100 d-flex justify-content-between align-items-center text-dark text-decoration-none text-start fw-medium py-3 px-0"
                    type="button" aria-expanded="false" style="font-size: 1.1rem;">
                    <span>{{ __('messages.faq_q2') }}</span>
                    <x-icon name="chevron-down" class="faq__icon text-secondary" style="font-size: 0.8rem;" />
                </button>
                <div class="faq__answer">
                    <p class="mb-3 ms-0 ps-3 border-start border-2"
                        style="font-size: 0.88rem; line-height: 1.75; color: #444;">{{ __('messages.faq_a2') }}</p>
                </div>
            </div>

            <div class="faq__item border-top">
                <button
                    class="faq__question btn btn-link w-100 d-flex justify-content-between align-items-center text-dark text-decoration-none text-start fw-medium py-3 px-0"
                    type="button" aria-expanded="false" style="font-size: 1.1rem;">
                    <span>{{ __('messages.faq_q3') }}</span>
                    <x-icon name="chevron-down" class="faq__icon text-secondary" style="font-size: 0.8rem;" />
                </button>
                <div class="faq__answer">
                    <p class="mb-3 ms-0 ps-3 border-start border-2"
                        style="font-size: 0.88rem; line-height: 1.75; color: #444;">{{ __('messages.faq_a3') }}</p>
                </div>
            </div>

            <div class="faq__item border-top">
                <button
                    class="faq__question btn btn-link w-100 d-flex justify-content-between align-items-center text-dark text-decoration-none text-start fw-medium py-3 px-0"
                    type="button" aria-expanded="false" style="font-size: 1.1rem;">
                    <span>{{ __('messages.faq_q4') }}</span>
                    <x-icon name="chevron-down" class="faq__icon text-secondary" style="font-size: 0.8rem;" />
                </button>
                <div class="faq__answer">
                    <p class="mb-3 ms-0 ps-3 border-start border-2"
                        style="font-size: 0.88rem; line-height: 1.75; color: #444;">{{ __('messages.faq_a4') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
    <script>
        document.querySelectorAll('.faq__question').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var item = this.closest('.faq__item');
                var answer = item.querySelector('.faq__answer');
                var isOpen = item.classList.contains('is-open');

                document.querySelectorAll('.faq__item.is-open').forEach(function(openItem) {
                    openItem.classList.remove('is-open');
                    openItem.querySelector('.faq__answer').style.maxHeight = null;
                    openItem.querySelector('.faq__question').setAttribute('aria-expanded', 'false');
                });

                if (!isOpen) {
                    item.classList.add('is-open');
                    answer.style.maxHeight = answer.scrollHeight + 'px';
                    this.setAttribute('aria-expanded', 'true');
                }
            });
        });
    </script>
@endpush
