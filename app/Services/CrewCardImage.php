<?php

namespace App\Services;

use GdImage;

/**
 * Draws a member's crew card as a 1080 × 1350 PNG: the 4:5 portrait size
 * that Facebook and Instagram show without cropping.
 *
 * This class only draws. Every number on the card comes from CodeBarkadaService::crewCard().
 * It uses PHP's built-in GD extension and the fonts in resources/fonts (nothing to install).
 * Everything is drawn twice as big and then shrunk, so circles and text come out smooth.
 * All x/y numbers below are in final-image pixels (0–1080 across, 0–1350 down).
 */
class CrewCardImage
{
    public const WIDTH = 1080;

    public const HEIGHT = 1350;

    /** Draw at 2× size, then shrink. */
    private const SCALE = 2;

    /** The Balangay palette, copied from section 1 of public/css/school.css. Keep them the same. */
    private const COLORS = [
        'ink' => '0b1f5e', 'sea' => '1d47b5', 'panel' => '112b78', 'panel2' => '17368f', 'line' => '2d4fae',
        'text' => 'fbf7ea', 'muted' => 'b3c2e8', 'sun' => 'f9c935', 'sail-red' => 'e0322b', 'coral' => 'ff8a6b',
        'sky' => '5ec0f2', 'good' => '5fd3a5', 'white' => 'ffffff',
    ];

    /** Badge family tones (from CodeBarkadaService::badgeFamilies) → [background, text]. */
    private const TONES = [
        'sun' => ['sun', 'ink'], 'sky' => ['sky', 'ink'], 'good' => ['good', 'ink'],
        'coral' => ['coral', 'ink'], 'red' => ['sail-red', 'white'],
    ];

    private GdImage $im;

    /** The background and header, drawn once and copied for every card (faster for bulk downloads). */
    private ?GdImage $template = null;

    /** The finished PNG file, as a string of bytes. */
    public function png(array $card): string
    {
        $w = self::WIDTH * self::SCALE;
        $h = self::HEIGHT * self::SCALE;

        if ($this->template === null) {
            $this->im = imagecreatetruecolor($w, $h);
            $this->drawBackground();
            $this->drawHeader();
            $this->template = $this->im;
        }
        $this->im = imagecreatetruecolor($w, $h);
        imagecopy($this->im, $this->template, 0, 0, 0, 0, $w, $h);

        $this->drawWho($card);
        $this->drawTyping($card['typing']);
        $this->drawCoding($card['coding']);
        $this->drawFooter($card);

        // Shrink to the final size (this smooths every edge).
        $out = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagecopyresampled($out, $this->im, 0, 0, 0, 0, self::WIDTH, self::HEIGHT, self::WIDTH * self::SCALE, self::HEIGHT * self::SCALE);

        ob_start();
        imagepng($out, null, 6);

        return (string) ob_get_clean();
    }

    /* ---------- the parts of the card, top to bottom ---------- */

    /** Royal-blue sea: brighter at the top, deep blue below, with a faint dot pattern. */
    private function drawBackground(): void
    {
        $top = $this->rgb('sea');
        $bottom = $this->rgb('ink');
        $h = self::HEIGHT * self::SCALE;
        for ($y = 0; $y < $h; $y++) {
            $t = min(1, $y / ($h * 0.7));
            $c = imagecolorallocate($this->im, ...array_map(fn ($a, $b) => (int) round($a + ($b - $a) * $t), $top, $bottom));
            imageline($this->im, 0, $y, self::WIDTH * self::SCALE, $y, $c);
        }

        for ($y = 11; $y < self::HEIGHT; $y += 22) {
            for ($x = 11; $x < self::WIDTH; $x += 22) {
                $this->circle($x, $y, 1, 'text', 0.06);
            }
        }
    }

    /** Club name, school, and the yellow–red–blue sail stripe. */
    private function drawHeader(): void
    {
        $this->text('CODEBARKADA', 70, 98, 34, 'display', 'sun');
        $this->text('PSHS Caraga Region Campus', 1010, 94, 19, 'regular', 'muted', 'right');

        $this->rect(0, 130, 360, 12, 'sun');
        $this->rect(360, 130, 360, 12, 'sail-red');
        $this->rect(720, 130, 360, 12, 'sky');
    }

    /** The coder-bot avatar, the codename and the track. */
    private function drawWho(array $card): void
    {
        $this->drawBot(540, 330, 140, $card['avatarColor']);

        // Long codenames get smaller until they fit.
        $size = 60;
        while ($size > 30 && $this->textWidth($card['codename'], $size, 'display') > 900) {
            $size -= 2;
        }
        $this->text($card['codename'], 540, 560, $size, 'display', 'text', 'center');

        $label = $card['track'].' track';
        $w = $this->textWidth($label, 22, 'bold');
        $this->rect(540 - $w / 2 - 26, 588, $w + 52, 50, 'sun', 25);
        $this->text($label, 540, 622, 22, 'bold', 'ink', 'center');
    }

    /** The typing panel: level, stage progress, best speed. */
    private function drawTyping(array $typing): void
    {
        $this->panel(70, 680, 940, 230);
        $this->text('TYPING', 110, 735, 19, 'bold', 'muted');
        $this->text('Level '.$typing['level'], 970, 742, 38, 'display', 'sun', 'right');
        $this->text("{$typing['stage']} stage · step {$typing['stageStep']} of 5", 110, 792, 22, 'regular', 'text');

        $this->rect(110, 815, 860, 18, 'panel2', 9);
        if ($typing['stagePercent'] > 0) {
            $this->rect(110, 815, max(18, 860 * $typing['stagePercent'] / 100), 18, 'sky', 9);
        }

        if ($typing['bestWpm'] !== null) {
            $this->text("Best {$typing['bestWpm']} WPM · {$typing['bestAccuracy']}% accuracy", 110, 880, 24, 'bold', 'text');
        } else {
            $this->text('No ranked typing test yet', 110, 880, 22, 'regular', 'muted');
        }
        if ($typing['title']) {
            $this->text($typing['title'], 970, 880, 19, 'regular', 'muted', 'right');
        }
    }

    /** The coding panel: rank, lessons, and the 11 islands as numbered dots. */
    private function drawCoding(array $coding): void
    {
        $this->panel(70, 940, 940, 250);
        $this->text('CODING', 110, 995, 19, 'bold', 'muted');
        $this->text($coding['rank']['name'], 970, 1002, 38, 'display', 'sun', 'right');
        $this->text("{$coding['rank']['english']} · {$coding['lessonsDone']} of {$coding['lessonsTotal']} lessons", 110, 1050, 22, 'regular', 'text');

        // The route: a line through every island, then one dot per island.
        $n = count($coding['islands']);
        $r = 22;
        $gap = $n > 1 ? (860 - 2 * $r) / ($n - 1) : 0;
        $this->rect(110 + $r, 1098, $gap * ($n - 1), 4, 'line');
        foreach ($coding['islands'] as $i => $island) {
            $x = 110 + $r + $i * $gap;
            [$fill, $num] = match ($island['state']) {
                'done' => ['sun', 'ink'],
                'current' => ['sky', 'ink'],
                default => ['line', 'muted'],
            };
            $this->circle($x, 1100, $r, $fill);
            if (! in_array($island['state'], ['done', 'current'], true)) {
                $this->circle($x, 1100, $r - 4, 'panel');   // an empty ring for islands not reached
            }
            $this->text((string) $island['number'], $x, 1107, 15, 'bold', $num, 'center');
        }

        $next = $coding['rank']['next'];
        $this->text(
            $next ? "Clear {$next['islands']} islands to become {$next['name']}" : 'Highest rank reached!',
            110, 1165, 19, 'regular', 'muted',
        );
    }

    /** Badges as colored pills, then the month and the competitions. */
    private function drawFooter(array $card): void
    {
        $count = $card['badges']['count'];
        $label = $count.' '.($count === 1 ? 'BADGE' : 'BADGES');
        $this->text($label, 70, 1262, 19, 'bold', 'muted');

        $x = 70 + $this->textWidth($label, 19, 'bold') + 20;
        foreach ($card['badges']['recent'] as $badge) {
            [$bg, $fg] = self::TONES[$badge['tone']] ?? ['panel2', 'text'];
            $w = $this->textWidth($badge['name'], 19, 'bold') + 36;
            if ($x + $w > 1010) {
                break;   // no room for more
            }
            $this->rect($x, 1228, $w, 46, $bg, 23);
            $this->text($badge['name'], $x + $w / 2, 1259, 19, 'bold', $fg, 'center');
            $x += $w + 12;
        }

        $this->rect(70, 1290, 940, 2, 'line');
        $this->text($card['month'], 70, 1328, 18, 'regular', 'muted');
        $this->text('Training for NOI.PH · ICSC · HKICO', 1010, 1328, 18, 'regular', 'muted', 'right');
    }

    /**
     * The coder-bot, the same shapes as resources/views/components/avatar.blade.php
     * (drawn on a 64 × 64 grid there, scaled up here to a circle of radius $r).
     */
    private function drawBot(float $cx, float $cy, float $r, int $hue): void
    {
        $k = $r / 32;
        $p = fn (float $x, float $y) => [$cx + ($x - 32) * $k, $cy + ($y - 32) * $k];

        // Colored circle, with a sun-yellow ring around it.
        $this->circle($cx, $cy, $r + 8, 'sun');
        $this->circle($cx, $cy, $r, $this->hsl($hue, 0.80, 0.58));

        [$x, $y] = $p(30.5, 10);
        $this->rect($x, $y, 3 * $k, 7 * $k, 'ink');                 // antenna
        $this->circle(...[...$p(32, 9), 3.5 * $k, 'ink']);
        [$x, $y] = $p(15, 17);
        $this->rect($x, $y, 34 * $k, 28 * $k, 'text', 8 * $k);      // head
        $this->circle(...[...$p(25, 29), 4 * $k, 'ink']);           // eyes
        $this->circle(...[...$p(39, 29), 4 * $k, 'ink']);
        for ($t = 0; $t <= 1; $t += 0.04) {                          // smile: a curve from (25,37) through (32,42) to (39,37)
            $sx = (1 - $t) ** 2 * 25 + 2 * (1 - $t) * $t * 32 + $t ** 2 * 39;
            $sy = (1 - $t) ** 2 * 37 + 2 * (1 - $t) * $t * 42 + $t ** 2 * 37;
            $this->circle(...[...$p($sx, $sy), 1.5 * $k, 'ink']);
        }
        [$x, $y] = $p(20, 48);
        $this->rect($x, $y, 24 * $k, 10 * $k, 'text', 4 * $k);      // shoulders
    }

    /* ---------- small drawing helpers (they take final-image pixels) ---------- */

    /** A card panel: a thin border line around the panel color. */
    private function panel(float $x, float $y, float $w, float $h): void
    {
        $this->rect($x - 2, $y - 2, $w + 4, $h + 4, 'line', 26);
        $this->rect($x, $y, $w, $h, 'panel', 24);
    }

    /** A filled rectangle, with rounded corners when $radius > 0. */
    private function rect(float $x, float $y, float $w, float $h, string|array $color, float $radius = 0): void
    {
        $c = $this->color($color);
        $s = self::SCALE;
        [$x, $y, $w, $h, $r] = [$x * $s, $y * $s, $w * $s, $h * $s, min($radius * $s, $w * $s / 2, $h * $s / 2)];

        if ($r < 1) {
            imagefilledrectangle($this->im, (int) round($x), (int) round($y), (int) round($x + $w) - 1, (int) round($y + $h) - 1, $c);

            return;
        }
        imagefilledrectangle($this->im, (int) round($x + $r), (int) round($y), (int) round($x + $w - $r), (int) round($y + $h) - 1, $c);
        imagefilledrectangle($this->im, (int) round($x), (int) round($y + $r), (int) round($x + $w) - 1, (int) round($y + $h - $r), $c);
        foreach ([[$x + $r, $y + $r], [$x + $w - $r, $y + $r], [$x + $r, $y + $h - $r], [$x + $w - $r, $y + $h - $r]] as [$ex, $ey]) {
            imagefilledellipse($this->im, (int) round($ex), (int) round($ey), (int) round(2 * $r), (int) round(2 * $r), $c);
        }
    }

    /** A filled circle; $opacity below 1 makes it see-through. */
    private function circle(float $cx, float $cy, float $r, string|array $color, float $opacity = 1): void
    {
        $s = self::SCALE;
        imagefilledellipse($this->im, (int) round($cx * $s), (int) round($cy * $s), (int) round(2 * $r * $s), (int) round(2 * $r * $s), $this->color($color, $opacity));
    }

    /** Text with its baseline at $y. $align: left (starts at $x), center or right (ends at $x). */
    private function text(string $text, float $x, float $y, float $size, string $font, string $color, string $align = 'left'): void
    {
        $text = $this->drawable($text);
        $w = $this->textWidth($text, $size, $font);
        $x = match ($align) {
            'center' => $x - $w / 2,
            'right' => $x - $w,
            default => $x,
        };
        imagettftext($this->im, $size * self::SCALE, 0, (int) round($x * self::SCALE), (int) round($y * self::SCALE), $this->color($color), $this->font($font), $text);
    }

    /** How wide a text will be, in final-image pixels. */
    private function textWidth(string $text, float $size, string $font): float
    {
        $box = imagettfbbox($size * self::SCALE, 0, $this->font($font), $this->drawable($text));

        return ($box[2] - $box[0]) / self::SCALE;
    }

    /** The fonts have no ★, so "Bagyo ★2" is drawn as "Bagyo 2". */
    private function drawable(string $text): string
    {
        return str_replace('★', '', $text);
    }

    private function font(string $name): string
    {
        return resource_path('fonts/'.match ($name) {
            'display' => 'BricolageGrotesque.ttf',
            'bold' => 'AtkinsonHyperlegible-Bold.ttf',
            default => 'AtkinsonHyperlegible-Regular.ttf',
        });
    }

    /** A GD color from a palette name (or [r, g, b]); $opacity below 1 is see-through. */
    private function color(string|array $color, float $opacity = 1): int
    {
        [$r, $g, $b] = is_array($color) ? $color : $this->rgb($color);

        return imagecolorallocatealpha($this->im, $r, $g, $b, (int) round(127 * (1 - $opacity)));
    }

    /** A palette name as [r, g, b]. */
    private function rgb(string $name): array
    {
        return array_map('hexdec', str_split(self::COLORS[$name], 2));
    }

    /** The bot color (hue, like the CSS hsl(hue, 80%, 58%)) as [r, g, b]. */
    private function hsl(int $hue, float $s, float $l): array
    {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($hue / 60, 2) - 1));
        $m = $l - $c / 2;
        [$r, $g, $b] = match (intdiv($hue % 360, 60)) {
            0 => [$c, $x, 0], 1 => [$x, $c, 0], 2 => [0, $c, $x],
            3 => [0, $x, $c], 4 => [$x, 0, $c], default => [$c, 0, $x],
        };

        return array_map(fn ($v) => (int) round(($v + $m) * 255), [$r, $g, $b]);
    }
}
