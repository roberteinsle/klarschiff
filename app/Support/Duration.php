<?php

namespace App\Support;

/**
 * Minutes as people say them: "45 Min.", "1 Std.", "1 Std. 30 Min.".
 */
class Duration
{
    public static function format(?int $minutes): ?string
    {
        if ($minutes === null || $minutes <= 0) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours === 0 => __(':m Min.', ['m' => $rest]),
            $rest === 0 => __(':h Std.', ['h' => $hours]),
            default => __(':h Std. :m Min.', ['h' => $hours, 'm' => $rest]),
        };
    }
}
