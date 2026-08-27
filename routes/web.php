<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NoteExportController;
use App\Http\Controllers\NoteImportController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [NoteController::class, 'index'])->name('notes.index');

    // Declared before the /notes/{note} routes so that "create" and "preview" are not
    // swallowed by the wildcard and looked up as ULIDs.
    Route::get('/notes/create', [NoteController::class, 'create'])->name('notes.create');
    Route::post('/notes/preview', [NoteController::class, 'preview'])->name('notes.preview');
    Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');

    Route::get('/notes/{note}', [NoteController::class, 'show'])->name('notes.show');
    Route::get('/notes/{note}/edit', [NoteController::class, 'edit'])->name('notes.edit');
    Route::patch('/notes/{note}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');

    // Pull an edited .md back into the note it came from, in place.
    Route::post('/notes/{note}/replace', [NoteImportController::class, 'replace'])->name('notes.replace');

    Route::get('/import', [NoteImportController::class, 'create'])->name('import.create');
    Route::post('/import', [NoteImportController::class, 'store'])->name('import.store');

    Route::get('/export/all', [NoteExportController::class, 'all'])->name('export.all');
    Route::get('/notes/{note}/export/markdown', [NoteExportController::class, 'markdown'])->name('export.markdown');
    Route::get('/notes/{note}/export/pdf', [NoteExportController::class, 'pdf'])->name('export.pdf');

    Route::get('/tags', [TagController::class, 'index'])->name('tags.index');
    // Declared before /tags/{tag} so "unused" is not looked up as a tag id.
    Route::delete('/tags/unused', [TagController::class, 'destroyUnused'])->name('tags.unused');
    Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');
});
