<?php

namespace Pechpunt;

use InvalidArgumentException;
use RuntimeException;
use finfo;

/**
 * Een geüploade foto (bv. bij een pechoproep).
 * De foto staat in uploads/, de database bewaart enkel de bestandsnaam.
 */
class Photo
{
    /** Maximale grootte: 8 MB. */
    public const MAX_BYTES = 8 * 1024 * 1024;

    public const TOO_BIG = 'Je foto is te groot (maximaal 8 MB).';

    /** Toegelaten types: mime-type => extensie. */
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private const DIR = __DIR__ . '/../uploads/';

    /**
     * Controleert een bestand uit $_FILES en geeft de extensie terug, of null als er geen foto gekozen is.
     * Het type wordt uit de inhoud gelezen: de naam en het type die de browser meestuurt zijn niet te vertrouwen.
     */
    public static function check(?array $file): ?string
    {
        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new InvalidArgumentException(self::TOO_BIG);
        }
        // Bij meerdere bestanden (photo[]) is 'error' een array: ook weigeren.
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Je foto kon niet verstuurd worden. Probeer opnieuw.');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new InvalidArgumentException(self::TOO_BIG);
        }
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$type]) || @getimagesize($file['tmp_name']) === false) {
            throw new InvalidArgumentException('Kies een foto (JPG, PNG of WebP).');
        }
        return self::TYPES[$type];
    }

    /** Bewaart de foto onder een willekeurige naam en geeft die naam terug, of null zonder foto. */
    public static function store(?array $file): ?string
    {
        $extension = self::check($file);
        if ($extension === null) {
            return null;
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], self::DIR . $name)) {
            throw new RuntimeException('Foto kon niet bewaard worden in uploads/.');
        }
        return $name;
    }

    /** Verwijdert een bewaarde foto. */
    public static function delete(string $name): void
    {
        $path = self::DIR . basename($name);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
