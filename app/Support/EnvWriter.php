<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;

/** Updates selected keys in the .env file (used for SMTP settings so secrets never touch the database). */
class EnvWriter
{
    public static function set(array $values): void
    {
        $path = base_path('.env');
        if (! is_writable($path)) {
            throw new ServiceException('The .env file is not writable by the web server.', 500);
        }

        $content = file_get_contents($path);

        foreach ($values as $key => $value) {
            $value = preg_replace('/[\r\n]+/', ' ', (string) $value);
            $line = $key.'="'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';

            if (preg_match('/^'.preg_quote($key, '/').'=.*$/m', $content)) {
                $content = preg_replace_callback('/^'.preg_quote($key, '/').'=.*$/m', fn () => $line, $content);
            } else {
                $content = rtrim($content)."\n".$line."\n";
            }
        }

        file_put_contents($path, $content, LOCK_EX);
        Artisan::call('config:clear');
    }
}
