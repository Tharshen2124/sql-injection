<?php

// Logging helper functions

/**
 * Check if the current URL matches the given value.
 * Safe wrapper around REQUEST_URI comparison.
 */
function urlIs(string $value): bool
{
    return ($_SERVER['REQUEST_URI'] ?? '/') === $value;
}

/**
 * DEPRECATED: This function is kept for backward compatibility
 * but should not be used in production. Use structured logging instead.
 *
 * To dump a value during development, log it:
 *   logger()->log('debug_data', ['data' => $value]);
 *
 * @deprecated Use logger()->log() or logger()->error() for structured output
 */
function dd($value): void
{
    // Log the debug attempt as a warning
    logger()->log('deprecated_dd_called', [
        'file' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0]['file'] ?? 'unknown',
        'line' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0]['line'] ?? 0,
    ]);

    // Still provide the dump for now, but wrap in proper response headers
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');

    echo "<pre>";
    var_dump($value);
    echo "</pre>";

    logger()->finalize(500, ['deprecated_function' => 'dd']);
    die();
}
