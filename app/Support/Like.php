<?php

/*
 * Shared helper (all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

namespace App\Support;

/**
 * Search terms for SQL LIKE. Without escaping, a search for "%" or "_"
 * would match every row, so those characters are matched literally.
 */
class Like
{
    public static function contains(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($term)).'%';
    }
}
