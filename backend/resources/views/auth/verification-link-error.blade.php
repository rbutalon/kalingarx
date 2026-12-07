<x-guest-layout>
    <h1 class="text-lg font-semibold text-gray-900">This verification link is invalid or expired.</h1>
    <p class="mt-3 text-sm text-gray-600">
        Sign in with your current caregiver email and request a new link from Care team.
    </p>
    <a class="mt-4 inline-block text-sm text-indigo-600 underline" href="{{ rtrim(config('app.frontend_url'), '/') }}/journal/care-team">
        Open Care team
    </a>
</x-guest-layout>
