<div class="mx-auto grid max-w-7xl gap-6 px-4 py-10">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="grid gap-1">
            <p class="text-sm font-bold uppercase tracking-wide text-brand-red">Academic configuration</p>
            <h1 class="text-3xl font-bold text-brand-navy">{{ $heading }}</h1>
            <p class="text-sm text-slate-600">Create, review, edit, and remove {{ strtolower($heading) }}.</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="startCreate">
            Create {{ $singular }}
        </flux:button>
    </header>

    @if (session('status'))
        <flux:callout variant="success" role="status">{{ session('status') }}</flux:callout>
    @endif
    @error('delete')
        <flux:callout variant="danger" role="alert">{{ $message }}</flux:callout>
    @enderror

    @if ($records->count())
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <flux:table
                :paginate="$records"
                class="subpixel-antialiased [&_td]:text-base [&_td]:text-slate-800 [&_th]:text-base [&_th]:text-slate-700"
            >
                <flux:table.columns>
                    @if ($section === 'programmes')
                        <flux:table.column>Name / Code</flux:table.column>
                        <flux:table.column>Family</flux:table.column>
                        <flux:table.column>Skills mode</flux:table.column>
                        <flux:table.column>Tuition</flux:table.column>
                        <flux:table.column>Duration</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                    @elseif ($section === 'courses')
                        <flux:table.column>Course</flux:table.column>
                        <flux:table.column>Description</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                    @elseif ($section === 'modules')
                        <flux:table.column>Module</flux:table.column>
                        <flux:table.column>Course</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                    @elseif ($section === 'skills')
                        <flux:table.column>Skill</flux:table.column>
                        <flux:table.column>Programme</flux:table.column>
                        <flux:table.column>Fee</flux:table.column>
                        <flux:table.column>Duration</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                    @elseif ($section === 'batches')
                        <flux:table.column>Batch</flux:table.column>
                        <flux:table.column>Programme</flux:table.column>
                        <flux:table.column>Session</flux:table.column>
                        <flux:table.column>Capacity</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                    @elseif ($section === 'programme-courses')
                        <flux:table.column>Programme</flux:table.column>
                        <flux:table.column>Course</flux:table.column>
                        <flux:table.column>Sequence</flux:table.column>
                        <flux:table.column>Requirement</flux:table.column>
                    @elseif ($section === 'offerings')
                        <flux:table.column>Course / Batch</flux:table.column>
                        <flux:table.column>Delivery</flux:table.column>
                        <flux:table.column>Instructor</flux:table.column>
                        <flux:table.column>Dates</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                    @elseif ($section === 'schedules')
                        <flux:table.column>Course / Batch</flux:table.column>
                        <flux:table.column>Day</flux:table.column>
                        <flux:table.column>Time</flux:table.column>
                        <flux:table.column>Location</flux:table.column>
                    @else
                        <flux:table.column>Assessment</flux:table.column>
                        <flux:table.column>Course / Batch</flux:table.column>
                        <flux:table.column>Weight</flux:table.column>
                        <flux:table.column>Maximum score</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                    @endif
                    <flux:table.column>Actions</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($records as $record)
                        <flux:table.row :key="$record->id">
                            @if ($section === 'programmes')
                                <flux:table.cell variant="strong">
                                    {{ $record->name }}
                                    <span class="block text-xs font-normal text-slate-500">{{ $record->code }}</span>
                                </flux:table.cell>
                                <flux:table.cell>{{ $record->family?->name ?? 'Unassigned' }}</flux:table.cell>
                                <flux:table.cell>{{ $record->skills_mode === 'specific' ? 'Specific Skills' : 'General Skills' }}</flux:table.cell>
                                <flux:table.cell>{{ $record->skills_mode === 'general' && $record->fee_amount !== null ? $record->fee_currency.' '.$record->fee_amount : 'Set by skills' }}</flux:table.cell>
                                <flux:table.cell>{{ $record->duration_months ? $record->duration_months.' months' : 'Not set' }}</flux:table.cell>
                                <flux:table.cell><flux:badge size="sm">{{ ucfirst($record->status) }}</flux:badge></flux:table.cell>
                            @elseif ($section === 'courses')
                                <flux:table.cell variant="strong">
                                    {{ $record->name }}
                                    <span class="block text-xs font-normal text-slate-500">{{ $record->code }}</span>
                                </flux:table.cell>
                                <flux:table.cell>{{ $record->description ?: '—' }}</flux:table.cell>
                                <flux:table.cell><flux:badge size="sm">{{ ucfirst($record->status) }}</flux:badge></flux:table.cell>
                            @elseif ($section === 'modules')
                                <flux:table.cell variant="strong">
                                    {{ $record->title }}
                                    <span class="block text-xs font-normal text-slate-500">Order {{ $record->sort_order }}</span>
                                </flux:table.cell>
                                <flux:table.cell>{{ $record->course->name }}</flux:table.cell>
                                <flux:table.cell><flux:badge size="sm">{{ ucfirst($record->status) }}</flux:badge></flux:table.cell>
                            @elseif ($section === 'skills')
                                <flux:table.cell variant="strong">
                                    {{ $record->name }}
                                    <span class="block text-xs font-normal text-slate-500">{{ $record->description ?: 'No description' }}</span>
                                </flux:table.cell>
                                <flux:table.cell>{{ $record->programme->name }}</flux:table.cell>
                                <flux:table.cell>{{ $record->programme->fee_currency }} {{ $record->fee_amount }}</flux:table.cell>
                                <flux:table.cell>{{ $record->duration_weeks > 0 ? $record->duration_weeks.' weeks' : 'Not configured' }}</flux:table.cell>
                                <flux:table.cell><flux:badge size="sm">{{ ucfirst($record->status) }}</flux:badge></flux:table.cell>
                            @elseif ($section === 'batches')
                                <flux:table.cell variant="strong">
                                    {{ $record->name }}
                                    <span class="block text-xs font-normal text-slate-500">{{ $record->code }}</span>
                                </flux:table.cell>
                                <flux:table.cell>{{ $record->programme->name }}</flux:table.cell>
                                <flux:table.cell>{{ $record->session->name }}</flux:table.cell>
                                <flux:table.cell>{{ $record->capacity ?? 'No limit' }}</flux:table.cell>
                                <flux:table.cell><flux:badge size="sm">{{ ucfirst($record->status) }}</flux:badge></flux:table.cell>
                            @elseif ($section === 'programme-courses')
                                <flux:table.cell>{{ $record->programme->name }}</flux:table.cell>
                                <flux:table.cell>{{ $record->course->name }}</flux:table.cell>
                                <flux:table.cell>{{ $record->sequence }}</flux:table.cell>
                                <flux:table.cell>{{ $record->is_mandatory ? 'Mandatory' : 'Optional' }}</flux:table.cell>
                            @elseif ($section === 'offerings')
                                <flux:table.cell variant="strong">
                                    {{ $record->course->name }}
                                    <span class="block text-xs font-normal text-slate-500">{{ $record->batch->name }}</span>
                                </flux:table.cell>
                                <flux:table.cell>{{ ucfirst($record->delivery_mode) }}</flux:table.cell>
                                <flux:table.cell>{{ $record->instructor?->name ?? 'Unassigned' }}</flux:table.cell>
                                <flux:table.cell>
                                    {{ $record->starts_on?->format('M j, Y') }} – {{ $record->ends_on?->format('M j, Y') }}
                                </flux:table.cell>
                                <flux:table.cell><flux:badge size="sm">{{ ucfirst($record->status) }}</flux:badge></flux:table.cell>
                            @elseif ($section === 'schedules')
                                <flux:table.cell variant="strong">
                                    {{ $record->offering->course->name }}
                                    <span class="block text-xs font-normal text-slate-500">{{ $record->offering->batch->name }}</span>
                                </flux:table.cell>
                                <flux:table.cell>{{ ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$record->day_of_week] }}</flux:table.cell>
                                <flux:table.cell>{{ substr((string) $record->starts_at, 0, 5) }}–{{ substr((string) $record->ends_at, 0, 5) }}</flux:table.cell>
                                <flux:table.cell>{{ $record->classroom?->name ?? ($record->meeting_url ?: 'Not set') }}</flux:table.cell>
                            @else
                                <flux:table.cell variant="strong">
                                    {{ $record->name }}
                                    <span class="block text-xs font-normal text-slate-500">{{ ucfirst($record->component_type) }}</span>
                                </flux:table.cell>
                                <flux:table.cell>
                                    {{ $record->offering->course->name }}
                                    <span class="block text-xs text-slate-500">{{ $record->offering->batch->name }}</span>
                                </flux:table.cell>
                                <flux:table.cell>{{ $record->weight }}%</flux:table.cell>
                                <flux:table.cell>{{ $record->maximum_score }}</flux:table.cell>
                                <flux:table.cell><flux:badge size="sm">{{ ucfirst($record->status) }}</flux:badge></flux:table.cell>
                            @endif
                            <flux:table.cell>
                                <div class="flex flex-wrap gap-2">
                                    <flux:button size="sm" wire:click="editRecord({{ $record->id }})">Edit</flux:button>
                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        wire:click="deleteRecord({{ $record->id }})"
                                        wire:confirm="Delete this record? Records in use cannot be deleted."
                                    >Delete</flux:button>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    @else
        <flux:card>
            <flux:heading size="lg">No {{ strtolower($heading) }} yet</flux:heading>
            <flux:text class="mt-2">Select “Create {{ $singular }}” to add the first record.</flux:text>
        </flux:card>
    @endif

    <flux:modal wire:model.self="showForm" class="md:w-[42rem]">
        <form wire:submit="save" class="grid gap-5">
            <div class="grid gap-1">
                <flux:heading size="lg">{{ $recordId ? 'Edit '.$singular : 'Create '.$singular }}</flux:heading>
                <flux:text>Enter the details and save your changes.</flux:text>
            </div>

            @if ($section === 'programmes')
                <flux:select wire:model="programme.programme_family_id" label="Programme family" placeholder="Select a family">
                    <flux:select.option value="">Unassigned</flux:select.option>
                    @foreach ($families as $family)
                        <flux:select.option :value="$family->id" :wire:key="'family-'.$family->id">{{ $family->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="programme.name" label="Programme name" maxlength="255" />
                <flux:input wire:model="programme.code" label="Programme code" maxlength="30" />
                <flux:textarea wire:model="programme.summary" label="Summary" rows="3" maxlength="5000" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="programme.duration_months" type="number" label="Duration (months)" min="1" max="120" />
                    <flux:select wire:model.live="programme.skills_mode" label="Skills mode">
                        <flux:select.option value="general">General Skills</flux:select.option>
                        <flux:select.option value="specific">Specific Skills</flux:select.option>
                    </flux:select>
                    @if (($programme['skills_mode'] ?? 'general') === 'general')
                        <flux:input wire:model="programme.fee_amount" type="number" label="General Skills tuition fee" min="0" step="0.01" />
                    @endif
                    <flux:input wire:model="programme.fee_currency" label="Fee currency" maxlength="3" />
                    <flux:select wire:model="programme.status" label="Status">
                        <flux:select.option value="active">Active</flux:select.option>
                        <flux:select.option value="inactive">Inactive</flux:select.option>
                        <flux:select.option value="draft">Draft</flux:select.option>
                        <flux:select.option value="archived">Archived</flux:select.option>
                    </flux:select>
                </div>
                <flux:error name="programme.name" />
                <flux:error name="programme.code" />
                <flux:error name="programme.programme_family_id" />
                <flux:error name="programme.summary" />
                <flux:error name="programme.duration_months" />
                <flux:error name="programme.fee_amount" />
                <flux:error name="programme.fee_currency" />
                <flux:error name="programme.skills_mode" />
                <flux:error name="programme.status" />
            @elseif ($section === 'courses')
                <flux:input wire:model="course.name" label="Course name" maxlength="255" />
                <flux:input wire:model="course.code" label="Course code" maxlength="30" />
                <flux:textarea wire:model="course.description" label="Description" rows="4" maxlength="2000" />
                <flux:select wire:model="course.status" label="Status">
                    <flux:select.option value="active">Active</flux:select.option>
                    <flux:select.option value="inactive">Inactive</flux:select.option>
                    <flux:select.option value="draft">Draft</flux:select.option>
                    <flux:select.option value="archived">Archived</flux:select.option>
                </flux:select>
                <flux:error name="course.name" />
                <flux:error name="course.code" />
                <flux:error name="course.description" />
                <flux:error name="course.status" />
            @elseif ($section === 'modules')
                <flux:select wire:model="module.course_id" label="Course" placeholder="Select a course">
                    @foreach ($courses as $course)
                        <flux:select.option :value="$course->id" :wire:key="'course-'.$course->id">{{ $course->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="module.title" label="Module title" maxlength="255" />
                <flux:textarea wire:model="module.description" label="Description" rows="3" maxlength="2000" />
                <flux:input wire:model="module.sort_order" type="number" label="Display order" min="1" max="999" />
                <flux:select wire:model="module.status" label="Status">
                    <flux:select.option value="active">Active</flux:select.option>
                    <flux:select.option value="draft">Draft</flux:select.option>
                    <flux:select.option value="archived">Archived</flux:select.option>
                </flux:select>
                <flux:error name="module.course_id" />
                <flux:error name="module.title" />
                <flux:error name="module.description" />
                <flux:error name="module.sort_order" />
                <flux:error name="module.status" />
            @elseif ($section === 'skills')
                <flux:select wire:model="skill.admission_programme_id" label="Programme" placeholder="Select a programme">
                    @foreach ($programmes as $programme)
                        <flux:select.option :value="$programme->id" :wire:key="'skill-programme-'.$programme->id">{{ $programme->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="skill.name" label="Skill name" maxlength="255" />
                <flux:textarea wire:model="skill.description" label="Description" rows="3" maxlength="2000" />
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="skill.fee_amount" type="number" label="Skill fee" min="0" step="0.01" />
                    <flux:input wire:model="skill.duration_weeks" type="number" label="Training duration (weeks)" min="1" step="1" />
                    <flux:select wire:model="skill.status" label="Status">
                        <flux:select.option value="active">Active</flux:select.option>
                        <flux:select.option value="inactive">Inactive</flux:select.option>
                        <flux:select.option value="archived">Archived</flux:select.option>
                    </flux:select>
                </div>
                <flux:error name="skill.admission_programme_id" />
                <flux:error name="skill.name" />
                <flux:error name="skill.description" />
                <flux:error name="skill.fee_amount" />
                <flux:error name="skill.duration_weeks" />
                <flux:error name="skill.status" />
            @elseif ($section === 'batches')
                <flux:select wire:model="batch.admission_programme_id" label="Programme" placeholder="Select a programme">
                    @foreach ($programmes as $programme)
                        <flux:select.option :value="$programme->id" :wire:key="'programme-'.$programme->id">{{ $programme->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="batch.academic_session_id" label="Academic session" placeholder="Select a session">
                    @foreach ($sessions as $session)
                        <flux:select.option :value="$session->id" :wire:key="'session-'.$session->id">{{ $session->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="batch.name" label="Batch name" maxlength="255" />
                    <flux:input wire:model="batch.code" label="Batch code" maxlength="30" />
                    <flux:input wire:model="batch.capacity" type="number" label="Capacity (optional)" min="1" max="10000" />
                    <flux:select wire:model="batch.status" label="Status">
                        <flux:select.option value="active">Active</flux:select.option>
                        <flux:select.option value="inactive">Inactive</flux:select.option>
                        <flux:select.option value="archived">Archived</flux:select.option>
                    </flux:select>
                </div>
                <flux:error name="batch.admission_programme_id" />
                <flux:error name="batch.academic_session_id" />
                <flux:error name="batch.name" />
                <flux:error name="batch.code" />
                <flux:error name="batch.capacity" />
                <flux:error name="batch.status" />
            @elseif ($section === 'programme-courses')
                <flux:select wire:model="mapping.admission_programme_id" label="Programme" placeholder="Select a programme">
                    @foreach ($programmes as $programme)
                        <flux:select.option :value="$programme->id" :wire:key="'mapping-programme-'.$programme->id">{{ $programme->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="mapping.course_id" label="Course" placeholder="Select a course">
                    @foreach ($courses as $course)
                        <flux:select.option :value="$course->id" :wire:key="'mapping-course-'.$course->id">{{ $course->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="mapping.sequence" type="number" label="Sequence" min="1" max="999" />
                    <flux:checkbox wire:model="mapping.is_mandatory" label="Mandatory course" />
                </div>
                <flux:error name="mapping.admission_programme_id" />
                <flux:error name="mapping.course_id" />
                <flux:error name="mapping.sequence" />
                <flux:error name="mapping.is_mandatory" />
            @elseif ($section === 'offerings')
                <flux:select wire:model="offering.course_id" label="Course" placeholder="Select a course">
                    @foreach ($courses as $course)
                        <flux:select.option :value="$course->id" :wire:key="'offering-course-'.$course->id">{{ $course->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="offering.academic_batch_id" label="Batch" placeholder="Select a batch">
                    @foreach ($batches as $batch)
                        <flux:select.option :value="$batch->id" :wire:key="'offering-batch-'.$batch->id">{{ $batch->name }} — {{ $batch->programme->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="offering.delivery_mode" label="Delivery mode">
                        <flux:select.option value="physical">Physical</flux:select.option>
                        <flux:select.option value="online">Online</flux:select.option>
                        <flux:select.option value="hybrid">Hybrid</flux:select.option>
                    </flux:select>
                    <flux:select wire:model="offering.instructor_id" label="Instructor (optional)" placeholder="Unassigned">
                        <flux:select.option value="">Unassigned</flux:select.option>
                        @foreach ($instructors as $instructor)
                            <flux:select.option :value="$instructor->id" :wire:key="'instructor-'.$instructor->id">{{ $instructor->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="offering.starts_on" type="date" label="Starts on" />
                    <flux:input wire:model="offering.ends_on" type="date" label="Ends on" />
                </div>
                <flux:error name="offering.course_id" />
                <flux:error name="course_id" />
                <flux:error name="offering.academic_batch_id" />
                <flux:error name="offering.instructor_id" />
                <flux:error name="instructor_id" />
                <flux:error name="offering.delivery_mode" />
                <flux:error name="delivery_mode" />
                <flux:error name="offering.starts_on" />
                <flux:error name="starts_on" />
                <flux:error name="offering.ends_on" />
            @elseif ($section === 'schedules')
                <flux:select wire:model="schedule.course_offering_id" label="Course offering" placeholder="Select an offering">
                    @foreach ($offerings as $offering)
                        <flux:select.option :value="$offering->id" :wire:key="'offering-'.$offering->id">
                            {{ $offering->course->name }} — {{ $offering->batch->name }}
                        </flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="schedule.classroom_id" label="Classroom (optional)" placeholder="No classroom">
                    <flux:select.option value="">No classroom</flux:select.option>
                    @foreach ($classrooms as $classroom)
                        <flux:select.option :value="$classroom->id" :wire:key="'classroom-'.$classroom->id">{{ $classroom->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:select wire:model="schedule.day_of_week" label="Day">
                        <flux:select.option value="">Select a day</flux:select.option>
                        <flux:select.option value="0">Sunday</flux:select.option>
                        <flux:select.option value="1">Monday</flux:select.option>
                        <flux:select.option value="2">Tuesday</flux:select.option>
                        <flux:select.option value="3">Wednesday</flux:select.option>
                        <flux:select.option value="4">Thursday</flux:select.option>
                        <flux:select.option value="5">Friday</flux:select.option>
                        <flux:select.option value="6">Saturday</flux:select.option>
                    </flux:select>
                    <flux:input wire:model="schedule.starts_at" type="time" label="Starts at" />
                    <flux:input wire:model="schedule.ends_at" type="time" label="Ends at" />
                </div>
                <flux:input wire:model="schedule.meeting_url" type="url" label="Meeting URL (optional)" maxlength="2048" />
                <flux:error name="schedule.course_offering_id" />
                <flux:error name="schedule.classroom_id" />
                <flux:error name="schedule.day_of_week" />
                <flux:error name="schedule.starts_at" />
                <flux:error name="schedule.ends_at" />
                <flux:error name="schedule.meeting_url" />
                <flux:error name="starts_at" />
            @else
                <flux:select wire:model="assessment.course_offering_id" label="Course offering" placeholder="Select an offering">
                    @foreach ($offerings as $offering)
                        <flux:select.option :value="$offering->id" :wire:key="'assessment-offering-'.$offering->id">
                            {{ $offering->course->name }} — {{ $offering->batch->name }}
                        </flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="assessment.name" label="Assessment name" maxlength="255" />
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="assessment.component_type" label="Type" maxlength="30" />
                    <flux:input wire:model="assessment.weight" type="number" label="Weight (%)" min="0.01" max="100" step="0.01" />
                    <flux:input wire:model="assessment.maximum_score" type="number" label="Maximum score" min="0.01" step="0.01" />
                </div>
                <flux:error name="assessment.course_offering_id" />
                <flux:error name="assessment.name" />
                <flux:error name="assessment.component_type" />
                <flux:error name="assessment.weight" />
                <flux:error name="assessment.maximum_score" />
                <flux:error name="name" />
                <flux:error name="weight" />
            @endif

            <div class="flex flex-wrap justify-end gap-3">
                <flux:modal.close>
                    <flux:button type="button" wire:click="cancelForm">Cancel</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">
                    {{ $recordId ? 'Save changes' : 'Create record' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
