<?php

namespace App\Domain\Communication\Services;

use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Validation\ValidationException;

class AnnouncementMessageFormatter
{
    public function sanitize(string $message, string $format, string $field = 'body'): string
    {
        if ($format === 'plain') {
            if (mb_strlen(trim($message)) > 10000) {
                throw ValidationException::withMessages([
                    $field => 'The message may not exceed 10,000 characters.',
                ]);
            }

            return $message;
        }

        if ($format !== 'html') {
            throw ValidationException::withMessages([
                $field => 'The selected message format is invalid.',
            ]);
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Allowed', 'p,br,strong,b,em,i,ul,ol,li,h1,h2,h3,a[href|title]');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $clean = (new HTMLPurifier($config))->purify($message);
        $text = html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\s\x{00a0}]+/u', ' ', $text) ?? '';

        if (trim($text) === '') {
            throw ValidationException::withMessages([
                $field => 'The message must contain text.',
            ]);
        }

        if (mb_strlen(trim($text)) > 10000) {
            throw ValidationException::withMessages([
                $field => 'The message may not exceed 10,000 characters.',
            ]);
        }

        return $clean;
    }

    public function toPlainText(string $message, string $format): string
    {
        if ($format === 'plain') {
            return $message;
        }

        $message = preg_replace('/<(?:br\s*\/?|\/(?:p|h[1-3]|li))>/i', "\n", $message) ?? $message;
        $text = html_entity_decode(strip_tags($message), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]+\n|\n[ \t]+/', "\n", $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return trim($text);
    }
}
