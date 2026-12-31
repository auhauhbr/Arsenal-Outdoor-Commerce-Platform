<?php

namespace App;

use Illuminate\Http\UploadedFile;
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
}
