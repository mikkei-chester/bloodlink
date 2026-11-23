{{--
    Fonts the signed-in app needs on every page, asked for at the top of <head> so they download at the same
    time as the stylesheets instead of after them. Without this the icons (font-display: block) are invisible
    for a moment and the text jumps when Plus Jakarta Sans replaces the fallback, which looks like a flicker
    between pages. The files are the ones public/vendor/phosphor-2.1.1 and public/vendor/fonts already serve;
    nothing new is stored. If a library folder is versioned up, change the paths here too.
    Included by the three signed-in layouts, before @vite.
--}}
<link rel="preload" href="{{ asset('vendor/fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('vendor/phosphor-2.1.1/regular/Phosphor.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('vendor/phosphor-2.1.1/fill/Phosphor-Fill.woff2') }}" as="font" type="font/woff2" crossorigin>
