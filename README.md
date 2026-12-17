# Facturare pe firmă cu CUI din ANAF for WooCommerce

Clientul scrie CUI-ul firmei la checkout, iar **denumirea firmei, Reg. Com. și sediul social se completează automat din serviciul public ANAF**. CUI-urile greșite și firmele radiate sunt refuzate.

- Funcționează pe **checkout-ul cu blocuri** și pe cel clasic (`[woocommerce_checkout]`).
- Verifică cifra de control a CUI-ului înainte de orice căutare.
- Refuză CUI-urile greșite și firmele radiate; opțional și firmele inactive fiscal.
- Nu suprascrie adresa scrisă de client: completează doar câmpurile goale.
- Dacă ANAF nu răspunde, comanda merge mai departe și este marcată „neverificat”.
- CUI-ul (cu RO pentru plătitorii de TVA) și Reg. Com. apar în comandă, în admin și în e-mailuri.
- Datele firmei rămân pe comandă (`_mentorsync_cui`, `_mentorsync_vat_code`, `_mentorsync_regcom`, `_mentorsync_vat_payer`), pentru programul de facturare sau de contabilitate.
- Compatibil HPOS. Interfață în română și engleză.
- Fără cont. Opțional, o [cheie MentorSync](https://mentorsync.ro/date-firme) trimite căutările printr-un API cu cache, care răspunde și când ANAF nu merge.

**Demo căutare firmă:** https://mentorsync.ro/date-firme

## Instalare

Din WordPress.org, după aprobare (`facturare-firma-cui-anaf`), cu Composer:

```bash
composer require mentorsync/facturare-firma-cui-anaf
```

sau descarcă arhiva zip din [Releases](../../releases) și încarc-o în WordPress la Module > Adaugă > Încarcă modul. Setări: WooCommerce > Setări > Avansat > CUI firmă.

Necesită WordPress 6.4+, WooCommerce 8.9+, PHP 7.4+.

## Servicii externe

- **ANAF** (implicit): CUI-ul și data zilei merg la `https://webservicesp.anaf.ro/api/PlatitorTvaRest/v9/tva`. Nu se trimit alte date ale clientului.
- **API MentorSync** (doar cu cheie): CUI-ul și cheia merg la `https://api.mentorsync.ro/v1/firme/{cui}`, operat de MULTIFACTUUM SRL.

## English

WooCommerce checkout field for Romanian shops: the customer types the company's CUI and the company name, trade register number and address are filled in from ANAF. Works on block and classic checkout.

## Licență

GPL-2.0-or-later. Realizat de [MentorSync](https://mentorsync.ro/).
