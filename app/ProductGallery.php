<?php

namespace App;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Throwable;

class ProductGallery
{
    public function prepare(array $data): ?array
    {
        if (! isset($data['gallery']) && ! isset($data['removed'])) {
            return null;
        }

        $rows = $data['gallery'] ?? [];
        $errors = [];
        foreach ($rows as $index => $row) {
            if (count(array_intersect(['file', 'local', 'id'], array_keys($row))) !== 1) {
                $errors["gallery.$index"] = __('directory.image');
            } elseif (isset($row['id'])) {
                $rows[$index]['id'] = (int) $row['id'];
            } elseif (isset($row['file'])) {
                $bytes = $this->convert($row['file']);
                if ($bytes === null) {
                    $errors["gallery.$index.file"] = __('directory.upload');
                } else {
                    $rows[$index]['webp'] = $bytes;
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $rows;
    }

    private function convert(UploadedFile $file): ?string
    {
        $format = match (strtolower($file->getClientOriginalExtension())) {
            'jpg', 'jpeg' => 'jpeg',
            'png' => 'png',
            'webp' => 'webp',
            default => null,
        };
        $size = @getimagesize($file->getPathname());
        if (! $format || ! $size || $size['mime'] !== "image/$format" || $file->getMimeType() !== $size['mime']
            || min($size[0], $size[1]) < 1 || max($size[0], $size[1]) > 8192 || $size[0] * $size[1] > 16000000) {
            return null;
        }

        // O decodificador é fixado pelo tipo validado e recebe apenas os bytes da imagem.
        $process = new Process([
            'magick', '-limit', 'thread', '2', '-limit', 'memory', '192MiB', '-limit', 'map', '384MiB',
            '-limit', 'disk', '512MiB', '-limit', 'list-length', '4', '-limit', 'width', '8192', '-limit', 'height', '8192',
            '-regard-warnings', $format.':-[0]', '-auto-orient', '-resize', '1600x1600>', '-strip', '-quality', '85', 'webp:-',
        ]);
        $process->setTimeout(20);
        $process->setInput($file->get());
        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            return null;
        }
        if ($process->getExitCode() === 127) {
            throw ValidationException::withMessages(['gallery' => __('directory.processing_failed')]);
        }

        return $process->isSuccessful() && $process->getOutput() !== '' ? $process->getOutput() : null;
    }

    public function sync(Product $product, ?array $rows, array $removed, array $local = []): void
    {
        if ($rows === null && ! $local) {
            return;
        }
        $existing = $product->images->keyBy('id');
        if ($rows === null) {
            $rows = $existing->map(fn ($image) => ['id' => $image->id])->values()->all();
            foreach (array_diff($local, $existing->pluck('path')->all()) as $path) {
                $rows[] = ['local' => $path];
            }
        }
        if (count($rows) > 8 || (! $rows && $product->status === 'published')) {
            throw ValidationException::withMessages(['gallery' => __('directory.'.($rows ? 'image_limit' : 'last_image'))]);
        }

        $removed = array_map('intval', $removed);
        $ids = array_merge(array_column($rows, 'id'), $removed);
        sort($ids, SORT_NUMERIC);
        if ($ids !== $existing->keys()->sort()->values()->all()) {
            throw ValidationException::withMessages(['gallery' => __('directory.gallery_changed')]);
        }
        $paths = [];
        $moving = [];
        foreach ($rows as $index => $row) {
            $path = isset($row['id']) ? $existing[$row['id']]->path : ($row['local'] ?? null);
            if ($path !== null && isset($paths[$path])) {
                throw ValidationException::withMessages(["gallery.$index" => __('directory.image')]);
            }
            if ($path !== null) {
                $paths[$path] = true;
            }
            if (isset($row['id']) && $existing[$row['id']]->position !== $index) {
                $moving[] = $row['id'];
            }
        }

        if ($removed) {
            $product->images()->whereKey($removed)->delete();
            foreach ($existing->only($removed) as $image) {
                $this->deleteAfterCommit($image->path);
            }
        }
        // Libera as posições finais sem violar a unicidade durante uma troca de capa.
        if ($moving) {
            $product->images()->whereKey($moving)->increment('position', max(8, $existing->max('position') + 1));
        }
        foreach ($rows as $index => $row) {
            $image = isset($row['id']) ? $existing[$row['id']] : $product->images()->make();
            if (! $image->exists) {
                $image->path = $row['local'] ?? $this->store($row['webp'], $index);
            }
            $image->alt = array_filter($row['alt'] ?? $image->alt ?? $product->name, fn ($text) => filled($text));
            $image->position = $index;
            $image->save();
        }
    }

    private function store(string $bytes, int $index): string
    {
        $key = 'products/'.bin2hex(random_bytes(16)).'.webp';
        $disk = Storage::disk('local');
        DB::afterRollBack(fn () => $disk->delete($key));
        if (! $disk->put($key, $bytes)) {
            throw ValidationException::withMessages(["gallery.$index.file" => __('directory.processing_failed')]);
        }

        return '/images/'.$key;
    }

    private function deleteAfterCommit(string $path): void
    {
        if (! preg_match('~^/images/products/[a-f0-9]{32}\.webp$~D', $path)) {
            return;
        }
        DB::afterCommit(function () use ($path) {
            try {
                if (! ProductImage::where('path', $path)->exists()) {
                    Storage::disk('local')->delete(substr($path, strlen('/images/')));
                }
            } catch (Throwable $error) {
                report($error);
            }
        });
    }
}
