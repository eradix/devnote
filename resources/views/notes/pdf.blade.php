<!DOCTYPE html>
{{-- dompdf has no flex or grid and only a subset of CSS, so this view is deliberately
     plain block layout with inline styles rather than reusing the Tailwind app layout. --}}
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $note->title }}</title>
    <style>
        @page { margin: 2.5cm 2cm; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11pt;
            line-height: 1.6;
            color: #1e293b;
        }

        h1 { font-size: 20pt; margin: 0 0 4pt; }
        h2 { font-size: 15pt; margin: 18pt 0 6pt; }
        h3 { font-size: 12.5pt; margin: 14pt 0 5pt; }

        .meta {
            color: #94a3b8;
            font-size: 9pt;
            margin-bottom: 18pt;
            padding-bottom: 10pt;
            border-bottom: 1px solid #e2e8f0;
        }

        p, ul, ol { margin: 0 0 9pt; }
        li { margin-bottom: 3pt; }

        /* pre-wrap plus break-word is what stops a long line of code running off the
           right edge of the page and being clipped -- dompdf will not wrap it otherwise. */
        pre {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 3pt;
            padding: 8pt;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 9pt;
            line-height: 1.45;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        code {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 9.5pt;
        }

        p code, li code {
            background: #f1f5f9;
            padding: 1pt 3pt;
            border-radius: 2pt;
        }

        mark {
            background: #fef08a;
            padding: 1pt 2pt;
        }

        blockquote {
            margin: 0 0 9pt;
            padding-left: 10pt;
            border-left: 3px solid #cbd5e1;
            color: #475569;
        }

        table { width: 100%; border-collapse: collapse; margin-bottom: 9pt; }
        th, td { border: 1px solid #e2e8f0; padding: 4pt 6pt; text-align: left; }
        th { background: #f8fafc; }

        img { max-width: 100%; }
    </style>
</head>
<body>
    <h1>{{ $note->title }}</h1>

    <div class="meta">
        @if ($note->tags->isNotEmpty())
            {{ $note->tags->pluck('name')->implode(' · ') }} —
        @endif
        Updated {{ $note->updated_at->format('j F Y') }}
    </div>

    {!! $note->body_html !!}
</body>
</html>
