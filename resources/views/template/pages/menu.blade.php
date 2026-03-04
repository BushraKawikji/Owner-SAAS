@extends('template.layouts.menu')

@section('content')
    {{-- Restaurant info banner --}}
    <div class="menu-info" id="menuInfo">
        <h1 class="menu-info__title">Ottavio's Italian Restaurant Menu</h1>
        <div class="menu-info__meta">
            <span class="menu-info__address">
                <i class="bi bi-geo-alt-fill text-danger"></i>
                12440 Woodside Ave, Lakeside, CA
            </span>
            <span class="menu-info__status">
                <i class="bi bi-clock"></i> <span class="text-danger fw-semibold">{{ __('messages.closed') }}</span>
            </span>
        </div>
        <div class="menu-info__order-options">
            <button class="menu-info__order-btn menu-info__order-btn--active">{{ __('messages.pickup') }}</button>
            <button class="menu-info__order-btn">{{ __('messages.delivery') }}</button>
            <span class="menu-info__unavailable">
                <i class="bi bi-clock-history"></i> {{ __('messages.ordering_not_available') }}
            </span>
        </div>
    </div>

    {{-- ========== DISCOUNTS ========== --}}
    <section class="menu-section" data-category="Discounts" id="section-discounts">
        <h2 class="menu-section__title">Discounts</h2>
        <div class="menu-section__grid menu-section__grid--promos">
            <div class="menu-promo-card" data-item-name="Free Garlic Bread On Orders of $60 or more">
                <div class="menu-promo-card__body">
                    <h3 class="menu-promo-card__title">Free Garlic Bread On Orders of $6...</h3>
                    <p class="menu-promo-card__desc">Enjoy a Free Order of Garlic Bread When You Spend $60 or more!</p>
                </div>
                <button class="menu-promo-card__add" aria-label="Add discount">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>
        </div>
    </section>

    {{-- ========== POPULAR (horizontal image cards) ========== --}}
    <section class="menu-section" data-category="Popular" id="section-popular">
        <h2 class="menu-section__title">Popular</h2>
        <div class="menu-popular-grid">
            <div class="menu-popular-card" data-item-name="14&quot;Pepperoni" data-item-desc="Our classic 14-inch pepperoni pizza with house-made marinara and mozzarella.">
                <div class="menu-popular-card__img-wrap">
                    <img src="{{ asset('images/popular-1.jpg') }}" alt="14&quot;Pepperoni" class="menu-popular-card__img">
                    <button class="menu-popular-card__add" aria-label="Add 14&quot;Pepperoni">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
                <h3 class="menu-popular-card__name">14"Pepperoni</h3>
                <p class="menu-popular-card__price">$19.90</p>
            </div>

            <div class="menu-popular-card" data-item-name="Spicy Chicken Angel Hair" data-item-desc="Angel hair pasta with spicy chicken, garlic, olive oil, and cherry tomatoes.">
                <div class="menu-popular-card__img-wrap">
                    <img src="{{ asset('images/popular-2.jpg') }}" alt="Spicy Chicken Angel Hair"
                        class="menu-popular-card__img">
                    <button class="menu-popular-card__add" aria-label="Add Spicy Chicken Angel Hair">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
                <h3 class="menu-popular-card__name">Spicy Chicken Angel Hair</h3>
                <p class="menu-popular-card__price">$22.00</p>
            </div>

            <div class="menu-popular-card" data-item-name="Chicken Calzone" data-item-desc="Golden-baked calzone stuffed with grilled chicken, ricotta, and roasted peppers.">
                <div class="menu-popular-card__img-wrap">
                    <img src="{{ asset('images/popular-3.jpg') }}" alt="Chicken Calzone" class="menu-popular-card__img">
                    <button class="menu-popular-card__add" aria-label="Add Chicken Calzone">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
                <h3 class="menu-popular-card__name">Chicken Calzone</h3>
                <p class="menu-popular-card__price">$26.00</p>
            </div>

            <div class="menu-popular-card" data-item-name="Shrimp Alfredo" data-item-desc="Creamy fettuccine Alfredo topped with sautéed shrimp and fresh parsley.">
                <div class="menu-popular-card__img-wrap">
                    <img src="{{ asset('images/popular-4.jpg') }}" alt="Shrimp Alfredo" class="menu-popular-card__img">
                    <button class="menu-popular-card__add" aria-label="Add Shrimp Alfredo">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
                <h3 class="menu-popular-card__name">Shrimp Alfredo</h3>
                <p class="menu-popular-card__price">$29.90</p>
            </div>
        </div>
    </section>

    {{-- ========== APPETIZERS ========== --}}
    <section class="menu-section" data-category="Appetizers" id="section-appetizers">
        <h2 class="menu-section__title">Appetizers <span class="menu-section__tag">Tue-Sun</span></h2>
        <div class="menu-section__grid">
            <div class="menu-item-card" data-item-name="Mussels Appetizer">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Mussels Appetizer</h3>
                    <p class="menu-item-card__price">$18.00</p>
                    <p class="menu-item-card__desc">white wine, herb butter, garlic, basil, marinara, chili pepper, bread
                        points</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-5.jpg') }}" alt="Mussels Appetizer" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Mussels Appetizer">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Brushetta">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Brushetta</h3>
                    <p class="menu-item-card__price">$14.00</p>
                    <p class="menu-item-card__desc">tomatoes, garlic, evoo, basil</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-6.jpg') }}" alt="Brushetta" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Brushetta">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Zucchini Fritti">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Zucchini Fritti</h3>
                    <p class="menu-item-card__price">$14.90</p>
                    <p class="menu-item-card__desc">Lightly battered zucchini, fried golden and served with marinara.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-1.jpg') }}" alt="Zucchini Fritti" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Zucchini Fritti">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Ravioli Fritti">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Ravioli Fritti</h3>
                    <p class="menu-item-card__price">$14.90</p>
                    <p class="menu-item-card__desc">Crispy fried ravioli served with marinara dipping sauce.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-2.jpg') }}" alt="Ravioli Fritti" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Ravioli Fritti">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Calamari Fritti">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Calamari Fritti</h3>
                    <p class="menu-item-card__price">$16.90</p>
                    <p class="menu-item-card__desc">Lightly battered calamari, fried golden and served with marinara.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-3.jpg') }}" alt="Calamari Fritti" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Calamari Fritti">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Mozzarella Sticks">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Mozzarella Sticks</h3>
                    <p class="menu-item-card__price">$12.90</p>
                    <p class="menu-item-card__desc">Hand-breaded mozzarella sticks served with marinara sauce.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-4.jpg') }}" alt="Mozzarella Sticks" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Mozzarella Sticks">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- ========== SALAD & SOUP ========== --}}
    <section class="menu-section" data-category="Salad & Soup" id="section-salad-soup">
        <h2 class="menu-section__title">Salad & Soup</h2>
        <div class="menu-section__grid">
            <div class="menu-item-card" data-item-name="Caesar Salad">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Caesar Salad</h3>
                    <p class="menu-item-card__price">$10.95</p>
                    <p class="menu-item-card__desc">Crisp romaine, parmesan, croutons, and Caesar dressing.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-5.jpg') }}" alt="Caesar Salad" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Caesar Salad">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Minestrone Soup">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Minestrone Soup</h3>
                    <p class="menu-item-card__price">$7.95</p>
                    <p class="menu-item-card__desc">Hearty vegetable soup with beans, pasta, and Italian herbs.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-6.jpg') }}" alt="Minestrone Soup" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Minestrone Soup">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="House Salad">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">House Salad</h3>
                    <p class="menu-item-card__price">$8.95</p>
                    <p class="menu-item-card__desc">Mixed greens, tomatoes, cucumbers, olives with Italian vinaigrette.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-1.jpg') }}" alt="House Salad" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add House Salad">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Italian Wedding Soup">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Italian Wedding Soup</h3>
                    <p class="menu-item-card__price">$8.95</p>
                    <p class="menu-item-card__desc">Traditional Italian wedding soup with meatballs, escarole, and pastina.
                    </p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-2.jpg') }}" alt="Italian Wedding Soup"
                        class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Italian Wedding Soup">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- ========== SPECIALITA PASTA ========== --}}
    <section class="menu-section" data-category="Specialita Pasta" id="section-specialita-pasta">
        <h2 class="menu-section__title">Specialita Pasta</h2>
        <div class="menu-section__grid">
            <div class="menu-item-card" data-item-name="Lobster Ravioli">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Lobster Ravioli</h3>
                    <p class="menu-item-card__price">$22.95</p>
                    <p class="menu-item-card__desc">Lobster-filled ravioli in a pink vodka cream sauce.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-3.jpg') }}" alt="Lobster Ravioli" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Lobster Ravioli">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Shrimp Scampi">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Shrimp Scampi</h3>
                    <p class="menu-item-card__price">$19.95</p>
                    <p class="menu-item-card__desc">Sautéed shrimp in garlic, white wine, and butter over linguine.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-4.jpg') }}" alt="Shrimp Scampi" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Shrimp Scampi">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Penne alla Vodka">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Penne alla Vodka</h3>
                    <p class="menu-item-card__price">$16.95</p>
                    <p class="menu-item-card__desc">Penne in a creamy pink vodka sauce with a hint of crushed red pepper.
                    </p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-5.jpg') }}" alt="Penne alla Vodka" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Penne alla Vodka">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Spicy Chicken Angel Hair">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Spicy Chicken Angel Hair</h3>
                    <p class="menu-item-card__price">$22.00</p>
                    <p class="menu-item-card__desc">Angel hair pasta with spicy chicken, garlic, olive oil, and cherry
                        tomatoes.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-6.jpg') }}" alt="Spicy Chicken Angel Hair"
                        class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Spicy Chicken Angel Hair">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- ========== POLLO & EGGPLANT PARMIGIANA ========== --}}
    <section class="menu-section" data-category="Pollo & Eggplant Parmigiana" id="section-pollo-eggplant">
        <h2 class="menu-section__title">Pollo & Eggplant Parmigiana</h2>
        <div class="menu-section__grid">
            <div class="menu-item-card" data-item-name="Chicken Parmigiana Dinner">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Chicken Parmigiana Dinner</h3>
                    <p class="menu-item-card__price">$18.95</p>
                    <p class="menu-item-card__desc">Breaded chicken breast with marinara, mozzarella, and a side of
                        spaghetti.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-1.jpg') }}" alt="Chicken Parmigiana Dinner"
                        class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Chicken Parmigiana Dinner">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Eggplant Parmigiana Dinner">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Eggplant Parmigiana Dinner</h3>
                    <p class="menu-item-card__price">$17.95</p>
                    <p class="menu-item-card__desc">Layers of fried eggplant, marinara sauce, mozzarella, and spaghetti on
                        the side.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-2.jpg') }}" alt="Eggplant Parmigiana Dinner"
                        class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Eggplant Parmigiana Dinner">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- ========== PASTA ========== --}}
    <section class="menu-section" data-category="Pasta" id="section-pasta">
        <h2 class="menu-section__title">Pasta</h2>
        <div class="menu-section__grid">
            <div class="menu-item-card" data-item-name="Spaghetti Marinara">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Spaghetti Marinara</h3>
                    <p class="menu-item-card__price">$12.95</p>
                    <p class="menu-item-card__desc">Spaghetti in our house-made marinara sauce.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-3.jpg') }}" alt="Spaghetti Marinara"
                        class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Spaghetti Marinara">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Baked Ziti">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Baked Ziti</h3>
                    <p class="menu-item-card__price">$14.95</p>
                    <p class="menu-item-card__desc">Ziti baked with ricotta, mozzarella, and meat sauce.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-4.jpg') }}" alt="Baked Ziti" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Baked Ziti">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Lasagna">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Lasagna</h3>
                    <p class="menu-item-card__price">$16.95</p>
                    <p class="menu-item-card__desc">Layers of pasta, ricotta, mozzarella, and meat sauce baked to
                        perfection.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-5.jpg') }}" alt="Lasagna" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Lasagna">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Fettuccine Alfredo">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Fettuccine Alfredo</h3>
                    <p class="menu-item-card__price">$15.95</p>
                    <p class="menu-item-card__desc">Fettuccine tossed in a rich parmesan cream sauce.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-6.jpg') }}" alt="Fettuccine Alfredo"
                        class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Fettuccine Alfredo">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- ========== SANDWICHES ========== --}}
    <section class="menu-section" data-category="Sandwiches" id="section-sandwiches">
        <h2 class="menu-section__title">Sandwiches</h2>
        <div class="menu-section__grid">
            <div class="menu-item-card" data-item-name="Italian Sub">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Italian Sub</h3>
                    <p class="menu-item-card__price">$11.95</p>
                    <p class="menu-item-card__desc">Salami, capicola, provolone, lettuce, tomato, onion, oil & vinegar.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-1.jpg') }}" alt="Italian Sub" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Italian Sub">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Meatball Sub">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Meatball Sub</h3>
                    <p class="menu-item-card__price">$12.95</p>
                    <p class="menu-item-card__desc">Homemade meatballs, marinara sauce, and melted mozzarella on a toasted
                        roll.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-2.jpg') }}" alt="Meatball Sub" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Meatball Sub">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Chicken Parm Sub">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Chicken Parm Sub</h3>
                    <p class="menu-item-card__price">$13.95</p>
                    <p class="menu-item-card__desc">Breaded chicken, marinara, and mozzarella on a toasted hero roll.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-3.jpg') }}" alt="Chicken Parm Sub" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Chicken Parm Sub">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Eggplant Parm Sub">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Eggplant Parm Sub</h3>
                    <p class="menu-item-card__price">$12.95</p>
                    <p class="menu-item-card__desc">Fried eggplant, marinara, and melted mozzarella on a toasted roll.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-4.jpg') }}" alt="Eggplant Parm Sub"
                        class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Eggplant Parm Sub">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- ========== KIDS ========== --}}
    <section class="menu-section" data-category="Kids" id="section-kids">
        <h2 class="menu-section__title">Kids</h2>
        <div class="menu-section__grid">
            <div class="menu-item-card" data-item-name="Kids Spaghetti">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Kids Spaghetti</h3>
                    <p class="menu-item-card__price">$7.95</p>
                    <p class="menu-item-card__desc">Spaghetti with marinara or butter sauce.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-5.jpg') }}" alt="Kids Spaghetti" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Kids Spaghetti">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Kids Chicken Fingers">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Kids Chicken Fingers</h3>
                    <p class="menu-item-card__price">$8.95</p>
                    <p class="menu-item-card__desc">Crispy chicken fingers served with fries.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-6.jpg') }}" alt="Kids Chicken Fingers"
                        class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Kids Chicken Fingers">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Kids Mac & Cheese">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Kids Mac & Cheese</h3>
                    <p class="menu-item-card__price">$7.95</p>
                    <p class="menu-item-card__desc">Creamy macaroni and cheese, a kid's favorite.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-1.jpg') }}" alt="Kids Mac & Cheese"
                        class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Kids Mac & Cheese">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Kids Pizza">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Kids Pizza</h3>
                    <p class="menu-item-card__price">$8.95</p>
                    <p class="menu-item-card__desc">Personal size cheese pizza for kids.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-2.jpg') }}" alt="Kids Pizza" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Kids Pizza">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- ========== CALZONES ========== --}}
    <section class="menu-section" data-category="Calzones" id="section-calzones">
        <h2 class="menu-section__title">Calzones</h2>
        <div class="menu-section__grid">
            <div class="menu-item-card" data-item-name="Chicken Calzone">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Chicken Calzone</h3>
                    <p class="menu-item-card__price">$26.00</p>
                    <p class="menu-item-card__desc">Stuffed with grilled chicken, ricotta, mozzarella, and spinach.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-3.jpg') }}" alt="Chicken Calzone" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Chicken Calzone">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Meat Calzone">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Meat Calzone</h3>
                    <p class="menu-item-card__price">$26.00</p>
                    <p class="menu-item-card__desc">Stuffed with sausage, pepperoni, ricotta, and mozzarella.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-4.jpg') }}" alt="Meat Calzone" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Meat Calzone">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Veggie Calzone">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Veggie Calzone</h3>
                    <p class="menu-item-card__price">$24.00</p>
                    <p class="menu-item-card__desc">Stuffed with broccoli, mushroom, peppers, ricotta, and mozzarella.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-5.jpg') }}" alt="Veggie Calzone" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Veggie Calzone">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>

            <div class="menu-item-card" data-item-name="Cheese Calzone">
                <div class="menu-item-card__info">
                    <h3 class="menu-item-card__name">Cheese Calzone</h3>
                    <p class="menu-item-card__price">$22.00</p>
                    <p class="menu-item-card__desc">Classic calzone stuffed with ricotta and mozzarella cheese.</p>
                </div>
                <div class="menu-item-card__image-wrap">
                    <img src="{{ asset('images/popular-6.jpg') }}" alt="Cheese Calzone" class="menu-item-card__image">
                    <button class="menu-item-card__add" aria-label="Add Cheese Calzone">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- Item Detail Modal --}}
    <div class="item-modal" id="itemModal" aria-hidden="true">
        <div class="item-modal__backdrop" id="itemModalBackdrop"></div>
        <div class="item-modal__dialog">
            <button type="button" class="item-modal__close" id="itemModalClose" aria-label="{{ __('messages.close') }}">
                <i class="bi bi-x-lg"></i>
            </button>
            <div class="item-modal__img-wrap">
                <img src="" alt="" class="item-modal__img" id="itemModalImg">
            </div>
            <div class="item-modal__body">
                <h2 class="item-modal__name" id="itemModalName"></h2>
                <p class="item-modal__desc" id="itemModalDesc"></p>
                <div class="item-modal__footer">
                    <div class="item-modal__qty">
                        <button type="button" class="item-modal__qty-btn" id="itemModalMinus">&minus;</button>
                        <span class="item-modal__qty-val" id="itemModalQty">1</span>
                        <button type="button" class="item-modal__qty-btn" id="itemModalPlus">+</button>
                    </div>
                    <button type="button" class="btn btn-order-online item-modal__add-btn" id="itemModalAdd">
                        Add item <span id="itemModalPrice"></span> <i class="bi bi-chevron-right small"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var startOrderText = @json(__('messages.start_order'));
            var viewCartText = @json(__('messages.view_cart'));
            const sections = document.querySelectorAll('.menu-section[data-category]');
            const sidebarNav = document.getElementById('sidebarNav');
            const mobileCategoryList = document.getElementById('mobileCategoryList');
            const mobileSearchToggle = document.getElementById('mobileSearchToggle');
            const mobileSearchPanel = document.getElementById('mobileSearchPanel');
            const mobileSearchClose = document.getElementById('mobileSearchClose');
            const desktopSearch = document.getElementById('menuSearchDesktop');
            const mobileSearch = document.getElementById('menuSearchMobile');
            const mobileCartBtn = document.getElementById('mobileCartBtn');
            const mobileCartText = document.getElementById('mobileCartText');
            const cartCountDesktop = document.getElementById('cartCountDesktop');

            let cartCount = 0;

            sections.forEach(function(section, index) {
                const cat = section.getAttribute('data-category');
                const id = section.id;

                const link = document.createElement('a');
                link.href = '#' + id;
                link.className = 'menu-sidebar__link' + (index === 0 ? ' menu-sidebar__link--active' : '');
                link.textContent = cat;
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    smoothScrollTo(id);
                });
                sidebarNav.appendChild(link);

                const pill = document.createElement('button');
                pill.className = 'menu-categories-bar__pill' + (index === 0 ?
                    ' menu-categories-bar__pill--active' : '');
                pill.textContent = cat;
                pill.addEventListener('click', function() {
                    smoothScrollTo(id);
                });
                mobileCategoryList.appendChild(pill);
            });

            function smoothScrollTo(id) {
                const el = document.getElementById(id);
                if (!el) return;
                const headerH = document.getElementById('menuHeader').offsetHeight;
                const barH = window.innerWidth < 992 ?
                    (document.getElementById('menuCategoriesBar') ? document.getElementById('menuCategoriesBar')
                        .offsetHeight : 0) :
                    0;
                const top = el.getBoundingClientRect().top + window.pageYOffset - headerH - barH - 12;
                window.scrollTo({
                    top: top,
                    behavior: 'instant'
                });
            }

            let ticking = false;
            window.addEventListener('scroll', function() {
                if (!ticking) {
                    window.requestAnimationFrame(function() {
                        updateActiveCategory();
                        ticking = false;
                    });
                    ticking = true;
                }
            });

            function updateActiveCategory() {
                const headerH = document.getElementById('menuHeader').offsetHeight;
                const barH = window.innerWidth < 992 ?
                    (document.getElementById('menuCategoriesBar') ? document.getElementById('menuCategoriesBar')
                        .offsetHeight : 0) :
                    0;
                const offset = headerH + barH + 40;

                let currentId = '';
                sections.forEach(function(section) {
                    if (section.getBoundingClientRect().top <= offset) {
                        currentId = section.id;
                    }
                });

                if (!currentId && sections.length) currentId = sections[0].id;

                sidebarNav.querySelectorAll('.menu-sidebar__link').forEach(function(link) {
                    link.classList.toggle('menu-sidebar__link--active', link.getAttribute('href') === '#' +
                        currentId);
                });

                const pills = mobileCategoryList.querySelectorAll('.menu-categories-bar__pill');
                let activeIndex = 0;
                pills.forEach(function(pill, i) {
                    const isActive = sections[i] && sections[i].id === currentId;
                    pill.classList.toggle('menu-categories-bar__pill--active', isActive);
                    if (isActive) activeIndex = i;
                });

                if (pills[activeIndex]) {
                    pills[activeIndex].scrollIntoView({
                        behavior: 'smooth',
                        inline: 'center',
                        block: 'nearest'
                    });
                }
            }

            mobileSearchToggle.addEventListener('click', function() {
                mobileSearchPanel.classList.toggle('is-open');
                if (mobileSearchPanel.classList.contains('is-open')) {
                    mobileSearch.focus();
                }
            });

            mobileSearchClose.addEventListener('click', function() {
                mobileSearchPanel.classList.remove('is-open');
                mobileSearch.value = '';
                filterItems('');
            });

            function filterItems(query) {
                const q = query.toLowerCase().trim();
                document.querySelectorAll('.menu-item-card, .menu-promo-card, .menu-popular-card').forEach(function(
                    card) {
                    const name = (card.getAttribute('data-item-name') || '').toLowerCase();
                    card.style.display = (!q || name.includes(q)) ? '' : 'none';
                });
                sections.forEach(function(section) {
                    const vis = section.querySelectorAll(
                        '.menu-item-card:not([style*="display: none"]), .menu-promo-card:not([style*="display: none"]), .menu-popular-card:not([style*="display: none"])'
                    );
                    section.style.display = vis.length ? '' : 'none';
                });
            }

            desktopSearch.addEventListener('input', function() {
                filterItems(this.value);
                mobileSearch.value = this.value;
            });

            mobileSearch.addEventListener('input', function() {
                filterItems(this.value);
                desktopSearch.value = this.value;
            });

            document.addEventListener('click', function(e) {
                const addBtn = e.target.closest(
                    '.menu-item-card__add, .menu-promo-card__add, .menu-popular-card__add');
                if (!addBtn) return;

                cartCount++;
                updateCartUI();

                addBtn.classList.add('menu-item-card__add--added');
                setTimeout(function() {
                    addBtn.classList.remove('menu-item-card__add--added');
                }, 400);
            });

            function updateCartUI() {
                if (cartCount > 0) {
                    cartCountDesktop.style.display = '';
                    cartCountDesktop.textContent = cartCount;
                } else {
                    cartCountDesktop.style.display = 'none';
                }

                if (cartCount > 0) {
                    mobileCartText.innerHTML = viewCartText + ' &middot; ' + cartCount;
                    mobileCartBtn.classList.add('menu-mobile-bottom__btn--has-items');
                } else {
                    mobileCartText.textContent = startOrderText;
                    mobileCartBtn.classList.remove('menu-mobile-bottom__btn--has-items');
                }
            }

            var modal = document.getElementById('itemModal');
            var modalBackdrop = document.getElementById('itemModalBackdrop');
            var modalClose = document.getElementById('itemModalClose');
            var modalImg = document.getElementById('itemModalImg');
            var modalName = document.getElementById('itemModalName');
            var modalDesc = document.getElementById('itemModalDesc');
            var modalPrice = document.getElementById('itemModalPrice');
            var modalQty = document.getElementById('itemModalQty');
            var modalMinus = document.getElementById('itemModalMinus');
            var modalPlus = document.getElementById('itemModalPlus');
            var modalAddBtn = document.getElementById('itemModalAdd');
            var modalQuantity = 1;
            var modalUnitPrice = 0;

            function extractItemData(card) {
                var name = card.getAttribute('data-item-name') || '';
                var price = '';
                var desc = '';
                var imgSrc = '';

                var priceEl = card.querySelector('.menu-item-card__price, .menu-popular-card__price');
                if (priceEl) price = priceEl.textContent.trim();

                var descEl = card.querySelector('.menu-item-card__desc');
                if (descEl) desc = descEl.textContent.trim();
                if (!desc) desc = card.getAttribute('data-item-desc') || '';

                var imgEl = card.querySelector('.menu-item-card__image, .menu-popular-card__img');
                if (imgEl) imgSrc = imgEl.src;

                return { name: name, price: price, desc: desc, imgSrc: imgSrc };
            }

            function openModal(data) {
                modalQuantity = 1;
                modalQty.textContent = '1';
                modalName.textContent = data.name;
                modalDesc.textContent = data.desc || '';
                modalPrice.textContent = data.price;
                modalImg.src = data.imgSrc || '';
                modalImg.alt = data.name;
                modalUnitPrice = parseFloat((data.price || '').replace(/[^0-9.]/g, '')) || 0;

                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';

                var url = new URL(window.location);
                url.searchParams.set('matchItemName', data.name);
                history.replaceState(null, '', url.toString());
            }

            function closeModal() {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';

                var url = new URL(window.location);
                url.searchParams.delete('matchItemName');
                history.replaceState(null, '', url.toString());
            }

            function updateModalPrice() {
                var total = (modalUnitPrice * modalQuantity).toFixed(2);
                modalPrice.textContent = '$' + total;
            }

            modalMinus.addEventListener('click', function() {
                if (modalQuantity > 1) {
                    modalQuantity--;
                    modalQty.textContent = modalQuantity;
                    updateModalPrice();
                }
            });

            modalPlus.addEventListener('click', function() {
                modalQuantity++;
                modalQty.textContent = modalQuantity;
                updateModalPrice();
            });

            modalAddBtn.addEventListener('click', function() {
                cartCount += modalQuantity;
                updateCartUI();
                closeModal();
            });

            modalClose.addEventListener('click', closeModal);
            modalBackdrop.addEventListener('click', closeModal);

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
            });

            document.addEventListener('click', function(e) {
                var card = e.target.closest('.menu-item-card, .menu-popular-card');
                if (!card) return;
                if (e.target.closest('.menu-item-card__add, .menu-popular-card__add')) return;

                var data = extractItemData(card);
                if (data.name) openModal(data);
            });

            var params = new URLSearchParams(window.location.search);
            var matchItem = params.get('matchItemName');
            if (matchItem) {
                var targetCard = document.querySelector(
                    '.menu-item-card[data-item-name="' + CSS.escape(matchItem) + '"], ' +
                    '.menu-popular-card[data-item-name="' + CSS.escape(matchItem) + '"]'
                );
                if (targetCard) {
                    var section = targetCard.closest('.menu-section');
                    if (section) smoothScrollTo(section.id);
                    setTimeout(function() {
                        openModal(extractItemData(targetCard));
                    }, 300);
                }
            }
        });
    </script>
@endpush
