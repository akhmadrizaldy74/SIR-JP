<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DbFileStorage
{
    public static function store(UploadedFile $file, string $folder, ?string $customFilename = null): string
    {
        $ext = $file->getClientOriginalExtension() ?: 'bin';
        $filename = $customFilename ?: (Str::random(40) . '.' . strtolower($ext));
        $path = trim($folder, '/') . '/' . $filename;
        $mimeType = $file->getClientMimeType() ?: $file->getMimeType() ?: 'application/octet-stream';
        $content = base64_encode(file_get_contents($file->getRealPath()));

        DB::table('file_uploads')->updateOrInsert(
            ['path' => $path],
            [
                'mime_type' => $mimeType,
                'content' => $content,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return $path;
    }

    public static function getRaw(string $path): ?array
    {
        $record = DB::table('file_uploads')->where('path', $path)->first();
        if ($record) {
            return [
                'bytes' => base64_decode($record->content),
                'mime' => $record->mime_type ?: 'application/octet-stream',
            ];
        }

        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                $full = Storage::disk($disk)->path($path);
                return [
                    'bytes' => file_get_contents($full),
                    'mime' => @mime_content_type($full) ?: 'application/octet-stream',
                ];
            }
        }

        return null;
    }

    public static function serve(string $path, ?string $filename = null, bool $download = false, ?string $fallbackMime = null)
    {
        $file = self::getRaw($path);
        if (!$file) {
            abort(404, 'Berkas tidak ditemukan pada server.');
        }

        $name = str_replace('"', '', $filename ?: basename($path));
        $disposition = $download ? 'attachment' : 'inline';

        return response($file['bytes'], 200, [
            'Content-Type' => $fallbackMime ?: $file['mime'],
            'Content-Disposition' => $disposition . '; filename="' . $name . '"',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public static function delete(?string $path): void
    {
        if (!$path) return;
        DB::table('file_uploads')->where('path', $path)->delete();
        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }
    }
}
