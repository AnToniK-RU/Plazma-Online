<?php

namespace App\Support;

final class Money
{
    /**
     * Форматирует сумму из копеек: «131 786 ₽» или «131 786,50 ₽».
     * Пробелы неразрывные, чтобы сумма не переносилась на две строки.
     */
    public static function format(?int $kopecks): string
    {
        if ($kopecks === null) {
            return '—';
        }

        $nbsp = "\u{00A0}";
        $text = number_format(intdiv($kopecks, 100), 0, '', $nbsp);
        $rest = $kopecks % 100;

        if ($rest !== 0) {
            $text .= ',' . str_pad((string) $rest, 2, '0', STR_PAD_LEFT);
        }

        return $text . $nbsp . '₽';
    }
}