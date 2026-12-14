<x-layouts.public title="{{ ucfirst(str_replace('-', ' ', $section)) }}">
    @livewire('admin.academic-catalog', ['section' => $section])
</x-layouts.public>
