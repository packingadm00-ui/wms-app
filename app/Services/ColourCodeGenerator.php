<?php

namespace App\Services;

class ColourCodeGenerator
{
    protected const DICTIONARY = [
        'BLACK' => 'BLK',
        'WHITE' => 'WHT',
        'RICH' => 'RIH',
        'GOLD' => 'GLD',
        'SILVER' => 'SLV',
        'GREY' => 'GRY',
        'GRAY' => 'GRY',
        'NAVY' => 'NVY',
        'BLUE' => 'BLU',
        'RED' => 'RED',
        'GREEN' => 'GRN',
        'YELLOW' => 'YLW',
        'ORANGE' => 'ORG',
        'PINK' => 'PNK',
        'PURPLE' => 'PUR',
        'BROWN' => 'BRN',
        'BEIGE' => 'BGE',
        'CREAM' => 'CRM',
        'RICH GOLD' => 'RIHGLD',
        'DARK' => 'DRK',
        'LIGHT' => 'LGT',
        'METALLIC' => 'MTL',
        'MATTE' => 'MTT',
        'GLOSSY' => 'GLS',
        'NEON' => 'NEN',
        'OLIVE' => 'OLV',
        'MAROON' => 'MRN',
        'CHARCOAL' => 'CHR',
        'CORAL' => 'CRL',
    ];

    public static function normalizeName(?string $colourName): string
    {
        $name = strtoupper(trim((string) $colourName));

        $name = preg_replace('/\s*\/\s*/', '/', $name);
        $name = preg_replace('/\s+/', ' ', $name);

        return $name;
    }

    public static function generate(?string $colourName): string
    {
        $name = self::normalizeName($colourName);

        if ($name === '') {
            return '';
        }

        $parts = explode('/', $name);
        $code = '';

        foreach ($parts as $part) {
            $part = trim($part);

            if (isset(self::DICTIONARY[$part])) {
                $code .= self::DICTIONARY[$part];
                continue;
            }

            $words = preg_split('/\s+/', $part);

            foreach ($words as $word) {
                if (isset(self::DICTIONARY[$word])) {
                    $code .= self::DICTIONARY[$word];
                } else {
                    $word = preg_replace('/[^A-Z0-9]/', '', $word);
                    $code .= substr($word, 0, 3);
                }
            }
        }

        return $code;
    }
}
