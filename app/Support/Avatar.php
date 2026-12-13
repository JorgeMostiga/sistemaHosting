<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Avatares en public/uploads/avatars (servidos directo por el navegador:
 * sin storage:link, requisito del hosting compartido Ferozo sin SSH).
 * Con GD: recorte cuadrado centrado → 256×256 → WebP. Sin GD: original validado.
 */
class Avatar
{
    public const DIR = 'uploads/avatars';

    /** Guarda el avatar y devuelve la ruta relativa dentro de public/. */
    public static function store(UploadedFile $file, User $user): string
    {
        $dir = public_path(self::DIR);

        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $name = 'u'.$user->id.'-'.strtolower(Str::random(10));

        if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
            $source = @imagecreatefromstring((string) $file->get());

            if ($source !== false) {
                $width = imagesx($source);
                $height = imagesy($source);
                $side = min($width, $height);
                $x = intdiv($width - $side, 2);
                $y = intdiv($height - $side, 2);

                $canvas = imagecreatetruecolor(256, 256);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                imagecopyresampled($canvas, $source, 0, 0, $x, $y, 256, 256, $side, $side);

                imagewebp($canvas, $dir.'/'.$name.'.webp', 82);
                imagedestroy($source);
                imagedestroy($canvas);

                return self::DIR.'/'.$name.'.webp';
            }
        }

        // Sin GD (o formato no decodificable): guardar el original ya validado.
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $file->move($dir, $name.'.'.$extension);

        return self::DIR.'/'.$name.'.'.$extension;
    }

    /** Borra un avatar previo (solo dentro de uploads/avatars, nunca fuera). */
    public static function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        $full = public_path($path);
        $base = realpath(public_path(self::DIR));
        $real = realpath($full);

        if ($real !== false && $base !== false && str_starts_with($real, $base) && is_file($real)) {
            @unlink($real);
        }
    }
}
