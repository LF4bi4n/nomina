<?php
// ========================================================
// SISTEMA DE NÓMINAS Y GESTIÓN DE PERSONAL
// Archivo: services/ResilienceHelper.php
// Mecanismo reutilizable de Resiliencia (Timeout, Retry, Fallback)
// ========================================================

class ResilienceHelper
{
    /**
     * Ejecuta una operación con:
     * 1. Timeout máximo configurable (ms)
     * 2. Reintentos automáticos (Retry) ante fallos
     * 3. Servicio alterno (Fallback) si todos los intentos fallan
     *
     * @param callable $primaryFn  Recibe (int $attempt, int $timeoutMs)
     * @param callable|null $fallbackFn Recibe (string $lastError, array $trace)
     * @param array $options ['timeoutMs' => 2500, 'maxRetries' => 2, 'retryDelayMs' => 150, 'primaryName' => 'PrimaryService', 'fallbackName' => 'FallbackService']
     * @return array
     */
    public static function execute(callable $primaryFn, ?callable $fallbackFn = null, array $options = []): array
    {
        $timeoutMs    = max(100, (int)($options['timeoutMs'] ?? 2500));
        $maxRetries   = max(0, (int)($options['maxRetries'] ?? 2));
        $retryDelayMs = max(0, (int)($options['retryDelayMs'] ?? 150));
        $primaryName  = (string)($options['primaryName'] ?? 'PrimaryService');
        $fallbackName = (string)($options['fallbackName'] ?? 'FallbackService');

        $totalStartNs = hrtime(true);
        $trace = [];
        $lastError = 'Error desconocido';
        $attempts = 0;
        $maxAttempts = 1 + $maxRetries;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $attempts = $attempt;
            $attemptStartNs = hrtime(true);

            try {
                $result = $primaryFn($attempt, $timeoutMs);
                $elapsedMs = round((hrtime(true) - $attemptStartNs) / 1e6, 2);

                if ($elapsedMs > $timeoutMs) {
                    throw new RuntimeException("Timeout excedido ({$elapsedMs}ms > {$timeoutMs}ms)");
                }

                $trace[] = [
                    'attempt'   => $attempt,
                    'service'   => $primaryName,
                    'outcome'   => 'SUCCESS',
                    'latencyMs' => $elapsedMs,
                    'error'     => null,
                ];

                $totalLatencyMs = round((hrtime(true) - $totalStartNs) / 1e6, 2);

                return [
                    'ok'             => true,
                    'data'           => $result,
                    'provider'       => $primaryName,
                    'fallbackUsed'   => false,
                    'attempts'       => $attempts,
                    'maxRetries'     => $maxRetries,
                    'timeoutMs'      => $timeoutMs,
                    'totalLatencyMs' => $totalLatencyMs,
                    'trace'          => $trace,
                ];
            } catch (Throwable $e) {
                $elapsedMs = round((hrtime(true) - $attemptStartNs) / 1e6, 2);
                $lastError = $e->getMessage();

                $trace[] = [
                    'attempt'   => $attempt,
                    'service'   => $primaryName,
                    'outcome'   => 'FAILED',
                    'latencyMs' => $elapsedMs,
                    'error'     => $lastError,
                ];

                if ($attempt < $maxAttempts && $retryDelayMs > 0) {
                    usleep($retryDelayMs * 1000);
                }
            }
        }

        // Todos los intentos fallaron -> ejecutar Fallback si existe
        if ($fallbackFn !== null) {
            $fbStartNs = hrtime(true);
            try {
                $fbResult = $fallbackFn($lastError, $trace);
                $fbElapsedMs = round((hrtime(true) - $fbStartNs) / 1e6, 2);

                $trace[] = [
                    'attempt'   => $attempts + 1,
                    'service'   => $fallbackName,
                    'outcome'   => 'FALLBACK_SUCCESS',
                    'latencyMs' => $fbElapsedMs,
                    'error'     => null,
                ];

                $totalLatencyMs = round((hrtime(true) - $totalStartNs) / 1e6, 2);

                return [
                    'ok'             => true,
                    'data'           => $fbResult,
                    'provider'       => $fallbackName,
                    'fallbackUsed'   => true,
                    'primaryError'   => $lastError,
                    'attempts'       => $attempts,
                    'maxRetries'     => $maxRetries,
                    'timeoutMs'      => $timeoutMs,
                    'totalLatencyMs' => $totalLatencyMs,
                    'trace'          => $trace,
                ];
            } catch (Throwable $fbErr) {
                $fbElapsedMs = round((hrtime(true) - $fbStartNs) / 1e6, 2);
                $trace[] = [
                    'attempt'   => $attempts + 1,
                    'service'   => $fallbackName,
                    'outcome'   => 'FALLBACK_FAILED',
                    'latencyMs' => $fbElapsedMs,
                    'error'     => $fbErr->getMessage(),
                ];
                $lastError = "Primary: {$lastError} | Fallback: {$fbErr->getMessage()}";
            }
        }

        $totalLatencyMs = round((hrtime(true) - $totalStartNs) / 1e6, 2);

        return [
            'ok'             => false,
            'data'           => null,
            'provider'       => $primaryName,
            'fallbackUsed'   => false,
            'error'          => $lastError,
            'attempts'       => $attempts,
            'maxRetries'     => $maxRetries,
            'timeoutMs'      => $timeoutMs,
            'totalLatencyMs' => $totalLatencyMs,
            'trace'          => $trace,
        ];
    }

    /**
     * Emite la respuesta JSON estandarizada para la API v2.0
     */
    public static function sendV2Response(bool $success, string $message, $data, array $resilienceMeta, int $httpStatus = 200): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('X-API-Version: 2.0');
        header('X-Resilience-Attempts: ' . ($resilienceMeta['attempts'] ?? 1));
        header('X-Resilience-Fallback: ' . (!empty($resilienceMeta['fallbackUsed']) ? 'true' : 'false'));
        http_response_code($httpStatus);

        echo json_encode([
            'success'    => $success,
            'apiVersion' => '2.0',
            'message'    => $message,
            'data'       => $data,
            'meta'       => [
                'requestId'  => 'req_' . bin2hex(random_bytes(6)),
                'timestamp'  => date('c'),
                'provider'   => $resilienceMeta['provider'] ?? 'PrimaryService',
                'resilience' => [
                    'timeoutMs'      => $resilienceMeta['timeoutMs'] ?? 0,
                    'attempts'       => $resilienceMeta['attempts'] ?? 1,
                    'maxRetries'     => $resilienceMeta['maxRetries'] ?? 0,
                    'fallbackUsed'   => (bool)($resilienceMeta['fallbackUsed'] ?? false),
                    'primaryError'   => $resilienceMeta['primaryError'] ?? null,
                    'totalLatencyMs' => $resilienceMeta['totalLatencyMs'] ?? 0,
                    'trace'          => $resilienceMeta['trace'] ?? [],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
