<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/kernelbridge-academy-logo.jpg') }}">
    <title>{{ $title ?? config('app.name') }}</title>
    @fluxAppearance
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-paper text-brand-ink antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:font-bold focus:text-brand-navy focus:shadow-lg">Skip to main content</a>
    @php($showWorkspaceSidebar = auth()->check() && ! request()->routeIs('home'))
    @php($hideWorkspaceSidebar = request()->routeIs('verification.notice'))
    @if ($showWorkspaceSidebar)
        @php($user = auth()->user())
        @php($isAdminStaff = $user->hasAnyRole(['Super Admin', 'Academy Admin', 'Admissions Officer', 'Registrar', 'Finance Officer']))
        <div
            x-data="{ sidebarOpen: false, desktop: window.matchMedia('(min-width: 1024px)').matches }"
            @resize.window="desktop = window.matchMedia('(min-width: 1024px)').matches; if (desktop) sidebarOpen = false"
            @keydown.escape.window="sidebarOpen = false"
            class="min-h-screen {{ $hideWorkspaceSidebar ? '' : 'lg:grid lg:grid-cols-[17rem_minmax(0,1fr)]' }}"
        >
            <div
                x-cloak
                x-show="sidebarOpen && !desktop"
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden"
                aria-hidden="true"
            ></div>
        @unless ($hideWorkspaceSidebar)
            <aside
                id="workspace-sidebar"
                :class="sidebarOpen && !desktop ? 'translate-x-0' : '-translate-x-full'"
                :aria-hidden="!desktop && !sidebarOpen"
                :inert="!desktop && !sidebarOpen"
                class="fixed inset-y-0 left-0 z-50 flex h-screen w-72 max-w-[calc(100vw-2rem)] -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform duration-300 ease-in-out lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:max-w-none lg:translate-x-0"
            >
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 text-brand-navy">
                    <img
                        src="{{ asset('images/kernelbridge-academy-logo.jpg') }}"
                        alt=""
                        width="250"
                        height="198"
                        class="h-12 w-16 shrink-0 rounded-xl bg-white object-contain"
                    >
                    <span class="grid">
                        <span class="font-bold leading-tight">{{ config('academy.name') }}</span>
                        <span class="text-xs font-medium tracking-wide text-slate-500">Academy workspace</span>
                    </span>
                </a>
                <nav aria-label="Workspace navigation" class="grid min-h-0 flex-1 content-start gap-1 overflow-y-auto px-3 py-4 text-sm font-semibold text-slate-600">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="5" rx="1"></rect><rect x="13" y="10" width="8" height="11" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect></svg>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('notifications.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg>
                        <span>Notifications</span>
                    </a>

                    @if ($isAdminStaff || $user->hasAnyPermission(['attendance.mark', 'learning.manage', 'learning.reports.view']))
                        <details class="group rounded-xl">
                            <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v5c0 5 3.5 8.5 8 10 4.5-1.5 8-5 8-10V6l-8-3Z"></path><path d="m9 12 2 2 4-4"></path></svg>
                                <span class="flex-1">Administration</span>
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor" class="size-4 transition-transform group-open:rotate-180"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"></path></svg>
                            </summary>
                            <div class="grid gap-1 py-1 pl-5">
                                @can('academics.configuration.manage')
                                    <a href="{{ route('admin.departments') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 9h.01M15 9h.01"></path></svg>
                                        Department
                                    </a>
                                    <a href="{{ route('admin.classrooms') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V5h14v16M5 9h14M9 5V3h6v2M9 13h2m2 0h2m-6 4h2m2 0h2"></path></svg>
                                        Classroom
                                    </a>
                                @endcan
                                @can('users.manage')
                                    <a href="{{ route('admin.facilitators') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="4"></circle><path d="M2 21a7 7 0 0 1 14 0m3-13v6m-3-3h6"></path></svg>
                                        Facilitator
                                    </a>
                                @endcan
                                @can('attendance.mark')
                                    <a href="{{ route('instructor.attendance') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18m-13 4 2 2 4-4"></path></svg>
                                        Attendance
                                    </a>
                                @endcan
                                @can('learning.manage')
                                    <a href="{{ route('instructor.learning') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M4 5h16v14H4zM8 9h8M8 13h5"></path></svg>
                                        Learning management
                                    </a>
                                @endcan
                                @if ($user->hasRole('Instructor') && $user->hasPermissionTo('learning.reports.view'))
                                    <a href="{{ route('instructor.reports') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M4 19V5m0 14h17M8 16v-5m4 5V7m4 9v-8m4 8v-4"></path></svg>
                                        Learning reports
                                    </a>
                                @endif
                                @if ($isAdminStaff && ! $user->hasPermissionTo('finance.reports.view'))
                                    <a href="{{ route('admin.reports') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M4 19V5m0 14h17M8 16v-5m4 5V7m4 9v-8m4 8v-4"></path></svg>
                                        Reports
                                    </a>
                                @endif
                                @can('communication.announcements.manage')
                                    <a href="{{ route('admin.communications') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M4 11v2a2 2 0 0 0 2 2h2l5 4V5l-5 4H6a2 2 0 0 0-2 2ZM15 9a4 4 0 0 1 0 6m2-9a8 8 0 0 1 0 12"></path></svg>
                                        Communications
                                    </a>
                                @endcan
                                @can('audit.view')
                                    <a href="{{ route('admin.audit') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><circle cx="11" cy="11" r="7"></circle><path d="m16 16 4 4M11 7v4l3 2"></path></svg>
                                        Audit history
                                    </a>
                                @endcan
                            </div>
                        </details>
                    @endif

                    @if ($isAdminStaff && ($user->hasPermissionTo('admissions.configure') || $user->hasPermissionTo('academics.configuration.manage')))
                        <details class="group rounded-xl">
                            <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"></path><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.8 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.8-1l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.8-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.8 1l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 2Z" transform="translate(-1 -2)"></path></svg>
                                <span class="flex-1">Configuration</span>
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor" class="size-4 transition-transform group-open:rotate-180"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"></path></svg>
                            </summary>
                            <div class="grid gap-1 py-1 pl-5">
                                @can('academics.configuration.manage')
                                    <a href="{{ route('admin.academy.profile') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                                        Academy Profile
                                    </a>
                                    <a href="{{ route('admin.academy.session') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18M8 14h3m-3 3h7"></path></svg>
                                        Academic Session
                                    </a>
                                    @if ($user->hasRole('Super Admin'))
                                        <a href="{{ route('admin.academy.payment-charges') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"></rect><circle cx="12" cy="12" r="3"></circle><path d="M7 9h.01M17 15h.01"></path></svg>
                                            Payment charges
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.academy.grade-scale') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V5m0 14h16"></path><path d="M8 16v-4m4 4V8m4 8v-6m4 6v-3"></path></svg>
                                        Grade Scale
                                    </a>
                                @endcan
                            </div>
                        </details>
                    @endif

                    @if ($isAdminStaff && ($user->hasPermissionTo('academics.structure.manage') || $user->hasPermissionTo('admissions.configure')))
                        <details class="group rounded-xl">
                            <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v14H4zM8 9h8M8 13h5"></path><path d="M7 2v3m10-3v3"></path></svg>
                                <span class="flex-1">Academic structure</span>
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor" class="size-4 transition-transform group-open:rotate-180"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"></path></svg>
                            </summary>
                            <div class="grid gap-1 py-1 pl-5">
                                @can('admissions.configure')
                                    <a href="{{ route('admin.academics.programme-families') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="8" r="3"></circle><circle cx="17" cy="10" r="2.5"></circle><path d="M2.5 20a5.5 5.5 0 0 1 11 0m.5-4a4.5 4.5 0 0 1 7.5 3.3"></path></svg>
                                        Programme families
                                    </a>
                                @endcan
                                @can('academics.structure.manage')
                                    @foreach ([
                                        'programmes' => 'Programmes',
                                        'courses' => 'Courses',
                                        'modules' => 'Modules',
                                        'skills' => 'Programme skills',
                                        'batches' => 'Batches',
                                        'programme-courses' => 'Programme courses',
                                        'offerings' => 'Course offerings',
                                        'schedules' => 'Course schedules',
                                        'assessments' => 'Assessments',
                                    ] as $catalogSection => $label)
                                        <a href="{{ route('admin.academics.catalog', ['section' => $catalogSection]) }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                            @switch($catalogSection)
                                                @case('programmes')
                                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m2 9 10-5 10 5-10 5L2 9Z"></path><path d="M6 11v5c3.5 2.5 8.5 2.5 12 0v-5m4-2v6"></path></svg>
                                                    @break
                                                @case('courses')
                                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7v14m0-14C9 5 5.5 5 3 6v13c2.5-1 6-1 9 1m0-13c3-2 6.5-2 9-1v13c-2.5-1-6-1-9 1"></path></svg>
                                                    @break
                                                @case('modules')
                                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><rect x="3.5" y="3.5" width="7" height="7" rx="1"></rect><rect x="13.5" y="3.5" width="7" height="7" rx="1"></rect><rect x="3.5" y="13.5" width="7" height="7" rx="1"></rect><rect x="13.5" y="13.5" width="7" height="7" rx="1"></rect></svg>
                                                    @break
                                                @case('skills')
                                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 9.5 9.5 3 12l6.5 2.5L12 21l2.5-6.5L21 12l-6.5-2.5L12 3Z"></path><path d="m19 2 .8 2.2L22 5l-2.2.8L19 8l-.8-2.2L16 5l2.2-.8L19 2Z"></path></svg>
                                                    @break
                                                @case('batches')
                                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"></circle><path d="M3 20a6 6 0 0 1 12 0m2-9a3 3 0 1 0-1-5.8M18 14a5 5 0 0 1 3 4.6"></path></svg>
                                                    @break
                                                @case('programme-courses')
                                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="12" r="2.5"></circle><circle cx="18" cy="6" r="2.5"></circle><circle cx="18" cy="18" r="2.5"></circle><path d="m8.3 10.9 7.4-3.8m-7.4 6 7.4 3.8"></path></svg>
                                                    @break
                                                @case('offerings')
                                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h6l2 2h8v12H4z"></path><path d="M12 10v6m-3-3h6"></path></svg>
                                                    @break
                                                @case('schedules')
                                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path></svg>
                                                    @break
                                                @case('assessments')
                                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H5v16h14V5h-4"></path><path d="M9 3h6v4H9zM8 14l2.5 2.5L16 11"></path></svg>
                                                    @break
                                            @endswitch
                                            {{ $label }}
                                        </a>
                                    @endforeach
                                @endcan
                            </div>
                        </details>
                    @endif

                    @if ($user->hasRole('Student') || ($isAdminStaff && $user->hasAnyPermission(['finance.payments.record', 'finance.invoices.manage', 'finance.reports.view'])))
                        <details class="group rounded-xl">
                            <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h3"></path></svg>
                                <span class="flex-1">Finance</span>
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor" class="size-4 transition-transform group-open:rotate-180"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"></path></svg>
                            </summary>
                            <div class="grid gap-1 py-1 pl-5">
                                @if ($user->hasRole('Student'))
                                    <a href="{{ route('student.finance') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5"></path></svg>
                                        My invoices
                                    </a>
                                @endif
                                @can('finance.payments.record')
                                    <a href="{{ route('admin.finance.payments') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h3"></path></svg>
                                        Payments
                                    </a>
                                @endcan
                                @can('finance.invoices.manage')
                                    <a href="{{ route('admin.finance.invoices') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"></path></svg>
                                        Invoices
                                    </a>
                                @endcan
                                @can('finance.reports.view')
                                    <a href="{{ route('admin.reports') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M4 19V5m0 14h17M8 16v-5m4 5V7m4 9v-8m4 8v-4"></path></svg>
                                        Finance reports
                                    </a>
                                @endcan
                            </div>
                        </details>
                    @endif

                    @if ($user->hasAnyRole(['Applicant', 'Student']))
                        <a href="{{ route('admissions.applications') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"></path></svg>
                            <span>My applications</span>
                        </a>
                        <a href="{{ route('admissions.invoices') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5"></path></svg>
                            <span>My invoices</span>
                        </a>
                        <a href="{{ route('admissions.payments') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h3"></path></svg>
                            <span>Payment history</span>
                        </a>
                        <a href="{{ route('guardian.children') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                            <span>My children</span>
                        </a>
                    @endif

                    @if ($isAdminStaff && ($user->hasPermissionTo('admissions.view') || $user->hasPermissionTo('admissions.configure') || $user->hasPermissionTo('academics.results.approve')))
                        <details class="group rounded-xl">
                            <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m2 9 10-5 10 5-10 5L2 9ZM6 11v5c4 3 8 3 12 0v-5M22 9v6"></path></svg>
                                <span class="flex-1">Students</span>
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor" class="size-4 transition-transform group-open:rotate-180"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"></path></svg>
                            </summary>
                            <div class="grid gap-1 py-1 pl-5">
                                @can('academics.results.approve')
                                    <a href="{{ route('admin.results') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M4 19V5m0 14h17M8 16v-5m4 5V7m4 9v-8m4 8v-4"></path></svg>
                                        Results
                                    </a>
                                @endcan
                                @can('admissions.view')
                                    <a href="{{ route('admin.admissions') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"></path></svg>
                                        Applications
                                    </a>
                                @endcan
                                @can('admissions.configure')
                                    <a href="{{ route('admin.admissions.setup') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 9h.01M15 9h.01"></path></svg>
                                        Admissions
                                    </a>
                                    <a href="{{ route('admin.admissions.document-templates') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"></path></svg>
                                        Document templates
                                    </a>
                                @endcan
                            </div>
                        </details>
                    @endif

                    @if ($isAdminStaff && ($user->hasPermissionTo('certificates.manage') || $user->hasPermissionTo('certificates.issue') || $user->hasPermissionTo('certificates.view')))
                        <details class="group rounded-xl">
                            <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-paper hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-brand-navy">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="5"></circle><path d="m8 12-1 9 5-3 5 3-1-9"></path></svg>
                                <span class="flex-1">Certificates</span>
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor" class="size-4 transition-transform group-open:rotate-180"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"></path></svg>
                            </summary>
                            <div class="grid gap-1 py-1 pl-5">
                                @can('certificates.manage')
                                    <a href="{{ route('admin.certificates.templates') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"></path></svg>
                                        Templates
                                    </a>
                                @endcan
                                @can('certificates.issue')
                                    <a href="{{ route('admin.certificates.issue') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v8m-4-4h8"></path></svg>
                                        Issue
                                    </a>
                                @endcan
                                @can('certificates.manage')
                                    <a href="{{ route('admin.certificates.waiver') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 14l2 2 4-4"></path></svg>
                                        Waiver
                                    </a>
                                    <a href="{{ route('admin.certificates.revoke') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="m9 9 6 6m0-6-6 6"></path></svg>
                                        Revoke
                                    </a>
                                @endcan
                                @can('certificates.view')
                                    <a href="{{ route('admin.certificates') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-brand-paper hover:text-brand-navy">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18H6zM9 8h6M9 12h6M9 16h4"></path></svg>
                                        Register
                                    </a>
                                @endcan
                            </div>
                        </details>
                    @endif
                </nav>
            </aside>
        @endunless
            <div class="min-w-0">
                <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur">
                    <div class="flex items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                        @unless ($hideWorkspaceSidebar)
                            <button
                                type="button"
                                @click="sidebarOpen = !sidebarOpen"
                                :aria-expanded="sidebarOpen && !desktop"
                                aria-expanded="false"
                                aria-controls="workspace-sidebar"
                                aria-label="Toggle navigation"
                                class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-brand-navy transition hover:bg-brand-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy lg:hidden"
                            >
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
                                <span class="sr-only">Toggle workspace navigation</span>
                            </button>
                        @endunless
                        <span class="truncate text-sm font-semibold text-brand-navy">{{ config('academy.name') }}</span>
                        <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                            @csrf
                            <button
                                type="submit"
                                aria-label="Sign out"
                                class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-red-50 hover:text-brand-red focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-red"
                            >
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-5 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5m5 5H3"></path><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"></path></svg>
                                <span>Sign out</span>
                            </button>
                        </form>
                    </div>
                </header>
                <main id="main-content" class="min-w-0">{{ $slot }}</main>
            </div>
        </div>
    @else
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur">
            <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-8 gap-y-4 px-4 py-3 sm:px-6 lg:px-8" aria-label="Main navigation">
                <a href="{{ route('home') }}" class="flex items-center gap-3 text-brand-navy">
                    <img
                        src="{{ asset('images/kernelbridge-academy-logo.jpg') }}"
                        alt=""
                        width="250"
                        height="198"
                        class="h-12 w-16 shrink-0 rounded-xl bg-white object-contain"
                    >
                    <span class="grid">
                        <span class="font-bold leading-tight">{{ config('academy.name') }}</span>
                        <span class="text-xs font-medium tracking-wide text-slate-500">Technology &amp; digital skills</span>
                    </span>
                </a>
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-semibold text-slate-600">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-navy">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-6h6v6"></path></svg>
                        <span>Home</span>
                    </a>
                    <a href="{{ route('home') }}#pathways" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-navy">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5zM4 5.5v16M8 7h8"></path></svg>
                        <span>Programmes</span>
                    </a>
                    <a href="{{ route('home') }}#experience" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-navy">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><path d="M12 3 3 8l9 5 9-5-9-5ZM3 12l9 5 9-5M3 16l9 5 9-5"></path></svg>
                        <span>Learning experience</span>
                    </a>
                    <a href="{{ route('home') }}#about" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-navy">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5m0-8h.01"></path></svg>
                        <span>About</span>
                    </a>
                    @auth
                        <a href="{{ route('notifications.index') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg>
                            <span>Notifications</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-red">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5m5 5H3"></path><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"></path></svg>
                                <span>Sign out</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m14 7 5 5-5 5m5-5H9"></path><path d="M13 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8"></path></svg>
                            <span>Sign in</span>
                        </a>
                    @endauth
                    <a href="{{ route('programmes.index') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-brand-red px-5 py-2.5 font-bold text-white shadow-sm transition hover:bg-brand-red-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-red">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6m-8 4v6m-3-3h6"></path></svg>
                        <span>Apply now</span>
                    </a>
                </div>
            </nav>
        </header>
        <main id="main-content">{{ $slot }}</main>
        <footer id="site-footer" class="border-t border-slate-200 bg-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.4fr_1fr_1fr] lg:px-8">
                <div class="max-w-sm">
                    <a href="{{ route('home') }}" class="flex items-center gap-3 font-bold text-brand-navy">
                        <img
                            src="{{ asset('images/kernelbridge-academy-logo.jpg') }}"
                            alt=""
                            width="250"
                            height="198"
                            class="h-10 w-12 shrink-0 rounded-lg object-contain"
                        >
                        {{ config('academy.name') }}
                    </a>
                    <p class="mt-4 text-sm leading-6 text-slate-600">A place to explore technology programmes, learn with structure and follow your academic journey.</p>
                </div>
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-brand-navy">Explore</h2>
                    <div class="mt-4 grid gap-3 text-sm text-slate-600">
                        <a href="{{ route('home') }}#pathways" class="transition hover:text-brand-red">Programme pathways</a>
                        <a href="{{ route('home') }}#experience" class="transition hover:text-brand-red">Learning experience</a>
                        <a href="{{ route('programmes.index') }}" class="transition hover:text-brand-red">Apply to the academy</a>
                    </div>
                </div>
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-brand-navy">Student access</h2>
                    <div class="mt-4 grid gap-3 text-sm text-slate-600">
                        <a href="{{ route('login') }}" class="transition hover:text-brand-red">Sign in to your portal</a>
                        <a href="{{ route('home') }}#about" class="transition hover:text-brand-red">About the academy</a>
                    </div>
                </div>
            </div>
            <div class="border-t border-slate-100">
                <p class="mx-auto max-w-7xl px-4 py-5 text-xs text-slate-500 sm:px-6 lg:px-8">&copy; {{ now()->year }} {{ config('academy.name') }}. Learn with purpose. Build for what is next.</p>
            </div>
        </footer>
    @endif
    @fluxScripts
</body>
</html>
