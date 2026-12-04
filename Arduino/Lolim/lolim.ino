#include <ESP8266WiFi.h>
const char *ssid = "NAMA WIFI";
const char *password = "PASSWORD";
void setup()
{
    pinMode(LED_BUILTIN, OUTPUT);
    digitalWrite(LED_BUILTIN, HIGH); // Matikan LED di awal

    // Gunakan Hardware Serial di 9600 baud, lalu pindahkan pinnya ke D7(RX) & D8(TX)
    Serial.begin(9600);
    Serial.swap();
    WiFi.mode(WIFI_STA);
    WiFi.begin(ssid, password);

    while (WiFi.status() != WL_CONNECTED)
    {
        delay(500);
    }
    // Kedip 3x panjang tanda WiFi tersambung
    for (int i = 0; i < 3; i++)
    {
        digitalWrite(LED_BUILTIN, LOW);
        delay(300);
        digitalWrite(LED_BUILTIN, HIGH);
        delay(300);
    }
}

void loop()
{
    // Baca langsung dari Hardware Serial (Pin D7)
    if (Serial.available())
    {
        String dataDariMega = Serial.readStringUntil('\n');
        dataDariMega.trim();
        if (dataDariMega.startsWith("UID:"))
        {
            String uidKartu = dataDariMega.substring(4);
            // Kedip 2x cepat tanda UID dari Mega berhasil diterima Lolin

            for (int i = 0; i < 2; i++)
            {
                digitalWrite(LED_BUILTIN, LOW);
                delay(100);
                digitalWrite(LED_BUILTIN, HIGH);
                delay(100);
            }

            // Kirim balik konfirmasi ke Mega (lewat Pin D8 Lolin -> Pin 19 RX1 Mega)
            Serial.print("Lolin OK -> ");
            Serial.println(uidKartu);
        }
    }
}