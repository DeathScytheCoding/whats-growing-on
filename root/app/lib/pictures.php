<?php

declare(strict_types=1);
// Uploaded pictures. They are kept next to the database, outside the web root,
// so nginx can't serve or run them. www/picture.php sends them to the browser.

// Tests define their own folder first, so they never touch real pictures.
defined('PICTURE_DIR') || define('PICTURE_DIR', '/app/data/pictures');
const PICTURE_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
const PICTURE_MAX_PIXELS = 64_000_000; // about 256 MB of memory while resizing
const PICTURE_MAX_SIDE = 1600;

/** A problem with an uploaded picture, worded for the user. */
class PictureError extends Exception
{
}

/** The largest picture that PHP accepts, in bytes. */
function picture_max_bytes(): int
{
    return ini_parse_quantity(ini_get('upload_max_filesize'));
}

/** The message for a picture over the size limit. */
function picture_too_large(): string
{
    return 'That picture is too large. The limit is ' . intdiv(picture_max_bytes(), 1024 * 1024) . ' MB.';
}

/**
 * Save the picture sent in a form's file field. Returns its file name, or null if none was chosen.
 * It is redrawn as a new JPEG, so nothing else in the upload is kept, including the GPS position
 * that phones add to photos.
 *
 * @throws PictureError when the upload is not a usable picture or cannot be saved
 */
function save_uploaded_picture(string $field): ?string
{
    $upload = $_FILES[$field] ?? null;
    $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE)
    {
        return null;
    }
    if ($error === UPLOAD_ERR_INI_SIZE)
    {
        throw new PictureError(picture_too_large());
    }
    if ($error !== UPLOAD_ERR_OK)
    {
        throw new PictureError('The picture did not upload. Please try again.');
    }

    $image = read_picture($upload['tmp_name']);
    $name = bin2hex(random_bytes(16)) . '.jpg';
    if (!is_dir(PICTURE_DIR))
    {
        @mkdir(PICTURE_DIR, 0755, true);
    }
    if (!@imagejpeg($image, PICTURE_DIR . "/$name", 82))
    {
        delete_picture($name);
        throw new PictureError('The picture could not be saved. Check that the server has free space.');
    }
    return $name;
}

/**
 * Load a picture, shrunk to PICTURE_MAX_SIDE and turned the right way up.
 *
 * @throws PictureError when the file is not a readable picture
 */
function read_picture(string $path): GdImage
{
    [$width, $height, $type] = @getimagesize($path) ?: [0, 0, 0];
    if (!in_array($type, PICTURE_TYPES, true))
    {
        throw new PictureError('Please choose a JPEG, PNG or WebP picture.');
    }
    if ($width * $height > PICTURE_MAX_PIXELS)
    {
        throw new PictureError('That picture has too many pixels. The limit is 64 megapixels.');
    }
    ini_set('memory_limit', '512M');
    $source = match ($type)
    {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
        IMAGETYPE_PNG => @imagecreatefrompng($path),
        IMAGETYPE_WEBP => @imagecreatefromwebp($path),
    };
    if (!$source)
    {
        throw new PictureError('That picture could not be read. It may be damaged.');
    }

    $scale = min(1, PICTURE_MAX_SIDE / max($width, $height));
    $newWidth = max(1, (int) round($width * $scale));
    $newHeight = max(1, (int) round($height * $scale));
    $image = imagecreatetruecolor($newWidth, $newHeight);
    imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255)); // behind transparent areas
    imagecopyresampled($image, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    unset($source);

    // Phones store photos sideways and record which way is up.
    $orientation = $type === IMAGETYPE_JPEG ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
    $degrees = [3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90][$orientation] ?? 0;
    if ($degrees)
    {
        $image = imagerotate($image, $degrees, 0);
    }
    if (in_array($orientation, [2, 4, 5, 7], true))
    {
        imageflip($image, IMG_FLIP_HORIZONTAL);
    }
    return $image;
}

/** The path of a saved picture, or null if the name is not one of ours or the file is gone. */
function picture_file(?string $name): ?string
{
    if ($name === null || !preg_match('/^[0-9a-f]{32}\.jpg$/D', $name))
    {
        return null;
    }
    $path = PICTURE_DIR . "/$name";
    return is_file($path) ? $path : null;
}

/** Delete a saved picture, if there is one. */
function delete_picture(?string $name): void
{
    $path = picture_file($name);
    if ($path !== null)
    {
        @unlink($path);
    }
}

/** The address that shows a saved picture. */
function picture_url(string $name): string
{
    return 'picture.php?' . http_build_query(['file' => $name]);
}
