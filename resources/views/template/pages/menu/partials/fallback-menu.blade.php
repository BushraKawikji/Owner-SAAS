{{-- ========== DISCOUNTS ========== --}}
<section class="menu-section" data-category="Discounts" id="section-discounts">
    <h2 class="menu-section__title">Discounts</h2>
    <div class="menu-section__grid menu-section__grid--promos">
        <x-template::menu-promo-card
            name="Free Garlic Bread On Orders of $60 or more"
            title="Free Garlic Bread On Orders of $6..."
            description="Enjoy a Free Order of Garlic Bread When You Spend $60 or more!"
        />
    </div>
</section>

{{-- ========== POPULAR ========== --}}
<section class="menu-section" data-category="Popular" id="section-popular">
    <h2 class="menu-section__title">Popular</h2>
    <div class="menu-popular-grid">
        <x-template::menu-popular-card name='14"Pepperoni' price="$19.90" description="Our classic 14-inch pepperoni pizza with house-made marinara and mozzarella." img="popular-1.jpg" />
        <x-template::menu-popular-card name="Spicy Chicken Angel Hair" price="$22.00" description="Angel hair pasta with spicy chicken, garlic, olive oil, and cherry tomatoes." img="popular-2.jpg" />
        <x-template::menu-popular-card name="Chicken Calzone" price="$26.00" description="Golden-baked calzone stuffed with grilled chicken, ricotta, and roasted peppers." img="popular-3.jpg" />
        <x-template::menu-popular-card name="Shrimp Alfredo" price="$29.90" description="Creamy fettuccine Alfredo topped with sautéed shrimp and fresh parsley." img="popular-4.jpg" />
    </div>
</section>

{{-- ========== APPETIZERS ========== --}}
<section class="menu-section" data-category="Appetizers" id="section-appetizers">
    <h2 class="menu-section__title">Appetizers <span class="menu-section__tag">Tue-Sun</span></h2>
    <div class="menu-section__grid">
        <x-template::menu-item-card name="Mussels Appetizer" price="$18.00" description="white wine, herb butter, garlic, basil, marinara, chili pepper, bread points" img="popular-5.jpg" />
        <x-template::menu-item-card name="Brushetta" price="$14.00" description="tomatoes, garlic, evoo, basil" img="popular-6.jpg" />
        <x-template::menu-item-card name="Zucchini Fritti" price="$14.90" description="Lightly battered zucchini, fried golden and served with marinara." img="popular-1.jpg" />
        <x-template::menu-item-card name="Ravioli Fritti" price="$14.90" description="Crispy fried ravioli served with marinara dipping sauce." img="popular-2.jpg" />
        <x-template::menu-item-card name="Calamari Fritti" price="$16.90" description="Lightly battered calamari, fried golden and served with marinara." img="popular-3.jpg" />
        <x-template::menu-item-card name="Mozzarella Sticks" price="$12.90" description="Hand-breaded mozzarella sticks served with marinara sauce." img="popular-4.jpg" />
    </div>
</section>

{{-- ========== SALAD & SOUP ========== --}}
<section class="menu-section" data-category="Salad & Soup" id="section-salad-soup">
    <h2 class="menu-section__title">Salad & Soup</h2>
    <div class="menu-section__grid">
        <x-template::menu-item-card name="Caesar Salad" price="$10.95" description="Crisp romaine, parmesan, croutons, and Caesar dressing." img="popular-5.jpg" />
        <x-template::menu-item-card name="Minestrone Soup" price="$7.95" description="Hearty vegetable soup with beans, pasta, and Italian herbs." img="popular-6.jpg" />
        <x-template::menu-item-card name="House Salad" price="$8.95" description="Mixed greens, tomatoes, cucumbers, olives with Italian vinaigrette." img="popular-1.jpg" />
        <x-template::menu-item-card name="Italian Wedding Soup" price="$8.95" description="Traditional Italian wedding soup with meatballs, escarole, and pastina." img="popular-2.jpg" />
    </div>
</section>

{{-- ========== SPECIALITA PASTA ========== --}}
<section class="menu-section" data-category="Specialita Pasta" id="section-specialita-pasta">
    <h2 class="menu-section__title">Specialita Pasta</h2>
    <div class="menu-section__grid">
        <x-template::menu-item-card name="Lobster Ravioli" price="$22.95" description="Lobster-filled ravioli in a pink vodka cream sauce." img="popular-3.jpg" />
        <x-template::menu-item-card name="Shrimp Scampi" price="$19.95" description="Sautéed shrimp in garlic, white wine, and butter over linguine." img="popular-4.jpg" />
        <x-template::menu-item-card name="Penne alla Vodka" price="$16.95" description="Penne in a creamy pink vodka sauce with a hint of crushed red pepper." img="popular-5.jpg" />
        <x-template::menu-item-card name="Spicy Chicken Angel Hair" price="$22.00" description="Angel hair pasta with spicy chicken, garlic, olive oil, and cherry tomatoes." img="popular-6.jpg" />
    </div>
</section>

{{-- ========== POLLO & EGGPLANT PARMIGIANA ========== --}}
<section class="menu-section" data-category="Pollo & Eggplant Parmigiana" id="section-pollo-eggplant">
    <h2 class="menu-section__title">Pollo & Eggplant Parmigiana</h2>
    <div class="menu-section__grid">
        <x-template::menu-item-card name="Chicken Parmigiana Dinner" price="$18.95" description="Breaded chicken breast with marinara, mozzarella, and a side of spaghetti." img="popular-1.jpg" />
        <x-template::menu-item-card name="Eggplant Parmigiana Dinner" price="$17.95" description="Layers of fried eggplant, marinara sauce, mozzarella, and spaghetti on the side." img="popular-2.jpg" />
    </div>
</section>

{{-- ========== PASTA ========== --}}
<section class="menu-section" data-category="Pasta" id="section-pasta">
    <h2 class="menu-section__title">Pasta</h2>
    <div class="menu-section__grid">
        <x-template::menu-item-card name="Spaghetti Marinara" price="$12.95" description="Spaghetti in our house-made marinara sauce." img="popular-3.jpg" />
        <x-template::menu-item-card name="Baked Ziti" price="$14.95" description="Ziti baked with ricotta, mozzarella, and meat sauce." img="popular-4.jpg" />
        <x-template::menu-item-card name="Lasagna" price="$16.95" description="Layers of pasta, ricotta, mozzarella, and meat sauce baked to perfection." img="popular-5.jpg" />
        <x-template::menu-item-card name="Fettuccine Alfredo" price="$15.95" description="Fettuccine tossed in a rich parmesan cream sauce." img="popular-6.jpg" />
    </div>
</section>

{{-- ========== SANDWICHES ========== --}}
<section class="menu-section" data-category="Sandwiches" id="section-sandwiches">
    <h2 class="menu-section__title">Sandwiches</h2>
    <div class="menu-section__grid">
        <x-template::menu-item-card name="Italian Sub" price="$11.95" description="Salami, capicola, provolone, lettuce, tomato, onion, oil & vinegar." img="popular-1.jpg" />
        <x-template::menu-item-card name="Meatball Sub" price="$12.95" description="Homemade meatballs, marinara sauce, and melted mozzarella on a toasted roll." img="popular-2.jpg" />
        <x-template::menu-item-card name="Chicken Parm Sub" price="$13.95" description="Breaded chicken, marinara, and mozzarella on a toasted hero roll." img="popular-3.jpg" />
        <x-template::menu-item-card name="Eggplant Parm Sub" price="$12.95" description="Fried eggplant, marinara, and melted mozzarella on a toasted roll." img="popular-4.jpg" />
    </div>
</section>

{{-- ========== KIDS ========== --}}
<section class="menu-section" data-category="Kids" id="section-kids">
    <h2 class="menu-section__title">Kids</h2>
    <div class="menu-section__grid">
        <x-template::menu-item-card name="Kids Spaghetti" price="$7.95" description="Spaghetti with marinara or butter sauce." img="popular-5.jpg" />
        <x-template::menu-item-card name="Kids Chicken Fingers" price="$8.95" description="Crispy chicken fingers served with fries." img="popular-6.jpg" />
        <x-template::menu-item-card name="Kids Mac & Cheese" price="$7.95" description="Creamy macaroni and cheese, a kid's favorite." img="popular-1.jpg" />
        <x-template::menu-item-card name="Kids Pizza" price="$8.95" description="Personal size cheese pizza for kids." img="popular-2.jpg" />
    </div>
</section>

{{-- ========== CALZONES ========== --}}
<section class="menu-section" data-category="Calzones" id="section-calzones">
    <h2 class="menu-section__title">Calzones</h2>
    <div class="menu-section__grid">
        <x-template::menu-item-card name="Chicken Calzone" price="$26.00" description="Stuffed with grilled chicken, ricotta, mozzarella, and spinach." img="popular-3.jpg" />
        <x-template::menu-item-card name="Meat Calzone" price="$26.00" description="Stuffed with sausage, pepperoni, ricotta, and mozzarella." img="popular-4.jpg" />
        <x-template::menu-item-card name="Veggie Calzone" price="$24.00" description="Stuffed with broccoli, mushroom, peppers, ricotta, and mozzarella." img="popular-5.jpg" />
        <x-template::menu-item-card name="Cheese Calzone" price="$22.00" description="Classic calzone stuffed with ricotta and mozzarella cheese." img="popular-6.jpg" />
    </div>
</section>
