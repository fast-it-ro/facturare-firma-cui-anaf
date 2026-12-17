# Facturare pe firmă cu CUI din ANAF for WooCommerce

Romanian company lookup for WooCommerce checkout. The customer types the company's CUI; the company name, trade register number (Reg. Com.) and registered address are filled in from ANAF's public web service.

*Pe scurt: clientul scrie CUI-ul la checkout, iar denumirea firmei, Reg. Com. și sediul se completează din serviciul public ANAF. CUI-urile greșite și firmele radiate sunt refuzate.*

- Works on the **block checkout** and the classic `[woocommerce_checkout]` shortcode.
- Checks the CUI control digit before any lookup.
- Refuses wrong CUIs and dissolved (radiată) companies; optionally tax-inactive ones too.
- Never overwrites an address the customer typed: only empty fields are filled.
- If ANAF is down, the order still goes through and is marked "not checked".
- Shows the CUI (with RO for VAT payers) and Reg. Com. on the order, in the admin and in e-mails.
- Saves the company data on the order (`_mentorsync_cui`, `_mentorsync_vat_code`, `_mentorsync_regcom`, `_mentorsync_vat_payer`) for invoicing or accounting software.
- HPOS compatible. English and Romanian interface.
- No account needed. An optional [MentorSync key](https://mentorsync.ro/date-firme) sends lookups through a cached API that keeps answering when ANAF is down.

**Live demo of the lookup:** https://mentorsync.ro/date-firme

## Install

Install from WordPress.org once approved (slug `facturare-firma-cui-anaf`), or download the zip from [Releases](../../releases) and upload it in WordPress under Plugins > Add New > Upload. Settings: WooCommerce > Settings > Advanced > Company CUI.

Requires WordPress 6.4+, WooCommerce 8.9+, PHP 7.4+.

## External services

- **ANAF** (default): the CUI and today's date go to `https://webservicesp.anaf.ro/api/PlatitorTvaRest/v9/tva`. Nothing else about the customer is sent.
- **MentorSync API** (only with a key): the CUI and the key go to `https://api.mentorsync.ro/v1/firme/{cui}`, run by MULTIFACTUUM SRL.

## License

GPL-2.0-or-later. Made by [MentorSync](https://mentorsync.ro/).
