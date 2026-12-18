<?php

final class ImageUpload {

    public static function save(array $file): string {

        if (($file['error'] ?? null) !== UPLOAD_ERR_OK) {
            throw new DomainException(
                'Le téléversement de l’image a échoué.'
            );
        }

        $tmp = $file['tmp_name'] ?? '';

        if (!is_string($tmp) || !is_uploaded_file($tmp)) {
            throw new DomainException('Fichier invalide.');
        }

        $size = filesize($tmp);

        if ($size === false || $size === 0 || $size > 2097152) {
            throw new DomainException(
                'L’image ne doit pas dépasser 2 Mo.'
            );
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowed[$mime])) {
            throw new DomainException(
                'Formats acceptés : JPG, PNG et WEBP.'
            );
        }

        if (@getimagesize($tmp) === false) {
            throw new DomainException('Image invalide.');
        }

        $filename = bin2hex(random_bytes(16))
            . '.' . $allowed[$mime];

        $destination = __DIR__ . '/../uploads/' . $filename;

        if (!move_uploaded_file($tmp, $destination)) {
            throw new DomainException(
                'Impossible d’enregistrer l’image.'
            );
        }

        return 'uploads/' . $filename;
    }
}