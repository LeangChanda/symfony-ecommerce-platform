<?php

namespace AppBundle\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class ProductImageUploader
{
    private static $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private $uploadDir;

    public function __construct($uploadDir)
    {
        $this->uploadDir = rtrim($uploadDir, '/');
    }

    /**
     * Moves an uploaded image into the uploads folder under a random name
     * and returns that file name. The extension comes from the file's real
     * content type, never from the name the browser sent.
     */
    public function upload(UploadedFile $file)
    {
        $mimeType = $file->getMimeType();

        if (!isset(self::$extensions[$mimeType])) {
            throw new \InvalidArgumentException('Unsupported image type.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::$extensions[$mimeType];
        $file->move($this->uploadDir, $filename);

        return $filename;
    }

    public function remove($filename)
    {
        $path = $this->uploadDir . '/' . basename((string) $filename);

        if (is_file($path)) {
            @unlink($path);
        }
    }
}