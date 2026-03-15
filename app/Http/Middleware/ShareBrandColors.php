<?php

namespace App\Http\Middleware;

use App\Models\Business;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareBrandColors
{
    private const DEFAULTS = [
        'primary'      => '#C05218',
        'primaryHover' => '#A24415',
        'primaryLight' => '#D97040',
        'primaryRgb'   => '192, 82, 24',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $business = auth()->check()
            ? Business::with('brandColor')->where('user_id', auth()->id())->first()
            : Business::with('brandColor')->first();

        $bc = $business?->brandColor;

        if ($bc?->primary_color) {
            $brandColors = [
                'primary'      => $bc->primary_color,
                'primaryHover' => $bc->secondary_color ?? self::DEFAULTS['primaryHover'],
                'primaryLight' => $bc->accent_color ?? self::DEFAULTS['primaryLight'],
                'primaryRgb'   => self::hexToRgb($bc->primary_color),
            ];
        } else {
            $brandColors = self::DEFAULTS;
        }

        View::share('brandColors', $brandColors);

        return $next($request);
    }

    private static function hexToRgb(string $hex): string
    {
        $hex = ltrim($hex, '#');

        return implode(', ', [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ]);
    }
}
