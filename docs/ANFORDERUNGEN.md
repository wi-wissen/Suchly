# Suchly – Anforderungen für die Neugestaltung

Stand: 06.12.2026
Mockup: https://claude.ai/artifact/7Kdd2WPnaKHatennJxRY8Q

> **Status:** Alle mit ✅ markierten Punkte sind im Branch `claude/gallant-keller-rnej8q` umgesetzt (siehe Pull Request #1).
> Die echte KI ist mit OpenRouter getestet. Modell: `deepseek/deepseek-v4-flash` ohne Nachdenken – im Test etwa 2,5-mal günstiger pro Übersicht als `openai/gpt-oss-20b`, schneller und mit kürzeren Sätzen.
> Für die offenen Fragen (❓) ist jeweils eine vorläufige Lösung eingebaut, siehe Abschnitt 7.

Legende: ✅ entschieden · ❓ offen · ❌ verworfen

---

## 1. Grundsätze

- ✅ Zielgruppe sind Schüler:innen der 7./8. Klasse. Alles so einfach wie möglich, keine Funktionen „weil Google das auch hat“.
- ✅ Nur Funktionen, die man didaktisch erklären kann. (Deshalb z. B. keine „Ähnlichen Fragen“.)
- ✅ Die Lehrer:in muss den Bereich für Lehrer:innen leicht finden, die Seiten sind aber vor allem aus Sicht der Schüler:innen gedacht.
- ✅ Stack bleibt: PHP ohne Framework, Alpine.js, Markdown-Dateien. Kein Build-Schritt, Ausrollen per Hochladen. Docker höchstens als optionale Zugabe.
- ✅ Nur eine Domain (`suchly.wi7.net`). Alle Seiten liegen in Ordnerpfaden: `/klassencode/artikel-slug`. Keine Subdomains, auch nicht simuliert.
- ✅ Schreibweise „Lehrer:in“ (nicht „Lehrkraft“).
- ❓ Begriffe auf der Oberfläche: „Klasse“, „Klassen-Code“, „Lehrer:in-Code“ statt „Session“ und „Admin-Token“. Im Code dürfen die alten Namen bleiben. (Vorschlag, noch nicht bestätigt.)
- ✅ Die Drachen-Demo bleibt: geschlechterneutral und verspielt. „Schule der Zukunft 2050“ ist ein Beispiel für eine Klasse.

## 2. Optik

- ✅ **Suchmaschine als Mischung aus alt und neu, nach einer festen Regel:**
  - **Grundgerüst im älteren Google-Stil (Retro):** eckige graue Knöpfe (2 px Radius), blaue Hauptknöpfe, eckiges Suchfeld mit blauem Lupenknopf, graue Fußzeile, Häkchen statt Schiebeschalter, bunte Wortmarke „Suchly“. Gilt für Startseiten, Formulare und den Lehrer:in-Bereich.
  - **Ergebnisliste modern:** Jeder Treffer hat ein rundes Website-Symbol in der Farbe, die das Kind für seine Website gewählt hat. Darüber stehen Name der Website und Adresse, dann Titel und Textausschnitt. Anzeigen sehen aus wie heute bei Google („Gesponsert“ darüber). Die Übersicht steht in einem hellblauen, abgerundeten Kasten.
- ✅ **Artikel = eigene Website des Kindes** mit eigener Farbe und Schrift. Von Suchly bleibt nur eine schmale dunkle Leiste oben: zurück zur Suche, Adresse, Platz/Punkte (falls freigegeben), Bearbeiten.
- ✅ **Editor = einfacher Website-Baukasten** (WordPress-artig), bewusst nicht im Google-Stil.
- ✅ **Favicon:** Lupe als SVG, **Variante A** (Ring in den vier Farben der Wortmarke, grauer Griff). Daraus werden auch die PNG-Größen erzeugt, die bisherigen Favicon-Dateien werden ersetzt.

## 3. Seiten

### A · Öffentliche Startseite (ohne Klasse)
- ✅ Logo und Suchfeld mit **fest vorgegebenem „drache“** (nicht änderbar) → Knopf „Demo ausprobieren“.
- ✅ Kurze Erklärung in drei Schritten:
  1. Die Lehrer:in legt eine Suchmaschine für die Klasse an.
  2. Die Klasse schreibt Artikel und verweist aufeinander.
  3. Alle suchen und vergleichen.
- ✅ Kasten „Mit deiner Klasse mitmachen“ (Klassen-Code eingeben).
- ✅ Kasten „Für Lehrer:innen: eigene Klasse anlegen“ (Thema eingeben, Hinweis auf nächtliche Löschung).

### B · Klasse angelegt (Lehrer:in)
- ✅ Klassen-Code groß (für Tafel/Beamer) und Link zum Kopieren.
- ✅ Lehrer:in-Code getrennt davon, mit Hinweis „nicht weitergeben“ und dass die Klasse nachts gelöscht wird.
- ✅ Weiter zu den Einstellungen.

### 1 · Startseite der Klasse
- ✅ Keine Erklärung mehr, nur „Thema eurer Klasse: … · N Artikel“.
- ✅ Suchfeld mit der Standardsuche vorausgefüllt. Knöpfe „Suchly-Suche“ und „Auf gut Glück!“.
- ✅ „Auf gut Glück!“ öffnet direkt den Artikel auf Platz 1 der eingegebenen Suche (wie bei Google).
- ✅ Oben: „Artikel schreiben“ / „Meine Website“ und „Lehrer:in-Bereich“.

### 2 · Ergebnisseite
- ✅ Treffer im modernen Aufbau: Website-Symbol, Name der Website und Adresse, darunter Titel (blau) und Textausschnitt mit **fett** markierten Suchwörtern. Der Name des Kindes steht vor dem Textausschnitt.
- ✅ Reiter **Alle · Bilder · Rangliste**.
  - **Bilder:** die Titelbilder der Artikel in derselben Reihenfolge wie bei „Alle“. Artikel ohne Titelbild fehlen (mit Hinweis).
  - **Rangliste:** Tabelle aller Artikel, eine Spalte pro aktiver Regel, mit Gesamtpunkten und Balken. Nur sichtbar, wenn die Punkte freigegeben sind. Knopf „Groß auf dem Beamer zeigen“.
- ✅ Oben ggf. Anzeigen („Gesponsert“), danach die Übersicht (siehe 7), danach die Treffer.
- ✅ Spam-Treffer werden mit „Spam-Verdacht“ gekennzeichnet.
- ✅ Wenn ein Suchwort in einem Treffer fehlt: „Fehlt: ~~wort~~“.
- ✅ **Punkte nur, wenn die Lehrer:in sie freigegeben hat** (siehe 9). Dann:
  - Jedes Ergebnis hat einen Knopf „Platz X · Y Punkte ▾“.
  - Ein Klick zeigt die Erklärung rechts in der Seitenleiste: Punkte pro Suchwort (Überschrift/Text), Bild, Verweise, Spam-Filter, Gesamt und ein Tipp (z. B. „Bis Platz 1 fehlen 195 Punkte“).
  - Ohne Auswahl steht rechts „So rankt Suchly“ mit den aktiven Regeln.
  - Bei einer Anzeige erklärt die Seitenleiste, warum sie oben steht (Gebot, nicht Punkte; Platz ohne Anzeige).
  - Auf dem Handy öffnet sich die Erklärung unter dem Ergebnis.
- ❌ Kein Schalter „Punkte zeigen“ für die Kinder.
- ❌ Keine „Ähnlichen Fragen“.

### 3 · Artikel als eigene Website
- ✅ Kopf in der gewählten Farbe und Schrift, Überschrift, Teaser, ein Titelbild, Text.
- ✅ Verweise auf Mitschüler:innen sind echte Links im Text.
- ✅ Seitenleiste: „verweist auf“ und „Wer verweist hierher?“ (mit Hinweis, dass das Punkte bringt).
- ❓ Vorschau beim Darüberfahren über einen Verweis (im Mockup gezeichnet; optional).
- ✅ Label „Mit KI erstellt“, wenn das Kind das Häkchen gesetzt hat.

### 4 · Meine Website bearbeiten (Editor)
- ✅ Felder: Überschrift, Unterüberschrift (Teaser), **genau ein Titelbild** (Unsplash), Text.
- ✅ Das Textfeld zeigt die Formatierung direkt an (fett ist fett, Zwischenüberschriften sind groß, Verweise sind farbige Namensschilder). Die Kinder sehen keine Markdown-Zeichen.
- ✅ Gespeichert wird weiter **Markdown**. Eingefügter Text kommt ohne fremde Formatierung an; Markdown aus einer KI (`**fett**`, `## Zwischenüberschrift`) wird beim Einfügen gleich umgewandelt.
- ✅ Kleine Werkzeugleiste über dem Text: **Fett**, **Zwischenüberschrift**, **@ Mitschüler:in verlinken**.
- ✅ `@Name` tippen öffnet eine Auswahl der Artikel der Klasse.
- ✅ Rechts: Name der Website, Farbe (5 Farben), Schrift (Klassisch, Modern, Verspielt, Technik), Checkliste zur Aufgabe, Häkchen „Ich habe beim Schreiben KI benutzt“.
- ✅ Nur ein Knopf **„Speichern“**.
- ❌ Keine Vorschau, kein „Veröffentlichen“, keine Block-Leiste, keine mehreren Bilder.
- ❓ Woher kommt die Checkliste? (Fest, oder legt die Lehrer:in sie pro Klasse fest?)

### 5 · Übersicht über den Ergebnissen
- ✅ **Satz-Sammler (Standard, immer an, kostenlos):** Aus den 3 besten Treffern wird jeweils der Satz mit den meisten Suchwörtern genommen und zusammengesetzt, mit Quellen [1] [2] [3].
- ✅ Seite „Wie ist das entstanden?“ zeigt die Schritte: Suchanfrage → Regel → Sätze mit Trefferzahl → Ergebnis. Lerneffekt: Wer oben steht, bestimmt, was in der Übersicht landet.
- ✅ **Echte KI (optional):**
  - OpenAI-kompatible Schnittstelle. In `config.php` stehen **Basis-URL**, Schlüssel und Modell (kein OpenAI-Zwang).
  - Ohne Eintrag gibt es nur den Satz-Sammler.
  - Auch wenn sie eingerichtet ist, ist die KI für jede Klasse erst **aus**. Die Lehrer:in schaltet sie im Reiter „Übersicht“ ein: erst nach einem Datenschutzhinweis (Suchanfrage und die 3 besten Artikel gehen an den Anbieter, z. B. OpenRouter) und einem Häkchen „Ich habe den Hinweis gelesen“.
  - Ist die KI eingeschaltet, entsteht die Übersicht automatisch, wenn die Lehrer:in sucht und es zu diesen Suchwörtern noch keine gibt. Die Ergebnisse erscheinen sofort; die KI-Übersicht wird im Hintergrund nachgeladen (Platzhalter „Die KI-Übersicht wird erstellt …“). Das Ergebnis wird gespeichert, damit es nur einmal kostet. Obergrenze pro Tag (z. B. 5).
  - Kinder sehen bei derselben Suche die gespeicherte Antwort mit dem Hinweis „Gespeicherte Antwort vom … Seitdem können sich die Artikel und die Rangliste geändert haben.“ Die Lehrer:in hat dort den Knopf „Neu erzeugen“.
  - Fester Prompt als **Systemnachricht**. Suchanfrage und Artikel kommen getrennt als **User-Nachricht**, damit sie den Auftrag nicht ändern können; Anweisungen in Artikeln soll die KI nicht befolgen. Prompt und Quellen sind für die Kinder sichtbar.
  - Grenzen gegen Spam: Suchanfrage höchstens 100 Zeichen, jeder Artikel höchstens 2000 Zeichen (Rest abgeschnitten), Antwort höchstens 1000 Tokens (inklusive Nachdenken) und höchstens 600 Zeichen.
  - Nachdenken aus (`AI_REASONING_EFFORT = 'off'`). Bei `gpt-oss-20b` lässt es sich nicht abschalten, nur mit `low` verkürzen – viele Rechenzentren ignorieren das aber.
  - Namen werden nicht ersetzt.

### 6 · Werbung
- ✅ Die Lehrer:in schaltet Werbung ein und legt das **Werbebudget pro Kind in Euro** fest (Vorschlag: 20 €).
- ✅ Vorlagen für übliche Klickpreise (Richtwerte):
  - Hobby & Fantasy (z. B. Drachen): 0,10–0,50 €
  - Schule & Bildung: 0,50–1,50 €
  - Auto & Technik: 1,50–3,00 €
  - Sehr umkämpft (z. B. Versicherungen): ab 5 €
- ✅ Jedes Kind kann für **seinen** Artikel eine Anzeige schalten: Suchwörter wählen und ein Gebot pro Klick abgeben.
- ✅ Regeln:
  - Das höchste Gebot gewinnt, höchstens 2 Anzeigen pro Suche.
  - Abgerechnet wird pro Klick. Ist das Budget leer, verschwindet die Anzeige.
  - Klicks auf die eigene Anzeige zählen nicht.
- ✅ Die Anzeige ist als „Gesponsert“ gekennzeichnet und hat keinen Einfluss auf die Punkte.
- ✅ Die Werbeseite zeigt: Budget, Gebote der anderen, Vorschau der Anzeige, Statistik (gezeigt, Klicks, bezahlt).
- ❌ Keine Spiel-Taler.

### 7 · Lehrer:in-Bereich
In einzelne Seiten mit Menü links aufgeteilt (nicht alles untereinander):
- ✅ **Klasse:** Klassen-Code, Häkchen **„Punkte für die Klasse freigeben“** (Aus = Suchly sieht aus wie eine normale Suchmaschine. An = Punkte und Erklärungen überall sichtbar), Thema, Standardsuche.
- ✅ **Ranking-Regeln:**
  - **Alle bisherigen Regeln bleiben unbedingt erhalten** (mit Häkchen und ihren Einstellwerten), nur in Schritte gruppiert:
    - Schritt 1 · Suchwörter: Suchwort in Überschrift · Suchwort im Text · Keyword-Dichte (Faktor)
    - Schritt 2 · Gestaltung: Bild vorhanden · Optimale Textlänge (Ziel-Wortanzahl und Punkte)
    - Schritt 3 · Verweise: Eingehende Verweise · Ausgehende Verweise · Gewichtete Verweise (Faktor in %)
    - Schritt 4 · Spam-Filter: Suchwort-Spam-Strafe (pro Vorkommnis)
  - Neu dazu (als zusätzliche Regeln, ersetzen nichts): Obergrenze „höchstens N-mal je Suchwort“ bei „Suchwort im Text“ · „Zu viele Suchwörter“ (ab X % Anteil, Abzug) · „Wiederholte Sätze“ (Abzug je Wiederholung).
  - Gespeichert wird erst mit dem Knopf „Speichern“. Daneben die aktuelle Rangliste, die sich nach dem Speichern ändert.
- ✅ Meldungen wie „Gespeichert.“ erscheinen als kleiner Hinweis unten rechts, der von selbst verschwindet. Das Layout verrutscht dadurch nicht. Fehler bleiben oben stehen.
- ✅ **Werbung:** ein/aus, Budget, Preisvorlage, Budget zurücksetzen.
- ✅ **Übersicht:** Satz-Sammler immer an. Echte KI nur, wenn in `config.php` eingerichtet und von der Lehrer:in nach dem Datenschutzhinweis eingeschaltet.
- ✅ **Artikel:** Liste mit Bearbeiten und Löschen.

## 4. Suche und Ranking

- ✅ **Freie Suche.** Die Lehrer:in gibt eine Standardsuche vor, die im Feld vorausgefüllt ist. Die Kinder können sie ändern; „zurücksetzen“ führt zur Standardsuche zurück.
- ✅ **Mehrere Suchwörter:** Jedes Wort wird einzeln gewertet (Überschrift und Text).
- ✅ **Anführungszeichen:** `"schule der zukunft"` findet nur genau diese Wortfolge und zählt als ein Suchbegriff. Das ist wichtig.
- ❌ Weitere Suchoperatoren (`-`, `site:`, `OR` …) sind nicht nötig.
- ✅ Groß- und Kleinschreibung spielt keine Rolle (wie bisher).
- ❓ Teilwörter: Bisher findet „schule“ auch „Schulen“ oder „Grundschule“ (Suche nach Teiltext). Soll das so bleiben, oder nur ganze Wörter?
- ✅ **Spamfilter verbessern:**
  - Die bisherige Suchwort-Spam-Strafe bleibt.
  - Neu, einzeln abschaltbar: Ein Suchwort zählt im Text höchstens N-mal (Vorschlag 10) · Abzug, wenn die Suchwörter einen zu großen Anteil am Text haben · Abzug für jede Wiederholung desselben Satzes.
  - Die Begründung wird angezeigt (z. B. „Zu viele Suchwörter: 64 %“, „Wiederholte Sätze: 8 ×“).

## 5. Ideen des Kollegen – Stand

| Idee | Entscheidung |
|---|---|
| Thema „Schule der Zukunft 2050“ | ✅ als Beispiel für eine Klasse. Die Demo bleibt beim Drachen. |
| Mehrere Suchwörter mit eigenen Punkten | ✅ siehe 4 |
| Verlinkungen besser gestalten | ✅ @Name im Text, „verweist auf“ / „wer verweist hierher“ |
| Gegen Bezahlung nach oben, gekennzeichnet als gesponsert | ✅ Werbung mit Euro-Budget, siehe 3.6 |
| Kennzeichnung „KI“ | ✅ Häkchen „Ich habe KI benutzt“ → Label am Artikel. Dazu Übersicht mit Satz-Sammler / optionaler KI. |
| Spamfilter verbessern | ✅ siehe 4 |
| Leitfragen der Aufgabe als „Ähnliche Fragen“ | ❌ nicht erklärbar, gestrichen |

## 6. Verworfen

- „Ähnliche Fragen“
- Aussehen wie Google News
- Subdomains pro Artikel
- Block-Editor, mehrere Bilder, Vorschau, „Veröffentlichen“
- Spiel-Taler (stattdessen Euro)
- Schalter „Punkte zeigen“ für Kinder (stattdessen Freigabe durch die Lehrer:in)
- Rein retro gestaltete Ergebnisliste (stattdessen die Mischung, siehe 2)

## 7. Offene Fragen (mit vorläufiger Lösung im Code)

1. Begriffe „Klasse“ / „Klassen-Code“ / „Lehrer:in-Code“ bestätigen. → Vorläufig so auf der Oberfläche verwendet.
2. Teilwörter oder nur ganze Wörter bei der Suche? → Vorläufig wie bisher Teilwörter („schule“ findet auch „Grundschule“).
3. Checkliste im Editor: fest oder von der Lehrer:in festgelegt? → Vorläufig: feste Punkte (Überschrift und Unterüberschrift, Titelbild), dazu „mind. N Sätze“ und „mind. N Verweise“, die die Lehrer:in im Reiter „Klasse“ einstellt (Standard 8 und 3).
4. Datenschutz bei echter KI. → Die Lehrer:in schaltet die KI pro Klasse ausdrücklich ein, nach einem Hinweis, dass die Texte an den Anbieter (z. B. OpenRouter) gehen. Namen werden nicht ersetzt. Mit der Schule klären, welcher Anbieter erlaubt ist.
5. Vorschau beim Darüberfahren über einen Verweis (3.3). → Nicht eingebaut.
