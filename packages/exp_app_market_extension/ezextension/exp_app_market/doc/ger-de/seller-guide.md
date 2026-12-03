# Apps verkaufen: der Verkäuferleitfaden in Kürze

Eine Zusammenfassung für Partner, die Apps in einem Exponential App Store verkaufen. Der vollständige Text ist das
[Verkäuferhandbuch](../SELLER_HANDBOOK.md) (Englisch); verbindlich ist die Verkäufervereinbarung. Bezahlte Verkäufe
öffnen, sobald die Verkäufervereinbarung, die Käuferbedingungen und die Ergänzung der Datenschutzerklärung auf Englisch
und Deutsch veröffentlicht sind ([LAUNCH.md](../LAUNCH.md)).

Die Oberfläche ist noch überwiegend auf Englisch; Reiter und Felder stehen hier so, wie der Store sie zeigt.

English: [../seller-guide.md](../seller-guide.md).

## 1. Verkäufer werden

- **Partnerstatus.** Verkaufen setzt ein aktives Partner-Abonnement des Programms des Stores voraus:
  - **appstore.exponential.earth**: Exponential Partner;
  - **appstore.se7enx.com**: 7x Partner.

  Die Stufen und Preise stehen auf https://exponential.earth/partner. Sie können beiden Programmen beitreten und eine
  App in beiden Stores anbieten. Höhere Stufen bringen eine niedrigere Provision (wie vom Store veröffentlicht), eine
  hervorgehobene Platzierung auf Discover (Silver, Gold, Platinum) und eine schnellere Prüfung. Endet Ihr
  Partner-Abonnement, stoppen neue Verkäufe sofort, und Ihre Apps werden nach 30 Tagen ausgeblendet; Ihre Käufer
  behalten ihre Lizenzen, Updates und Garantien. Nach Vereinbarung kann das Store-Team die Partnervoraussetzung für
  einen Verkäufer aufheben; das Dashboard zeigt dann neben der Stufe „not required for you".
- **Verkäuferbedingungen.** Füllen Sie im Verkäufer-Dashboard Ihr Profil aus (`market/seller/profile`): Ihren
  rechtlichen Namen und Ihre Anschrift (sie stehen auf Ihren Rechnungen), Ihr Land, Ihre Steuernummer, eine
  E-Mail-Adresse für Verkäufe und Erstattungen, eine Support-E-Mail-Adresse für Ihre Käufer, und akzeptieren Sie die
  Verkäufervereinbarung. Drücken Sie dann **Connect Stripe**: Stripe fragt Bankkonto und Identität auf seiner eigenen
  Seite ab, und Ihr Auszahlungskonto gilt als geprüft, sobald Stripe es bestätigt (ohne Schritt des Stores). PayPal ist
  stattdessen möglich (der Store prüft die Adresse). Solange das Profil unvollständig ist, nennt das Dashboard, was fehlt
  („Before you can sell").
- **Die Steuerregeln entstehen aus Ihrem Land**: Ihre inländische Umsatzsteuer für Käufer Ihres Landes, das
  Reverse-Charge-Verfahren für Unternehmen im übrigen EU-Ausland (ihre USt-IdNr. wird an der Kasse in VIES geprüft), die
  Umsatzsteuer des Käuferlandes für Verbraucher in der EU (One-Stop-Shop), keine Steuer anderswo. Ändern Sie sie nur auf
  Rat Ihres Steuerberaters (das JSON unter „Tax rules" im Profil; siehe MONEY.md der Erweiterung).
- **Eine Einladung des Stores.** Hat der Store ein Verkäuferprofil für Sie vorbereitet (eine App in Ihrem Namen), sendet
  er Ihnen einen Einladungslink: öffnen, Konto anlegen oder anmelden, und das Profil gehört Ihnen. Der Link gilt einmal
  und 14 Tage. Trägt der Store Ihre Verkäufe in der Zwischenzeit, bleibt Ihre App im Verkauf, während Sie das Profil
  vervollständigen; Ihre Verkäufe werden für Sie verbucht und ausgezahlt, sobald Stripe verbunden ist.

## 2. Eine App anbieten

1. **Das Paket in die Registry bringen**: Reichen Sie sein Git-Repository auf packages.exponential.earth oder
   packages.se7enx.com ein (siehe die Registry-Seite,
   [exp_package_registry doc/ger-de/registry.md](https://github.com/se7enxweb/exp_package_registry/blob/main/doc/ger-de/registry.md)).
   Jede Version durchläuft die automatischen Prüfungen der Registry. Halten Sie den Quellcode unter GPLv2+ (ob Sie ihn
   veröffentlichen, entscheiden Sie); private Pakete sind die Ausnahme des Stores, nach Vereinbarung.
2. **Zum Store hinzufügen**: aus dem Paket in der Registry heraus (die Verkäuferseite neben dem Paket, Abschnitt 8).
3. **Beschreiben und bepreisen** im Reiter Apps des Dashboards (`market/seller/apps`): Titel, Zusammenfassung,
   Preismodell, Preis, Währung, Verlängerung (einmalig, monatlich, jährlich), Testtage, Stufen, Garantietage (90 oder
   mehr), Support-Kanal, erste Antwort innerhalb (Stunden), Sicherheitskorrekturen innerhalb (Tage, höchstens 14), neue
   Hauptversionen und der Upgrade-Rabatt, die Kompatibilität (Exponential, PHP, Datenbanken) und, wenn Sie möchten,
   Ihre eigene Garantie.
4. **An die Prüfung von 7x senden** („Send to the 7x review"). Das 7x-Team prüft die erste Version und jede neue
   Hauptversion (Sicherheit, GPL oder die Ausnahme für private Pakete, Dokumentation, Kompatibilität) und gibt sie frei
   oder lehnt sie mit Hinweisen ab. Eine freigegebene App wird gelistet.

## 3. Preismodelle

- **Einmaliger Kauf**: standardmäßig lebenslange Updates jeder Version.
- **Abonnement**: monatlich oder jährlich, mit automatischer Verlängerung und optionaler kostenloser Testzeit.
- **Kostenlos mit bezahltem Support.**
- **Stufen.**

Sie legen einen Preis in einer Währung fest; Käufer zahlen in Ihrer Währung, und ihr Zahlungsanbieter rechnet um.
Aktions- und Einführungspreise sowie Gutscheine bestimmen Sie. Für **neue Hauptversionen** wählen Sie eine von drei
Möglichkeiten, die die App-Seite vor dem Kauf nennt: kostenlose Upgrades (die Voreinstellung), ein Rabatt für Besitzer
der vorigen Hauptversion oder der volle Preis.

## 4. Bundles

Ein Bundle ist eine Lizenz für mehrere Pakete: Eine App nennt die weiteren Pakete, die ein Kauf öffnet. Der
Lizenzschlüssel gilt dann für alle, die App-Seite und die Abfrage des Stores zeigen sie, und der App Store eines Käufers
legt den Schlüssel für jedes Paket des Bundles ab. Das Team des Stores legt das Bundle fest, wenn es die App listet:

```bash
./console ext:exp_app_market:app <vendor/name> --seller=<Benutzer-ID> --bundle=a/b,c/d
```

## 5. Garantiezeit, Support, Garantien

- **Garantiezeit:** mindestens 90 Tage Fehlerbehebung (gern mehr).
- **Support:** eine angegebene Zeit bis zur ersten Antwort, Ihre Warteschlange im Helpdesk des Stores, eine
  Installationsanleitung, Benutzerdokumentation, ein Änderungsprotokoll und eine aktuelle Kompatibilitätsangabe
  (Exponential-, PHP- und Datenbankversionen). Käufer erreichen Sie auch per Mail und über den Katalyst-Kundenbereich.
- **Garantien**, vor dem Kauf angezeigt und mit jeder Lizenz gespeichert:
  - 14 Tage Geld zurück: Eine Anfrage kommt zuerst zu Ihnen; Sie haben 3 Tage, um zu erstatten oder abzulehnen, danach
    entscheidet der Store anhand des Ticketverlaufs, endgültig;
  - funktioniert wie beschrieben und Kompatibilität: eine Erstattung oder eine Korrektur, auch nach 14 Tagen;
  - Sicherheitskorrekturen innerhalb von 14 Tagen, jeder Schweregrad, während der Garantiezeit; eine versäumte Frist
    nimmt die App aus dem Angebot;
  - Treuhand: Verschwinden Sie, übernimmt der Store die Sicherheitskorrekturen, übergibt die App einem anderen Partner
    oder veröffentlicht sie als freien GPL-Community-Fork.

Bestätigte Ansprüche und versäumte Sicherheitsfristen sind Verwarnungen (Strikes); drei Verwarnungen innerhalb eines
Jahres nehmen Sie und Ihre Apps aus dem Angebot. Ihre öffentliche Verkäuferbewertung (0-100) setzt sich aus den
Bewertungen Ihrer verifizierten Käufer, Ihrer Erstattungsquote, Ihrer Antwortzeit auf Erstattungsanfragen und Ihren
Verwarnungen zusammen; unter 5 Verkäufen steht dort „new seller".

## 6. Geld in Kürze

Zuerst gehen die Zahlungsgebühren ab, dann die Provision des Stores (15 %, bei höheren Partnerstufen weniger, wenn
veröffentlicht); der Rest gehört Ihnen, mit der Steuer. Beispiel: USD 99,00, keine Steuer, Kartengebühr 3,17:
Provision 14,37, Sie erhalten 81,46. Nach Vereinbarung kann das Store-Team für einen Verkäufer eine eigene Provision
festlegen (bis hinunter auf 0 %); die Übersicht des Dashboards zeigt die für Sie geltende Store-Provision, und jeder
Verkauf speichert seinen Satz. Mit 0 % erhalten Sie im selben Beispiel 95,83. Rechnungen werden in Ihrem Namen und in
Ihrem Nummernkreis ausgestellt; Sie führen
die Steuer ab. Auszahlungen erfolgen monatlich, je Währung, über PayPal oder Stripe; 10 % werden bis 30 Tage nach dem
Monat einbehalten. Einzelheiten: [MONEY.md](../MONEY.md) (Englisch).

## 7. Das Verkäufer-Dashboard (market/seller)

| Reiter | |
|---|---|
| Overview | Aufrufe (30 Tage), Checkouts, Käufe, Konversion, Downloads, offene Erstattungsanfragen, Verkäuferbewertung, Partnerstufe und ihr Ende, Umsatz je Währung (Verkäufe, brutto, Ihr Anteil, erstattet) |
| Apps | Status und Prüfstatus jeder App, ihre Beschreibung, Preise, Garantiezeit, Support und Garantien; „Send to the 7x review" |
| Sales | jede Zahlung: Datum, Art, bezahlt mit, brutto, Gebühr, Steuer, Provision, Ihr Anteil, Rechnung |
| Payouts | je Monat: brutto, Gebühren, Provision, Erstattungen, netto, einbehalten, freigegeben, zahlbar, Status, die Provisionsrechnung |
| Refunds | Erstattungsanfragen, die Sie innerhalb von 3 Tagen beantworten |
| Reviews | Rezensionen verifizierter Käufer und der Community, und Ihre Antworten |
| Profile | rechtlicher Name, Anschrift und Land, Steuernummer, E-Mail für Verkäufe und Support, die Verkäufervereinbarung, Connect Stripe, die aus Ihrem Land erstellten Steuerregeln |

## 8. Die Verkäuferseite der Registry

In der Registry (packages.exponential.earth, packages.se7enx.com), angemeldet als Betreuer eines Pakets:

- **Your packages** (`registry/seller`): Ihre Pakete mit den Lizenzschlüsseln, die sie öffnen, nach Status (mit ihren
  Verwendungen und der letzten Verwendung), die Downloads, die Prüfungen der neuesten Version und ein Link zum
  Verkäufer-Dashboard des Stores.
- **Licenses** auf der Seite eines Pakets (`registry/package/<vendor>/<name>`), für seine Betreuer und die
  Administratoren: dasselbe für dieses eine Paket.

## Siehe auch

- [SELLER_HANDBOOK.md](../SELLER_HANDBOOK.md): das vollständige Verkäuferhandbuch (Englisch)
- [SELLERS.md](../SELLERS.md): Partner, Prüfung, Verwarnungen, Verkäuferbewertung, Rezensionen, Support (Englisch)
- [MONEY.md](../MONEY.md) und [PAYMENTS.md](../PAYMENTS.md): Aufteilung, Steuer, Rechnungen, Auszahlungen; die
  Zahlungsanbieter (Englisch)
- [licensing.md](licensing.md): wie Lizenzschlüssel funktionieren
