# Lizenzen: wie Lizenzschlüssel funktionieren

Was eine Lizenz eines Exponential App Stores einem Käufer gibt, wie ihr Schlüssel die Registry öffnet und wie Sie eine
lizenzierte App mit Composer installieren. Die technischen Einzelheiten stehen in [LICENSES.md](../LICENSES.md)
(Englisch).

English: [../licensing.md](../licensing.md).

## Eine Lizenz und ihr Schlüssel

- **An den Käufer gebunden.** Eine Lizenz gehört zum Konto des Käufers im Store (appstore.exponential.earth oder
  appstore.se7enx.com). Sie ist an keine Website und keine Domain gebunden.
- **Unbegrenzt viele Websites.** Eine Lizenz gilt auf jeder Website, die dem Käufer gehört. Der Schlüssel darf nicht
  weitergegeben werden: der GPL-Code schon, der Dienst nicht. Downloads werden mit einer gehashten Adresse
  protokolliert, und ungewöhnliche Muster werden dem Team des Stores gemeldet.
- **Von der Registry erzeugt.** Die Registry erzeugt den Schlüssel für den Kauf, beschränkt auf das Paket der App (und
  jedes Paket eines Bundles), den Käufer und, bei einem Abonnement, das Ende des bezahlten Zeitraums. Die Registry
  speichert nur seinen SHA-256-Hash.
- **Einmal ausgeliefert.** Der Schlüssel wird einmal auf der Rückkehrseite des Stores gezeigt und einmal mit der
  Quittung gemailt; ein Kauf aus der Administration einer Website übergibt ihn einmal an diese Website, die ihn unter
  Setup > Secrets als `appstore_license_<vendor>_<name>` ablegt.
- **Nur beim Download geprüft.** Die Registry prüft den Schlüssel, wenn Composer (oder git_manager oder ein signierter
  Download-Link) eine Version holt. Installierte Apps melden sich nie beim Store, und auf einer Website hört nichts
  wegen der Lizenz auf zu funktionieren.

## Was eine Lizenz abdeckt

| Art | Updates | Wann sie endet |
|---|---|---|
| Einmaliger Kauf (`lifetime`) | jede Version, es sei denn, der Verkäufer berechnet neue Hauptversionen: dann bis zur zuletzt gekauften Hauptversion | nie; eine Erstattung widerruft sie |
| Abonnement | jede Version, solange es läuft | am Ende des bezahlten Zeitraums, wenn es nicht verlängert wird |

- **Verlängerung.** Ein Abonnement verlängert sich monatlich oder jährlich über den Zahlungsanbieter, und jede
  Verlängerung setzt die Lizenz und ihren Schlüssel auf das neue Ende des Zeitraums: Derselbe Schlüssel gilt weiter.
  Krypto-Abonnements (TRON) verlängern sich nicht von selbst; vor dem Ende des Zeitraums kommt eine Erinnerung mit
  einem Zahlungslink.
- **Nach dem Ende eines Abonnements** läuft die App in der zuletzt erhaltenen Version weiter. Downloads, Updates und
  Support ruhen bis zu einer Verlängerung. Ein Abonnement lässt sich jederzeit kündigen und bleibt bis zum Ende des
  Zeitraums aktiv.
- **Nach einer Erstattung** werden die Lizenz und ihr Schlüssel widerrufen: Die Registry lehnt den nächsten Download
  ab. Der installierte GPL-Code läuft weiter.

## Eine lizenzierte App mit Composer installieren

Die App-Seite des Stores und die Quittung nennen die Registry der App (packages.exponential.earth oder
packages.se7enx.com). Fügen Sie die Registry und den Schlüssel hinzu und verlangen Sie dann das Paket:

```bash
composer config repositories.exp-market composer https://packages.exponential.earth
composer config http-basic.packages.exponential.earth token <Schlüssel>
composer require <vendor/package>
```

Der Benutzername ist `token`, der Schlüssel ist das Passwort. `composer config` schreibt den Schlüssel in die auth.json
des Projekts (oder mit `--global` in Ihre globale); halten Sie diese Datei aus der Versionsverwaltung heraus.

### COMPOSER_AUTH: der Schlüssel nur für einen Lauf

Um den Schlüssel aus jeder Datei herauszuhalten, geben Sie ihn Composer für den einen Befehl in der Umgebung mit:

```bash
COMPOSER_AUTH='{"http-basic":{"packages.exponential.earth":{"username":"token","password":"<Schlüssel>"}}}' \
    composer update <vendor/package> --with-dependencies
```

Genau das tut der App Store einer Website von selbst: Für eine Installation oder Aktualisierung einer App, deren
Schlüssel die Website hat, fügt er die Registry zu den `repositories` der composer.json hinzu (als `registry-<Host>`)
und gibt Composer den Schlüssel in `COMPOSER_AUTH` nur für diesen Lauf. Der Schlüssel wird nie in eine Datei oder in
das Protokoll des Laufs geschrieben und wird aus der Umgebung entfernt, wie auch immer der Lauf endet.

### git_manager und manuelle Downloads

- git_manager verwendet denselben Schlüssel für lizenzierte Git-Installationen (die Git-Methode des App Stores).
- Die Kontoseite des Stores (`market/account`) erzeugt signierte Download-Links zur ZIP-Datei einer Version, gültig 24
  Stunden, für eine Installation ohne Composer.

## Siehe auch

- [LICENSES.md](../LICENSES.md): Schlüssel, lizenzierte Installationen, signierte Downloads, Kauf aus der
  Administration einer Website (technisch, Englisch)
- Der Käuferleitfaden: [exp_app_store doc/ger-de/buyer-guide.md](https://github.com/se7enxweb/exp_app_store/blob/main/doc/ger-de/buyer-guide.md)
- Die Registry-Seite: [exp_package_registry doc/ger-de/registry.md](https://github.com/se7enxweb/exp_package_registry/blob/main/doc/ger-de/registry.md)
