// Lolin (Keluar)
#include <ESP8266WiFi.h>
#include <ESP8266HTTPClient.h>
#include <WiFiClient.h>
#include <SoftwareSerial.h>

const char* ssid = "realfonn 10";
const char* password = "HeiheiWifi12";

// Ganti IP di bawah dengan IPv4 laptop Anda (cek via cmd -> ipconfig)
const char* serverUrl = "http://10.214.113.157/RFID_project/Backend/outboundRFID.php";

SoftwareSerial megaSerial(D2, D1); // RX = D2, TX = D1

void logStatus(String msg) {
  Serial.println("[LOLIN] " + msg);
  megaSerial.println("[LOLIN] " + msg);
}

void sendUidToPhp(String uid) {
  if (WiFi.status() != WL_CONNECTED) {
    logStatus("ERROR: WiFi terputus!");
    return;
  }

  WiFiClient client;
  HTTPClient http;

  http.begin(client, serverUrl);
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");

  // Kirim data POST: uid=A1 B2 C3 D4
  String postData = "uid=" + uid;
  int httpCode = http.POST(postData);

  if (httpCode > 0) {
    String response = http.getString();
    logStatus("PHP (" + String(httpCode) + "): " + response);

    // Kedip 2x tanda server sukses merespons
    for (int i = 0; i < 2; i++) {
      digitalWrite(LED_BUILTIN, LOW);
      delay(100);
      digitalWrite(LED_BUILTIN, HIGH);
      delay(100);
    }
  } else {
    logStatus("HTTP ERROR: " + http.errorToString(httpCode));
  }

  http.end();
}

void setup() {
  pinMode(LED_BUILTIN, OUTPUT);
  digitalWrite(LED_BUILTIN, HIGH);

  Serial.begin(9600);
  megaSerial.begin(9600);
  delay(500);

  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid, password);
  logStatus("Menghubungkan ke WiFi '" + String(ssid) + "'...");

  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    digitalWrite(LED_BUILTIN, !digitalRead(LED_BUILTIN));
  }

  digitalWrite(LED_BUILTIN, HIGH);
  logStatus("WiFi TERHUBUNG! IP: " + WiFi.localIP().toString());
}

void loop() {
  if (megaSerial.available()) {
    String dataDariMega = megaSerial.readStringUntil('\n');
    dataDariMega.trim();

    if (dataDariMega.startsWith("UID:")) {
      String uidKartu = dataDariMega.substring(4);
      logStatus("Mengirim UID [" + uidKartu + "] ke PHP...");
      sendUidToPhp(uidKartu);
    }
  }
}