<?php

namespace App\Support;

use InvalidArgumentException;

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

    /**
     * Разбирает рубли из поля формы («2038», «2038,5», «2038.50») в копейки.
     * Без float: целая и дробная части обрабатываются как строки.
     * Пустое значение даёт null.
     */
    public static function parse(?string $value): ?int
    {
        $value = $value === null ? '' : trim($value);

        if ($value === '') {
            return null;
        }

        if (! preg_match('/^(\d+)(?:[.,](\d{1,2}))?$/', $value, $m)) {
            throw new InvalidArgumentException("Некорректная сумма: {$value}");
        }

        return ((int) $m[1]) * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    /**
     * Значение для поля формы: «2038» или «2038,50».
     */
    public static function toInput(?int $kopecks): string
    {
        if ($kopecks === null) {
            return '';
        }

        $text = (string) intdiv($kopecks, 100);
        $rest = $kopecks % 100;

        return $rest === 0
            ? $text
            : $text . ',' . str_pad((string) $rest, 2, '0', STR_PAD_LEFT);
    }
}