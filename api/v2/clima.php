<?php
// ========================================================
// SISTEMA DE NÓMINAS Y GESTIÓN DE PERSONAL
// Archivo: api/v2/clima.php
// Servicio de Clima v2.0 (Estructura JSON renovada + Timeout + Retry + Fallback)
// ========================================================

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/ResilienceHelper.php';

$apiKey = require __DIR__ . '/../../config/weather.php';
$city = isset($_GET['city']) ? trim($_GET['city']) : 'Ciudad de México';
$lat  = isset($_GET['lat']) && is_numeric($_GET['lat']) ? (float)$_GET['lat'] : null;
$lon  = isset($_GET['lon']) && is_numeric($_GET['lon']) ? (float)$_GET['lon'] : null;

$simulateFail = isset($_GET['simulate_fail']) && $_GET['simulate_fail'] === '1';
$simulateSlow = isset($_GET['simulate_slow']) && $_GET['simulate_slow'] === '1';

$resilience = ResilienceHelper::execute(
    // SERVICIO PRINCIPAL: OpenWeatherMap Live API con Timeout de 2000ms
    function (int $attempt, int $timeoutMs) use ($apiKey, $city, $lat, $lon, $simulateFail, $simulateSlow) {
        if ($simulateFail) {
            throw new RuntimeException("Fallo simulado en OpenWeatherMap (intento #{$attempt})");
        }
        if ($simulateSlow) {
            usleep(($timeoutMs + 200) * 1000);
            throw new RuntimeException("Timeout simulado tras {$timeoutMs}ms");
        }
        if ($apiKey === '') {
            throw new RuntimeException('Clave de OpenWeatherMap sin configurar.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Extensión cURL no disponible');
        }

        if ($lat !== null && $lon !== null) {
            $apiUrl = "https://api.openweathermap.org/data/2.5/weather?lat={$lat}&lon={$lon}&units=metric&lang=es&appid={$apiKey}";
        } else {
            $encodedCity = urlencode($city . ',MX');
            $apiUrl = "https://api.openweathermap.org/data/2.5/weather?q={$encodedCity}&units=metric&lang=es&appid={$apiKey}";
        }

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, min(1500, $timeoutMs));
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, $timeoutMs);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'NominaPay-WeatherClient/2.0');

        $rawResponse = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            throw new RuntimeException("Error cURL: {$curlErr}");
        }
        if ($httpCode !== 200 || empty($rawResponse)) {
            throw new RuntimeException("OpenWeatherMap respondió HTTP {$httpCode}");
        }

        $owm = json_decode($rawResponse, true);
        if (!$owm || !isset($owm['main'])) {
            throw new RuntimeException('Payload inválido de OpenWeatherMap');
        }

        $temp = round((float)$owm['main']['temp'], 1);
        $iconCode = $owm['weather'][0]['icon'] ?? '01d';

        return [
            'location' => [
                'city'        => $owm['name'] ?? $city,
                'country'     => $owm['sys']['country'] ?? 'MX',
                'coordinates' => [
                    'lat' => $owm['coord']['lat'] ?? $lat,
                    'lon' => $owm['coord']['lon'] ?? $lon,
                ],
            ],
            'metrics' => [
                'temperatureC'    => $temp,
                'feelsLikeC'      => round((float)$owm['main']['feels_like'], 1),
                'minC'            => round((float)$owm['main']['temp_min'], 1),
                'maxC'            => round((float)$owm['main']['temp_max'], 1),
                'humidityPercent' => (int)$owm['main']['humidity'],
                'pressureHpa'     => (int)$owm['main']['pressure'],
                'windKmh'         => round(((float)($owm['wind']['speed'] ?? 0)) * 3.6, 1),
            ],
            'condition' => [
                'description' => ucfirst($owm['weather'][0]['description'] ?? 'Despejado'),
                'icon'        => $iconCode,
                'iconUrl'     => "https://openweathermap.org/img/wn/{$iconCode}@2x.png",
                'isLive'      => true,
            ],
            'recommendations' => [
                $temp >= 28 ? 'Mantener hidratación durante la jornada.' : ($temp <= 14 ? 'Se recomienda ropa abrigadora.' : 'Clima favorable para actividades laborales.'),
            ],
        ];
    },
    // SERVICIO ALTERNO (FALLBACK): Estimador Climático Local de Respaldo
    function (string $lastError) use ($city, $lat, $lon) {
        $hora = (int)date('H');
        $esNoche = ($hora < 6 || $hora >= 19);

        $ciudades = [
            'monterrey'   => ['temp' => 28.0, 'desc' => 'Soleado y caluroso', 'hum' => 40, 'icon' => '01d'],
            'guadalajara' => ['temp' => 25.0, 'desc' => 'Parcialmente nublado', 'hum' => 45, 'icon' => '02d'],
            'puebla'      => ['temp' => 20.0, 'desc' => 'Templado con nubes', 'hum' => 50, 'icon' => '03d'],
            'cancun'      => ['temp' => 29.0, 'desc' => 'Cálido con brisa marina', 'hum' => 75, 'icon' => '02d'],
            'tijuana'     => ['temp' => 21.0, 'desc' => 'Despejado con brisa', 'hum' => 55, 'icon' => '01d'],
            'queretaro'   => ['temp' => 24.0, 'desc' => 'Soleado y agradable', 'hum' => 42, 'icon' => '01d'],
        ];

        $key = strtolower(preg_replace('/[^a-zA-Z]/', '', $city));
        $base = $ciudades[$key] ?? ['temp' => 22.0, 'desc' => 'Cielo despejado', 'hum' => 48, 'icon' => '01d'];
        $temp = $esNoche ? round($base['temp'] - 5, 1) : $base['temp'];
        $icon = $esNoche ? '01n' : $base['icon'];
        $desc = $esNoche ? 'Noche despejada y fresca' : $base['desc'];

        return [
            'location' => [
                'city'        => $city ?: 'Ciudad de México',
                'country'     => 'MX',
                'coordinates' => ['lat' => $lat ?? 19.4326, 'lon' => $lon ?? -99.1332],
            ],
            'metrics' => [
                'temperatureC'    => $temp,
                'feelsLikeC'      => round($temp + 0.5, 1),
                'minC'            => round($temp - 4, 1),
                'maxC'            => round($temp + 3, 1),
                'humidityPercent' => $base['hum'],
                'pressureHpa'     => 1020,
                'windKmh'         => 12.5,
            ],
            'condition' => [
                'description' => $desc,
                'icon'        => $icon,
                'iconUrl'     => "https://openweathermap.org/img/wn/{$icon}@2x.png",
                'isLive'      => false,
            ],
            'recommendations' => [
                'Datos provistos por el servicio alterno local tras fallo temporal del proveedor principal.',
            ],
        ];
    },
    [
        'timeoutMs'    => 2000,
        'maxRetries'   => 2,
        'retryDelayMs' => 150,
        'primaryName'  => 'OpenWeatherMap-Live-v2',
        'fallbackName' => 'LocalWeatherFallback-v2',
    ]
);

$msg = $resilience['fallbackUsed']
    ? 'Clima v2.0 obtenido mediante servicio alterno (Fallback) tras fallo del proveedor principal.'
    : 'Clima v2.0 obtenido en vivo desde OpenWeatherMap.';

ResilienceHelper::sendV2Response($resilience['ok'], $msg, $resilience['data'], $resilience, $resilience['ok'] ? 200 : 503);
