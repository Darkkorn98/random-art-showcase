<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('error_log', __DIR__ . '/error.log');

// Load configuration
$config = require __DIR__ . '/settings.php';

// Setup cache directory
$cacheDir = __DIR__ . '/cache';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
}

// Convenience variables
$targetWidth    = $config['output_width'];
$targetHeight   = $config['output_height'];
$cacheTTL       = $config['cache_ttl'];
$fontFile       = $config['font_path'];
$fontSize       = $config['font_size'];
$padding        = $config['text_padding'];
$angle          = $config['text_angle'];
$fontColorRGB   = $config['font_color'] ?? [255, 255, 255];
$shadowColorRGB = $config['shadow_color'] ?? [0, 0, 0];
$imageDir       = rtrim($config['image_folder'], DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
$fallbackImage  = $config['fallback_image'];
$fallbackCredit = $config['fallback_credit'] ?? '';
$delimiter      = $config['delimiter'] ?? '__';

// Function to extract artist credit from filename
function extractCredit(string $filename, string $delimiter): string {
    if (str_contains($filename, $delimiter)) {
        $parts = explode($delimiter, $filename, 2);
        $artist = trim($parts[0]);
        return $artist !== '' ? $artist : '';
    }
}

// Ensure fallback image absolute path
if (!file_exists($fallbackImage)) {
    $possiblePath = realpath(__DIR__ . DIRECTORY_SEPARATOR . $fallbackImage);
    if ($possiblePath && file_exists($possiblePath)) {
        $fallbackImage = $possiblePath;
    } else {
        error_log("Fallback image file not found: $fallbackImage");
        header("Content-Type: text/plain");
        echo "Fallback image missing.";
        exit;
    }
}

// Extract fallback credit if empty
if (empty($fallbackCredit)) {
    $fallbackCredit = extractCredit(basename($fallbackImage), $delimiter);
}

// Allowed image extensions
$allowedExtensions = ['png', 'jpg', 'jpeg', 'webp', 'gif'];

// Scan image directory and build image list
$images = [];
if (is_dir($imageDir)) {
    foreach (scandir($imageDir) as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExtensions) && $file !== basename($fallbackImage)) {
            $fullPath = $imageDir . $file;
            if (file_exists($fullPath)) {
                $images[$fullPath] = extractCredit($file, $delimiter);
            }
        }
    }
} else {
    error_log("Image directory does not exist: $imageDir");
}

// Select random image or fallback if none found
if (empty($images)) {
    error_log("No images found in $imageDir. Using fallback.");
    $randomKey = $fallbackImage;
    $credit = $fallbackCredit;
} else {
    $keys = array_keys($images);
    $randomKey = $keys[array_rand($keys)];
    $credit = $images[$randomKey];
}

// Check for GIF (served directly)
$isGif = str_ends_with(strtolower($randomKey), '.gif');

$cacheKey = md5($randomKey . $credit);
$cacheFile = $cacheDir . '/' . $cacheKey . '.png';

if ($isGif) {
    $imageData = @file_get_contents($randomKey);
    if (!$imageData) {
        error_log("Failed to fetch GIF: $randomKey");
        header("Content-Type: text/plain");
        echo "Failed to fetch image.";
        exit;
    }
    header("Content-Type: image/gif");
    echo $imageData;
    exit;
}

// If cached image doesn't exist or expired, generate new one
if (!file_exists($cacheFile) || (time() - filemtime($cacheFile)) > $cacheTTL) {
    $imageData = @file_get_contents($randomKey);

    // If main image read fails, try fallback (unless already fallback)
    if (!$imageData && $randomKey !== $fallbackImage) {
        error_log("Failed to read image: $randomKey. Switching to fallback.");
        $randomKey = $fallbackImage;
        $credit = $fallbackCredit;
        $imageData = @file_get_contents($fallbackImage);
    }

    if (!$imageData) {
        error_log("No valid image data found for fallback image: $fallbackImage");
        header("Content-Type: text/plain");
        echo "No valid image to display.";
        exit;
    }

    $sourceImage = @imagecreatefromstring($imageData);
    if (!$sourceImage) {
        error_log("Invalid image data for $randomKey");
        header("Content-Type: text/plain");
        echo "Failed to process image.";
        exit;
    }

    // Resize preserving aspect ratio
    $srcW = imagesx($sourceImage);
    $srcH = imagesy($sourceImage);
    $scale = min($targetWidth / $srcW, $targetHeight / $srcH);
    $newW = (int)($srcW * $scale);
    $newH = (int)($srcH * $scale);

    // Create transparent canvas
    $resized = imagecreatetruecolor($targetWidth, $targetHeight);
    imagesavealpha($resized, true);
    $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
    imagefill($resized, 0, 0, $transparent);
    imagealphablending($resized, true);

    // Center resized image on canvas
    $dstX = (int)(($targetWidth - $newW) / 2);
    $dstY = (int)(($targetHeight - $newH) / 2);
    imagecopyresampled($resized, $sourceImage, $dstX, $dstY, 0, 0, $newW, $newH, $srcW, $srcH);

    // Text overlay colors
    $textColor = imagecolorallocate($resized, ...$fontColorRGB);
    $shadowColor = imagecolorallocate($resized, ...$shadowColorRGB);
    $position = strtolower($config['text_position'] ?? 'bottom-left');

    // Draw artist credit text
    if (!empty($credit) && file_exists($fontFile) && function_exists('imagettftext')) {
        $bbox = imagettfbbox($fontSize, $angle, $fontFile, $credit);
        $textWidth = abs($bbox[2] - $bbox[0]);
        $textHeight = abs($bbox[7] - $bbox[1]);

        switch ($position) {
            case 'top-left':
                $textX = $padding;
                $textY = $padding + $textHeight;
                break;
            case 'top-right':
                $textX = $targetWidth - $padding - $textWidth;
                $textY = $padding + $textHeight;
                break;
            case 'center':
                $textX = (int)(($targetWidth - $textWidth) / 2);
                $textY = (int)(($targetHeight + $textHeight) / 2);
                break;
            case 'bottom-left':
                $textX = $padding;
                $textY = $targetHeight - $padding;
                break;
            case 'bottom-right':
                $textX = $targetWidth - $padding - $textWidth;
                $textY = $targetHeight - $padding;
                break;
            default:
                $textX = $padding;
                $textY = $targetHeight - $padding;
                break;
        }

        // Draw shadow text first, then main text
        imagettftext($resized, $fontSize, $angle, $textX + 1, $textY + 1, $shadowColor, $fontFile, $credit);
        imagettftext($resized, $fontSize, $angle, $textX, $textY, $textColor, $fontFile, $credit);

    } else {
        // Fallback to built-in font if TTF missing
        $fontHeight = 5; // built-in font size 1-5
        $textX = $padding;
        $textY = $targetHeight - $padding - imagefontheight($fontHeight);

        imagestring($resized, $fontHeight, $textX + 1, $textY + 1, $credit, $shadowColor);
        imagestring($resized, $fontHeight, $textX, $textY, $credit, $textColor);
    }

    // Save cache file
    imagepng($resized, $cacheFile);

    // Clean up
    imagedestroy($sourceImage);
    imagedestroy($resized);
}

// Output the cached image
header('Content-Type: image/png');
readfile($cacheFile);
exit;
