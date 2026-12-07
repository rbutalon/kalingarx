<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Medication journal') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="space-y-5 p-6 text-gray-900">
                    <h1 class="font-serif text-3xl text-emerald-900">Medication plans</h1>
                    <ul class="divide-y divide-stone-200">
                        @forelse ($patients as $patient)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <strong class="break-words">{{ $patient->name }}</strong>
                                <a href="{{ route('patients.plan', $patient) }}" class="rounded-md bg-emerald-900 px-4 py-3 text-white">View medication plan</a>
                            </li>
                        @empty
                            <li class="py-3">Open the interactive journal to connect with a patient or review care team invitations.</li>
                        @endforelse
                    </ul>
                    <a class="inline-block py-2 text-emerald-800 underline" href="{{ rtrim(config('app.frontend_url'), '/') }}/dashboard">Open interactive journal</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
