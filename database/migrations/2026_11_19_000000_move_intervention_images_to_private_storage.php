<?php

use App\Models\Intervention;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;

/**
 * Bilder der Interventionen lagen unter storage/app/public und waren ohne Login abrufbar.
 * Verschiebt sie nach storage/app/files (ausgeliefert über die Route interventions.image).
 */
return new class extends Migration
{
    public function up(): void
    {
        Intervention::query()
            ->where('file', 'like', 'files/%')
            ->each(function (Intervention $intervention): void {
                $oldPath = storage_path('app/public/'.$intervention->file);
                $newFile = 'app/'.$intervention->file;
                $newPath = storage_path($newFile);

                if (File::exists($oldPath)) {
                    File::ensureDirectoryExists(dirname($newPath), 0775);
                    File::move($oldPath, $newPath);
                }

                $intervention->update(['file' => $newFile]);
            });
    }

    public function down(): void
    {
        Intervention::query()
            ->where('file', 'like', 'app/files/%')
            ->each(function (Intervention $intervention): void {
                $oldFile = substr($intervention->file, strlen('app/'));
                $newPath = storage_path($intervention->file);
                $oldPath = storage_path('app/public/'.$oldFile);

                if (File::exists($newPath)) {
                    File::ensureDirectoryExists(dirname($oldPath), 0775);
                    File::move($newPath, $oldPath);
                }

                $intervention->update(['file' => $oldFile]);
            });
    }
};
