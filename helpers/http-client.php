<?php

require_once __DIR__ . '/proxy.php';

function apiRequest(
    $pdo,
    $method,
    $url,
    $headers = [],
    $body = null,
    $useProxy = false
) {

    $ch = curl_init();

    $curlOptions = [

        CURLOPT_URL => $url,

        CURLOPT_RETURNTRANSFER => true,

        CURLOPT_CUSTOMREQUEST => strtoupper($method),

        CURLOPT_HTTPHEADER => $headers,

        CURLOPT_TIMEOUT => 60
    ];

    /*
    |--------------------------------------------------------------------------
    | BODY
    |--------------------------------------------------------------------------
    */

    if ($body !== null) {

        $curlOptions[CURLOPT_POSTFIELDS] =
            json_encode($body);
    }

    /*
    |--------------------------------------------------------------------------
    | PROXY
    |--------------------------------------------------------------------------
    */

    if ($useProxy === true) {

        $proxy = getProxy($pdo);

        if ($proxy) {

            $curlOptions[CURLOPT_PROXY] =
                $proxy['proxy_host'] .
                ":" .
                $proxy['proxy_port'];

            /*
            |--------------------------------------------------------------------------
            | PROXY TYPE
            |--------------------------------------------------------------------------
            */

            if ($proxy['proxy_type'] === "socks5") {

                $curlOptions[CURLOPT_PROXYTYPE] =
                    CURLPROXY_SOCKS5;

            } else {

                $curlOptions[CURLOPT_PROXYTYPE] =
                    CURLPROXY_HTTP;
            }

            /*
            |--------------------------------------------------------------------------
            | AUTH
            |--------------------------------------------------------------------------
            */

            if (!empty($proxy['proxy_user'])) {

                $curlOptions[CURLOPT_PROXYUSERPWD] =
                    $proxy['proxy_user'] .
                    ":" .
                    $proxy['proxy_pass'];
            }
        }
    }

    curl_setopt_array($ch, $curlOptions);

    $response = curl_exec($ch);

    $error = curl_error($ch);

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    return [
        'status' => empty($error),
        'http_code' => $httpCode,
        'response' => $response,
        'error' => $error
    ];
}