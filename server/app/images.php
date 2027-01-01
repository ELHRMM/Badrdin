<?php
declare(strict_types=1);

/**
 * معالجة الصور المرفوعة: تصغير + تحويل WebP + حفظها في مجلد يخدمه السيرفر
 * على طول من غير ما يشغل PHP — ده اللي بيخلي البانر يفتح فورًا.
 */

/** مجلد الصور اللي المتصفح بيوصلها مباشرة. */
function media_dir(): string
{
    return app_config('public') . '/media';
}

/** الرابط العام للصورة. */
function media_url(string $file): string
{
    return url('media/' . rawurlencode($file));
}

/** اسم النسخة الصغيرة (للموبايل). */
function media_small(string $file): string
{
    return preg_replace('/\.webp$/', '-s.webp', $file) ?? $file;
}

/** هل النسخة دي موجودة في المجلد العام؟ */
function media_has(string $file): bool
{
    return $file !== '' && is_file(media_dir() . '/' . $file);
}

/** إنشاء المجلد مع حماية من تشغيل أي سكربت جواه. */
function media_prepare(): bool
{
    $dir = media_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return false;
    }
    $ht = $dir . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, implode("\n", [
            '# صور بس — ممنوع تشغيل أي كود هنا',
            'Options -Indexes -ExecCGI',
            'RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .pl .py .cgi',
            'AddType text/plain .php .phtml .php3 .php4 .php5 .php7 .php8',
            '<FilesMatch "(?i)\.(webp|jpe?g|png|gif|avif)$">',
            '  Require all granted',
            '</FilesMatch>',
            '<FilesMatch "(?i)\.(php|phtml|pl|py|cgi|sh|env|ini|htaccess)$">',
            '  Require all denied',
            '</FilesMatch>',
            '<IfModule mod_headers.c>',
            '  Header set Cache-Control "public, max-age=31536000, immutable"',
            '</IfModule>',
        ]) . "\n");
    }
    return true;
}

/** فتح الصورة مهما كان نوعها. */
function image_open(string $path, int $type): \GdImage|false
{
    return match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
        IMAGETYPE_PNG  => @imagecreatefrompng($path),
        IMAGETYPE_WEBP => @imagecreatefromwebp($path),
        default        => false,
    };
}

/** تصغير لعرض معين مع الحفاظ على النسبة. */
function image_resize(\GdImage $src, int $maxWidth): \GdImage
{
    $w = imagesx($src);
    $h = imagesy($src);
    if ($w <= $maxWidth) {
        return $src;
    }
    $nw = $maxWidth;
    $nh = (int) max(1, round($h * ($maxWidth / $w)));
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    return $dst;
}

/**
 * معالجة ملف مرفوع وحفظه WebP في media/.
 * بترجع ['file' => 'abc.webp', 'w' => 1600, 'h' => 700] أو null.
 *
 * @return array{file:string,w:int,h:int}|null
 */
function image_store(string $tmp, int $type, int $maxWidth = 1600, int $quality = 80, int $smallWidth = 800): ?array
{
    if (!function_exists('imagewebp') || !media_prepare()) {
        return null;
    }
    $src = image_open($tmp, $type);
    if ($src === false) {
        return null;
    }

    $big = image_resize($src, $maxWidth);
    $name = bin2hex(random_bytes(16)) . '.webp';
    $ok = @imagewebp($big, media_dir() . '/' . $name, $quality);
    if (!$ok) {
        return null;
    }
    @chmod(media_dir() . '/' . $name, 0644);
    $w = imagesx($big);
    $h = imagesy($big);

    // نسخة صغيرة للموبايل
    if ($w > $smallWidth) {
        $small = image_resize($big, $smallWidth);
        @imagewebp($small, media_dir() . '/' . media_small($name), $quality);
        @chmod(media_dir() . '/' . media_small($name), 0644);
        if ($small !== $big) {
            imagedestroy($small);
        }
    }

    if ($big !== $src) {
        imagedestroy($big);
    }
    imagedestroy($src);

    return ['file' => $name, 'w' => $w, 'h' => $h];
}

/**
 * نقل الصور القديمة من storage/uploads لمجلد media مرة واحدة،
 * مع تحويلها WebP وتصغيرها زي الجديدة.
 */
function media_migrate(): void
{
    $marker = app_config('storage') . '/.media-ready';
    if (is_file($marker)) {
        return;
    }
    $from = app_config('uploads');
    if (!is_dir($from) || !media_prepare()) {
        @file_put_contents($marker, (string) time());
        return;
    }
    foreach ((array) glob($from . '/*.{jpg,png,webp}', GLOB_BRACE) as $path) {
        $name = basename((string) $path);
        $webp = preg_replace('/\.(jpg|png|webp)$/', '.webp', $name) ?? $name;
        if (media_has($webp)) {
            continue;
        }
        $info = @getimagesize((string) $path);
        if ($info === false) {
            continue;
        }
        $src = image_open((string) $path, (int) ($info[2] ?? 0));
        if ($src === false) {
            continue;
        }
        $big = image_resize($src, 1600);
        @imagewebp($big, media_dir() . '/' . $webp, 80);
        @chmod(media_dir() . '/' . $webp, 0644);
        if (imagesx($big) > 800) {
            $small = image_resize($big, 800);
            @imagewebp($small, media_dir() . '/' . media_small($webp), 80);
            @chmod(media_dir() . '/' . media_small($webp), 0644);
            if ($small !== $big) {
                imagedestroy($small);
            }
        }
        if ($big !== $src) {
            imagedestroy($big);
        }
        imagedestroy($src);

        // الاسم في الداتابيز يبقى WebP
        if ($webp !== $name) {
            q('UPDATE products SET image = ? WHERE image = ?', ['u:' . $webp, 'u:' . $name]);
            q('UPDATE banners  SET image = ? WHERE image = ?', ['u:' . $webp, 'u:' . $name]);
        }
    }
    @file_put_contents($marker, (string) time());
}

/** نسخة البطاقة: صورة صغيرة جنب الأصل، والأصل مابيتلمسش. */
function media_card(string $file): string
{
    return preg_replace('/\.webp$/', '-t.webp', $file) ?? $file;
}

/** بيجهز نسخ البطاقات الناقصة لصور المنتجات. بيرجع عدد اللي اتعمل. */
function media_cards_build(int $limit = 60): int
{
    if (!function_exists('imagewebp')) {
        return 0;
    }
    $made = 0;
    foreach (all("SELECT DISTINCT image FROM products WHERE image LIKE 'u:%.webp'") as $row) {
        $file = basename(substr((string) $row['image'], 2));
        $card = media_card($file);
        if (!media_has($file) || media_has($card)) {
            continue;
        }
        $src = image_open(media_dir() . '/' . $file, IMAGETYPE_WEBP);
        if ($src === false) {
            continue;
        }
        $small = image_resize($src, 420);
        // ملف مؤقت وبعدين نقل، علشان محدش يستلم نص صورة
        $tmp = media_dir() . '/' . $card . '.tmp';
        if (@imagewebp($small, $tmp, 80) && filesize($tmp) > 0) {
            @chmod($tmp, 0644);
            @rename($tmp, media_dir() . '/' . $card);
            $made++;
        } else {
            @unlink($tmp);
        }
        if ($small !== $src) {
            imagedestroy($small);
        }
        imagedestroy($src);
        if ($made >= $limit) {
            break;
        }
    }
    return $made;
}
