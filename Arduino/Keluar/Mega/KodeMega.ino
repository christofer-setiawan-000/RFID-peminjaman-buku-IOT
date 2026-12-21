// Mega 2 (Keluar)
#include <SPI.h>
#include <MFRC522.h>
#define RST_PIN 5
#define SS_PIN 53

MFRC522 mfrc522(SS_PIN, RST_PIN);

void setup()
{
    Serial.begin(9600);  // Ke Serial Monitor Laptop
    Serial1.begin(9600); // Ke Lolin (TX1 = 18, RX1 = 19)
    SPI.begin();
    mfrc522.PCD_Init();
    delay(4);
    Serial.println(F("Sistem Siap. Tempelkan kartu RFID..."));
}

void loop()
{
    // 1. Terima & tampilkan status pesan dari Lolin (misal status WiFi)
    while (Serial1.available())
    {
        Serial.write(Serial1.read());
    }

    // 2. Cek apakah ada kartu RFID baru yang ditempel

    if (!mfrc522.PICC_IsNewCardPresent())
    {
        return;
    }
    if (!mfrc522.PICC_ReadCardSerial())
    {
        return;
    }
    // 3. Susun UID kartu menjadi teks (contoh: "A1 B2 C3 D4")
    String uidString = "";

    for (byte i = 0; i < mfrc522.uid.size; i++)
    {
        if (mfrc522.uid.uidByte[i] < 0x10)
        {
            uidString += "0";
        }
        uidString += String(mfrc522.uid.uidByte[i], HEX);

        if (i < mfrc522.uid.size - 1)
        {
            uidString += " ";
        }
    }
    uidString.toUpperCase();
    // Tampilkan di Serial Monitor Mega
    Serial.print("Kartu terbaca: ");
    Serial.println(uidString);

    // Kirim UID ke Lolin via Serial1
    Serial1.print("UID:");
    Serial1.println(uidString);

    // Hentikan pembacaan kartu yang sama berulang-ulang sebelum diangkat
    mfrc522.PICC_HaltA();
    mfrc522.PCD_StopCrypto1();
}