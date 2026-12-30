<?php

namespace Webkul\MobileApi\Http\Controllers;

use Illuminate\Support\Facades\Storage;

trait ImageHelper
{
    private function storeImage(?string $image, string $folder): ?string
    {
        if (empty($image)) {
            return null;
        }

        if (! preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/', $image, $matches)) {
            return '';
        }

        $extension = $matches[1] === 'jpg' ? 'jpeg' : $matches[1];
        $base64Data = substr($image, strpos($image, ',') + 1);
        $decoded = base64_decode($base64Data, true);

        if ($decoded === false || $decoded === '') {
            return '';
        }

        $filename = $folder.'/'.uniqid().'.'.$extension;
        Storage::disk('public')->put($filename, $decoded);

        return $filename;
    }
}
