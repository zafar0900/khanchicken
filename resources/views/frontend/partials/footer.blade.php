<footer class="bg-navy-900 text-navy-100">
    <div class="mx-auto grid max-w-7xl gap-10 px-5 py-14 md:grid-cols-3 lg:px-8">
        <div>
            <div class="inline-flex rounded-2xl bg-white p-3">
                <img src="{{ asset('assets/images/logo.png') }}" alt="Khan Chicken" class="h-12 w-auto">
            </div>
            <p class="mt-5 max-w-xs text-sm leading-relaxed text-navy-300">Fresh, halal chicken cut to order and handled with care from our shop to your kitchen.</p>
        </div>

        <div>
            <h3 class="font-display text-lg font-bold text-white">Explore</h3>
            <ul class="mt-4 space-y-2 text-sm">
                <li><a href="{{ route('home') }}#cuts" class="hover:text-ember-400">Our cuts</a></li>
                <li><a href="{{ route('home') }}#why" class="hover:text-ember-400">Why Khan</a></li>
                <li><a href="{{ route('home') }}#how" class="hover:text-ember-400">How it works</a></li>
                <li><a href="{{ route('customers') }}" @class(['hover:text-ember-400', 'font-semibold text-ember-400' => request()->routeIs('customers')])>Customers</a></li>
            </ul>
        </div>

        <div>
            <h3 class="font-display text-lg font-bold text-white">Open every day</h3>
            <p class="mt-4 text-sm leading-relaxed text-navy-300">Order online any time. Same-day orders are prepared fresh each morning.</p>
        </div>
    </div>

    <div class="border-t border-white/10 py-6 text-center text-xs text-navy-300">
        &copy; {{ date('Y') }} Khan Chicken. All rights reserved.
    </div>
</footer>
