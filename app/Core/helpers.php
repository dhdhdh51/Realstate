<?php

declare(strict_types=1);

use App\Core\Env;
use App\Core\Session;
use App\Core\Auth;
use App\Models\Setting;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        $base = rtrim((string) Env::get('APP_URL', ''), '/');
        // Honour subdirectory deployments
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($base === '' && $scriptDir !== '' && $scriptDir !== '/') {
            $base = $scriptDir;
        }
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('uploaded')) {
    function uploaded(?string $path, ?string $fallback = null): string
    {
        if (!$path) {
            return $fallback ? url($fallback) : '';
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }
        return url('uploads/' . ltrim($path, '/'));
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Session::csrfToken();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('method_field')) {
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $old = Session::get('_old', []);
        return $old[$key] ?? $default;
    }
}

if (!function_exists('error')) {
    function error(string $key): ?string
    {
        $errors = Session::get('_errors', []);
        return $errors[$key] ?? null;
    }
}

if (!function_exists('has_error')) {
    function has_error(string $key): bool
    {
        return error($key) !== null;
    }
}

if (!function_exists('clear_old')) {
    function clear_old(): void
    {
        Session::forget('_old');
        Session::forget('_errors');
    }
}

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (!function_exists('auth')) {
    function auth(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('can')) {
    function can(string $permission): bool
    {
        return Auth::can($permission);
    }
}

if (!function_exists('now')) {
    function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}

if (!function_exists('today')) {
    function today(): string
    {
        return date('Y-m-d');
    }
}

if (!function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        $symbol = (string) setting('currency_symbol', '₹');
        return $symbol . ' ' . number_format((float) $amount, 2);
    }
}

if (!function_exists('fmt_date')) {
    function fmt_date(?string $date, string $format = 'd M Y'): string
    {
        if (!$date) {
            return '-';
        }
        $ts = strtotime($date);
        return $ts ? date($format, $ts) : '-';
    }
}

if (!function_exists('fmt_datetime')) {
    function fmt_datetime(?string $date): string
    {
        return fmt_date($date, 'd M Y, h:i A');
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));
        $a = mb_substr($parts[0] ?? '', 0, 1);
        $b = mb_substr($parts[count($parts) - 1] ?? '', 0, 1);
        return strtoupper($a . $b);
    }
}

if (!function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $map = [
            'Present' => 'success', 'Active' => 'success', 'Won' => 'success', 'Paid' => 'success',
            'Approved' => 'success', 'Completed' => 'success', 'Confirmed' => 'success', 'Available' => 'success',
            'Late' => 'warning', 'Half Day' => 'warning', 'Pending' => 'warning', 'Follow Up' => 'warning',
            'Probation' => 'warning', 'Notice Period' => 'warning', 'Hold' => 'warning', 'Pending Approval' => 'warning',
            'Negotiation' => 'warning', 'Scheduled' => 'info', 'New' => 'info', 'Contacted' => 'info',
            'Interested' => 'info', 'Site Visit Scheduled' => 'info', 'Overtime' => 'info', 'Booking' => 'info',
            'Absent' => 'danger', 'Lost' => 'danger', 'Terminated' => 'danger', 'Cancelled' => 'danger',
            'Resigned' => 'danger', 'Early Checkout' => 'danger', 'Rejected' => 'danger', 'Sold' => 'danger',
            'Leave' => 'secondary', 'Weekly Off' => 'secondary', 'Holiday' => 'secondary',
        ];
        $type = $map[$status] ?? 'secondary';
        return '<span class="badge badge-soft badge-' . $type . '">' . e($status) . '</span>';
    }
}

if (!function_exists('redirect')) {
    function redirect(string $to): never
    {
        \App\Core\Response::redirect($to);
    }
}

if (!function_exists('abort')) {
    function abort(int $code, string $message = ''): never
    {
        \App\Core\Response::abort($code, $message);
    }
}

if (!function_exists('str_money_words')) {
    function str_money_words(float $number): string
    {
        $number = round($number, 2);
        $whole = (int) floor($number);
        $fraction = (int) round(($number - $whole) * 100);

        $words = numToWordsIndian($whole);
        $result = ucwords($words) . ' Rupees';
        if ($fraction > 0) {
            $result .= ' and ' . ucwords(numToWordsIndian($fraction)) . ' Paise';
        }
        return $result . ' Only';
    }
}

if (!function_exists('numToWordsIndian')) {
    function numToWordsIndian(int $num): string
    {
        if ($num === 0) {
            return 'zero';
        }
        $ones = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine',
            'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen',
            'seventeen', 'eighteen', 'nineteen'];
        $tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

        $twoDigits = function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }
            return trim($tens[intdiv($n, 10)] . ' ' . $ones[$n % 10]);
        };

        $words = '';
        $crore = intdiv($num, 10000000);
        $num %= 10000000;
        $lakh = intdiv($num, 100000);
        $num %= 100000;
        $thousand = intdiv($num, 1000);
        $num %= 1000;
        $hundred = intdiv($num, 100);
        $rest = $num % 100;

        if ($crore) {
            $words .= numToWordsIndian($crore) . ' crore ';
        }
        if ($lakh) {
            $words .= $twoDigits($lakh) . ' lakh ';
        }
        if ($thousand) {
            $words .= $twoDigits($thousand) . ' thousand ';
        }
        if ($hundred) {
            $words .= $ones[$hundred] . ' hundred ';
        }
        if ($rest) {
            $words .= $twoDigits($rest);
        }
        return trim($words);
    }
}
