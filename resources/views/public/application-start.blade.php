<x-layouts.public title="Start an application">
    <section class="mx-auto max-w-7xl px-4 py-12">
        <div class="mx-auto max-w-5xl">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Admissions</p>
                    <h1 class="mt-1 text-3xl font-bold text-brand-navy">Start a programme application</h1>
                </div>
                <a href="{{ route('admissions.applications') }}" class="font-semibold text-brand-navy">My applications</a>
            </div>
            @livewire('public.application-form')
        </div>
    </section>
</x-layouts.public>
