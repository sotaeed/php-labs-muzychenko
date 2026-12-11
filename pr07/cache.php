<?php
// Файловий кеш з TTL
class Cache
{
    public const TTL = 60; // с

    // HIT / MISS / OFF
    public static string $lastStatus = 'OFF';

    private static function dir(): string
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fitness_cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        return $dir;
    }

    private static function file(string $key): string
    {
        return self::dir() . DIRECTORY_SEPARATOR . md5($key) . '.json';
    }

    public static function remember(string $key, callable $compute, int $ttl = self::TTL): mixed
    {
        $file = self::file($key);

        if (is_file($file) && (time() - filemtime($file)) < $ttl) {
            $raw = @file_get_contents($file);
            if ($raw !== false) {
                self::$lastStatus = 'HIT';
                return json_decode($raw, true);
            }
        }

        $value = $compute();

        // tmp + rename
        $tmp = $file . '.' . uniqid('', true) . '.tmp';
        if (file_put_contents($tmp, json_encode($value, JSON_UNESCAPED_UNICODE)) !== false
            && !@rename($tmp, $file)) {
            @unlink($tmp);
        }

        self::$lastStatus = 'MISS';
        return $value;
    }

    public static function clear(): void
    {
        foreach (glob(self::dir() . DIRECTORY_SEPARATOR . '*.json') ?: [] as $file) {
            @unlink($file);
        }
    }
}
