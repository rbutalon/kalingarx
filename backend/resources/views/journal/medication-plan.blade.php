<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Medication plan · KalingaRx</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-stone-50 text-stone-900 print:bg-white">
    <main class="mx-auto max-w-4xl px-5 py-8 sm:px-10 sm:py-12 print:p-0">
        <nav aria-label="Plan actions" class="mb-8 flex flex-wrap items-center justify-between gap-4 border-b border-stone-300 pb-5 print:hidden">
            <a href="/dashboard{{ auth()->user()->isCaregiver() ? '?patient='.$patient->id : '' }}" class="rounded text-emerald-900 underline underline-offset-4">Back to dashboard</a>
            <button type="button" onclick="window.print()" class="min-h-11 rounded-lg bg-emerald-900 px-5 py-2 font-semibold text-white">Print plan</button>
        </nav>
        <header class="mb-7 space-y-2">
            <p class="font-semibold text-emerald-800">KalingaRx</p>
            <h1 class="font-serif text-4xl text-emerald-950 sm:text-5xl">Medication plan</h1>
            <p class="break-words text-xl">{{ $patient->name }}</p>
            <p class="text-sm text-stone-600">Prepared {{ now(config('app.journal_timezone'))->format('F j, Y') }} · Times in {{ config('app.journal_timezone') }}</p>
        </header>
        @forelse ($medications as $medication)
            <article class="mb-4 break-inside-avoid rounded-xl border border-stone-300 bg-white p-5 sm:p-7">
                <h2 class="break-words font-serif text-2xl text-emerald-950">{{ $medication->name }}</h2>
                <p class="mt-1 break-words font-medium">{{ $medication->dosage }} · {{ $medication->frequency }}</p>
                @if ($medication->notes)
                    <p class="mt-2 whitespace-pre-line break-words text-stone-700">{{ $medication->notes }}</p>
                @endif
                <ul class="mt-4 divide-y divide-stone-200 border-t border-stone-200">
                    @forelse ($medication->schedules as $schedule)
                        <li class="grid gap-1 pt-3 sm:grid-cols-2">
                            <span class="font-semibold">{{ \Carbon\Carbon::parse($schedule->scheduled_time)->format('g:i A') }} · {{ $schedule->days_of_week ? implode(', ', array_map('ucfirst', $schedule->days_of_week)) : 'Daily' }}</span>
                            <span class="text-stone-600">{{ $schedule->start_date }} {{ $schedule->end_date ? 'to '.$schedule->end_date : 'onward' }}</span>
                        </li>
                    @empty
                        <li class="pt-3 text-stone-600">No dose times scheduled.</li>
                    @endforelse
                </ul>
            </article>
        @empty
            <p class="rounded-xl border border-stone-300 bg-white p-6">No active medication records.</p>
        @endforelse
    </main>
</body>
</html>
