<x-layouts.public title="Complete application">
    <section class="px-4 py-12">
        @livewire('public.application-form', ['applicationId' => $application->id])
    </section>
</x-layouts.public>
