# Suchly

Eine Suchmaschine für den Informatikunterricht (Klasse 7/8), die zeigt, wie sie funktioniert: Schau einer Suchmaschine hinter die Kulissen. Die Klasse schreibt die Ergebnisse selbst: Jedes Kind baut eine kleine Website mit einem Artikel, die Kinder verweisen aufeinander, und alle sehen, wie Suchly daraus eine Rangliste macht – und warum.

Demo: Startseite öffnen und „Demo ausprobieren“ (Beispielartikel über Drachen).

## Was Suchly kann

- **Klassen ohne Anmeldung:** Die Lehrer:in legt eine Klasse zu einem Thema an und bekommt einen **Klassen-Code** (für die Tafel) und einen **Lehrer:in-Code** (nur für sich). Alles wird nachts automatisch gelöscht.
- **Suche wie bei einer echten Suchmaschine:** freie Suche, die Lehrer:in gibt eine Standardsuche vor. Jedes Wort zählt einzeln, Wörter in Anführungszeichen (`"schule der zukunft"`) werden als Ganzes gesucht. Reiter **Alle · Bilder · Rangliste**, Knopf **„Auf gut Glück!“**.
- **Ranking mit einstellbaren Regeln:** Suchwort in Überschrift und Text, Keyword-Dichte, Bild, Textlänge, Verweise (ein- und ausgehend, gewichtet) und drei Spam-Filter. Die Lehrer:in schaltet Regeln Stunde für Stunde dazu.
- **Punkte erst nach Freigabe:** Solange die Lehrer:in die Punkte nicht freigibt, sieht Suchly aus wie eine normale Suchmaschine. Danach sehen die Kinder bei jedem Treffer Platz und Punkte und rechts die Erklärung, wie die Punkte zustande kommen.
- **Artikel als eigene Website:** Name, Farbe und Schrift wählt jedes Kind selbst. Der Editor ist ein einfacher Baukasten: Überschrift, Unterüberschrift, ein Titelbild (Unsplash), Text mit **fett** und Zwischenüberschriften, direkt so angezeigt wie später auf der Website (gespeichert wird Markdown; Markdown aus einer KI wird beim Einfügen umgewandelt). Mit `@Name` verweist man auf Mitschüler:innen.
- **Übersicht über den Ergebnissen:** Der **Satz-Sammler** nimmt aus den drei besten Treffern je den Satz mit den meisten Suchwörtern. Die Seite „Wie ist das entstanden?“ zeigt jeden Schritt. Optional erzeugt eine **echte KI** (jeder OpenAI-kompatible Anbieter, getestet mit OpenRouter und `deepseek/deepseek-v4-flash`) die Übersicht. Die Lehrer:in muss sie pro Klasse nach einem Datenschutzhinweis einschalten; danach entsteht die KI-Übersicht automatisch, wenn die Lehrer:in sucht (mit Tageslimit). Die Kinder sehen die gespeicherte Antwort mit Datum.
- **Werbung (optional):** Jedes Kind hat ein Werbebudget in Euro, bietet pro Klick auf Suchwörter und sieht Statistik. Anzeigen sind „Gesponsert“ und bringen keine Punkte.

## Technik

- PHP 8.1 oder neuer, ohne Framework und ohne Datenbank
- Alpine.js (per CDN) für die kleinen interaktiven Teile
- Daten als Dateien: `data/<klassen-code>/session.json`, ein Markdown-Datei pro Artikel, `ads.json`
- Kein Build-Schritt: Dateien hochladen, fertig

## Installation

1. Alle Dateien auf den Webserver kopieren. **Webroot ist der Ordner `public/`.**
2. Konfiguration anlegen und ausfüllen (alles ist optional):
   ```bash
   cp config.example.php config.php
   ```
   | Einstellung | Wofür |
   |---|---|
   | `UNSPLASH_ACCESS_KEY` | Bildersuche im Editor. Ohne Schlüssel gibt es keine Titelbilder. |
   | `BASE_URL` | Nur nötig, wenn Suchly in einem Unterordner liegt, z. B. `/suchly`. |
   | `SITE_HOST` | Angezeigter Name in den Adressen, z. B. `suchly.wi7.net`. |
   | `AI_BASE_URL`, `AI_API_KEY`, `AI_MODEL`, `AI_PROVIDER`, `AI_REASONING_EFFORT`, `AI_DAILY_LIMIT` | Optionale echte KI für die Übersicht (OpenAI-kompatible Schnittstelle), z. B. `https://openrouter.ai/api/v1` mit `deepseek/deepseek-v4-flash` und `AI_REASONING_EFFORT = 'off'`. `AI_PROVIDER` ist der Name im Datenschutzhinweis. |
3. Der Ordner `data/` muss für den Webserver beschreibbar sein:
   ```bash
   chown -R www-data:www-data data/
   ```
4. Apache braucht `mod_rewrite` und `AllowOverride All`. Die `public/.htaccess` schickt alle Anfragen an `index.php`.
5. Nächtliches Aufräumen per Cronjob (löscht Klassen, die älter als 24 Stunden sind; die Demo bleibt):
   ```
   0 2 * * * cd /pfad/zu/suchly && php cleanup.php
   ```

### Lokal ausprobieren

```bash
php -S localhost:8000 -t public public/router.php
```

Dann http://localhost:8000 öffnen. Der `router.php` ersetzt beim eingebauten PHP-Server die `.htaccess`.

## Adressen

| Adresse | Seite |
|---|---|
| `/` | Startseite mit Demo, Klasse beitreten, Klasse anlegen |
| `/<code>` | Startseite der Klasse |
| `/<code>/search?q=…` | Ergebnisse (`/images`, `/ranking` für die anderen Reiter) |
| `/<code>/lucky?q=…` | „Auf gut Glück!“ |
| `/<code>/overview?q=…` | „Wie ist das entstanden?“ |
| `/<code>/<titel>-<id>` | Artikel als Website des Kindes (`/edit` zum Bearbeiten) |
| `/<code>/new` | Neuen Artikel schreiben |
| `/<code>/ads` | Eigene Anzeige |
| `/<code>/admin` | Lehrer:in-Bereich |

Die Demo-Klasse hat den Code `suche`. Ihr Lehrer:in-Code steht auf der Anmeldeseite; in der Demo kann man alles ansehen, aber nichts ändern.

## Ranking-Regeln

Regeln für Suchwörter werden **für jedes Suchwort einzeln** berechnet und addiert.

| Regel | Standard | Was zählt |
|---|---|---|
| Suchwort in Überschrift | an, 10 | je Suchwort im Titel |
| Suchwort im Text | an, 2 | je Vorkommen; optional höchstens N-mal je Wort |
| Keyword-Dichte | aus, Faktor 50 | Anteil der Suchwörter am Text × Faktor |
| Bild vorhanden | an, 5 | einmal, wenn ein Titelbild da ist |
| Optimale Textlänge | aus, 10 Pkt., Ziel 500 Wörter | volle Punkte am Ziel, 0,1 weniger je Wort Abweichung |
| Ausgehende Verweise | aus, 3 | je Verweis auf einen anderen Artikel |
| Eingehende Verweise | aus, 5 | je Verweis von einem anderen Artikel |
| Gewichtete Verweise | aus, 10 % | Anteil der Punkte der verweisenden Artikel |
| Suchwort-Spam-Strafe | aus, 50 | Abzug je Wiederholung („Drache Drache Drache“) |
| Zu viele Suchwörter | aus, ab 5 %, 50 | Abzug, wenn ein Suchwort zu viel vom Text ausmacht |
| Wiederholte Sätze | aus, 25 | Abzug je Wiederholung desselben Satzes |

## Dateien

```
public/            Webroot: index.php (alle Seiten), style.css, Favicons, .htaccess, router.php
src/               Logik: functions.php, session.php (Klassen), article.php, scoring.php (Suche & Ranking),
                   ads.php (Werbung), overview.php (Satz-Sammler & KI), view.php (Helfer für die Seiten)
views/             Seiten (deutsch beschriftet), views/partials/ für gemeinsame Teile
data/suche/        Demo-Klasse
cleanup.php        Nächtliches Aufräumen
docs/              Anforderungen
```

Code, Kommentare und Adressen sind englisch, die Oberfläche ist deutsch.

## Ideen für den Unterricht

- Erst ohne Punkte suchen lassen: Wer steht oben? Warum wohl?
- Punkte freigeben und Regeln nacheinander dazuschalten: Was ändert sich?
- Spam ausprobieren lassen – und dann die Spam-Filter einschalten.
- Verweise: Wer bekommt viele, wer keine? Ist das fair?
- Übersicht: Wer oben steht, bestimmt, was in der Übersicht steht.
- Werbung: Kann man sich nach oben kaufen? Woran erkennt man Anzeigen?

## Lizenz

MIT. Schriften über Bunny Fonts, Bilder von Unsplash.
