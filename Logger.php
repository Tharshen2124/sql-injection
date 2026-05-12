<?php

/**
 * Structured Logger implementing the Wide Events pattern.
 * Emits single, context-rich JSON events per request.
 */
class Logger
{
    private static ?Logger $instance = null;
    private array $baseContext;
    private array $requestContext;

    private function __construct()
    {
        $this->baseContext = [
            'service' => 'monimac',
            'version' => getenv('APP_VERSION') ?: 'unknown',
            'commit' => getenv('GIT_COMMIT') ?: 'unknown',
            'environment' => getenv('APP_ENV') ?: 'development',
            'region' => getenv('REGION') ?: 'unknown',
            'hostname' => gethostname(),
        ];

        $this->requestContext = [
            'request_id' => $this->generateRequestId(),
            'timestamp' => date('c'),
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            'uri' => $_SERVER['REQUEST_URI'] ?? '/',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? null,
            'referrer' => $_SERVER['HTTP_REFERER'] ?? null,
        ];
    }

    public static function getInstance(): Logger
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Log a wide event with full context.
     * All normal operations should use this at 'info' level.
     */
    public function log(string $event, array $context = []): void
    {
        $logEntry = array_merge(
            $this->baseContext,
            $this->requestContext,
            [
                'level' => 'info',
                'event' => $event,
                'duration_ms' => $this->getElapsedMs(),
            ],
            $context
        );

        $this->emit($logEntry);
    }

    /**
     * Log an error with full context.
     * Use only for unexpected failures needing attention.
     */
    public function error(string $event, \Throwable $error, array $context = []): void
    {
        $logEntry = array_merge(
            $this->baseContext,
            $this->requestContext,
            [
                'level' => 'error',
                'event' => $event,
                'duration_ms' => $this->getElapsedMs(),
                'error' => [
                    'message' => $error->getMessage(),
                    'class' => get_class($error),
                    'code' => $error->getCode(),
                    'file' => $error->getFile(),
                    'line' => $error->getLine(),
                    'trace' => $this->sanitizeTrace($error->getTrace()),
                ],
            ],
            $context
        );

        $this->emit($logEntry);
    }

    /**
     * Enrich the request context with business fields.
     * Call this early to add high-cardinality dimensions.
     */
    public function enrich(array $fields): void
    {
        $this->requestContext = array_merge($this->requestContext, $fields);
    }

    /**
     * Finalize and emit the request log.
     * Call this in a finally block to ensure it fires.
     */
    public function finalize(int $httpStatus = 200, array $finalContext = []): void
    {
        $logEntry = array_merge(
            $this->baseContext,
            $this->requestContext,
            [
                'level' => 'info',
                'event' => 'request_complete',
                'http_status' => $httpStatus,
                'duration_ms' => $this->getElapsedMs(),
            ],
            $finalContext
        );

        $this->emit($logEntry);
    }

    private function emit(array $logEntry): void
    {
        // Output to stderr for production logging systems
        // Use JSON format for structured parsing
        $json = json_encode($logEntry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        error_log($json);
    }

    private function generateRequestId(): string
    {
        return bin2hex(random_bytes(8));
    }

    private function getElapsedMs(): float
    {
        if (defined('REQUEST_START_TIME')) {
            return round((microtime(true) - REQUEST_START_TIME) * 1000, 3);
        }
        return 0.0;
    }

    private function sanitizeTrace(array $trace): array
    {
        // Redact potential PII from stack traces
        $sanitized = [];
        foreach (array_slice($trace, 0, 10) as $frame) {
            $sanitized[] = [
                'file' => $frame['file'] ?? 'unknown',
                'line' => $frame['line'] ?? 0,
                'function' => $frame['function'] ?? 'unknown',
            ];
        }
        return $sanitized;
    }
}

/**
 * Helper function for quick logging access
 */
function logger(): Logger
{
    return Logger::getInstance();
}
