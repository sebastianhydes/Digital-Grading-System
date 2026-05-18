<?php
/**
 * Extra helper functions not in config/functions.php.
 * These are UI / display utilities.
 */

/**
 * Render a stat card widget.
 */
function statCard(string $label, string|int $value, string $icon, string $color = 'primary', string $sub = ''): string {
    return <<<HTML
<div class="stat-card">
  <div class="stat-icon bg-{$color} bg-opacity-10">
    <i class="bi {$icon} text-{$color}"></i>
  </div>
  <div class="stat-val">{$value}</div>
  <div class="stat-label">{$label}</div>
  {$sub}
</div>
HTML;
}

/**
 * Render a simple bar (0–100 range) as inline HTML.
 */
function progressBar(float $pct, string $color = 'primary'): string {
    $w = min(100, max(0, round($pct)));
    return <<<HTML
<div style="width:80px;height:6px;background:#f0f0f0;border-radius:3px;overflow:hidden;display:inline-block;vertical-align:middle">
  <div style="width:{$w}%;height:100%;background:var(--bs-{$color});border-radius:3px"></div>
</div>
HTML;
}

/**
 * Paginate an array and return the slice for the current page.
 * Sets $totalPages by reference.
 */
function paginate(array $items, int $perPage, int $page, int &$totalPages): array {
    $total      = count($items);
    $totalPages = (int)ceil($total / $perPage);
    $page       = max(1, min($page, $totalPages ?: 1));
    return array_slice($items, ($page - 1) * $perPage, $perPage);
}

/**
 * Render Bootstrap pagination links.
 */
function paginationLinks(int $current, int $total, string $baseUrl): string {
    if ($total <= 1) return '';
    $out = '<nav><ul class="pagination pagination-sm mb-0">';
    for ($i = 1; $i <= $total; $i++) {
        $active = ($i === $current) ? ' active' : '';
        $out .= "<li class=\"page-item{$active}\"><a class=\"page-link\" href=\"{$baseUrl}&page={$i}\">{$i}</a></li>";
    }
    $out .= '</ul></nav>';
    return $out;
}

/**
 * Format a score as coloured text.
 */
function scoreColour(float $score): string {
    $color = match(true) {
        $score >= 80 => 'success',
        $score >= 70 => 'primary',
        $score >= 60 => 'warning',
        $score >= 50 => 'secondary',
        default      => 'danger',
    };
    return "<span class=\"text-{$color} fw-semibold\">{$score}</span>";
}

/**
 * Return GPA colour class.
 */
function gpaColor(float $gpa): string {
    return match(true) {
        $gpa >= 3.5 => 'success',
        $gpa >= 2.5 => 'primary',
        $gpa >= 1.5 => 'warning',
        default     => 'danger',
    };
}

/**
 * Truncate a string to $len chars with ellipsis.
 */
function truncate(string $str, int $len = 40): string {
    return mb_strlen($str) > $len ? mb_substr($str, 0, $len) . '…' : $str;
}
