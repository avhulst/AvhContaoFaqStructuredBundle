## ContaoFaqStructuredBundle

**Paketname:** `avh/contao-faq-structured-bundle`

**Kurzbeschreibung:** Custom Contao Content Element für SEO/AEO-optimierte FAQ-Sektionen mit automatischer Schema.org FAQPage JSON-LD-Ausgabe und drei Template-Varianten (Handorgel, Bootstrap 5, Tailwind CSS).

---

### Zielgruppen

- **Entwickler:** Technische Integration des Bundles in Contao 5.7, Template-Anpassungen, Erweiterung der FAQ-Logik.
- **Projektmanager:** Verständnis der SEO-Vorteile (Rich Results in Google), Funktionsüberblick für Kundenberatung und Projektplanung.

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
custom/bundles/ContaoFaqStructuredBundle/
├── .editorconfig                                  # Code-Style-Konfiguration
├── .gitignore                                     # Git-Ignore-Regeln
├── .gitlab-ci.yml                                 # CI/CD-Pipeline
├── CHANGELOG.md                                   # Änderungsprotokoll
├── LICENSE                                        # MIT-Lizenz
├── README.md                                      # Dokumentation (Englisch)
├── README_DE.md                                   # Dokumentation (Deutsch)
├── cliff.toml                                     # git-cliff Changelog-Konfiguration
├── composer.json                                  # Paketdefinition, Abhängigkeiten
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
└── src/
    ├── ContaoFaqStructuredBundle.php               # AbstractBundle (lädt services.php)
    ├── ContaoManager/
    │   └── Plugin.php                              # Bundle-Registrierung via BundlePluginInterface
    └── Controller/
        └── ContentElement/
            └── FaqStructuredController.php         # Content-Element-Logik
```

#### Request Flow

1. Contao rendert das Content Element `faq_structured`
2. `FaqStructuredController::getResponse()` wird aufgerufen
3. FAQ-Einträge werden aus dem serialisierten Feld `faqItems` deserialisiert und gefiltert
4. Schema.org FAQPage JSON-LD wird als Array aufgebaut
5. Template erhält: `faq_items`, `schema_org_data`, `accordion_id`
6. JSON-LD wird über `{% do add_schema_org(schema_org_data) %}` in den `<head>` injiziert

#### Abhängigkeiten

| Paket | Version | Zweck |
|---|---|---|
| `php` | ^8.3 | Mindest-PHP-Version |
| `contao/core-bundle` | ^5.7 | Contao-Framework |
| `mvo/contao-group-widget` | ^1.6 | Wiederholbare Feldgruppen im Backend (inputType `group`) |

---

### Setup / Installation

**Voraussetzungen:**

- Contao Managed Edition 5.7
- PHP 8.3+
- `mvo/contao-group-widget` ^1.6 (wird automatisch als Abhängigkeit installiert)

**Installation:**

Das Bundle liegt als lokales Paket unter `custom/bundles/ContaoFaqStructuredBundle/`. Es wird über die `repositories`-Konfiguration in der Projekt-`composer.json` eingebunden.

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

### Schema.org / SEO

Das Bundle generiert automatisch **FAQPage JSON-LD** für jedes FAQ-Element. Die Struktur wird im `metadata`-Block des Templates über Contaos `add_schema_org()`-Funktion in den `<head>` eingefügt.

#### Beispiel-Ausgabe

```json
{
    "@context": "https://schema.org",
    "@type": "FAQPage",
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
```

#### Erlaubte HTML-Tags in Antworten (JSON-LD)

Im JSON-LD werden Antworten mit `strip_tags()` bereinigt. Folgende Tags bleiben erhalten:

`<a>`, `<b>`, `<strong>`, `<i>`, `<em>`, `<br>`, `<p>`, `<ul>`, `<ol>`, `<li>`

#### Google Rich Results

- FAQPage-Markup ermöglicht **FAQ Rich Results** in der Google-Suche (aufklappbare Fragen direkt im Suchergebnis).
- Validierung über das [Google Rich Results Test Tool](https://search.google.com/test/rich-results).

---

### Wichtige Hinweise

- **Abhängigkeit `mvo/contao-group-widget`:** Das Bundle nutzt den `inputType` `group` für wiederholbare Feldgruppen. Ohne dieses Paket funktioniert das Backend-Formular nicht.
- **Cache:** Nach Änderungen an FAQ-Inhalten muss der Seitencache erneuert werden, damit die aktualisierten JSON-LD-Daten ausgeliefert werden.
- **Leere Einträge:** Frage-Antwort-Paare ohne Frage oder Antwort werden automatisch herausgefiltert und erscheinen weder im Frontend noch im JSON-LD.
- **`.twig-root`-Datei:** Die Datei `contao/templates/twig/.twig-root` ist zwingend erforderlich, damit Contao die Template-Varianten korrekt erkennt.
- **Erweiterbarkeit:** Eigene Template-Varianten können als Unterordner-Templates unter `contao/templates/twig/content_element/faq_structured/` hinzugefügt werden. Alternativ können die Templates im Projekt unter `templates/` überschrieben werden.

