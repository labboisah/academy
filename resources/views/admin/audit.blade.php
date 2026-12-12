<x-layouts.public title="Activity audit">
    @can('viewAny', App\Models\ActivityAuditLog::class)
        <section class="mx-auto max-w-7xl px-4 py-12">
            <h1 class="text-3xl font-bold">Activity audit</h1>
            <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm">Timestamp</th>
                            <th class="px-4 py-3 text-left text-sm">Actor</th>
                            <th class="px-4 py-3 text-left text-sm">Action</th>
                            <th class="px-4 py-3 text-left text-sm">Subject</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse (App\Models\ActivityAuditLog::with('actor')->latest('created_at')->limit(100)->get() as $entry)
                            <tr>
                                <td class="px-4 py-3 text-sm">{{ $entry->created_at?->format('Y-m-d H:i') }}</td>
                                <td class="px-4 py-3 text-sm">{{ $entry->actor?->name ?? 'System' }}</td>
                                <td class="px-4 py-3 text-sm">{{ $entry->action }}</td>
                                <td class="px-4 py-3 text-sm">{{ class_basename((string) $entry->subject_type) }} #{{ $entry->subject_id }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No activity recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @else
        @php abort(403); @endphp
    @endcan
</x-layouts.public>
