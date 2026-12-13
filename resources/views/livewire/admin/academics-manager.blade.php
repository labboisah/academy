<div class="mx-auto max-w-7xl px-4 py-10">
    <h1 class="text-3xl font-bold">Academic structure</h1>
    @if (session('status'))
        <p class="mt-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Course</h2>
            <form wire:submit="saveCourse" class="mt-4 grid gap-3">
                <label class="grid gap-1 text-sm font-medium">Course name
                    <input type="text" wire:model="course.name" maxlength="255" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Course code
                    <input type="text" wire:model="course.code" maxlength="30" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Description
                    <textarea wire:model="course.description" maxlength="2000" class="rounded-md border-slate-300"></textarea>
                </label>
                @error('course.*')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                <button type="submit" wire:loading.attr="disabled" wire:target="saveCourse" class="rounded-md bg-indigo-700 px-4 py-2 text-sm text-white disabled:opacity-60">Create course</button>
            </form>
        </section>
        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Programme-course mapping</h2>
            <form wire:submit="saveMapping" class="mt-4 grid gap-3 sm:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium">Programme
                    <select wire:model="mapping.admission_programme_id" class="rounded-md border-slate-300">
                        <option value="">Select a programme</option>
                        @foreach ($programmes as $programme)<option value="{{ $programme->id }}">{{ $programme->name }}</option>@endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Course
                    <select wire:model="mapping.course_id" class="rounded-md border-slate-300">
                        <option value="">Select a course</option>
                        @foreach ($courses as $course)<option value="{{ $course->id }}">{{ $course->name }}</option>@endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Sequence
                    <input type="number" wire:model="mapping.sequence" min="1" max="999" class="rounded-md border-slate-300">
                </label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="mapping.is_mandatory"> Mandatory</label>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveMapping" class="rounded-md bg-indigo-700 px-4 py-2 text-sm text-white disabled:opacity-60 sm:col-span-2">Save mapping</button>
            </form>
        </section>
        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Course modules and tuition</h2>
            <p class="mt-1 text-sm text-slate-600">Applicants can select modules from courses mapped to their programme. Set a tuition fee for every active module.</p>
            <form wire:submit="saveModule" class="mt-4 grid gap-3 sm:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium">Course
                    <select wire:model="module.course_id" class="rounded-md border-slate-300">
                        <option value="">Select a course</option>
                        @foreach ($courses as $course)
                            <option wire:key="module-course-{{ $course->id }}" value="{{ $course->id }}">{{ $course->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Module title
                    <input type="text" wire:model="module.title" maxlength="255" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Tuition fee
                    <input type="number" wire:model="module.tuition_fee" min="0" step="0.01" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Order
                    <input type="number" wire:model="module.sort_order" min="1" max="999" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Status
                    <select wire:model="module.status" class="rounded-md border-slate-300">
                        <option value="active">Active</option>
                        <option value="draft">Draft</option>
                        <option value="archived">Archived</option>
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium sm:col-span-2">Description (optional)
                    <textarea wire:model="module.description" maxlength="2000" class="rounded-md border-slate-300"></textarea>
                </label>
                @error('module.*')<p class="text-sm text-red-700 sm:col-span-2" role="alert">{{ $message }}</p>@enderror
                <div class="flex gap-3 sm:col-span-2">
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveModule" class="rounded-md bg-indigo-700 px-4 py-2 text-sm text-white disabled:opacity-60">
                        {{ $moduleId ? 'Update module' : 'Create module' }}
                    </button>
                    @if ($moduleId)
                        <button type="button" wire:click="$set('moduleId', null)" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Cancel editing</button>
                    @endif
                </div>
            </form>
            <ul class="mt-5 grid gap-2 sm:grid-cols-2">
                @forelse ($courseModules as $courseModule)
                    <li wire:key="course-module-{{ $courseModule->id }}" class="flex items-center justify-between gap-3 rounded-md bg-slate-50 p-3 text-sm">
                        <span><strong>{{ $courseModule->course->name }} · {{ $courseModule->title }}</strong><br>
                            <span class="text-slate-600">{{ $courseModule->status }} · Tuition: {{ $courseModule->tuition_fee ?? 'Not set' }}</span>
                        </span>
                        <button type="button" wire:click="editModule({{ $courseModule->id }})" class="font-semibold text-indigo-700">Edit</button>
                    </li>
                @empty
                    <li class="text-sm text-slate-600">No course modules are configured.</li>
                @endforelse
            </ul>
        </section>
        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Batch</h2>
            <form wire:submit="saveBatch" class="mt-4 grid gap-3 sm:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium">Programme
                    <select wire:model="batch.admission_programme_id" class="rounded-md border-slate-300">
                        <option value="">Select a programme</option>
                        @foreach ($programmes as $programme)<option value="{{ $programme->id }}">{{ $programme->name }}</option>@endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Academic session
                    <select wire:model="batch.academic_session_id" class="rounded-md border-slate-300">
                        <option value="">Select a session</option>
                        @foreach ($sessions as $session)<option value="{{ $session->id }}">{{ $session->name }}</option>@endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Batch name
                    <input type="text" wire:model="batch.name" maxlength="255" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Batch code
                    <input type="text" wire:model="batch.code" maxlength="30" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Capacity
                    <input type="number" wire:model="batch.capacity" min="1" max="10000" class="rounded-md border-slate-300">
                </label>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveBatch" class="rounded-md bg-indigo-700 px-4 py-2 text-sm text-white disabled:opacity-60">Create batch</button>
            </form>
        </section>
        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-semibold">Course offering</h2>
            <form wire:submit="saveOffering" class="mt-4 grid gap-3 sm:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium">Course
                    <select wire:model="offering.course_id" class="rounded-md border-slate-300">
                        <option value="">Select a course</option>
                        @foreach ($courses as $course)<option value="{{ $course->id }}">{{ $course->name }}</option>@endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Batch
                    <select wire:model="offering.academic_batch_id" class="rounded-md border-slate-300">
                        <option value="">Select a batch</option>
                        @foreach ($batches as $batch)<option value="{{ $batch->id }}">{{ $batch->name }}</option>@endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Delivery mode
                    <select wire:model="offering.delivery_mode" class="rounded-md border-slate-300">
                        <option value="physical">Physical</option><option value="online">Online</option><option value="hybrid">Hybrid</option>
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Instructor (optional)
                    <select wire:model="offering.instructor_id" class="rounded-md border-slate-300">
                        <option value="">Unassigned</option>
                        @foreach ($instructors as $instructor)
                            <option value="{{ $instructor->id }}">{{ $instructor->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium">Starts on
                    <input type="date" wire:model="offering.starts_on" class="rounded-md border-slate-300">
                </label>
                <label class="grid gap-1 text-sm font-medium">Ends on
                    <input type="date" wire:model="offering.ends_on" class="rounded-md border-slate-300">
                </label>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveOffering" class="rounded-md bg-indigo-700 px-4 py-2 text-sm text-white disabled:opacity-60 sm:col-span-2">Create offering</button>
            </form>
        </section>
    </div>
    <section class="mt-6 rounded-lg border border-slate-200 bg-white p-5">
        <h2 class="text-xl font-semibold">Course schedule</h2>
        <form wire:submit="saveSchedule" class="mt-4 grid gap-3 sm:grid-cols-3">
            <label class="grid gap-1 text-sm font-medium">Course offering
                <select wire:model="schedule.course_offering_id" class="rounded-md border-slate-300">
                    <option value="">Select an offering</option>
                    @foreach ($offerings as $offering)<option value="{{ $offering->id }}">{{ $offering->course->name }} - {{ $offering->batch->name }}</option>@endforeach
                </select>
            </label>
            <label class="grid gap-1 text-sm font-medium">Classroom (optional)
                <select wire:model="schedule.classroom_id" class="rounded-md border-slate-300">
                    <option value="">No classroom</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1 text-sm font-medium">Day of week (0 Sunday–6 Saturday)
                <input type="number" wire:model="schedule.day_of_week" min="0" max="6" class="rounded-md border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">Starts at
                <input type="time" wire:model="schedule.starts_at" class="rounded-md border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">Ends at
                <input type="time" wire:model="schedule.ends_at" class="rounded-md border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">Meeting URL (optional)
                <input type="url" wire:model="schedule.meeting_url" maxlength="2048" class="rounded-md border-slate-300">
            </label>
            @error('schedule.*')<p class="text-sm text-red-700 sm:col-span-3">{{ $message }}</p>@enderror
            <button type="submit" wire:loading.attr="disabled" wire:target="saveSchedule" class="rounded-md bg-indigo-700 px-4 py-2 text-sm text-white disabled:opacity-60 sm:col-span-3">Create schedule</button>
        </form>
    </section>
    <section class="mt-6 rounded-lg border border-slate-200 bg-white p-5">
        <h2 class="text-xl font-semibold">Assessment components</h2>
        <p class="mt-1 text-sm text-slate-600">Active component weights must total 100% before an instructor can submit course results.</p>
        <form wire:submit="saveAssessmentComponent" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <label class="grid gap-1 text-sm font-medium">
                Course offering
                <select wire:model="assessmentComponent.course_offering_id" class="rounded-md border-slate-300">
                    <option value="">Select an offering</option>
                    @foreach ($offerings as $offering)
                        <option value="{{ $offering->id }}">{{ $offering->course->name }} - {{ $offering->batch->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1 text-sm font-medium">
                Component name
                <input type="text" wire:model="assessmentComponent.name" maxlength="255" class="rounded-md border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">
                Type
                <input type="text" wire:model="assessmentComponent.component_type" maxlength="30" class="rounded-md border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">
                Weight (%)
                <input type="number" wire:model="assessmentComponent.weight" min="0.01" max="100" step="0.01" class="rounded-md border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium">
                Maximum score
                <input type="number" wire:model="assessmentComponent.maximum_score" min="0.01" step="0.01" class="rounded-md border-slate-300">
            </label>
            @error('assessmentComponent.*')
                <p class="text-sm text-red-700 sm:col-span-2 lg:col-span-5" role="alert">{{ $message }}</p>
            @enderror
            <button type="submit" wire:loading.attr="disabled" wire:target="saveAssessmentComponent" class="rounded-md bg-indigo-700 px-4 py-2 text-sm text-white disabled:opacity-60 sm:col-span-2 lg:col-span-5">
                Create assessment component
            </button>
        </form>
        <ul class="mt-5 grid gap-2 sm:grid-cols-2">
            @forelse ($assessmentComponents as $component)
                <li wire:key="assessment-component-{{ $component->id }}" class="rounded-md bg-slate-50 p-3 text-sm">
                    <span class="font-medium">{{ $component->offering->course->name }} · {{ $component->name }}</span>
                    <span class="text-slate-600">({{ $component->weight }}%, max {{ $component->maximum_score }})</span>
                </li>
            @empty
                <li class="text-sm text-slate-600">No assessment components are configured.</li>
            @endforelse
        </ul>
    </section>
</div>
