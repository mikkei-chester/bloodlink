{{-- The first thing a keyboard user reaches: jumps past the navigation to <main id="main"> (WCAG 2.4.1). Hidden until focused. --}}
<a href="#main" class="bl-skip">Skip to main content</a>
<style>
    .bl-skip { position: absolute; left: -9999px; top: 0; }
    #main:focus { outline: none; }
    .bl-skip:focus { position: fixed; left: max(12px, env(safe-area-inset-left, 0px)); top: calc(12px + env(safe-area-inset-top, 0px)); z-index: 2000; background: #7A231D; color: #fff; padding: .6rem 1rem; border-radius: 8px; font-weight: 700; text-decoration: none; outline: 3px solid #fff; box-shadow: 0 0 0 5px #7A231D; }
</style>
