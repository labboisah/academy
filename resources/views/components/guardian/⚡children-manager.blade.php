<?php

use App\Models\ApplicantProfile;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    public array $child = [
        'first_name' => '',
        'last_name' => '',
        'date_of_birth' => '',
        'phone' => '',
        'address' => '',
    ];

    public ?int $activeChildId = null;

    /** @var array<int, array{id: int, first_name: string, last_name: string, date_of_birth: ?string, phone: string}> */
    public array $children = [];

    public function mount(): void
    {
        abort_unless(auth()->check(), 403);
        $active = session('managed_applicant_profile_id');
        $this->activeChildId = is_numeric($active) ? (int) $active : null;
        $this->loadChildren();
    }

    public function registerChild(): void
    {
        $validated = $this->validate([
            'child.first_name' => ['required', 'string', 'max:100'],
            'child.last_name' => ['required', 'string', 'max:100'],
            'child.date_of_birth' => ['required', 'date', 'before:today'],
            'child.phone' => ['required', 'string', 'max:30'],
            'child.address' => ['nullable', 'string', 'max:1000'],
        ]);

        $email = 'managed+'.Str::lower(Str::random(24)).'@managed.local';
        ApplicantProfile::query()->create([
            'guardian_user_id' => auth()->id(),
            'is_managed' => true,
            'first_name' => $validated['child']['first_name'],
            'last_name' => $validated['child']['last_name'],
            'email' => $email,
            'phone' => $validated['child']['phone'],
            'date_of_birth' => $validated['child']['date_of_birth'],
            'address' => $validated['child']['address'] ?: null,
        ]);

        $this->reset('child');
        $this->loadChildren();
        session()->flash('status', 'Child profile registered.');
    }

    public function switchChild(int $childId): mixed
    {
        $child = ApplicantProfile::query()
            ->whereKey($childId)
            ->where('guardian_user_id', auth()->id())
            ->where('is_managed', true)
            ->firstOrFail();

        session(['managed_applicant_profile_id' => $child->id]);
        $this->activeChildId = $child->id;
        $this->loadChildren();

        return redirect()->route('admissions.applications');
    }

    public function switchToOwnAccount(): mixed
    {
        session()->forget('managed_applicant_profile_id');
        $this->activeChildId = null;
        $this->loadChildren();

        return redirect()->route('admissions.applications');
    }

    private function loadChildren(): void
    {
        $this->children = ApplicantProfile::query()
            ->where('guardian_user_id', auth()->id())
            ->where('is_managed', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->map(fn (ApplicantProfile $child): array => [
                'id' => $child->id,
                'first_name' => $child->first_name,
                'last_name' => $child->last_name,
                'date_of_birth' => $child->date_of_birth?->format('Y-m-d'),
                'phone' => $child->phone,
            ])
            ->all();
    }
};
?>

<div class="mx-auto grid max-w-5xl gap-6 px-4 py-10">
    <div>
        <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Guardian account</p>
        <h1 class="mt-1 text-3xl font-bold text-brand-navy">My children</h1>
        @if ($activeChildId)
            <p class="mt-2 text-sm text-emerald-700">A child profile is currently selected.</p>
        @else
            <p class="mt-2 text-sm text-slate-600">You are currently using your own account profile.</p>
        @endif
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-xl font-bold text-brand-navy">Register a child</h2>
        <form wire:submit="registerChild" class="mt-5 grid gap-4 sm:grid-cols-2">
            <label class="grid gap-1 text-sm font-medium">First name
                <input type="text" wire:model="child.first_name" required class="rounded-md border-slate-300">
                @error('child.first_name')<span class="text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm font-medium">Last name
                <input type="text" wire:model="child.last_name" required class="rounded-md border-slate-300">
                @error('child.last_name')<span class="text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm font-medium">Date of birth
                <input type="date" wire:model="child.date_of_birth" required class="rounded-md border-slate-300">
                @error('child.date_of_birth')<span class="text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm font-medium">Phone
                <input type="tel" wire:model="child.phone" required class="rounded-md border-slate-300">
                @error('child.phone')<span class="text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid gap-1 text-sm font-medium sm:col-span-2">Address (optional)
                <textarea wire:model="child.address" rows="3" class="rounded-md border-slate-300"></textarea>
            </label>
            <button type="submit" wire:loading.attr="disabled" wire:target="registerChild" class="rounded-lg bg-brand-navy px-5 py-3 font-semibold text-white disabled:opacity-60 sm:col-span-2">
                Register child
            </button>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-xl font-bold text-brand-navy">Registered children</h2>
        @if (empty($children))
            <p class="mt-4 text-sm text-slate-600">No child profiles have been registered.</p>
        @else
            <div class="mt-4 grid gap-3">
                @foreach ($children as $child)
                    <article wire:key="child-{{ $child['id'] }}" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 p-4">
                        <div>
                            <p class="font-semibold text-brand-navy">{{ $child['first_name'] }} {{ $child['last_name'] }}</p>
                            <p class="text-sm text-slate-600">{{ $child['date_of_birth'] ? \Illuminate\Support\Carbon::parse($child['date_of_birth'])->format('j M Y') : '' }} · {{ $child['phone'] }}</p>
                        </div>
                        @if ($activeChildId === $child['id'])
                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-800">Selected</span>
                        @else
                            <button type="button" wire:click="switchChild({{ $child['id'] }})" class="rounded-lg border border-brand-navy px-4 py-2 text-sm font-semibold text-brand-navy">
                                Use for application
                            </button>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
        @if ($activeChildId)
            <button type="button" wire:click="switchToOwnAccount" class="mt-5 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">
                Switch to my own account
            </button>
        @endif
    </section>
</div>