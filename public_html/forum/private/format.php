<?php
/*
 * Turning what members type into safe HTML.
 * Posts are plain text: no HTML is allowed. Blank lines start new paragraphs,
 * single line breaks are kept, and web links become clickable.
 */
declare(strict_types=1);

/** Escape text for HTML. Use on everything a member typed. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function kf_format_body(string $text): string
{
    $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
    if ($text === '') {
        return '';
    }
    $paragraphs = preg_split('/\n{2,}/', $text) ?: [$text];
    $html = '';
    foreach ($paragraphs as $paragraph) {
        $lines = array_map('kf_linkify', explode("\n", trim($paragraph)));
        $html .= '<p>' . implode("<br>\n", $lines) . "</p>\n";
    }
    return $html;
}

/** Escapes one line of text and turns http(s) links in it into clickable links. */
function kf_linkify(string $line): string
{
    $parts = preg_split('~(https?://[^\s<>"]+)~iu', $line, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$line];
    $out = '';
    foreach ($parts as $i => $part) {
        if ($i % 2 === 0) {
            $out .= e($part);
            continue;
        }
        // Leave trailing punctuation outside the link: "see https://example.com." keeps the dot as text.
        $trail = '';
        if (preg_match('~[.,;:!?)\]\'"]+$~u', $part, $m)) {
            $trail = $m[0];
            $part = mb_substr($part, 0, mb_strlen($part) - mb_strlen($trail));
        }
        $label = mb_strlen($part) > 60 ? mb_substr($part, 0, 57) . '…' : $part;
        $out .= '<a href="' . e($part) . '" target="_blank" rel="nofollow noopener noreferrer ugc">' . e($label) . '</a>' . e($trail);
    }
    return $out;
}

/** A short one-line preview of a post. */
function kf_excerpt(string $text, int $length = 140): string
{
    $flat = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if (mb_strlen($flat) <= $length) {
        return $flat;
    }
    return rtrim(mb_substr($flat, 0, $length - 1)) . '…';
}

/** Up to two initials for the round name badge. */
function kf_initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name)) ?: [];
    $initials = '';
    foreach ($words as $word) {
        if ($word === '') {
            continue;
        }
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        if (mb_strlen($initials) >= 2) {
            break;
        }
    }
    return $initials !== '' ? $initials : '?';
}

function kf_plural(int $count, string $one, ?string $many = null): string
{
    return number_format($count) . ' ' . ($count === 1 ? $one : ($many ?? $one . 's'));
}
