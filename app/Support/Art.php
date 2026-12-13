<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Support/Art.php
 * AI Contribution: 55% AI-Assisted | 45% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the helper that maps style categories to images.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the brand assets: the real style photos and the category-to-
 *     photo mapping. I also reviewed, tested and debugged this file by hand before each
 *     commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Support;

/**
 * Illustrated photo placeholders from the prototype.
 *
 * Each style key maps to an SVG figure (#sym-long, #sym-corn, …) plus CSS custom
 * properties for hair, skin, clothing and background. Used wherever a real photo
 * has not been uploaded yet (stylist covers, services, portfolio placeholders).
 */
final class Art
{
    /** Ported from `T` in prototype/index.html. */
    public const STYLES = [
        'knotless' => ['art' => 'long', 'hair' => '#241712', 'skin' => '#7B4B33', 'top' => '#C4533E', 'sw' => 10, 'bg' => ['#EFDFCB', '#D8B697']],
        'boho' => ['art' => 'boho', 'hair' => '#2b1a14', 'skin' => '#A06A47', 'top' => '#5A3F31', 'sw' => 9, 'bg' => ['#F4E4D3', '#E6BFA3']],
        'box' => ['art' => 'long', 'hair' => '#1f1511', 'skin' => '#5E3724', 'top' => '#8E6B4B', 'sw' => 13, 'bg' => ['#EAD8C4', '#CBA37E']],
        'fulani' => ['art' => 'corn', 'hair' => '#1d130f', 'skin' => '#6E4129', 'top' => '#A8743C', 'sw' => 10, 'bead' => '#C99A52', 'bg' => ['#E9D3B8', '#C79A6D']],
        'stitch' => ['art' => 'corn', 'hair' => '#1c120e', 'skin' => '#95623F', 'top' => '#5E6B49', 'sw' => 10, 'bg' => ['#E6E3D3', '#BEC3A3']],
        'feedin' => ['art' => 'corn', 'hair' => '#26170f', 'skin' => '#8A5A3C', 'top' => '#2A1C15', 'sw' => 10, 'bg' => ['#F0E0CF', '#D9B08D']],
        'passion' => ['art' => 'twist', 'hair' => '#3a2418', 'skin' => '#7B4B33', 'top' => '#C4533E', 'sw' => 9, 'bg' => ['#F2DDC9', '#DAA98A']],
        'faux' => ['art' => 'twist', 'hair' => '#2a1a12', 'skin' => '#8A5A3C', 'top' => '#5A3F31', 'sw' => 11, 'bg' => ['#EDDCCB', '#C9A484']],
        'locs' => ['art' => 'twist', 'hair' => '#1f1511', 'skin' => '#6E4129', 'top' => '#A8743C', 'sw' => 10, 'bg' => ['#E8D5BE', '#C9A27C']],
        'silk' => ['art' => 'bun', 'hair' => '#2a1913', 'skin' => '#A06A47', 'top' => '#2A1C15', 'sw' => 10, 'bg' => ['#F3E2D6', '#DDB59F']],
        'wash' => ['art' => 'boho', 'hair' => '#2b1a14', 'skin' => '#7B4B33', 'top' => '#5E6B49', 'sw' => 9, 'bg' => ['#E6E3D3', '#BEC3A3']],
        'goddess' => ['art' => 'bun', 'hair' => '#2a1913', 'skin' => '#8A5A3C', 'top' => '#2A1C15', 'sw' => 10, 'bg' => ['#F3E2D6', '#DDB59F']],
        'bridal' => ['art' => 'bun', 'hair' => '#241712', 'skin' => '#95623F', 'top' => '#C4533E', 'sw' => 10, 'bg' => ['#F7E8DC', '#E5BBA2']],
    ];

    /**
     * Real photo per style key, in public/images/styles. When a key has a photo,
     * <x-art> shows it instead of the illustrated figure.
     */
    public const PHOTOS = [
        'knotless' => 'braids', 'boho' => 'braids', 'box' => 'braids',
        'fulani' => 'cornrows', 'stitch' => 'cornrows', 'feedin' => 'cornrows',
        'passion' => 'braids', 'faux' => 'braids',
        'locs' => 'locs',
        'silk' => 'natural', 'wash' => 'natural',
        'goddess' => 'updo', 'bridal' => 'updo',
    ];

    /** Representative style per service category (prototype CAT_REP). */
    public const CATEGORY_STYLE = [
        'Braids' => 'knotless',
        'Cornrows' => 'fulani',
        'Twists & Locs' => 'locs',
        'Natural Hair' => 'silk',
        'Updos & Styled' => 'goddess',
    ];

    /** Avatar background colours (prototype AVBG). */
    public const AVATAR_COLOURS = ['#F6D9C9', '#E9D3B8', '#D9DFC6', '#F3E2D6', '#F0DCCB', '#E6C9B8', '#DDE3D0'];

    private const SKINS = ['#7B4B33', '#A06A47', '#6E4129', '#8A5A3C'];

    public static function has(string $key): bool
    {
        return isset(self::STYLES[$key]);
    }

    public static function forCategory(string $category): string
    {
        return self::CATEGORY_STYLE[$category] ?? 'knotless';
    }

    /**
     * Public URL of the real photo for a style key, or null if it has none.
     * With a $seed (portfolio grids), tiles step through the whole photo set starting
     * from the style's own photo, so a grid does not repeat one picture.
     */
    public static function photo(string $key, ?int $seed = null): ?string
    {
        $name = self::PHOTOS[$key] ?? null;
        if (! $name) {
            return null;
        }

        if ($seed !== null) {
            $names = self::photoNames();
            $name = $names[(array_search($name, $names, true) + $seed) % count($names)];
        }

        return asset("images/styles/{$name}.jpg");
    }

    /** Second time round the photo set, a grid tile shows the photo mirrored. */
    public static function photoMirrored(?int $seed): bool
    {
        return $seed !== null && intdiv($seed, count(self::photoNames())) % 2 === 1;
    }

    /** @return list<string> */
    private static function photoNames(): array
    {
        return array_values(array_unique(self::PHOTOS));
    }

    /** SVG symbol href, e.g. "#sym-long". */
    public static function symbol(string $key): string
    {
        return '#sym-'.(self::STYLES[$key] ?? self::STYLES['knotless'])['art'];
    }

    /**
     * Inline style for the `.art` container (prototype `tpl()`).
     * Variant 0 = default background, 1 = light, 2 = dark. $seed varies skin tone for portfolio grids.
     */
    public static function style(string $key, int $variant = 0, ?int $seed = null): string
    {
        $t = self::STYLES[$key] ?? self::STYLES['knotless'];
        $bg = match ($variant % 3) {
            1 => ['#F7E8DC', '#E5BBA2'],
            2 => ['#3B2A21', '#7A5C49'],
            default => $t['bg'],
        };
        $top = match ($variant % 3) {
            1 => '#2A1C15',
            2 => '#C4533E',
            default => $t['top'],
        };
        $skin = $seed === null ? $t['skin'] : self::SKINS[$seed % count(self::SKINS)];

        return sprintf(
            '--hair:%s;--skin:%s;--top:%s;--sw:%dpx;--bead:%s;background:linear-gradient(160deg,%s,%s)',
            $t['hair'], $skin, $top, $t['sw'], $t['bead'] ?? 'none', $bg[0], $bg[1]
        );
    }
}
