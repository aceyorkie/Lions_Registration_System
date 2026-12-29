<?php

namespace App\Support;

use Illuminate\Mail\Message;

class EmailMedia
{
    /**
     * Determine whether email images should use external public URLs instead of CID embedding.
     */
    public static function usesPublicUrls(?string $mailer = null): bool
    {
        $activeMailer = $mailer ?? (string) config('mail.default');

        if ($activeMailer !== 'brevo') {
            return false;
        }

        return self::isPubliclyReachableUrl(self::publicBaseUrl());
    }

    /**
     * Resolve the public application base URL, always preferring PUBLIC_DOMAIN over the portal host.
     */
    public static function publicBaseUrl(): string
    {
        $appUrl = trim((string) config('app.url', 'http://localhost'));
        $parsed = parse_url($appUrl);

        $scheme = is_array($parsed) && ! empty($parsed['scheme']) ? (string) $parsed['scheme'] : 'http';
        $appHost = is_array($parsed) && ! empty($parsed['host']) ? (string) $parsed['host'] : 'localhost';
        $port = is_array($parsed) && isset($parsed['port']) ? (int) $parsed['port'] : null;
        $path = is_array($parsed) && isset($parsed['path']) ? rtrim((string) $parsed['path'], '/') : '';

        $publicDomain = trim((string) config('portal.public_domain', ''));
        $host = $appHost;

        if ($publicDomain !== '') {
            if (str_contains($publicDomain, '://')) {
                $parsedPublic = parse_url($publicDomain);
                if (is_array($parsedPublic) && ! empty($parsedPublic['host'])) {
                    $host = (string) $parsedPublic['host'];
                    if (! empty($parsedPublic['scheme'])) {
                        $scheme = (string) $parsedPublic['scheme'];
                    }
                    $port = isset($parsedPublic['port']) ? (int) $parsedPublic['port'] : null;
                }
            } else {
                $host = $publicDomain;
            }
        }

        $portSuffix = '';
        if ($port !== null && ! str_contains($host, ':') && ! in_array([$scheme, $port], [['http', 80], ['https', 443]], true)) {
            $portSuffix = ':'.$port;
        }

        return $scheme.'://'.$host.$portSuffix.$path;
    }

    /**
     * Build an absolute public asset URL that never leaks the Staff Portal subdomain.
     */
    public static function publicAssetUrl(string $path): string
    {
        return rtrim(self::publicBaseUrl(), '/').'/'.ltrim($path, '/');
    }

    /**
     * Resolve the image src for the email header logo.
     */
    public static function logoSrc(?Message $message = null): string
    {
        $configuredLogoUrl = trim((string) config('mail.logo_url', ''));
        if ($configuredLogoUrl !== '' && self::isPubliclyReachableUrl($configuredLogoUrl)) {
            return $configuredLogoUrl;
        }

        if (self::usesPublicUrls()) {
            return self::publicAssetUrl('images/lions-logo.png');
        }

        $logoPath = public_path('images/lions-logo.png');
        if ($message !== null && is_file($logoPath)) {
            return $message->embed($logoPath);
        }

        return self::publicAssetUrl('images/lions-logo.png');
    }

    /**
     * Resolve the image src for a participant's confirmation QR code.
     */
    public static function qrSrc(
        ?Message $message,
        ?string $qrPngBinary,
        ?string $qrPublicUrl,
        string $reference,
        ?string $fallbackDataUri = null,
    ): string {
        if (self::usesPublicUrls() && ! empty($qrPublicUrl) && self::isPubliclyReachableUrl($qrPublicUrl)) {
            return $qrPublicUrl;
        }

        if ($message !== null && ! empty($qrPngBinary)) {
            return $message->embedData($qrPngBinary, $reference.'-qr-inline.png', 'image/png');
        }

        return (string) ($fallbackDataUri ?? '');
    }

    /**
     * Determine whether a URL points to a host reachable by external email image proxies.
     */
    public static function isPubliclyReachableUrl(string $url): bool
    {
        $parsed = parse_url(trim($url));
        if (! is_array($parsed)) {
            return false;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower(trim((string) ($parsed['host'] ?? ''), '.[]'));
        if ($host === '' || $host === 'localhost' || $host === '::1') {
            return false;
        }

        foreach (['.localhost', '.local', '.test', '.invalid', '.example', '.internal', '.lan', '.home.arpa'] as $localSuffix) {
            if (str_ends_with($host, $localSuffix)) {
                return false;
            }
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return str_contains($host, '.');
    }
}
