# Baby-Monitoring
"IoT-based Baby Monitoring System with Real-time Web Dashboard, integrated with HX711/HC-SR04 sensors and Fonnte API for automated WhatsApp notifications."
# 👶 Baby Monitoring System (IoT & Web Integration)

Proyek ini adalah sistem pemantauan bayi cerdas yang mengintegrasikan perangkat keras IoT dengan dashboard berbasis web untuk membantu orang tua memantau kondisi bayi secara real-time.

## 🚀 Fitur Utama
- **Real-time Monitoring:** Memantau berat badan (HX711) dan tinggi/posisi bayi (HC-SR04).
- **Automated Notifications:** Pengiriman notifikasi otomatis melalui WhatsApp menggunakan **Fonnte API**.
- **Health Records:** Pencatatan riwayat kesehatan dan pertumbuhan bayi dalam database.
- **Web Dashboard:** Antarmuka responsif untuk manajemen data dan monitoring.

## 🛠️ Tech Stack
- **Hardware:** ESP8266/Arduino, Sensor HX711, Sensor HC-SR04.
- **Backend:** PHP & MySQL.
- **Communication:** MQTT Protocol / HTTP Request.
- **API:** Fonnte (WhatsApp Gateway).

## 📂 Struktur Database
Sistem ini menggunakan relasi database untuk menyimpan:
- Data user (orang tua)
- Data bayi
- Log sensor (history monitoring)
