<section class="faq">
    <div class="faq__container">
        <h2 class="faq__heading">{{ __('messages.faq_heading') }}</h2>

        <div class="faq__list">
            @foreach(['1','2','3','4'] as $i)
            <div class="faq__item">
                <button class="faq__question" type="button" aria-expanded="false">
                    <span>{{ __('messages.faq_q' . $i) }}</span>
                    <x-icon name="chevron-down" class="faq__icon" />
                </button>
                <div class="faq__answer">
                    <p class="faq__answer-text">{{ __('messages.faq_a' . $i) }}</p>
                </div>
            </div>
            @endforeach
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
