<?php
header("Content-Type: application/vnd.hbbtv.xhtml+xml; charset=utf-8");
header("Cache-Control: no-cache, no-store, must-revalidate");
echo '<?xml version="1.0" encoding="utf-8" ?>' . "\n";
?>
<!DOCTYPE html PUBLIC "-//HbbTV//1.2.1//EN" "http://www.hbbtv.org/dtd/HbbTV-1.2.1.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es" lang="es">
<head>
  <title>Inolvidable FM - Audio HD HbbTV</title>
  <style type="text/css">
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html, body {
      width: 1280px;
      height: 720px;
      overflow: hidden;
      background-color: transparent;
      font-family: sans-serif;
    }
    #broadcastVideo {
      position: absolute;
      top: 0;
      left: 0;
      width: 1280px;
      height: 720px;
      z-index: 1;
    }
    /* Ubicado a la izquierda, justo sobre el bloque del teléfono (y:398px),
       sin tapar www.inolvidablefm.com (arriba), el QR (derecha) ni los locutores (abajo) */
    #banner {
      position: absolute;
      top: 398px;
      left: 64px;
      width: 605px;
      z-index: 10;
      background-color: rgba(14, 17, 24, 0.94);
      border: 2px solid #e51c23;
      border-radius: 10px;
      padding: 12px 18px;
      color: #ffffff;
      display: none;
    }
    .row-main {
      font-size: 20px;
      font-weight: bold;
      line-height: 1.25;
    }
    .row-sub {
      font-size: 15px;
      color: #e2e8f0;
      margin-top: 4px;
      padding-left: 28px;
      display: none;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .dot-red {
      display: inline-block;
      width: 18px;
      height: 18px;
      border-radius: 50%;
      background-color: #e51c23;
      vertical-align: middle;
      margin-right: 10px;
    }
    .badge-hd {
      display: inline-block;
      background-color: #e51c23;
      color: #ffffff;
      font-weight: bold;
      font-size: 14px;
      padding: 2px 6px;
      border-radius: 4px;
      margin-left: 8px;
      vertical-align: middle;
    }
  </style>
</head>
<body onload="initHbbTV();">

  <!-- Objetos OIPF obligatorios para HbbTV 1.5 -->
  <object id="appMgr" type="application/oipfApplicationManager" style="position:absolute; width:0; height:0;"></object>
  <object id="oipfCfg" type="application/oipfConfiguration" style="position:absolute; width:0; height:0;"></object>

  <!-- Señal TDT de fondo (Cartela oficial Inolvidable FM) -->
  <object id="broadcastVideo" type="video/broadcast"></object>

  <!-- Faldón sobre zona del teléfono -->
  <div id="banner">
    <div class="row-main">
      <span class="dot-red"></span>
      <span id="bannerText">Pulsa ROJO para escuchar en Audio HD</span>
      <span class="badge-hd">HD</span>
    </div>
    <div id="bannerSub" class="row-sub"></div>
  </div>

  <script type="text/javascript">
  //<![CDATA[
    var STREAM_URLS = [
      "https://de4.streamingpulse.com/ssl/inolvidablefm",
      "https://de4.streamingpulse.com/ssl/inolvidablefm/;"
    ];
    var currentStreamIndex = 0;
    var ANALYTICS_PROXY_URL = "track.php";

    var broadcast = null;
    var hdAudio = null;
    var isHdActive = false;
    var isConnecting = false;
    var heartbeatTimer = null;
    var bannerTimer = null;
    var clientId = "";

    function initHbbTV() {
      clientId = getOrCreateClientId();

      try {
        var appMgr = document.getElementById("appMgr");
        var app = appMgr.getOwnerApplication(document);
        app.show();
        // Capturar únicamente la tecla ROJA (0x1 = VK_RED)
        app.privateData.keyset.setValue(0x1);
      } catch (e) {}

      try {
        broadcast = document.getElementById("broadcastVideo");
        broadcast.bindToCurrentChannel();
      } catch (e) {}

      // Mostrar invitación inicial 12 segundos y luego dejar visible el teléfono de nuevo
      showBanner("Pulsa ROJO para escuchar en Audio HD", getCurrentShow(), 12000);
      sendAnalytics("hbbtv_app_loaded");

      document.addEventListener("keydown", onKeyDown, false);
    }

    function onKeyDown(evt) {
      var keyCode = evt.keyCode || evt.which;
      if (keyCode === 403) { // VK_RED
        evt.preventDefault();
        toggleHdAudio();
      }
    }

    function toggleHdAudio() {
      if (isConnecting) {
        return;
      }
      if (!isHdActive) {
        currentStreamIndex = 0;
        startHdAudio();
      } else {
        stopHdAudio();
      }
    }

    function startHdAudio() {
      isConnecting = true;
      showBanner("Conectando Audio HD...", getCurrentShow(), 0);

      try {
        if (!hdAudio) {
          hdAudio = document.createElement("audio");
          hdAudio.preload = "none";

          hdAudio.addEventListener("playing", function() {
            try {
              if (broadcast) {
                broadcast.setVolume(0);
              }
            } catch (e) {}
            isConnecting = false;
            isHdActive = true;
            showBanner("Audio HD activado · Pulsa ROJO para TDT", getCurrentShow(), 8000);
            sendAnalytics("audio_hd_start");
            startHeartbeat();
          }, false);

          hdAudio.addEventListener("error", function() {
            if (currentStreamIndex + 1 < STREAM_URLS.length) {
              currentStreamIndex++;
              loadStreamUrl(STREAM_URLS[currentStreamIndex]);
              return;
            }
            isConnecting = false;
            isHdActive = false;
            restoreBroadcastAudio();
            showBanner("No disponible · Manteniendo audio TDT", "", 5000);
            sendAnalytics("audio_hd_error");
          }, false);
        }

        loadStreamUrl(STREAM_URLS[currentStreamIndex]);
      } catch (e) {
        isConnecting = false;
        restoreBroadcastAudio();
      }
    }

    function loadStreamUrl(baseUrl) {
      var sep = baseUrl.indexOf("?") === -1 ? "?" : "&";
      hdAudio.src = baseUrl + sep + "t=" + new Date().getTime();
      hdAudio.load();
      hdAudio.play();
    }

    function stopHdAudio() {
      stopHeartbeat();
      try {
        if (hdAudio) {
          hdAudio.pause();
          hdAudio.removeAttribute("src");
          hdAudio.load();
        }
      } catch (e) {}

      restoreBroadcastAudio();
      isHdActive = false;
      isConnecting = false;
      showBanner("Audio TDT estándar · Pulsa ROJO para HD", "", 5000);
      sendAnalytics("audio_hd_stop");
    }

    function restoreBroadcastAudio() {
      try {
        if (broadcast) {
          broadcast.setVolume(100);
        }
      } catch (e) {}
    }

    function getCurrentShow() {
      var now = new Date();
      var day = now.getDay();
      var hour = now.getHours();

      if (day >= 1 && day <= 4) {
        if (hour >= 1 && hour < 5) return "En antena: Fórmula Inolvidable Noche";
        if (hour >= 5 && hour < 11) return "En antena: Morning Inolvidable · Michael Ramírez";
        if (hour >= 11 && hour < 15) return "En antena: Fórmula Inolvidable · Juan Carlos Santomé";
        if (hour >= 15 && hour < 17) return "En antena: Prime Time del Atasco · José Ibáñez";
        if (hour >= 17 && hour < 21) return "En antena: Fórmula Inolvidable · Jaime Falcón";
        if (hour >= 21 && hour < 23) return "En antena: Inolvidables de Colección · Carmen Díaz";
        return "En antena: Baladas Inolvidables";
      } else if (day === 5) {
        if (hour >= 1 && hour < 5) return "En antena: Fórmula Inolvidable Noche";
        if (hour >= 5 && hour < 11) return "En antena: Morning Inolvidable · Michael Ramírez";
        if (hour >= 11 && hour < 15) return "En antena: Fórmula Inolvidable · Juan Carlos Santomé";
        if (hour >= 15 && hour < 17) return "En antena: Prime Time del Atasco · José Ibáñez";
        if (hour >= 17 && hour < 22) return "En antena: Fórmula Inolvidable · Jaime Falcón";
        if (hour >= 22 && hour < 23) return "En antena: Club 958 · Tony Besa";
        return "En antena: Inolvidables para Bailar";
      } else if (day === 6) {
        if (hour >= 1 && hour < 7) return "En antena: Fórmula Inolvidable Noche";
        if (hour >= 7 && hour < 11) return "En antena: Lo Mejor del Morning · Michael Ramírez";
        if (hour >= 11 && hour < 17) return "En antena: Fórmula Weekend · Jaime Falcón";
        if (hour >= 17 && hour < 23) return "En antena: Fórmula Weekend · Juan Carlos Santomé";
        return "En antena: Inolvidables para Bailar";
      } else {
        if (hour >= 1 && hour < 7) return "En antena: Fórmula Inolvidable Noche";
        if (hour >= 7 && hour < 11) return "En antena: Lo Mejor del Morning · Michael Ramírez";
        if (hour >= 11 && hour < 15) return "En antena: Fórmula Weekend · José Ibáñez";
        if (hour >= 15 && hour < 18) return "En antena: Fórmula Weekend · Juan Carlos Santomé";
        if (hour >= 18 && hour < 22) return "En antena: Fórmula Weekend · Jaime Falcón";
        if (hour >= 22 && hour < 23) return "En antena: Pase Privado · Xavier Valiño";
        return "En antena: Baladas Inolvidables";
      }
    }

    function showBanner(mainText, subText, autoHideMs) {
      var banner = document.getElementById("banner");
      var bannerText = document.getElementById("bannerText");
      var bannerSub = document.getElementById("bannerSub");

      bannerText.textContent = mainText;
      if (subText) {
        bannerSub.textContent = subText;
        bannerSub.style.display = "block";
      } else {
        bannerSub.style.display = "none";
      }
      banner.style.display = "block";

      if (bannerTimer) {
        clearTimeout(bannerTimer);
        bannerTimer = null;
      }
      if (autoHideMs > 0) {
        bannerTimer = setTimeout(function() {
          banner.style.display = "none";
        }, autoHideMs);
      }
    }

    function startHeartbeat() {
      stopHeartbeat();
      heartbeatTimer = setInterval(function() {
        if (isHdActive) {
          sendAnalytics("audio_hd_heartbeat_60s");
        }
      }, 60000);
    }

    function stopHeartbeat() {
      if (heartbeatTimer) {
        clearInterval(heartbeatTimer);
        heartbeatTimer = null;
      }
    }

    function getOrCreateClientId() {
      var id = "";
      try {
        id = window.localStorage.getItem("hbbtv_cid");
      } catch (e) {}
      if (!id) {
        id = Math.floor(Math.random() * 1000000000) + "." + Math.floor(new Date().getTime() / 1000);
        try {
          window.localStorage.setItem("hbbtv_cid", id);
        } catch (e) {}
      }
      return id;
    }

    function sendAnalytics(eventName) {
      try {
        var xhr = new XMLHttpRequest();
        var url = ANALYTICS_PROXY_URL +
          "?event=" + encodeURIComponent(eventName) +
          "&cid=" + encodeURIComponent(clientId) +
          "&ua=" + encodeURIComponent(navigator.userAgent || "");
        xhr.open("GET", url, true);
        xhr.send(null);
      } catch (e) {}
    }
  //]]>
  </script>
</body>
</html>
