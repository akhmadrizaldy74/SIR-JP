<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DbFileStorage
{
    public static function store(UploadedFile $file, string $folder): string
    {
        $ext = $file->getClientOriginalExtension() ?: 'bin';
        $filename = Str::random(40) . '.' . strtolower($ext);
        $path = trim($folder, '/') . '/' . $filename;
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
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
}
