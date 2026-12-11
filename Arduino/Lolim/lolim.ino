#include <ESP8266WiFi.h>
#include <SoftwareSerial.h>

const char* ssid = "";
const char* password = "";

// D5 (GPIO14) = RX Lolin (ke TX1 Mega via voltage divider)
// D6 (GPIO12) = TX Lolin (ke RX1 Mega)
SoftwareSerial megaSerial(D2,D1); 

unsigned long lastHeartbeat = 0;

void logStatus(String msg) {
  Serial.println("[LOLIN] " + msg);      // Tampil di Serial Monitor Lolin (jika dicolok)
  megaSerial.println("[LOLIN] " + msg);  // Teruskan ke Serial Monitor Mega
}

void setup() {
  pinMode(LED_BUILTIN, OUTPUT);
  digitalWrite(LED_BUILTIN, HIGH); // LED mati (Active LOW)

  Serial.begin(9600);
  megaSerial.begin(9600);
  delay(500);

  logStatus("STATE 1: Booting selesai. Serial ke Mega siap.");

  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid, password);
  logStatus("STATE 2: Menghubungkan ke WiFi '" + String(ssid) + "'...");

  int percobaan = 0;
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    percobaan++;
    digitalWrite(LED_BUILTIN, !digitalRead(LED_BUILTIN)); // Kedip cepat saat cari WiFi
    if (percobaan % 10 == 0) {
      logStatus("STATE 2b: Masih mencoba konek WiFi... (" + String(percobaan / 2) + " detik)");
    }
  }

  digitalWrite(LED_BUILTIN, HIGH);
  logStatus("STATE 3: WiFi TERHUBUNG! IP: " + WiFi.localIP().toString());
  logStatus("STATE 4: Standby menunggu data RFID dari Mega...");
}

void loop() {
  // 1. Cek pesan masuk dari Mega
  if (megaSerial.available()) {
    String dataDariMega = megaSerial.readStringUntil('\n');
    dataDariMega.trim();

    if (dataDariMega.length() > 0) {
      logStatus("RX <- Terima mentah: '" + dataDariMega + "'");

      if (dataDariMega == "PING") {
        logStatus("PONG (Koneksi Serial Mega <-> Lolin VALID)");
      } 
      else if (dataDariMega.startsWith("UID:")) {
        String uidKartu = dataDariMega.substring(4);
        
        // Kedip 2x tanda sukses
        for (int i = 0; i < 2; i++) {
          digitalWrite(LED_BUILTIN, LOW);
          delay(100);
          digitalWrite(LED_BUILTIN, HIGH);
          delay(100);
        }

        logStatus("SUKSES: UID [" + uidKartu + "] diterima & diproses Lolin!");
      } 
      else {
        logStatus("WARN: Format data tidak dikenal!");
      }
    }
  }

  // 2. Heartbeat tiap 10 detik untuk memastikan Lolin tidak hang
  if (millis() - lastHeartbeat > 10000) {
    lastHeartbeat = millis();
    String wifiStat = (WiFi.status() == WL_CONNECTED) ? "OK" : "PUTUS";
    logStatus("HEARTBEAT: Lolin Hidup | WiFi: " + wifiStat);
  }
}
