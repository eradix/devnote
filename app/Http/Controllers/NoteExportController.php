<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NoteExportController extends Controller
{
    public function markdown(Request $request, Note $note): StreamedResponse
    {
        abort_unless($note->user_id === $request->user()->id, 404);

        // The title is put back as a level-1 heading so that exporting a note and
        // re-importing it produces the same note, rather than one titled after the
        // downloaded filename.
        $contents = '# '.$note->title."\n\n".$note->body_md."\n";

        [$readable, $ascii] = $this->downloadNames($note->title, 'md');

        $response = response()->streamDownload(
            fn () => print ($contents),
            $ascii,
            ['Content-Type' => 'text/markdown; charset=UTF-8'],
        );

        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT, $readable, $ascii
        ));

        return $response;
    }

    public function pdf(Request $request, Note $note): Response
    {
        abort_unless($note->user_id === $request->user()->id, 404);

        [$readable, $ascii] = $this->downloadNames($note->title, 'pdf');

        $pdf = Pdf::loadView('notes.pdf', ['note' => $note])->setPaper('a4');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT, $readable, $ascii
            ),
        ]);
    }

    /**
     * Builds the two filenames a download needs: the readable one, and an ASCII
     * fallback for clients that cannot handle RFC 5987's filename* parameter.
     *
     * Str::slug() returns an empty string for a title with no ASCII letters -- a note
     * called "日本語のノート" or "🔥🔥🔥" slugged to "", which downloaded as a nameless
     * dotfile called ".md". Hence the fallback on both halves.
     *
     * --- seam: this pairs naturally with the same logic in all() below ---
     *
     * @return array{0: string, 1: string}
     */
    private function downloadNames(string $title, string $extension): array
    {
        // Strip only what a filesystem genuinely cannot take, so unicode survives.
        $readable = trim(preg_replace('#[/\\\\:*?"<>|\x00-\x1F]+#u', '', $title) ?? '');
        $readable = $readable === '' ? 'note' : Str::limit($readable, 100, '');

        $ascii = Str::slug($title) ?: 'note';

        return [$readable.'.'.$extension, $ascii.'.'.$extension];
    }

    public function all(Request $request): BinaryFileResponse|RedirectResponse
    {
        $notes = Note::where('user_id', $request->user()->id)->orderBy('title')->get();

        // "Export all" sits in the nav permanently, so a brand new account will click it
        // with nothing to export. That is an empty state, not an error page.
        if ($notes->isEmpty()) {
            return redirect()->route('notes.index')
                ->with('status', 'There are no notes to export yet.');
        }

        $path = tempnam(sys_get_temp_dir(), 'devnotes-').'.zip';

        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        // --- seam: this loop is the natural body of an ExportAllNotes action ---
        $used = [];
        foreach ($notes as $note) {
            // Two notes can slug to the same filename, and ZipArchive would quietly
            // keep only the last one, so make each entry name unique.
            $name = Str::slug($note->title) ?: 'note';
            $entry = $name.'.md';
            $suffix = 2;
            while (isset($used[$entry])) {
                $entry = $name.'-'.$suffix.'.md';
                $suffix++;
            }
            $used[$entry] = true;

            $zip->addFromString($entry, '# '.$note->title."\n\n".$note->body_md."\n");
        }

        $zip->close();

        return response()
            ->download($path, 'devnotes-'.now()->format('Y-m-d').'.zip')
            ->deleteFileAfterSend();
    }
}
