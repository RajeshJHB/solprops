<?php

namespace App\Support;

use App\Models\TenantAttachment;

final class TenantAttachmentPreview
{
    public const KIND_IMAGE = 'image';

    public const KIND_PDF = 'pdf';

    public const KIND_TEXT = 'text';

    public static function canPreview(TenantAttachment $attachment): bool
    {
        return self::previewKind($attachment) !== null;
    }

    public static function previewKind(TenantAttachment $attachment): ?string
    {
        $mime = strtolower(trim((string) $attachment->mime_type));
        $extension = self::extension($attachment);

        if (self::isImage($mime, $extension)) {
            return self::KIND_IMAGE;
        }

        if (self::isPdf($mime, $extension)) {
            return self::KIND_PDF;
        }

        if (self::isText($mime, $extension)) {
            return self::KIND_TEXT;
        }

        return null;
    }

    private static function extension(TenantAttachment $attachment): string
    {
        $name = (string) $attachment->original_name;

        if ($name === '') {
            return '';
        }

        return strtolower(pathinfo($name, PATHINFO_EXTENSION));
    }

    private static function isImage(string $mime, string $extension): bool
    {
        if (str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml') {
            return true;
        }

        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true);
    }

    private static function isPdf(string $mime, string $extension): bool
    {
        return $mime === 'application/pdf' || $extension === 'pdf';
    }

    private static function isText(string $mime, string $extension): bool
    {
        if (str_starts_with($mime, 'text/')) {
            return true;
        }

        return in_array($extension, ['txt', 'csv', 'log', 'md'], true);
    }
}
