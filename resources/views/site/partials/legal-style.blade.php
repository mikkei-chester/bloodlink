{{-- Shared layout for the Terms of Service and Privacy Policy pages. site.css gives them the same navbar and footer as the marketing pages. --}}
@push('styles')
  <link rel="stylesheet" href="{{ asset('css/site.css') }}">
  <style>
    /* no closing card overlaps the footer here, so drop the room site.css leaves for it */
    footer.bg-brand { padding-top: 48px !important; }
  </style>
@endpush
<style>
    .legal { background: #FAF3F1; padding: 3rem 0 4rem; color: #1C1C1E; }
    .legal-wrap { max-width: 52rem; margin: 0 auto; padding: 0 1rem; }
    .legal-eyebrow { font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #7A231D; }
    .legal h1 { font-weight: 800; font-size: 2rem; letter-spacing: -0.01em; margin: .2rem 0 .3rem; }
    .legal-updated { color: #6B6862; font-size: .88rem; margin-bottom: 1.25rem; }
    .legal-card { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.75rem 2rem; }
    .legal-note { background: #FCF3D9; color: #7A5200; border-radius: 12px; padding: .85rem 1.1rem; font-size: .9rem; margin-bottom: 1.25rem; }
    .legal-toc { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: 1.5rem; }
    .legal-toc a { font-size: .8rem; font-weight: 600; color: #4A4744; background: #F7F4F1; border: 1px solid #EFEAE6; border-radius: 999px; padding: .3rem .75rem; text-decoration: none; }
    .legal-toc a:hover { color: #7A231D; border-color: #7A231D; }
    .legal h2 { font-weight: 800; font-size: 1.15rem; margin: 1.75rem 0 .5rem; scroll-margin-top: 6rem; }
    .legal h2:first-of-type { margin-top: 0; }
    .legal p, .legal li { font-size: .95rem; line-height: 1.65; color: #33312F; }
    .legal ul { padding-left: 1.2rem; }
    .legal li { margin-bottom: .3rem; }
    .legal table { width: 100%; font-size: .9rem; margin: .5rem 0 1rem; }
    .legal th { text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: #6B6862; padding: .5rem .6rem; border-bottom: 1px solid #EFEAE6; }
    .legal td { padding: .55rem .6rem; border-bottom: 1px solid #F5F2EF; vertical-align: top; }
    .legal a { color: #7A231D; font-weight: 600; }
    @media (max-width: 575.98px) { .legal-card { padding: 1.25rem 1.1rem; } .legal h1 { font-size: 1.6rem; } }
</style>
