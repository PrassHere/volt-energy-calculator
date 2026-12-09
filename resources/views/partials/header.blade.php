<header class="min-h-16 flex justify-between items-center px-4 sm:px-6 lg:px-margin-desktop py-2.5 w-full bg-surface border-b border-outline-variant sticky top-0 z-30 gap-2 sm:gap-4">
    <div class="flex items-center gap-3 flex-1 min-w-0">
        <button
            id="btnMobileNav"
            type="button"
            class="lg:hidden p-2 -ml-1 rounded-lg text-on-surface hover:bg-surface-container-low transition-colors shrink-0"
            aria-label="Buka menu navigasi"
            aria-controls="sidebarNav"
            aria-expanded="false"
        >
            <span class="material-symbols-outlined">menu</span>
        </button>

        <div class="flex-1 min-w-0">
            @hasSection('header_left')
                @yield('header_left')
            @else
                <div class="flex flex-col min-w-0">
                    <h2 class="text-base sm:text-headline-sm font-headline-sm text-on-surface truncate">
                        @yield('page_title')
                    </h2>
                    @hasSection('page_subtitle')
                        <p class="hidden sm:block text-label-sm font-label-sm text-on-surface-variant truncate">
                            @yield('page_subtitle')
                        </p>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="flex items-center gap-2 sm:gap-4 lg:gap-6 shrink-0">
        @yield('header_actions')

        <button
            class="relative text-on-surface-variant hover:bg-surface-container-low p-2 rounded-full transition-colors hidden sm:inline-flex"
            type="button" aria-label="Notifikasi">
            <span class="material-symbols-outlined">notifications</span>
            <span class="absolute top-2 right-2 w-2 h-2 bg-error rounded-full border-2 border-surface"></span>
        </button>

        <div class="flex items-center gap-2 sm:gap-3 border-l border-outline-variant pl-2 sm:pl-4 lg:pl-6">
            <div class="text-right hidden sm:block">
                <p class="font-label-md text-label-md text-on-surface max-w-[140px] truncate">{{ auth()->user()?->nama }}</p>
            </div>

            @if (auth()->user()?->foto_url)
                <img alt="Foto profil"
                    class="w-8 h-8 rounded-full border border-outline-variant bg-surface-container-high object-cover shrink-0"
                    src="{{ auth()->user()->foto_url }}">
            @else
                <div class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center text-label-sm shrink-0">
                    {{ auth()->user()?->inisial }}
                </div>
            @endif
        </div>
    </div>
</header>
