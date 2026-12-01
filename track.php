<?php
header("Content-Type: text/plain; charset=utf-8");
header("Cache-Control: no-cache, no-store, must-revalidate");

// CONFIGURACIÓN GOOGLE ANALYTICS 4 (Measurement Protocol)
$measurementId = "G-MK3KHVLKC4"; // Sustituir por tu ID de medición GA4
$apiSecret     = "XE-_xRmXSie74yqAAPEy-A"; // Sustituir por tu API Secret de GA4

$event = isset($_GET["event"]) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_GET["event"]) : "unknown";
$cid   = isset($_GET["cid"]) ? preg_replace('/[^0-9.]/', '', $_GET["cid"]) : uniqid("", true);
$ua    = isset($_GET["ua"]) ? substr($_GET["ua"], 0, 150) : "HbbTV";

$url = "https://www.google-analytics.com/mp/collect?measurement_id=" . urlencode($measurementId) . "&api_secret=" . urlencode($apiSecret);

$payload = json_encode([
    "client_id" => $cid,
    "events" => [[
        "name" => $event,
        "params" => [
            "emisora" => "Inolvidable_FM",
            "mux" => "MPE1",
            "tv_agent" => $ua
        ]
    ]]
]);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 3);
curl_exec($ch);
curl_close($ch);

echo "OK";
