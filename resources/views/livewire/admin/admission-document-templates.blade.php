<section class="mx-auto max-w-5xl space-y-8 px-4 py-10">
    <header>
        <h1 class="text-3xl font-semibold">Admission document templates</h1>
        <p class="mt-2 text-slate-600">Edit the wording used in candidate admission PDFs. Applicant information, payment calculations, academy identity, QR verification and page layout are system-generated.</p>
    </header>

    <div role="note" class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        The consent form starts with general academy expectations. Review and tailor the wording to the Academy's approved policies before issuing consent documents. Template text is plain text and is safely escaped in generated PDFs.
    </div>

    @if (session('status'))
        <p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">
            <p class="font-medium">The template could not be saved.</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @foreach ($documentTypes as $documentKey => $label)
        <section wire:key="admission-document-template-{{ $documentKey }}" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-semibold">{{ $label }}</h2>
            <form wire:submit="save('{{ $documentKey }}')" class="mt-5 grid gap-4">
                <label class="grid gap-1 text-sm font-medium">
                    Document title
                    <input
                        wire:model="templateDrafts.{{ $documentKey }}.title"
                        maxlength="160"
                        required
                        class="rounded-md border-slate-300"
                    >
                </label>
                @error('templateDrafts.' . $documentKey . '.title')
                    <span class="text-sm text-red-700">{{ $message }}</span>
                @enderror
                <label class="grid gap-1 text-sm font-medium">
                    Document wording
                    <textarea
                        wire:model="templateDrafts.{{ $documentKey }}.body_text"
                        maxlength="{{ $documentKey === 'payment-evidence' ? 500 : 10000 }}"
                        required
                        rows="{{ $documentKey === 'consent' ? 12 : 4 }}"
                        class="rounded-md border-slate-300"
                    ></textarea>
                </label>
                @error('templateDrafts.' . $documentKey . '.body_text')
                    <span class="text-sm text-red-700">{{ $message }}</span>
                @enderror
                <button
                    type="submit"
                    class="w-fit rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                    wire:loading.attr="disabled"
                >
                    Save {{ strtolower($label) }} template
                </button>
            </form>
        </section>
    @endforeach
</section>
