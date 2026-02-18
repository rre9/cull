<?php


require_once __DIR__ . '/config.php';

/**
 * Fetches voting results from the API.
 *
 * @return array{errorCode: int, errorMessage: string, results: array}|null Decoded JSON or null on failure
 */
function fetchVotingResults()
{
    $url = API_URL;
    $token = API_TOKEN;

    $payload = json_encode(['search' => (object)[]]);
    if ($payload === false) {
        return null;
    }

    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode >= 400) {
        return null;
    }

    $data = json_decode($response, true);
    return is_array($data) ? $data : null;
}
