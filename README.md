# Suchly

Ein minimalistisches Tool für den Informatikunterricht, mit dem Schüler:innen verstehen lernen, wie Suchmaschinen-Rankings funktionieren.

## Features

- **Session-basiert**: Jede Klasse kann ihre eigene Session erstellen
- **Live-Ranking**: Artikel werden in Echtzeit nach konfigurierbaren Kriterien bewertet
- **Einfache Bedienung**: Minimalistisches Interface, keine Registrierung nötig
- **Admin-Kontrolle**: Lehrer:innen können Ranking-Regeln anpassen
- **Datenschutzfreundlich**: Sessions werden nachts automatisch gelöscht
- **Responsive Design**: Funktioniert auf Desktop und Mobilgeräten

## Technologie

- **Backend**: PHP 7.4+ (vanilla, kein Framework)
- **Frontend**: Alpine.js + Custom CSS
- **Datenspeicherung**: Markdown-Dateien mit YAML Front Matter
- **Optional**: FriendlyCaptcha, Unsplash API

## Installation

### 1. Voraussetzungen

- PHP 7.4 oder höher
- Apache Webserver mit mod_rewrite
- Schreibrechte für das `data/` Verzeichnis

### 2. Dateien kopieren

Kopiere alle Dateien in dein Webserver-Verzeichnis, z.B.:
```
/var/www/html/search/
```

### 3. Konfiguration erstellen

Kopiere die Beispiel-Konfiguration:
```bash
cp config.example.php config.php
```

Bearbeite `config.php` und trage deine API-Keys ein (optional):
```php
define('FRIENDLYCAPTCHA_SITEKEY', 'dein-sitekey');
define('FRIENDLYCAPTCHA_SECRET', 'dein-secret');
define('UNSPLASH_ACCESS_KEY', 'dein-access-key');
define('BASE_URL', 'https://deine-domain.de/search');
```

### 4. Berechtigungen setzen

Das `data/` Verzeichnis muss beschreibbar sein:
```bash
chmod -R 755 data/
chown -R www-data:www-data data/
```

### 5. Lokaler Test-Server

#### Option A: PHP Built-in Server (Entwicklung)

Für lokales Testen verwende den PHP Built-in Server **mit Router**:

```bash
# Windows (PowerShell)
cd J:\PHP\suchly.wi7.net
php -S localhost:8000 -t public public/router.php

# Linux/Mac
cd /pfad/zum/projekt
php -S localhost:8000 -t public public/router.php
```

**Wichtig:** Der `router.php` ist notwendig, weil der Built-in Server `.htaccess` nicht unterstützt!

Öffne in deinem Browser:
```
http://localhost:8000
```

#### Option B: Apache (Production)

Für Production mit Apache:
- Die `.htaccess` übernimmt das URL-Rewriting automatisch
- Der `router.php` wird nicht benötigt
- Stelle sicher, dass `mod_rewrite` aktiviert ist

```bash
# Apache mod_rewrite aktivieren (falls nicht aktiv)
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### 6. Demo-Session testen

Nach dem Start solltest du die Landing Page sehen. Klicke auf "Demo-Session öffnen" um die Beispiel-Artikel zu sehen.

**URLs sollten so aussehen:**
- Landing Page: `http://localhost:8000/`
- Demo-Session: `http://localhost:8000/suche`
- Artikel: `http://localhost:8000/suche/drachen-sind-cool-a8f3k`

## Verwendung

### Als Lehrer:in

1. Erstelle eine neue Session mit einem Suchbegriff (z.B. "Vulkane")
2. Notiere dir den **Session-Link** und das **Admin-Token**
3. Teile den Session-Link mit deinen Schüler:innen
4. Logge dich mit dem Admin-Token ein
5. Passe die Ranking-Regeln an (optional)
6. Beobachte, wie sich die Rankings ändern

### Als Schüler:in

1. Öffne den Session-Link, den du von deiner Lehrkraft erhalten hast
2. Klicke auf "Neuen Artikel schreiben"
3. Schreibe **einen** Artikel zum vorgegebenen Suchbegriff (du kannst ihn später bearbeiten)
4. Füge optional Verweise zu anderen Artikeln hinzu
5. Beobachte dein Ranking in der Suchergebnis-Liste
6. Klicke auf "Punkte anzeigen" um zu sehen, wie dein Score berechnet wurde

**Hinweis:** Pro Session kannst du nur einen Artikel anlegen, diesen aber beliebig oft überarbeiten.

## Ranking-Kriterien

Standardmäßig werden folgende Kriterien bewertet:

| Kriterium | Punkte | Beschreibung |
|-----------|--------|--------------|
| Suchwort in Überschrift | 100 | Einmalig, wenn Suchbegriff im Titel vorkommt |
| Suchwort im Text | 5 pro Vorkommen | Je öfter der Suchbegriff vorkommt |
| Suchwort in Beschreibung | 3 pro Vorkommen | Suchbegriff in der Kurzbeschreibung |
| Bild vorhanden | 30 | Einmalig, wenn ein Bild eingebunden ist |
| Ausgehende Verweise | 20 pro Link | Links zu anderen Artikeln |
| Eingehende Verweise | 40 pro Link | Links von anderen Artikeln |
| Keyword-Stuffing-Strafe | -50 pro Vorkommnis | Bestraft wiederholtes Aneinanderreihen (z.B. "Drache Drache Drache") |

**Optionale Kriterien (standardmäßig deaktiviert):**
- **Keyword-Dichte**: Suchwort-Häufigkeit im Verhältnis zur Gesamtwortanzahl
- **Optimale Textlänge**: Belohnt Texte nahe der Ziel-Wortanzahl (Standard: 500 Wörter)

Alle Kriterien können von Admin deaktiviert oder angepasst werden.

## Cronjob für Cleanup

Um alte Sessions automatisch zu löschen, richte einen nächtlichen Cronjob ein:

```bash
crontab -e
```

Füge hinzu (z.B. jeden Tag um 2 Uhr nachts):
```
0 2 * * * cd /pfad/zum/projekt && php cleanup.php
```

## API-Endpoints

### Unsplash-Suche

```
GET /search/public/api-unsplash.php?q=dragon
```

Gibt Bildergebnisse von Unsplash zurück (benötigt API-Key).

## Sicherheit

- Sessions werden nachts automatisch gelöscht (via Cronjob)
- Artikel können nur vom Ersteller bearbeitet werden (Session-basiert)
- Admin-Zugriff nur mit Token
- FriendlyCaptcha verhindert Spam (optional)
- Keine Datenbank, keine SQL-Injection möglich

## Dateistruktur

```
/
├── public/              # Webroot
│   ├── index.php        # Router
│   ├── .htaccess        # URL Rewriting
│   ├── style.css        # CSS
│   └── api-unsplash.php # Unsplash API
├── src/                 # PHP Backend
│   ├── functions.php    # Helper-Funktionen
│   ├── session.php      # Session-Management
│   ├── article.php      # Artikel CRUD
│   └── scoring.php      # Ranking-Berechnung
├── views/               # HTML Templates
│   ├── home.php
│   ├── search.php
│   ├── article-view.php
│   ├── article-form.php
│   ├── article-links.php
│   ├── admin-settings.php
│   └── footer.php
├── data/                # Datenspeicherung
│   └── suche/           # Demo-Session (5 Zeichen!)
├── config.php           # Konfiguration
├── cleanup.php          # Cronjob-Script
└── README.md
```

## Tipps für den Unterricht

### Lernziele

- Verstehen, wie Suchmaschinen Rankings berechnen
- Erkennen, dass Rankings nicht objektiv sind
- SEO-Grundlagen spielerisch lernen
- Kritisches Denken über Algorithmen fördern

### Unterrichtsideen

1. **Experiment**: Deaktiviere verschiedene Ranking-Regeln und beobachte die Veränderungen
2. **Diskussion**: Welches Kriterium ist am wichtigsten? Warum?
3. **Vergleich**: Wie unterscheiden sich die Algorithmen von Google, Bing, etc.?
4. **Ethik**: Ist es fair, dass manche Artikel höher ranken als andere?

### Variationen

- **Keyword-Stuffing**: Was passiert, wenn Schüler:innen den Suchbegriff 100x verwenden?
- **Link-Netzwerke**: Gruppen können sich gegenseitig verlinken
- **Qualität vs. Quantität**: Diskutiere, warum gute Inhalte wichtig sind

## Troubleshooting

### "404 - Seite nicht gefunden" beim PHP Built-in Server

**Problem:** URLs wie `/suche` oder `/abc12` führen zu 404-Fehlern.

**Lösung:** Stelle sicher, dass du den Server **mit Router** startest:

```bash
# ✅ Richtig:
php -S localhost:8000 -t public public/router.php

# ❌ Falsch:
php -S localhost:8000 -t public
```

Der `router.php` ist notwendig, weil der Built-in Server keine `.htaccess` unterstützt!

### "Session nicht gefunden"

**Problem:** Beim Öffnen einer Session-URL erscheint die Fehlermeldung.

**Lösung:**
- Prüfe, ob das `data/` Verzeichnis Schreibrechte hat
- Stelle sicher, dass die Session-ID korrekt ist (5 Zeichen, nur a-z und 0-9)
- Überprüfe, ob die `session.json` im entsprechenden Ordner existiert

### URL Rewriting funktioniert nicht (Apache)

**Problem:** URLs mit `.htaccess` funktionieren nicht.

**Lösung:**
- Prüfe, ob `mod_rewrite` aktiviert ist:
  ```bash
  sudo a2enmod rewrite
  sudo systemctl restart apache2
  ```
- Stelle sicher, dass `AllowOverride All` in der Apache-Konfiguration gesetzt ist
- Bei Unterverzeichnissen: Passe ggf. den Pfad in der `.htaccess` an

### CSS/Bilder werden nicht geladen

**Problem:** Styling fehlt, Bilder werden nicht angezeigt.

**Lösung:**
- Beim Built-in Server: Stelle sicher, dass `-t public` gesetzt ist
- Die `router.php` leitet statische Dateien korrekt weiter
- Prüfe die Browser-Konsole auf 404-Fehler

### Unsplash-Bilder werden nicht geladen

**Problem:** Bilder-Suche funktioniert nicht.

**Lösung:**
- Prüfe ob `UNSPLASH_ACCESS_KEY` in `config.php` gesetzt ist
- Stelle sicher, dass cURL installiert ist (`php -m | grep curl`)

### Artikel können nicht bearbeitet werden
- Prüfe, ob PHP-Sessions funktionieren
- Stelle sicher, dass Cookies aktiviert sind

## Lizenz

Dieses Projekt ist für den Einsatz in Schulen und Bildungseinrichtungen gedacht. 
Frei verwendbar unter MIT-Lizenz.

## Credits

- Icons: Emoji
- Fonts: Bunny.net
- Framework: Alpine.js
- Captcha: FriendlyCaptcha (optional)
- Bilder: Unsplash (optional)

## Support

Bei Fragen oder Problemen erstelle ein Issue im Repository oder kontaktiere den Entwickler.

---

**Viel Erfolg beim Einsatz im Unterricht! 🎓**
