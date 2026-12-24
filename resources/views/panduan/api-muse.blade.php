<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan API Muse — {{ $schoolName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        .md-doc h1 { font-size: 1.875rem; font-weight: 800; color: #0f172a; margin-bottom: 1rem; line-height: 1.25; }
        .md-doc h2 { font-size: 1.375rem; font-weight: 800; color: #0f172a; margin-top: 2.25rem; margin-bottom: 0.75rem; padding-bottom: 0.4rem; border-bottom: 1px solid #e2e8f0; }
        .md-doc h3 { font-size: 1.125rem; font-weight: 700; color: #1e293b; margin-top: 1.5rem; margin-bottom: 0.5rem; }
        .md-doc p { margin: 0.75rem 0; color: #334155; line-height: 1.7; font-size: 0.95rem; }
        .md-doc ul, .md-doc ol { margin: 0.75rem 0 0.75rem 1.5rem; color: #334155; line-height: 1.7; font-size: 0.95rem; }
        .md-doc ul { list-style: disc; }
        .md-doc ol { list-style: decimal; }
        .md-doc li { margin: 0.25rem 0; }
        .md-doc blockquote { margin: 1rem 0; padding: 0.75rem 1rem; border-left: 4px solid #2563eb; background: #eff6ff; border-radius: 0 0.75rem 0.75rem 0; color: #1e3a8a; }
        .md-doc blockquote p { margin: 0.25rem 0; color: #1e3a8a; font-size: 0.9rem; }
        .md-doc hr { margin: 2rem 0; border: 0; border-top: 1px solid #e2e8f0; }
        .md-doc code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.85em; background: #f1f5f9; color: #0f172a; padding: 0.15rem 0.4rem; border-radius: 0.375rem; border: 1px solid #e2e8f0; }
        .md-doc pre { margin: 1rem 0; padding: 1rem 1.125rem; background: #0f172a; color: #e2e8f0; border-radius: 0.875rem; overflow-x: auto; font-size: 0.825rem; line-height: 1.6; }
        .md-doc pre code { background: transparent; color: inherit; border: 0; padding: 0; font-size: inherit; }
        .md-doc table { width: 100%; border-collapse: collapse; margin: 1rem 0; display: block; overflow-x: auto; font-size: 0.875rem; }
        .md-doc thead th { background: #f8fafc; color: #0f172a; font-weight: 700; text-align: left; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; white-space: nowrap; }
        .md-doc tbody td { padding: 0.6rem 0.85rem; border: 1px solid #e2e8f0; color: #334155; vertical-align: top; }
        .md-doc tbody tr:nth-child(even) td { background: #f8fafc; }
        .md-doc a { color: #2563eb; text-decoration: underline; }
        .md-doc a:hover { color: #1d4ed8; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen">
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200 shadow-xs">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-sm sm:text-base font-extrabold text-slate-900 truncate">Panduan Posting &amp; Web API (Muse)</div>
                <div class="text-[11px] text-slate-500 truncate">{{ $schoolName }}</div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ url('/panduan') }}"
                   class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition-colors">
                    Buku Panduan
                </a>
                <a href="{{ route('panduan.api-muse.raw') }}"
                   class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-xs font-bold text-white transition-colors">
                    Raw .md
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
        <article class="md-doc bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 sm:p-10">
            {!! $htmlContent !!}
        </article>
        <p class="text-center text-xs text-slate-400 mt-6">
            Sumber: <code>docs/POSTING_API_MUSE.md</code> &bull; Tidak mencantumkan token asli.
        </p>
    </main>
</body>
</html>
