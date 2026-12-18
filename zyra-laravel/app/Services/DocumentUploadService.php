<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class DocumentUploadService
{
    public function store(UploadedFile $file, string $employeeId, string $docType, string $fullName): string
    {
        $slug = Str::slug($fullName) ?: 'employee';
        $dir = "docs/{$employeeId}-{$slug}/{$docType}";
        $filename = now()->format('Ymd_His') . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());

        $targetDir = storage_path('app/' . $dir);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $file->move($targetDir, $filename);

        return $dir . '/' . $filename;
    }
}
