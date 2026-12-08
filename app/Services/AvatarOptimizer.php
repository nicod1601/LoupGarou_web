<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Réduit les photos de profil à une vignette carrée et légère : elles sont affichées en petit,
 * mais chaque écran doit télécharger celles de tous les joueurs de la partie.
 *
 * Sans l'extension PHP « gd », les photos sont gardées telles quelles.
 */
class AvatarOptimizer
{
    /** Côté de la vignette en pixels (la plus grande photo affichée fait environ 90 px, doublés sur écran fin). */
    public const SIZE = 256;

    private const QUALITY = 80;

    /** Enregistre une photo envoyée et renvoie son chemin sur le disque public. */
    public function store(UploadedFile $file, string $directory): string
    {
        $thumbnail = $this->thumbnail($file->getRealPath());

        return $thumbnail === null
            ? $file->store($directory, 'public')
            : $this->write($thumbnail, $directory);
    }

    /**
     * Convertit une photo déjà enregistrée. Renvoie le nouveau chemin, ou null s'il n'y a rien à faire
     * (fichier absent, illisible ou déjà réduit). L'ancien fichier n'est pas supprimé.
     */
    public function optimize(string $path): ?string
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($path) || $this->isOptimized($disk->path($path))) {
            return null;
        }

        $thumbnail = $this->thumbnail($disk->path($path));

        return $thumbnail === null ? null : $this->write($thumbnail, dirname($path));
    }

    private function isOptimized(string $file): bool
    {
        $info = @getimagesize($file);

        return $info !== false
            && $info[0] <= self::SIZE
            && $info[1] <= self::SIZE
            && $info['mime'] === (function_exists('imagewebp') ? 'image/webp' : 'image/jpeg');
    }

    /** @return array{bytes: string, extension: string}|null null si l'image ne peut pas être traitée */
    private function thumbnail(string $file): ?array
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $info = @getimagesize($file);
        // Au-delà, décoder l'image demanderait trop de mémoire.
        if ($info === false || $info[0] * $info[1] > 36_000_000) {
            return null;
        }

        $this->raiseMemoryLimit();
        $source = @imagecreatefromstring((string) file_get_contents($file));
        if ($source === false) {
            return null;
        }

        // Carré pris au centre, comme l'affichage (object-fit: cover). On n'agrandit jamais.
        $side = min(imagesx($source), imagesy($source));
        $size = min($side, self::SIZE);
        $target = imagecreatetruecolor($size, $size);

        $webp = function_exists('imagewebp');
        if ($webp) {
            imagealphablending($target, false);
            imagesavealpha($target, true);
        } else {
            imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        }

        imagecopyresampled(
            $target, $source, 0, 0,
            intdiv(imagesx($source) - $side, 2), intdiv(imagesy($source) - $side, 2),
            $size, $size, $side, $side,
        );
        unset($source);

        // Redressée après réduction : le carré central reste le même et cela coûte bien moins de mémoire.
        $target = $this->orient($target, $file, $info['mime']);

        ob_start();
        $webp ? imagewebp($target, null, self::QUALITY) : imagejpeg($target, null, self::QUALITY);

        return ['bytes' => (string) ob_get_clean(), 'extension' => $webp ? 'webp' : 'jpg'];
    }

    /** Les photos de téléphone indiquent leur sens dans les données EXIF, perdues à la conversion. */
    private function orient(GdImage $image, string $file, string $mime): GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file)['Orientation'] ?? 1);

        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        // imagerotate tourne dans le sens inverse des aiguilles d'une montre.
        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => 270,
            default => 0,
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }

    /** @param array{bytes: string, extension: string} $thumbnail */
    private function write(array $thumbnail, string $directory): string
    {
        $path = $directory.'/'.Str::random(40).'.'.$thumbnail['extension'];
        Storage::disk('public')->put($path, $thumbnail['bytes']);

        return $path;
    }

    private function raiseMemoryLimit(): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit > 0 && $limit < 256 * 1024 * 1024) {
            ini_set('memory_limit', '256M');
        }
    }
}
