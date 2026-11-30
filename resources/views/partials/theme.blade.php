{{-- CargoTrace colour theme: yellow -> light green -> dark green gradient. Included by the layout and the auth pages. --}}
<style>
    :root {
        --ct-yellow: #F6E85A; --ct-lime: #C5EE6E; --ct-mint: #7FD68F; --ct-green: #2E9A68; --ct-deep: #0F5A43; --ct-night: #0B3B30;
        --ct-gradient: linear-gradient(90deg, #F6E85A 0%, #C5EE6E 28%, #7FD68F 55%, #2E9A68 78%, #0F5A43 100%);
    }
    html body.bg-paper, html body[class*="F3F0E8"] {
        background: linear-gradient(160deg, #FFFBD2 0%, #EAF8CC 38%, #CFF0D8 72%, #B7E4C8 100%) fixed;
        min-height: 100vh;
    }

    /* Sidebar */
    html body aside.bg-ink { background: linear-gradient(185deg, #0B3B30 0%, #0F5A43 48%, #2E9A68 100%); box-shadow: 4px 0 24px rgba(11, 59, 48, .25); }
    html body aside nav a:not(.bg-citron) { color: #DDF3E6; }
    html body aside nav a:not(.bg-citron):hover { background: rgba(255, 255, 255, .14); color: #fff; }
    html body aside .bg-ink2 { background: rgba(255, 255, 255, .12); }

    /* Cards: soft gradient with a rainbow-green top bar */
    html body .rounded-2xl.bg-white {
        background:
            linear-gradient(90deg, #F6E85A, #C5EE6E 30%, #7FD68F 60%, #0F5A43) top / 100% 5px no-repeat,
            linear-gradient(180deg, #FFFFFF 0%, #F2FBE2 100%);
        border-color: #CFE8B9;
        box-shadow: 0 8px 22px -10px rgba(15, 90, 67, .35);
    }
    html body .border-line { border-color: #CFE8B9; }

    /* Dashboard KPI cards: yellow -> light green -> dark green */
    html body section.grid > div.rounded-2xl.border-t-4:nth-child(1) { background: linear-gradient(160deg, #FFF59A, #FFFBD2); }
    html body section.grid > div.rounded-2xl.border-t-4:nth-child(2) { background: linear-gradient(160deg, #DDF59A, #F3FCD4); }
    html body section.grid > div.rounded-2xl.border-t-4:nth-child(3) { background: linear-gradient(160deg, #A9EBB8, #E2F9E6); }
    html body section.grid > div.rounded-2xl.border-t-4:nth-child(4) { background: linear-gradient(160deg, #5CC38D, #BDEBD0); }
    html body section.grid > div.rounded-2xl.border-t-4:nth-child(5) { background: linear-gradient(160deg, #0B3B30, #2E9A68); }
    html body section.grid > div.rounded-2xl.border-t-4:nth-child(5) * { color: #fff; }

    /* Titles */
    html body h1.font-display {
        background: linear-gradient(90deg, #0B3B30, #1F7A55 60%, #4E9F2A);
        -webkit-background-clip: text; background-clip: text; color: transparent;
    }

    /* Buttons */
    html body .bg-ink:not(aside) { background: linear-gradient(135deg, #0B3B30 0%, #0F5A43 45%, #2E9A68 100%); }
    html body .bg-citron { background: linear-gradient(135deg, #F6E85A 0%, #C5EE6E 100%); }
    html body a.bg-ink:hover, html body button.bg-ink:hover, html body a.bg-citron:hover, html body button.bg-citron:hover { filter: brightness(1.1); }
    html body [class*="bg-[#0F3D3E]"] { background: linear-gradient(135deg, #0B3B30 0%, #0F5A43 50%, #2E9A68 100%); }
    html body [class*="bg-[#D9F24A]"] { background: linear-gradient(135deg, #F6E85A, #C5EE6E); }

    /* Tables: coloured header, zebra rows, gradient hover and a colour accent on every row */
    html body table { border-collapse: separate; border-spacing: 0; }
    html body table thead { background: linear-gradient(90deg, #FFF3A3 0%, #DDF5A8 35%, #B4EBC2 70%, #8EDDAE 100%); }
    html body table thead th { color: #0B3B30; font-weight: 700; letter-spacing: .06em; border-bottom: 2px solid #7FD68F; }
    html body table th, html body table td { padding: .8rem .85rem; vertical-align: middle; }
    html body table tbody tr { transition: background .15s ease; border-color: #DDEFC6; }
    html body table tbody tr td { border-top: 1px solid #E3F2CF; }
    html body table tbody tr:nth-child(even) { background: rgba(197, 238, 110, .16); }
    html body table tbody tr:hover { background: linear-gradient(90deg, rgba(246, 232, 90, .38), rgba(127, 214, 143, .28)); }
    html body table tbody tr:nth-child(4n+1) td:first-child { box-shadow: inset 5px 0 0 #F2D93B; }
    html body table tbody tr:nth-child(4n+2) td:first-child { box-shadow: inset 5px 0 0 #A6DF62; }
    html body table tbody tr:nth-child(4n+3) td:first-child { box-shadow: inset 5px 0 0 #3DAA73; }
    html body table tbody tr:nth-child(4n+4) td:first-child { box-shadow: inset 5px 0 0 #0F5A43; }
    html body table tbody td:first-child a { color: #0F5A43; }

    /* Forms */
    html body input:focus, html body select:focus, html body textarea:focus { outline: 3px solid rgba(127, 214, 143, .6); border-color: #2E9A68; }
    html body .rounded-xl.bg-white { border-color: #CFE8B9; }

    /* Pagination */
    html body nav[role="navigation"] a { color: #0F5A43; border-color: #CFE8B9; }
    html body nav[role="navigation"] a:hover { background: #F2FBE2; }
    html body nav[role="navigation"] span[aria-current="page"] > span { background: linear-gradient(135deg, #0B3B30, #2E9A68); color: #fff; border-color: transparent; }

    /* Scrollbars */
    ::-webkit-scrollbar { width: 12px; height: 12px; }
    ::-webkit-scrollbar-thumb { background: linear-gradient(#F6E85A, #7FD68F, #2E9A68); border-radius: 8px; border: 2px solid transparent; background-clip: padding-box; }

    /* Right-to-left languages (Arabic) */
    html[dir="rtl"] body .text-left { text-align: right; }
    html[dir="rtl"] body aside nav a { text-align: right; }
</style>
