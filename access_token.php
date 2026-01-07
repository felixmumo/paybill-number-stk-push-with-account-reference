<?php
/**
 * =====================================================
 * FILE: access_token.php
 * PURPOSE: Generate Safaricom OAuth Access Token
 * ENVIRONMENT: SANDBOX
 * =====================================================
 */

function getAccessToken()
{
    // Safaricom Daraja Sandbox Credentials
    $consumerKey    = 'KYV8a8NhVC2BhOA39UGBcWCTKy9iUXVJs86WX3xsMUubSsko';
    $consumerSecret = 'Rll7LAnbmbus2UFTF7KFS2tbJBO00JlJkEZXGr0XgtkMecI9l5hGnKjhX8AEAFSh';

    $url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => $consumerKey . ':' . $consumerSecret,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 30
    ]);

    $response = curl_exec($curl);

    if ($response === false) {
        curl_close($curl);
        return null;
    }

    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($httpCode !== 200) {
        return null;
    }

    $result = json_decode($response, true);
    return $result['access_token'] ?? null;
}
