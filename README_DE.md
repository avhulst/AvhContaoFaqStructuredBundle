## ContaoFaqStructuredBundle

**Paketname:** `avh/contao-faq-structured-bundle`

**Kurzbeschreibung:** Contao Content Element für FAQ-Sektionen mit automatischer Schema.org-FAQPage-JSON-LD-Ausgabe und drei Template-Varianten (Handorgel, Bootstrap 5, Tailwind CSS). Die strukturierten Daten sind für Suchmaschinen, KI-Antwortsysteme und eigene Auswertungen maschinenlesbar. Eine eigene Darstellungsform in der Google-Suche erzeugen sie nicht mehr — siehe [Strukturierte Daten und Suchergebnisse](#strukturierte-daten-und-suchergebnisse).

---

### Zielgruppen

- **Entwickler:** Technische Integration des Bundles in Contao 5.7, Template-Anpassungen, Erweiterung der FAQ-Logik.
- **Projektmanager:** Funktionsüberblick für Kundenberatung und Projektplanung sowie eine realistische Einordnung dessen, was FAQ-Strukturdaten heute leisten und was nicht.

---

### Kernfunktionen

1. **FAQ Content Element** — Neuer Inhaltstyp `faq_structured` in der Kategorie *Texte*. Beliebig viele Frage-Antwort-Paare pro Element.
2. **Schema.org FAQPage JSON-LD** — Automatische Generierung von strukturierten Daten im FAQPage-Format. Wird im `<head>` der Seite ausgegeben.
3. **Drei Template-Varianten** — Handorgel (Standard), Bootstrap 5 Accordion, Tailwind CSS mit `<details>`-Element.
4. **Rich-Text-Antworten** — Antworten werden über TinyMCE gepflegt und unterstützen HTML-Formatierungen (Links, Listen, Fettdruck etc.).

---

### Technische Architektur

#### Verzeichnisstruktur

```
packages/AvhContaoFaqStructuredBundle/
├── .editorconfig                                  # Code-Style-Konfiguration
├── .github/workflows/ci.yml                       # GitHub-Actions-Quality-Gate
├── .gitignore                                     # Git-Ignore-Regeln
├── .gitlab-ci.yml                                 # Publishing-Job für die GitLab-Composer-Registry
├── CHANGELOG.md                                   # Changelog
├── LICENSE                                        # MIT-Lizenz
├── README.md                                      # Dokumentation (Englisch)
├── README_DE.md                                   # Dokumentation (Deutsch)
├── cliff.toml                                     # git-cliff-Changelog-Konfiguration
├── composer.json                                  # Paketdefinition, Abhängigkeiten
├── depcheck.php                                   # composer-dependency-analyser-Konfiguration
├── ecs.php                                        # Easy-Coding-Standard-Konfiguration
├── phpstan.neon                                   # PHPStan-Konfiguration (Level 6)
├── phpunit.xml.dist                               # PHPUnit-Konfiguration
├── rector.php                                     # Rector-Konfiguration
├── config/
│   └── services.php                               # Service-Autowiring
├── contao/
│   ├── dca/
│   │   └── tl_content.php                         # Backend-Felddefinitionen (Palette, Felder)
│   ├── languages/
│   │   ├── de/default.php                         # Deutsche Labels
│   │   └── en/default.php                         # Englische Labels
│   └── templates/twig/
│       ├── .twig-root                             # Namespace-Root-Marker
│       └── content_element/
│           ├── faq_structured.html.twig           # Standard-Template (Handorgel)
│           └── faq_structured/
│               ├── bootstrap.html.twig            # Bootstrap 5 Accordion
│               └── tailwind.html.twig             # Tailwind CSS Details
├── src/
│   ├── ContaoFaqStructuredBundle.php              # AbstractBundle (lädt services.php)
│   ├── ContaoManager/
│   │   └── Plugin.php                             # Bundle-Registrierung via BundlePluginInterface
│   └── Controller/
│       └── ContentElement/
│           └── FaqStructuredController.php        # Content-Element-Logik
└── tests/
    ├── Controller/ContentElement/
    │   └── FaqStructuredControllerTest.php        # Unit-Test des Controllers
    └── JsonLd/
        └── FaqPageGraphTest.php                   # Regressionstest: ein Graph-Knoten je Element
```

#### Request Flow

1. Contao rendert das Content Element `faq_structured`
2. `FaqStructuredController::getResponse()` wird aufgerufen
3. FAQ-Einträge werden aus dem serialisierten Feld `faqItems` deserialisiert; leere und fehlerhafte Einträge fallen heraus
4. Schema.org FAQPage JSON-LD wird als Array aufgebaut — inklusive elementspezifischem `identifier`
5. Template erhält: `faq_items`, `schema_org_data`, `accordion_id`
6. JSON-LD wird über `{% do add_schema_org(schema_org_data) %}` in den `<head>` injiziert

#### Abhängigkeiten

| Paket | Version | Zweck |
|---|---|---|
| `php` | ^8.3 | Mindest-PHP-Version |
| `contao/core-bundle` | ^5.7 | Contao-Framework |
| `doctrine/dbal` | ^3.6 \|\| ^4.0 | `MySQLPlatform`-Konstante für die `faqItems`-Blob-Spalte |
| `mvo/contao-group-widget` | ^1.6 | Wiederholbare Feldgruppen im Backend (inputType `group`) |
| `symfony/dependency-injection` | ^7.4 | Service-Konfiguration in `config/services.php` |
| `symfony/http-foundation` | ^7.4 | `Request`/`Response` im Controller |
| `symfony/http-kernel` | ^7.4 | Basisklasse `AbstractBundle` |

Die Entwicklungsabhängigkeiten (PHPUnit, `contao/test-case`, ECS, PHPStan, Rector, composer-dependency-analyser) stehen unter [Entwicklung](#entwicklung).

---

### Setup / Installation

**Voraussetzungen:**

- Contao Managed Edition 5.7
- PHP 8.3+
- `mvo/contao-group-widget` ^1.6 (wird automatisch als Abhängigkeit installiert)

**Installation:**

Das Bundle liegt als lokales Paket unter `packages/AvhContaoFaqStructuredBundle/` und wird über ein `path`-Repository in der Projekt-`composer.json` eingebunden:

```json
"repositories": {
    "local-packages": { "type": "path", "url": "packages/*", "options": { "symlink": true } }
},
"require": {
    "avh/contao-faq-structured-bundle": "*@dev"
}
```

```bash
ddev composer install
```

*Nach Änderungen an `Plugin.php` muss `ddev composer install` erneut ausgeführt werden — ein `cache:clear` reicht nicht aus.*

---

### Konfiguration & Verwendung

#### Backend-Bedienung

1. **Inhaltselement erstellen:** Im Artikelbereich ein neues Inhaltselement vom Typ **FAQ (Strukturierte Daten)** anlegen (Kategorie: *Texte*).
2. **Fragen und Antworten pflegen:** Im Abschnitt *FAQ-Einträge* beliebig viele Frage-Antwort-Paare hinzufügen. Antworten unterstützen Rich-Text (TinyMCE).
3. **Template wählen:** Über das Feld *Individuelles Template* (`customTpl`) eine der drei Varianten auswählen. Ohne Auswahl wird das Handorgel-Template verwendet.

#### Verfügbare Backend-Felder

| Feld | Typ | Beschreibung |
|---|---|---|
| `faqItems` | Group-Widget | Wiederholbare Frage-Antwort-Paare |
| `faqQuestion` | Text | Fragetext (max. 512 Zeichen, Pflichtfeld) |
| `faqAnswer` | Textarea (RTE) | Antworttext mit TinyMCE-Editor (Pflichtfeld) |

---

### Template-Varianten

| Variante | Datei | CSS/JS-Abhängigkeit | Verhalten |
|---|---|---|---|
| **Handorgel** (Standard) | `faq_structured.html.twig` | `contao-components/handorgel` (CSS + JS, wird automatisch eingebunden) | Erstes Element offen, nur ein Element gleichzeitig (`multiSelectable: false`) |
| **Bootstrap 5** | `faq_structured/bootstrap.html.twig` | Bootstrap 5 muss im Projekt vorhanden sein | Accordion mit `data-bs-toggle="collapse"`, erstes Element offen |
| **Tailwind CSS** | `faq_structured/tailwind.html.twig` | Tailwind CSS muss im Projekt vorhanden sein | Natives `<details>`/`<summary>`-Element, kein JavaScript, erstes Element offen |

#### Empfehlung zur Template-Wahl

- **Handorgel:** Eigenständige Lösung ohne Framework-Abhängigkeit. Geeignet für Projekte ohne CSS-Framework.
- **Bootstrap 5:** Wenn das Projekt bereits Bootstrap 5 nutzt. Nahtlose Integration in bestehendes Accordion-Styling.
- **Tailwind CSS:** Minimaler Footprint, kein JavaScript. Nutzt natives Browser-Verhalten (`<details>`). Ideal für Tailwind-Projekte.

---

### Schema.org / Strukturierte Daten

Das Bundle generiert automatisch **FAQPage JSON-LD** für jedes FAQ-Element. Die Struktur wird im `metadata`-Block des Templates über Contaos `add_schema_org()`-Funktion in den `<head>` eingefügt.

#### Beispiel-Ausgabe

Contao sammelt alle schema.org-Knoten einer Seite in einem gemeinsamen `@graph`. Ein FAQ-Element steuert einen `FAQPage`-Knoten bei:

```json
{
    "@context": "https://schema.org",
    "@graph": [
        {
            "@type": "FAQPage",
            "@id": "#/schema/faq-structured/42",
            "mainEntity": [
                {
                    "@type": "Question",
                    "name": "Was ist Contao?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Contao ist ein Open-Source Content Management System."
                    }
                }
            ]
        }
    ]
}
```

#### Ein Knoten je Element

Jedes `faq_structured`-Element schreibt einen eigenen `FAQPage`-Knoten mit einem stabilen Identifier der Form `#/schema/faq-structured/<tl_content.id>`, den Contao zu `@id` serialisiert.

Dieser Identifier ist keine Kosmetik. Contao legt den Knoten unter `$jsonLd['identifier'] ?? Graph::IDENTIFIER_DEFAULT` ab, und `Spatie\SchemaOrg\Graph::set()` überschreibt einen vorhandenen Eintrag ohne jede Kollisionsprüfung. Ohne eigenen Identifier landen zwei FAQ-Elemente derselben Seite beide unter `FAQPage`/`default` — das zweite ersetzt das erste stillschweigend. Das Präfix unterscheidet sich bewusst von `contao/faq-bundle`, das `#/schema/faq/<tl_module.id>` belegt.

Bekannte Grenze: Das JSON-LD wird in den Response-Context des aktuellen Requests geschrieben. Wird der Fragment-Renderer auf `esi` gezwungen und löst der Reverse Proxy das ESI-Tag tatsächlich auf, rendert das Fragment in einem eigenen Request und seine strukturierten Daten gehen verloren. Der Standard-Renderer behält den Response-Context, ab Werk tritt der Fall also nicht ein.

#### Antworttext im JSON-LD

Im JSON-LD werden Fragen und Antworten mit Contaos `HtmlDecoder` in reinen Text überführt — Insert-Tags werden aufgelöst, die Input-Encodierung wird zurückgenommen, HTML-Tags werden entfernt und Whitespace wird normalisiert. Das ist exakt die Umwandlung, die `contao/faq-bundle` für seine eigenen FAQs vornimmt (`ModuleFaq::getSchemaOrgData()`).

Die Frontend-Ausgabe bleibt davon unberührt und behält die vollständige Rich-Text-Formatierung.

#### Strukturierte Daten und Suchergebnisse

**FAQ-Rich-Results wurden abgeschafft.** Google hat die FAQ-Darstellung am 07.05.2026 aus der Google-Suche entfernt. Die Unterstützung im Rich-Results-Test und im Rich-Result-Bericht der Search Console wurde im Juni 2026 eingestellt, der Support in der Search-Console-API endet im August 2026. Die frühere Ausnahme für Behörden- und Gesundheitsseiten gilt für niemanden mehr. FAQPage-Markup erzeugt damit keine aufklappbaren Fragen mehr im Google-Suchergebnis — und dieses Bundle behauptet das auch nicht.

**Das Markup bleibt trotzdem.** Google sagt ausdrücklich, dass es keinen Grund gibt, es proaktiv zu entfernen: Strukturierte Daten, die nicht ausgewertet werden, verursachen keine Probleme in der Suche. Gründe, es weiter auszugeben:

- FAQPage ist unverändert gültiger Bestandteil des schema.org-Vokabulars. Abgeschafft wurde eine *Darstellungsform*, nicht der Typ.
- Andere Konsumenten lesen es weiterhin: andere Suchmaschinen, KI-Antwortsysteme und LLM-Crawler, Site-Search, Analyse- und Content-Audit-Werkzeuge sowie eigene Verarbeitungsketten.
- Ein Entfernen wäre ein Breaking Change für jede Installation, die das JSON-LD auswertet — ohne Gegenwert.

**Was dieses Bundle zusichert:** gültiges, maschinenlesbares FAQPage-JSON-LD im `<head>` der Seite, ein Knoten je Content-Element, jeder mit eigener `@id`. Es sichert nichts über die Darstellung in irgendeiner Suchmaschine zu.

**Das FAQ-Markup nicht in der Erwartung eines Sichtbarkeitseffekts auf weitere Seiten ausrollen.** Der belegte Hebel für Zitierbarkeit ist die in sich geschlossene Frage-Antwort-Struktur im HTML — unabhängig vom JSON-LD.

**Validierung:** ein generischer schema.org-Validator, etwa <https://validator.schema.org/>. Der Google-Rich-Results-Test meldet FAQPage nicht mehr.

---

### Entwicklung

Das Bundle bringt ein vollständiges Quality-Gate mit. Ein Befehl genügt:

```bash
composer install
composer all      # rector --dry-run, ecs check --fix, phpstan, depcheck, phpunit
```

| Befehl | Werkzeug | Zweck |
|---|---|---|
| `composer rector` | Rector + `contao/contao-rector` | Automatisiertes Refactoring, nur Dry-Run |
| `composer ecs` | `contao/easy-coding-standard` | Contao-/Symfony-Coding-Standard, korrigiert automatisch |
| `composer phpstan` | PHPStan Level 6 | Statische Analyse von `src/` und `tests/` |
| `composer depcheck` | `composer-dependency-analyser` | Ungenutzte, verdeckte und falsch platzierte Abhängigkeiten |
| `composer tests` | PHPUnit | Unit- und Regressionstests |

`tests/JsonLd/FaqPageGraphTest.php` ist der Regressionstest zum Identifier aus [Ein Knoten je Element](#ein-knoten-je-element): Er durchläuft Contaos echte `SchemaOrgRuntime`-/`JsonLdManager`-Kette und prüft, dass zwei Elemente zwei `FAQPage`-Knoten ergeben. Entfernt man den Identifier im Controller, schlägt er mit einem Knoten fehl — genau der ursprüngliche Fehler.

Die CI führt alle fünf Schritte in ihrer nicht-verändernden Form auf PHP 8.3 aus, dazu die Testsuite auf PHP 8.4 (`.github/workflows/ci.yml`).

---

### Wichtige Hinweise

- **Abhängigkeit `mvo/contao-group-widget`:** Das Bundle nutzt den `inputType` `group` für wiederholbare Feldgruppen. Ohne dieses Paket funktioniert das Backend-Formular nicht.
- **Cache:** Nach Änderungen an FAQ-Inhalten muss der Seitencache erneuert werden, damit die aktualisierten JSON-LD-Daten ausgeliefert werden.
- **Leere Einträge:** Frage-Antwort-Paare ohne Frage oder Antwort werden automatisch herausgefiltert und erscheinen weder im Frontend noch im JSON-LD. Fehlerhafte Daten im serialisierten Blob werden übersprungen, statt einen `TypeError` auszulösen.
- **Feldrechte:** `faqItems` ist mit `exclude => true` deklariert und unterliegt damit Contaos Feldrechten. Nach einem Update von 1.0.0 muss das Feld den Redakteursgruppen unter *Erlaubte Felder* freigegeben werden — sonst können sie FAQ-Einträge nicht mehr bearbeiten.
- **`.twig-root`-Datei:** Die Datei `contao/templates/twig/.twig-root` ist zwingend erforderlich, damit Contao die Template-Varianten korrekt erkennt.
- **Erweiterbarkeit:** Eigene Template-Varianten können als Unterordner-Templates unter `contao/templates/twig/content_element/faq_structured/` hinzugefügt werden. Alternativ können die Templates im Projekt unter `templates/` überschrieben werden.

