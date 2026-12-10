<?php

header('Content-Type: application/json; charset=utf-8');

$cidade = trim((string) ($_GET['cidade'] ?? 'Criciúma'));
if (mb_strlen($cidade) < 2 || mb_strlen($cidade) > 100 || preg_match('/[<>\x00-\x1F]/u', $cidade)) {
    http_response_code(400);
    echo json_encode(['erro' => 'Informe um nome de cidade válido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
 * 1. Busca a latitude e longitude da cidade
 */
$urlGeocoding = 'https://geocoding-api.open-meteo.com/v1/search?' . http_build_query([
    'name' => $cidade,
    'count' => 1,
    'language' => 'pt',
    'format' => 'json'
]);

$ch = curl_init($urlGeocoding);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => true
]);

$resposta = curl_exec($ch);

if ($resposta === false) {
    http_response_code(500);

    echo json_encode([
        'erro' => 'Não foi possível consultar a localização.'
    ]);

    curl_close($ch);
    exit;
}

curl_close($ch);

$localizacao = json_decode($resposta, true);

if (empty($localizacao['results'])) {
    http_response_code(404);

    echo json_encode([
        'erro' => 'Cidade não encontrada.'
    ]);

    exit;
}

$latitude = $localizacao['results'][0]['latitude'];
$longitude = $localizacao['results'][0]['longitude'];
$nomeCidade = $localizacao['results'][0]['name'];
$pais = $localizacao['results'][0]['country'];


/*
 * 2. Busca a previsão do tempo
 */
$urlPrevisao = 'https://api.open-meteo.com/v1/forecast?' . http_build_query([
    'latitude' => $latitude,
    'longitude' => $longitude,

    'current' => implode(',', [
        'temperature_2m',
        'relative_humidity_2m',
        'apparent_temperature',
        'weather_code',
        'wind_speed_10m'
    ]),

    'hourly' => implode(',', [
        'temperature_2m',
        'relative_humidity_2m',
        'precipitation_probability',
        'precipitation',
        'weather_code',
        'wind_speed_10m'
    ]),

    'daily' => implode(',', [
        'weather_code',
        'temperature_2m_max',
        'temperature_2m_min',
        'precipitation_probability_max',
        'precipitation_sum'
    ]),

    'forecast_days' => 7,
    'timezone' => 'America/Sao_Paulo'
]);

$ch = curl_init($urlPrevisao);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => true
]);

$resposta = curl_exec($ch);

if ($resposta === false) {
    http_response_code(500);

    echo json_encode([
        'erro' => 'Não foi possível consultar a previsão.'
    ]);

    curl_close($ch);
    exit;
}

curl_close($ch);

$previsao = json_decode($resposta, true);

if (!$previsao) {
    http_response_code(500);

    echo json_encode([
        'erro' => 'Resposta inválida da Open-Meteo.'
    ]);

    exit;
}


/*
 * 3. Retorna os dados para o JavaScript
 */
echo json_encode([
    'localizacao' => [
        'cidade' => $nomeCidade,
        'pais' => $pais,
        'latitude' => $latitude,
        'longitude' => $longitude
    ],

    'previsao' => $previsao

], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);