<x-layouts.public title="My certificates">
    <section class="mx-auto max-w-7xl px-4 py-10">
        <h1 class="text-3xl font-semibold">My certificates</h1>
        <p class="mt-2 text-slate-600">Download certificates that are currently valid.</p>
        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left">
                    <tr>
                        <th class="px-4 py-3 font-medium">Certificate</th>
                        <th class="px-4 py-3 font-medium">Programme</th>
                        <th class="px-4 py-3 font-medium">Issued</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Download</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($certificates as $certificate)
                        <tr wire:key="certificate-{{ $certificate->id }}">
                            <td class="px-4 py-3">{{ $certificate->certificate_number }}</td>
                            <td class="px-4 py-3">{{ $certificate->studentEnrolment->programme->name }}</td>
                            <td class="px-4 py-3">{{ $certificate->issued_at->toDateString() }}</td>
                            <td class="px-4 py-3">{{ ucfirst($certificate->status) }}</td>
                            <td class="px-4 py-3">
                                @if ($certificate->status === 'issued')
                                    <a class="font-medium text-indigo-700 underline" href="{{ route('certificates.download', $certificate) }}">Download PDF</a>
                                @else
                                    <span class="text-slate-500">Unavailable</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-6 text-slate-500" colspan="5">No certificates have been issued.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $certificates->links() }}</div>
        </div>
    </section>
</x-layouts.public>
