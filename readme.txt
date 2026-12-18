=== Facturare pe firmă cu CUI din ANAF for WooCommerce ===
Contributors: mentorsync
Tags: facturare, cui, anaf, persoana juridica, woocommerce
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

The customer types the company's CUI at checkout; the company name, trade register number and registered address are filled in from ANAF.

== Description ==

For online shops in Romania that issue invoices to companies (factură pe firmă, persoană juridică). The customer types only the CUI (cod fiscal / CIF), and the company details (date firmă) come from ANAF's public service: no typos, no reissued invoices. Made by MentorSync.

* A "Company CUI" field on both the classic and the block checkout.
* The CUI's control digit is checked before any lookup.
* The company name, trade register number (Reg. Com.) and registered address come from ANAF's public web service for VAT payers (PlatitorTvaRest v9). Address fields are filled in only when they are empty, so a typed address is never overwritten.
* An order cannot be placed with a wrong CUI or the CUI of a dissolved (radiată) company. Optionally, tax-inactive companies can be refused too.
* If ANAF does not answer, the order still goes through and is marked "not checked".
* The CUI (with RO for VAT payers) and the trade register number are shown on the order, in the admin and in e-mails.
* Optional: with a MentorSync key, lookups go through the MentorSync API, with cached answers and data kept when ANAF is down. Without a key the plugin works fully, straight from ANAF.

The company data saved on each order (`_mentorsync_cui`, `_mentorsync_vat_code`, `_mentorsync_regcom`, `_mentorsync_vat_payer`) can be read by invoicing or accounting software.

Interface in English and Romanian (română).

= Pe scurt, în română =

Clientul scrie CUI-ul la checkout, iar denumirea firmei, Reg. Com. și sediul se completează din serviciul public ANAF. CUI-urile greșite și firmele radiate sunt refuzate. Funcționează pe checkout-ul clasic și pe cel cu blocuri.

= External services =

This plugin connects to an external service to look up companies. Which one depends on the settings:

**ANAF public web service (default, no key).** When the customer types a CUI, the CUI and today's date are sent to the Romanian tax authority's public service at `https://webservicesp.anaf.ro/api/PlatitorTvaRest/v9/tva`. No other customer data is sent. Answers are cached for 12 hours. Documentation and terms: https://static.anaf.ro/static/10/Anaf/Informatii_R/Servicii_web/doc_WS_V9.txt

**MentorSync API (only if a MentorSync key is entered in WooCommerce > Settings > Advanced > Company CUI).** The CUI and the key are sent to `https://api.mentorsync.ro/v1/firme/{cui}`, run by MULTIFACTUUM SRL. No other customer data is sent. If that service cannot be used, the plugin asks ANAF directly. Terms: https://mentorsync.ro/termeni-conditii – Privacy policy: https://mentorsync.ro/politica-confidentialitate

== Installation ==

1. Install and activate the plugin. The field appears at checkout straight away.
2. Options: WooCommerce > Settings > Advanced > Company CUI.

== Frequently Asked Questions ==

= Does it need an account or a key? =

No. Without a key, the plugin asks ANAF's free public service directly. A MentorSync key is optional.

= Does it work with the block checkout? =

Yes, with both the block checkout and the classic `[woocommerce_checkout]` shortcode.

= What happens when ANAF is down? =

The CUI is still checked for a valid control digit, the order goes through, and it is marked "not checked" in the admin.

= Will it overwrite an address the customer typed? =

No. The company name follows the CUI; address fields are filled in only when they are empty.

== Changelog ==

= 1.2.5 =
* Composer package is now fast-it/facturare-firma-cui-anaf; source moved to github.com/fast-it-ro.

= 1.2.4 =
* Published on FAIR, the federated WordPress plugin directory (Plugin ID header).

= 1.2.3 =
* Can be installed with Composer (mentorsync/facturare-firma-cui-anaf).

= 1.2.2 =
* Plugin description in the plugin header is translated; longer readme.

= 1.2.1 =
* Plugin name in Romanian, so shops find it by what they search for.

= 1.2.0 =
* Interface strings in English, with a Romanian translation included.
* Settings are removed when the plugin is deleted.

= 1.1.1 =
* Messages about the MentorSync key limit now say it is monthly.

= 1.1.0 =
* Optional MentorSync key: company data through api.mentorsync.ro, falling back to ANAF.

= 1.0.0 =
* First version.
