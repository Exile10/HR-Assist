{{-- Reusable light/dark toggle button. Use inside an x-data block that owns `dark`. --}}
<button type="button" @click="dark = !dark; localStorage.setItem('hra_theme', dark ? 'dark' : 'light'); document.documentElement.classList.toggle('dark', dark)"
        :title="dark ? 'Switch to light' : 'Switch to dark'"
        class="inline-flex items-center justify-center h-9 w-9 rounded-lg border border-cream-200 bg-white hover:bg-cream-100 text-ink-700
               dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700 dark:text-cream-200">
    <svg x-show="!dark" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25M18.364 5.636l-1.59 1.591M21 12h-2.25M18.364 18.364l-1.59-1.59M12 18.75V21M5.636 18.364l1.591-1.59M3 12h2.25M5.636 5.636l1.591 1.591M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/>
    </svg>
    <svg x-show="dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/>
    </svg>
</button>
