<x-layouts.public :title="'Technology education at ' . config('academy.name')">
    <section id="home" class="relative isolate overflow-hidden bg-brand-navy text-white">
        <div aria-hidden="true" class="absolute -right-40 -top-48 size-[34rem] rounded-full border border-white/10"></div>
        <div aria-hidden="true" class="absolute -right-20 -top-28 size-[25rem] rounded-full border border-white/10"></div>
        <div aria-hidden="true" class="absolute bottom-0 right-1/3 size-72 rounded-full bg-brand-blue/30 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 py-20 sm:px-6 sm:py-24 lg:grid-cols-[1.05fr_0.95fr] lg:px-8 lg:py-28">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/5 px-4 py-2 text-xs font-bold uppercase tracking-[0.18em] text-brand-mist">
                    <span aria-hidden="true" class="size-2 rounded-full bg-brand-red"></span>
                    Learn with purpose
                </p>
                <h1 class="mt-7 max-w-2xl text-4xl font-black leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl">Build digital skills. <span class="text-brand-mist">Shape what comes next.</span></h1>
                <p class="mt-6 max-w-xl text-lg leading-8 text-brand-mist">Explore practical technology programmes, learn through a clear academic pathway and take your next step with confidence.</p>
                <div class="mt-9 flex flex-wrap gap-4">
                    <a href="{{ route('programmes.index') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-brand-red px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-black/15 transition hover:bg-brand-red-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        Explore programmes
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a href="#experience" class="inline-flex items-center justify-center rounded-full border border-white/30 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Discover how you learn</a>
                </div>
                <p class="mt-8 text-sm text-brand-mist">Computer studies <span class="px-2 text-brand-red">/</span> Software development <span class="px-2 text-brand-red">/</span> Information technology</p>
            </div>

            <div class="relative mx-auto w-full max-w-xl">
                <div aria-hidden="true" class="absolute -left-7 top-10 size-24 rounded-3xl border border-white/10 bg-white/5 rotate-12"></div>
                <div aria-hidden="true" class="absolute -bottom-6 -right-5 size-28 rounded-full bg-brand-red/20 blur-2xl"></div>
                <div class="relative rounded-[2rem] border border-white/15 bg-white/10 p-4 shadow-2xl shadow-black/20 backdrop-blur-sm sm:p-6">
                    <div class="flex items-center justify-between gap-4 border-b border-white/15 pb-5">
                        <div class="flex items-center gap-3">
                            <img
                                src="{{ asset('images/kernelbridge-academy-logo.jpg') }}"
                                alt=""
                                width="250"
                                height="198"
                                class="h-11 w-14 shrink-0 rounded-xl bg-white object-contain p-1"
                            >
                            <div>
                                <p class="text-sm font-bold">Your next step starts here</p>
                                <p class="mt-1 text-xs text-brand-mist">A pathway into technology</p>
                            </div>
                        </div>
                        <span class="rounded-full border border-white/20 px-3 py-1 text-xs font-semibold text-brand-mist">Explore</span>
                    </div>
                    <div class="grid gap-3 py-5">
                        <div class="flex items-center gap-4 rounded-2xl bg-white p-4 text-brand-ink">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-ice text-sm font-black text-brand-navy">01</span>
                            <div>
                                <p class="font-bold">Choose a programme</p>
                                <p class="mt-1 text-sm text-slate-500">Find a study pathway that fits your goals.</p>
                            </div>
                            <span aria-hidden="true" class="ml-auto text-brand-red">&rarr;</span>
                        </div>
                        <div class="flex items-center gap-4 rounded-2xl bg-white/10 p-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-red text-sm font-black text-white">02</span>
                            <div>
                                <p class="font-bold">Learn by doing</p>
                                <p class="mt-1 text-sm text-brand-mist">Build understanding through lessons and practice.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 rounded-2xl bg-white/10 p-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/15 text-sm font-black text-white">03</span>
                            <div>
                                <p class="font-bold">See your progress</p>
                                <p class="mt-1 text-sm text-brand-mist">Keep track of learning and assessment milestones.</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-white/15 pt-4 text-xs font-semibold uppercase tracking-[0.16em] text-brand-mist">
                        <span>Learn</span>
                        <span aria-hidden="true" class="h-px flex-1 bg-white/20"></span>
                        <span>Build</span>
                        <span aria-hidden="true" class="h-px flex-1 bg-white/20"></span>
                        <span>Progress</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="absolute bottom-0 left-0 h-1 w-2/5 bg-brand-red"></div>
    </section>

    <section id="pathways" class="scroll-mt-24 bg-white py-20 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                <div class="max-w-2xl">
                    <p class="text-sm font-bold uppercase tracking-[0.18em] text-brand-red">Find your direction</p>
                    <h2 class="mt-3 text-3xl font-black tracking-tight text-brand-navy sm:text-4xl">Technology pathways for curious minds</h2>
                    <p class="mt-4 text-lg leading-8 text-slate-600">Start with the foundations or focus on building for the web. Explore the programmes available at the academy.</p>
                </div>
                <a href="{{ route('programmes.index') }}" class="inline-flex items-center gap-2 font-bold text-brand-navy transition hover:text-brand-red">View all programmes                 <span aria-hidden="true">&rarr;</span></a>
            </div>

            <div class="mt-12 grid gap-5 md:grid-cols-3">
                <article class="group rounded-3xl border border-slate-200 bg-brand-paper p-7 transition hover:-translate-y-1 hover:border-brand-navy/20 hover:shadow-xl hover:shadow-brand-navy/5">
                    <div class="grid size-12 place-items-center rounded-2xl bg-brand-ice text-brand-navy">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-6" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="4" width="18" height="13" rx="2"></rect>
                            <path d="M8 21h8M12 17v4M7 8h4M7 11h7"></path>
                        </svg>
                    </div>
                    <p class="mt-6 text-xs font-bold uppercase tracking-[0.16em] text-brand-red">Build the foundations</p>
                    <h3 class="mt-2 text-xl font-bold text-brand-navy">Computer studies</h3>
                    <p class="mt-3 leading-7 text-slate-600">Develop core knowledge through the Certificate and Diploma in Computer Studies.</p>
                    <a href="{{ route('programmes.index') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-brand-navy transition group-hover:text-brand-red">Explore this pathway <span aria-hidden="true">&rarr;</span></a>
                </article>

                <article class="group rounded-3xl border border-slate-200 bg-brand-paper p-7 transition hover:-translate-y-1 hover:border-brand-navy/20 hover:shadow-xl hover:shadow-brand-navy/5">
                    <div class="grid size-12 place-items-center rounded-2xl bg-brand-red-soft text-brand-red">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-6" stroke="currentColor" stroke-width="1.8">
                            <path d="m8 8-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"></path>
                        </svg>
                    </div>
                    <p class="mt-6 text-xs font-bold uppercase tracking-[0.16em] text-brand-red">Create for the web</p>
                    <h3 class="mt-2 text-xl font-bold text-brand-navy">Web development</h3>
                    <p class="mt-3 leading-7 text-slate-600">Explore Front-end, Back-end and Full Stack Development programmes.</p>
                    <a href="{{ route('programmes.index') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-brand-navy transition group-hover:text-brand-red">Explore this pathway <span aria-hidden="true">&rarr;</span></a>
                </article>

                <article class="group rounded-3xl border border-slate-200 bg-brand-paper p-7 transition hover:-translate-y-1 hover:border-brand-navy/20 hover:shadow-xl hover:shadow-brand-navy/5">
                    <div class="grid size-12 place-items-center rounded-2xl bg-brand-ice text-brand-blue">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-6" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"></path>
                            <path d="M4 5.5v15M8 7h8M8 10h7"></path>
                        </svg>
                    </div>
                    <p class="mt-6 text-xs font-bold uppercase tracking-[0.16em] text-brand-red">Connect ideas and systems</p>
                    <h3 class="mt-2 text-xl font-bold text-brand-navy">Information technology</h3>
                    <p class="mt-3 leading-7 text-slate-600">Consider Information Technology and IT + Web Development study options.</p>
                    <a href="{{ route('programmes.index') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-brand-navy transition group-hover:text-brand-red">Explore this pathway <span aria-hidden="true">&rarr;</span></a>
                </article>
            </div>
        </div>
    </section>

    <section id="experience" class="scroll-mt-24 bg-brand-ice py-20 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-brand-red">Learning, connected</p>
                <h2 class="mt-3 text-3xl font-black tracking-tight text-brand-navy sm:text-4xl">A learning experience built around progress</h2>
                <p class="mt-4 text-lg leading-8 text-slate-600">Study in a format that works for you, practise new ideas and keep your academic journey in view.</p>
            </div>
            <div class="mt-12 grid gap-6 md:grid-cols-3">
                <div class="rounded-3xl bg-white p-7 shadow-sm">
                    <span class="text-sm font-black text-brand-red">01 / FLEXIBLE</span>
                    <h3 class="mt-5 text-xl font-bold text-brand-navy">Choose how you learn</h3>
                    <p class="mt-3 leading-7 text-slate-600">Programmes support physical, online and hybrid course delivery.</p>
                </div>
                <div class="rounded-3xl bg-white p-7 shadow-sm">
                    <span class="text-sm font-black text-brand-red">02 / PRACTICAL</span>
                    <h3 class="mt-5 text-xl font-bold text-brand-navy">Learn, practise and apply</h3>
                    <p class="mt-3 leading-7 text-slate-600">Course lessons, learning resources and assignments help you work through what you study.</p>
                </div>
                <div class="rounded-3xl bg-white p-7 shadow-sm">
                    <span class="text-sm font-black text-brand-red">03 / YOUR JOURNEY</span>
                    <h3 class="mt-5 text-xl font-bold text-brand-navy">Keep your progress in view</h3>
                    <p class="mt-3 leading-7 text-slate-600">The student portal brings learning, assessments and academic results together.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="about" class="scroll-mt-24 bg-white py-20 sm:py-24">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-brand-red">The KernelBridge approach</p>
                <h2 class="mt-3 max-w-xl text-3xl font-black tracking-tight text-brand-navy sm:text-4xl">A clear bridge from learning to doing</h2>
                <p class="mt-5 max-w-xl text-lg leading-8 text-slate-600">KernelBridge Academy brings technology education and the academic journey into one connected experience—from exploring a programme to following learning and assessment.</p>
                <a href="{{ route('programmes.index') }}" class="mt-8 inline-flex items-center gap-2 rounded-full bg-brand-navy px-6 py-3.5 text-sm font-bold text-white transition hover:bg-brand-blue focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">Find your programme <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="rounded-[2rem] bg-brand-navy p-7 text-white sm:p-10">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-brand-mist">Your journey</p>
                <ol class="mt-7 grid gap-6">
                    <li class="flex gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-red text-sm font-black">1</span>
                        <div>
                            <h3 class="font-bold">Explore the options</h3>
                            <p class="mt-1 text-sm leading-6 text-brand-mist">Compare the programme pathways and choose where you want to begin.</p>
                        </div>
                    </li>
                    <li class="flex gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-white/15 text-sm font-black">2</span>
                        <div>
                            <h3 class="font-bold">Apply online</h3>
                            <p class="mt-1 text-sm leading-6 text-brand-mist">Complete your application through the programme catalogue.</p>
                        </div>
                    </li>
                    <li class="flex gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-white/15 text-sm font-black">3</span>
                        <div>
                            <h3 class="font-bold">Learn and keep moving</h3>
                            <p class="mt-1 text-sm leading-6 text-brand-mist">Use your learning space to access course work and follow academic progress.</p>
                        </div>
                    </li>
                </ol>
            </div>
        </div>
    </section>

    <section class="px-4 pb-20 sm:px-6 sm:pb-24 lg:px-8">
        <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-8 overflow-hidden rounded-[2rem] bg-brand-navy px-7 py-10 text-white sm:px-12 sm:py-14 md:flex-row md:items-center">
            <div class="max-w-2xl">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-brand-mist">Take the next step</p>
                <h2 class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">Ready to explore what you can learn?</h2>
                <p class="mt-4 leading-7 text-brand-mist">Browse the available programmes and start your application when you find the right fit.</p>
            </div>
            <a href="{{ route('programmes.index') }}" class="inline-flex shrink-0 items-center gap-2 rounded-full bg-brand-red px-6 py-3.5 text-sm font-bold text-white transition hover:bg-brand-red-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Browse programmes <span aria-hidden="true">&rarr;</span></a>
        </div>
    </section>
</x-layouts.public>
