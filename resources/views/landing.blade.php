<x-layouts.app title="Register">
    <x-landing.navbar />

    <main id="main">
        <x-landing.hero :clubs="$clubs" />
        <x-landing.about :activities="$activities" :clubs="$clubs" />
        <x-landing.highlights />
        <x-landing.raffle />
        <x-landing.activities :activities="$activities" />
        <x-landing.registration :activities="$activities" :clubs="$clubs" />
    </main>

    <x-landing.footer />

    <x-landing.success-modal />
    <x-landing.terms-modal />
</x-layouts.app>
