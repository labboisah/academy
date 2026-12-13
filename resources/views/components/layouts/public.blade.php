<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-paper text-brand-ink antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:font-bold focus:text-brand-navy focus:shadow-lg">Skip to main content</a>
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
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-6h6v6"></path>
                    </svg>
                    <span>Home</span>
                </a>
                <a href="{{ route('home') }}#pathways" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-navy">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 7v14m0-14C10 5 7 4 3 4v13c4 0 7 1 9 4m0-14c2-2 5-3 9-3v13c-4 0-7 1-9 4"></path>
                    </svg>
                    <span>Programmes</span>
                </a>
                <a href="{{ route('home') }}#experience" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-navy">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 15l1 2.5 2.5 1-2.5 1-1 2.5-1-2.5-2.5-1 2.5-1z"></path>
                    </svg>
                    <span>Learning experience</span>
                </a>
                <a href="{{ route('home') }}#about" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-navy">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 11v5m0-8h.01"></path>
                    </svg>
                    <span>About</span>
                </a>
                @auth
                    @php($user = auth()->user())
                    <a href="{{ route('admissions.applications') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">My applications</a>
                    <a href="{{ route('notifications.index') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"></path>
                        </svg>
                        <span>Notifications</span>
                    </a>
                    @if ($user->hasRole('Student'))
                        <a href="{{ route('student.learning') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 7v14m0-14C10 5 7 4 3 4v13c4 0 7 1 9 4m0-14c2-2 5-3 9-3v13c-4 0-7 1-9 4"></path>
                            </svg>
                            <span>My learning</span>
                        </a>
                        <a href="{{ route('student.finance') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                                <path d="M3 10h18m-14 5h4"></path>
                            </svg>
                            <span>My invoices</span>
                        </a>
                        <a href="{{ route('student.certificates') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="8" r="5"></circle>
                                <path d="m9 12-1 9 4-2 4 2-1-9"></path>
                            </svg>
                            <span>Certificates</span>
                        </a>
                        <a href="{{ route('student.reports') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 20V5m0 15h17"></path>
                                <rect x="8" y="12" width="3" height="5" rx=".5"></rect>
                                <rect x="14" y="8" width="3" height="9" rx=".5"></rect>
                            </svg>
                            <span>Reports</span>
                        </a>
                    @elseif ($user->hasRole('Instructor'))
                        <a href="{{ route('instructor.reports') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 20V5m0 15h17"></path>
                                <rect x="8" y="12" width="3" height="5" rx=".5"></rect>
                                <rect x="14" y="8" width="3" height="9" rx=".5"></rect>
                            </svg>
                            <span>Reports</span>
                        </a>
                    @elseif ($user->hasAnyRole(['Super Admin', 'Academy Admin', 'Admissions Officer', 'Registrar', 'Finance Officer']))
                        <a href="{{ route('admin.reports') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 20V5m0 15h17"></path>
                                <rect x="8" y="12" width="3" height="5" rx=".5"></rect>
                                <rect x="14" y="8" width="3" height="9" rx=".5"></rect>
                            </svg>
                            <span>Reports</span>
                        </a>
                    @endif
                    @if ($user->hasPermissionTo('attendance.mark'))
                        <a href="{{ route('instructor.attendance') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="5" width="18" height="16" rx="2"></rect>
                                <path d="M8 3v4m8-4v4M3 10h18m-13 5 2 2 5-5"></path>
                            </svg>
                            <span>Attendance</span>
                        </a>
                    @endif
                    @if ($user->hasPermissionTo('learning.manage'))
                        <a href="{{ route('instructor.learning') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="13" rx="2"></rect>
                                <path d="M8 21h8m-4-4v4M7 8h4m-4 3h7"></path>
                            </svg>
                            <span>Learning management</span>
                        </a>
                    @endif
                    @if ($user->hasPermissionTo('admissions.view'))
                        <a href="{{ route('admin.admissions') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="9" cy="8" r="4"></circle>
                                <path d="M3 21v-2a6 6 0 0 1 12 0v2m4-10v6m-3-3h6"></path>
                            </svg>
                            <span>Admissions</span>
                        </a>
                    @endif
                    @if ($user->hasPermissionTo('admissions.configure'))
                        <a href="{{ route('admin.admissions.setup') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">Admissions setup</a>
                    @endif
                    @if ($user->hasPermissionTo('academics.structure.manage'))
                        <a href="{{ route('admin.academics') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 21h18M5 21V6l7-3 7 3v15M9 9h.01M15 9h.01M9 13h.01M15 13h.01M10 21v-4h4v4"></path>
                            </svg>
                            <span>Academic structure</span>
                        </a>
                    @endif
                    @if ($user->hasPermissionTo('academics.results.approve'))
                        <a href="{{ route('admin.results') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="5" y="4" width="14" height="17" rx="2"></rect>
                                <path d="M9 4V3h6v1m-7 7 2 2 4-4m-6 8h6"></path>
                            </svg>
                            <span>Result approvals</span>
                        </a>
                    @endif
                    @if ($user->hasPermissionTo('certificates.view'))
                        <a href="{{ route('admin.certificates') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="8" r="5"></circle>
                                <path d="m9 12-1 9 4-2 4 2-1-9"></path>
                            </svg>
                            <span>Certificate management</span>
                        </a>
                    @endif
                    @if ($user->hasPermissionTo('communication.announcements.manage'))
                        <a href="{{ route('admin.communications') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-navy">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 21l2-5.5A8.5 8.5 0 1 1 21 11.5Z"></path>
                                <path d="M8 11h8m-8 4h5"></path>
                            </svg>
                            <span>Communications</span>
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 whitespace-nowrap hover:text-brand-red">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10 17l5-5-5-5m5 5H3"></path>
                                <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"></path>
                            </svg>
                            <span>Sign out</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap transition hover:text-brand-navy">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m14 7 5 5-5 5m5-5H9"></path>
                            <path d="M13 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8"></path>
                        </svg>
                        <span>Sign in</span>
                    </a>
                    <a href="{{ route('programmes.index') }}" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-brand-red px-5 py-2.5 font-bold text-white shadow-sm transition hover:bg-brand-red-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-red">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-4 shrink-0" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <path d="M14 2v6h6m-8 4v6m-3-3h6"></path>
                        </svg>
                        <span>Apply now</span>
                    </a>
                @endauth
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
</body>
</html>
