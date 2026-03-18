<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class AssetService
{
    protected string $disk = 'assets';

    protected int $thumbnailWidth = 400;

    protected int $thumbnailHeight = 300;

    public function upload(UploadedFile $file, Team $team, User $user, array $attributes = []): Asset
    {
        $type = $this->determineType($file);
        $name = $attributes['name'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        // Generate unique filename
        $filename = $this->generateFilename($file);
        $directory = $this->getDirectory($team);

        // Store the file
        $filePath = $file->storeAs($directory, $filename, $this->disk);

        // Get file metadata
        $metadata = $this->extractMetadata($file, $filePath);

        // Generate thumbnail
        $thumbnailPath = null;
        if ($this->canGenerateThumbnail($type)) {
            $thumbnailPath = $this->generateThumbnail($filePath, $directory);
        }

        // Create the asset record
        return Asset::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'parent_asset_id' => $attributes['parent_asset_id'] ?? null,
            'name' => $name,
            'type' => $type,
            'file_path' => $filePath,
            'thumbnail_path' => $thumbnailPath,
            'metadata' => $metadata,
            'status' => 'pending',
            'goal_type' => $attributes['goal_type'] ?? null,
        ]);
    }

    public function uploadFromUrl(string $url, Team $team, User $user, array $attributes = []): Asset
    {
        $name = $attributes['name'] ?? parse_url($url, PHP_URL_HOST);

        // Create asset record (screenshot will be generated asynchronously)
        return Asset::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'parent_asset_id' => $attributes['parent_asset_id'] ?? null,
            'name' => $name,
            'type' => 'url',
            'original_url' => $url,
            'metadata' => ['url' => $url],
            'status' => 'pending',
            'goal_type' => $attributes['goal_type'] ?? null,
        ]);
    }

    public function delete(Asset $asset): bool
    {
        // Delete file
        if ($asset->file_path && Storage::disk($this->disk)->exists($asset->file_path)) {
            Storage::disk($this->disk)->delete($asset->file_path);
        }

        // Delete thumbnail
        if ($asset->thumbnail_path && Storage::disk($this->disk)->exists($asset->thumbnail_path)) {
            Storage::disk($this->disk)->delete($asset->thumbnail_path);
        }

        return $asset->delete();
    }

    public function getUrl(Asset $asset): ?string
    {
        if (! $asset->file_path) {
            return null;
        }

        return Storage::disk($this->disk)->url($asset->file_path);
    }

    public function getThumbnailUrl(Asset $asset): ?string
    {
        if (! $asset->thumbnail_path) {
            return null;
        }

        return Storage::disk($this->disk)->url($asset->thumbnail_path);
    }

    protected function determineType(UploadedFile $file): string
    {
        $mimeType = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());

        if (str_starts_with($mimeType, 'image/')) {
            return 'image';
        }

        if ($mimeType === 'application/pdf') {
            return 'pdf';
        }

        if (in_array($extension, ['html', 'htm'])) {
            return 'html';
        }

        return 'image'; // Default
    }

    protected function generateFilename(UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension();

        return Str::uuid().'.'.$extension;
    }

    protected function getDirectory(Team $team): string
    {
        return 'teams/'.$team->id;
    }

    protected function extractMetadata(UploadedFile $file, string $filePath): array
    {
        $metadata = [
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ];

        // Get image dimensions
        if (str_starts_with($file->getMimeType(), 'image/')) {
            $fullPath = Storage::disk($this->disk)->path($filePath);
            if (file_exists($fullPath)) {
                $imageInfo = @getimagesize($fullPath);
                if ($imageInfo) {
                    $metadata['width'] = $imageInfo[0];
                    $metadata['height'] = $imageInfo[1];
                }
            }
        }

        return $metadata;
    }

    protected function canGenerateThumbnail(string $type): bool
    {
        return in_array($type, ['image']);
    }

    protected function generateThumbnail(string $filePath, string $directory): ?string
    {
        try {
            $fullPath = Storage::disk($this->disk)->path($filePath);

            // Generate thumbnail filename
            $thumbnailFilename = 'thumb_'.basename($filePath);
            $thumbnailPath = $directory.'/thumbnails/'.$thumbnailFilename;

            // Ensure thumbnail directory exists
            $thumbnailDir = Storage::disk($this->disk)->path($directory.'/thumbnails');
            if (! is_dir($thumbnailDir)) {
                mkdir($thumbnailDir, 0755, true);
            }

            // Create thumbnail using Intervention Image
            $image = Image::read($fullPath);
            $image->cover($this->thumbnailWidth, $this->thumbnailHeight);
            $image->save(Storage::disk($this->disk)->path($thumbnailPath));

            return $thumbnailPath;
        } catch (\Exception $e) {
            report($e);

            return null;
        }
    }

    public function updateStatus(Asset $asset, string $status): Asset
    {
        $asset->update(['status' => $status]);

        return $asset->fresh();
    }
}
