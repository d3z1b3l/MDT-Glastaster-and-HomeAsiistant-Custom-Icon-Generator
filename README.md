# 🧩 Icon Tools – Glastaster II & Home Assistant Custom Icons

**Icon Tools** ist ein webbasiertes Tool zur einfachen Erstellung von:

- ✅ **BMP-Icons für MDT Glastaster II Smart (DCA)**
- ✅ **SVG-Custom-Icons für Home Assistant (`hass-custom_icons`)**

Alles läuft **lokal im Browser**, ohne Cloud, ohne Upload, ohne Tracking.  
Ideal für Smart-Home-Nutzer, KNX-Fans und Home-Assistant-Enthusiasten.

---

## ✨ Funktionen

### 🔷 1. Glastaster II Smart Icon Converter

Erstellt kompatible Icons für MDT Glastaster II Smart:

- PNG / JPG importieren  
- Automatische Skalierung auf **64×64 Pixel**
- **Seitenverhältnis bleibt erhalten**
- Automatische **Schwarz/Weiß-Umwandlung**
- Weißer Hintergrund
- Export als **BMP**
- Dateiname frei wählbar

✅ Perfekt für:  
MDT DCA, KNX Glastaster II Smart, Touchpanels

---

### 🟢 2. Home Assistant Custom Icon Converter (SVG)

Erstellt SVG-Icons für `hass-custom_icons`:

- PNG / JPG importieren  
- **Beliebige Icongröße** (z. B. 16–512 px)
- Farbig **oder** Schwarz/Weiß
- **Invertieren**
- **Schwarzes Symbol zu weiß färben**
- **Farb-Pipette**:  
  - Farbe anklicken → transparent machen
  - **Schwellwert** für ähnliche Farben einstellbar
- **Live-Vorschau**
- Export als **100 % kompatibles SVG für Home Assistant**

✅ Kompatibel mit:  
https://github.com/thomasloven/hass-custom_icons

---

## 🧰 Projektstruktur

```text
index.php          → Hauptseite / UI / Modus-Auswahl
glastaster.php     → Glastaster II Smart BMP-Converter
ha_converter.php   → Home Assistant SVG-Converter
