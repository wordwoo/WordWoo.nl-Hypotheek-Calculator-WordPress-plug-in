=== WordWoo.nl Hypotheek Calculator ===
Contributors: meteeninzicht
Tags: hypotheek, calculator, finance
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.2
Stable tag: 1.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A comprehensive mortgage calculator for WordPress with support for linear and annuity mortgages, tax deductions, and detailed amortization schedules.

== Privacy ==

This plugin does **not** store any personal data by default and does **not** send any data to external services.

The entered values are only used in the browser to display the calculation.

== Description ==

This plugin is created by <a href="https://wordwoo.nl" target="_blank" rel="noopener noreferrer">WordWoo.nl</a>.

Use the shortcode to display the calculator:

`[meteeninzicht_hypotheek_calculator]`

Optional attributes:

* `loan_amount` (default: 200000)
* `interest_rate` (default: 4.5)
* `mortgage_type` (default: linear) — values: `linear` or `annuity`
* `tax_rate` (default: 36.93-2) — values: `36.93-1`, `36.93-2`, `49.50-3`
* `show_intro` (default: 1) — 1/0

Example:

`[meteeninzicht_hypotheek_calculator loan_amount="350000" interest_rate="4.1" mortgage_type="annuity" show_intro="0"]`

== Installation ==

1. Upload the `wordwoo-nl-hypotheek-calculator` folder to `/wp-content/plugins/`.
2. Activate the plugin through the WordPress > Plugins menu.
3. Place the shortcode on a page or post.

== Changelog ==

= 1.5.0 =
* Release: Stable release voor WordPress.org plugin directory.
* Verbetering: Documentatie link in Ontwikkelaar tab omgezet naar prominente knop met icoon.
* Verbetering: Consistente button styling voor alle externe links (Documentatie, Community Forum, Buy Me a Coffee).
* Verbetering: Betere gebruikerservaring in de admin interface met duidelijke call-to-action knoppen.
* Verbetering: Alle functionaliteit uit versie 1.4.4 is nu production-ready en volledig getest.

= 1.4.4 =
* Nieuw: Custom CSS Editor toegevoegd in de plugin instellingen onder het "Custom CSS" tabblad.
* Nieuw: Mogelijkheid om eigen CSS code toe te voegen om de calculator verder aan te passen.
* Nieuw: Custom CSS kan in- en uitgeschakeld worden via een checkbox in de instellingen.
* Nieuw: Custom CSS wordt alleen op de frontend geladen wanneer de calculator wordt weergegeven.
* Nieuw: Voorbeelden toegevoegd in de Custom CSS tab voor veelvoorkomende aanpassingen.
* Nieuw: Uitgebreide instructies en tips voor het gebruik van custom CSS met .mihc class prefix.
* Nieuw: Belastingtarief schijf 1 en schijf 2 zijn nu apart aanpasbaar in de instellingen.
* Verbetering: Info icoontje in aflossingstabel vervangen door duidelijke "Meer info" knop met nette styling.
* Verbetering: "Meer info" knop heeft hover effecten en is beter zichtbaar in de tabel.
* Verbetering: Belastingtarieven kunnen nu per schijf individueel aangepast worden voor meer flexibiliteit.
* Verbetering: Volledige controle over de styling van de calculator zonder theme bestanden te hoeven aanpassen.
* Verbetering: Custom CSS wordt veilig gesanitized om XSS-aanvallen te voorkomen.

= 1.4.3 =
* Fix: Alle resterende Font Awesome icoontjes volledig verwijderd uit template (feature cards, tooltips, knoppen).
* Fix: Font Awesome CSS classes (.fa-info-circle, .fa-calculator, .fa-percentage, .fa-chart-line, .fa-print, .fa-envelope) vervangen door eigen implementatie.
* Fix: Lege vierkantjes en incorrecte weergave van icoontjes op frontend opgelost.
* Fix: Print en E-mail knoppen tonen nu alleen tekst zonder icoontjes.
* Fix: Tabel inhoud (td elementen) is nu niet meer vet gedrukt - alleen tabel headers (th) zijn vet.
* Verbetering: Betere leesbaarheid van de aflossingstabel door normale font-weight voor data cellen.
* Verbetering: Volledig zelfstandig zonder enige Font Awesome dependency - alle icoontjes zijn nu CSS-based.
* Nieuw: Custom CSS tabblad toegevoegd aan instellingen (volledige implementatie volgt in versie 1.4.4).

= 1.4.2 =
* Fix: Text Domain aangepast naar 'WordWoo.nl Hypotheek Calculator' om exact overeen te komen met de plugin folder naam (WordPress vereiste).
* Fix: Alle text domain referenties in de code bijgewerkt naar 'WordWoo.nl Hypotheek Calculator' voor volledige WordPress.org compliance.
* Fix: Text Domain header in plugin bestand aangepast om WordPress Plugin Check validatie te doorstaan.
* Fix: Alle WordPress.org plugin directory validatie errors opgelost (text domain mismatch warnings).
* Fix: Info icoontjes vervangen door CSS-gebaseerde "i" icoontjes - geen externe Font Awesome afhankelijkheid meer nodig.
* Fix: Lege vierkantjes bij tooltips opgelost door eigen CSS implementatie met ronde blauwe "i" badges.
* Nieuw: Standaard belastingtarief kan nu ingesteld worden in de plugin instellingen (Standaardwaarden sectie).
* Nieuw: Het ingestelde standaard belastingtarief wordt automatisch gebruikt als default waarde in de calculator, tenzij overschreven via shortcode attribuut.
* Nieuw: Belastingtarieven (percentages) zijn nu volledig aanpasbaar in de instellingen onder "Belastingtarieven" sectie.
* Nieuw: Tarief voor schijf 1 en 2 (standaard 36.93%) en tarief voor schijf 3 (standaard 49.50%) kunnen aangepast worden voor toekomstige wijzigingen.
* Nieuw: De aangepaste belastingtarieven worden automatisch gebruikt in alle berekeningen en weergegeven in de dropdown voor standaard belastingtarief.
* Nieuw: Uitgebreide "Over deze plugin" sectie in Ontwikkelaar tabblad met informatie over privacy, community en het ontstaan van de plugin.
* Nieuw: Direct link naar WordWoo.nl community forum voor vragen, feedback en feature requests.
* Nieuw: Buy Me a Coffee link toegevoegd voor gebruikers die het project willen steunen.
* Verbetering: Plugin is nu volledig klaar voor publicatie op WordPress.org plugin directory.
* Verbetering: Alle icoontjes zijn nu volledig zelfstandig zonder externe dependencies.

= 1.4.1 =
* Fix: Text Domain header aangepast naar 'meteeninzicht-hypotheek-calculator' om overeen te komen met plugin slug voor WordPress compatibiliteit.
* Fix: Plugin naam consistent gemaakt als "WordWoo.nl Hypotheek Calculator" in alle bestanden.
* Fix: Translators comment toegevoegd voor placeholder in JavaScript localization string.
* Fix: load_plugin_textdomain() functie verwijderd - WordPress laadt vertalingen sinds versie 4.6 automatisch voor plugins op WordPress.org.
* Fix: Nonce verification comment toegevoegd voor tab switching (read-only operatie) om WordPress coding standards te volgen.
* Fix: "Tested up to" bijgewerkt naar WordPress 6.9 voor volledige compatibiliteit en zichtbaarheid in WordPress.org plugin directory.
* Fix: Short description aangepast naar Engels voor WordPress.org compliance.
* Fix: Readme description, privacy, installation en FAQ secties vertaald naar Engels voor WordPress.org compliance.
* Fix: Font Awesome CDN verwijderd - externe resources zijn niet toegestaan op WordPress.org. Plugin gebruikt nu alleen lokale assets.
* Fix: Template variabelen geprefixed met 'mihc_' om WordPress naming conventions te volgen en global namespace conflicts te voorkomen.
* Nieuw: Optionele credit link naar WordWoo.nl toegevoegd (standaard uitgeschakeld) - kan ingeschakeld worden in de instellingen als sponsoring.

= 1.4.0 =
* Nieuw: Calculator oriëntatie instelling toegevoegd - keuze tussen verticale (standaard) en horizontale layout.
* Nieuw: Horizontale layout optie waarbij invoervelden boven de resultaten worden getoond.
* Wijziging: Intro is nu standaard uitgeschakeld (kan ingeschakeld worden via instellingen of shortcode attribuut).
* Verbetering: Betere responsive weergave voor beide layout opties.

= 1.3.9 =
* Nieuw: Print functionaliteit toegevoegd voor maandelijks overzicht, aflossingstabel en details modal.
* Nieuw: Email functionaliteit toegevoegd (client-side mailto: links) voor maandelijks overzicht, aflossingstabel en details modal.
* Nieuw: Print & Email knoppen toegevoegd bij alle relevante secties.
* Nieuw: Print CSS (@media print) voor nette uitvoer op papier.
* Verbetering: Geoptimaliseerde print layout verbergt onnodige elementen en toont alleen relevante data.

= 1.3.8 =
* Fix: PHP 7.2+ compatibiliteit - alle arrow functions (fn) vervangen door reguliere anonymous functions.
* PHP vereiste verlaagd van 7.4 naar 7.2 voor maximale server compatibiliteit.
* Fix: 502 Bad Gateway error bij activeren op servers met PHP < 7.4 opgelost.

= 1.3.7 =
* Nieuw: Lettertype (font-family) kan nu aangepast worden in de instellingen onder Layout.
* CSS variabele --mihc-font-family toegevoegd voor volledige typografie controle.

= 1.3.6 =
* Fix: PHP 7.4 compatibiliteit hersteld (verwijderd PHP 8.0+ functies: match, str_contains).
* PHP vereiste verlaagd van 8.0 naar 7.4 voor bredere server compatibiliteit.

= 1.3.5 =
* Aflossingstabel toont nu maximaal 15 rijen per pagina met paginering (Vorige/Volgende knoppen).
* Jaar/maand selectie toegevoegd om direct naar een specifieke maand te springen in de tabel.

= 1.3.4 =
* Tabblad "Versie-overzicht" verwijderd van instellingenpagina.
* Nieuw tabblad "Ontwikkelaar" toegevoegd met links naar documentatie en community forum.

= 1.3.3 =
* Template-teksten zijn nu volledig vertaalbaar (i18n) en er is een .pot template toegevoegd.
* Privacy-sectie toegevoegd.

= 1.3.2 =
* Verbeteringen voor WordPress.org plugin-richtlijnen: i18n basis (textdomain laden + strings), activation defaults en uninstall cleanup.

= 1.3.1 =
* Instelling toegevoegd om de maximale breedte (max-width) van de front-end weergave aan te passen.
* Instellingenpagina heeft nu tabbladen (Instellingen / Versie-overzicht).
* Plugin-naam gewijzigd naar: WordWoo.nl Hypotheek Calculator.

= 1.3.0 =
* Instellingen toegevoegd voor kleuren en het tonen/verbergen van componenten (intro, maand-overzicht, tabel, tooltips, details-popup).

= 1.2.2 =
* Fix: assets worden nu ook geladen op pagina's met de shortcode (belangrijk bij dynamische/AJAX content).
* Fix: JS initialisatie verbeterd voor dynamisch toegevoegde calculators.

= 1.2.1 =
* Fix: calculator initialiseert nu ook wanneer scripts vertraagd (defer) geladen worden (o.a. door cache/performance plugins).

= 1.2.0 =
* Instellingen-link toegevoegd in het plugin-overzicht.
* Uitleg op instellingenpagina uitgebreid met stappen, shortcode en voorbeeld.

= 1.1.0 =
* Instellingenpagina toegevoegd met shortcode-uitleg.
* Credit/verwijzing naar WordWoo.nl toegevoegd.

= 1.0.0 =
* Eerste versie.
