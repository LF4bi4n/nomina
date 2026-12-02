<?php

$weatherKey = getenv('OPENWEATHERMAP_API_KEY');
if (is_string($weatherKey) && trim($weatherKey) !== '') {
    return trim($weatherKey);
}

$localSettings = __DIR__ . '/weather.local.php';
if (is_file($localSettings)) {
    $weatherKey = require $localSettings;
    return is_string($weatherKey) ? trim($weatherKey) : '';
}

return '';
