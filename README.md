# DomainHub – nadzorna plošča za domene

Admin in klientska nadzorna plošča za upravljanje domen prek API-jev vodilnih svetovnih registrarjev.

**Tehnologije:** PHP 8.2+ (strict types, enumi, readonly, match), PDO (SQLite ali MySQL/MariaDB), šifriranje API ključev (OpenSSL AES-256-GCM ali libsodium), Argon2id gesla (bcrypt, kjer Argon2 ni na voljo), Tailwind CSS v4, Alpine.js 3, pisava Inter. Brez Composer odvisnosti – vse knjižnice za vmesnik so vključene lokalno v `public/assets/vendor`, zato aplikacija ne potrebuje CDN-jev.

## Podprti registrarji

| Registrar | Registracija | Podaljšanje | Prenos | NS | Zaklep | Auto-renew | EPP | DNS | Uvoz |
|---|---|---|---|---|---|---|---|---|---|
| OpenSRS (Tucows) | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| GoDaddy | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Namecheap | ✓ | ✓ | ✓ | ✓ | ✓ | – | – | ✓ | ✓ |
| Cloudflare Registrar (API beta) | ✓ | – | – | – | ✓ | ✓ | – | ✓ | ✓ |
| Name.com | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Porkbun | ✓ | ✓ | ✓ | ✓ | – | ✓ | – | ✓ | ✓ |
| Dynadot | ✓ | ✓ | – | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Gandi | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| ResellerClub / LogicBoxes | ✓ | ✓ | ✓ | ✓ | ✓ | – | ✓ | – | ✓ |
| eNom | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | – | ✓ | ✓ |
| Demo (simulacija) | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

Manjkajoče funkcije so omejitve API-jev ponudnikov; vmesnik jih samodejno skrije ali onemogoči.
Nov registrar dodate tako, da ustvarite razred v `src/Registrars/Drivers/`, ki razširja `AbstractRegistrar`, in ga vpišete v `RegistrarFactory::DRIVERS`.

## Funkcije

**Administrator:** pregled (statistika, časovnica potekov, domene po registrarjih, zadnja aktivnost) · konfiguracija in test povezave za vsakega registrarja (sandbox/produkcija, privzeti registrar) · uvoz obstoječih domen iz računa pri registrarju · seznam vseh domen s filtri, dodeljevanje klientom, ročno dodajanje · klienti (CRUD, suspenz, dobroimetje/bremenitve, transakcije) · končnice in cenik (prodajne cene, dodelitev registrarja po TLD) · dnevnik aktivnosti · sistemske nastavitve (privzeti NS, samostojna registracija).

**Klient:** pregled in hitro iskanje · iskanje razpoložljivosti v realnem času čez več končnic · registracija za 1–10 let (plačilo z dobroimetjem, samodejno vračilo ob napaki API-ja) · prenos z EPP kodo · upravljanje domene: imenski strežniki, urejevalnik DNS zapisov, zaklep, EPP koda, podaljšanje, samodejno podaljšanje, zgodovina · dobroimetje in transakcije · profil (kontakt imetnika).

**Plačila (Stripe):** klient sam napolni dobroimetje prek Stripe Checkout (kartice, Apple Pay, Google Pay …). Knjiženje je idempotentno – prek podpisanega webhooka (`/webhooks/stripe`, preverjanje HMAC podpisa) ali ob povratku na stran (strežnik pri Stripe preveri sejo, znesek vedno vzame iz Stripe). Admin ima pregled vseh plačil, klient prejme e-poštno potrdilo.

**E-pošta in opozorila:** vgrajen SMTP odjemalec (STARTTLS/SSL, AUTH LOGIN), PHP `mail()` ali način »dnevnik« za razvoj. Opozorila pred potekom domen ob nastavljivih pragovih (privzeto 30, 14, 7 in 1 dan), za vsak prag največ eno sporočilo. Testno sporočilo in ročni zagon opozoril iz nastavitev, seznam poslanih obvestil.

**Varnost:** CSRF zaščita na vseh POST zahtevah, Argon2id gesla, regeneracija seje ob prijavi, omejitev poskusov prijave, šifrirane API poverilnice (AES-256-GCM ali XSalsa20-Poly1305), pripravljeni stavki PDO, preverjanje lastništva domen, varnostne HTTP glave, beleženje vseh dejanj.

## Namestitev

### Prek brskalnika (priporočeno)

1. Naložite datoteke na strežnik. Document root nastavite na mapo `public/`. Če tega ne morete (deljeno gostovanje), naložite vse v koren spletnega mesta – priložen `.htaccess` preusmeri zahteve v `public/` in zaščiti `config.php` ter `storage/`.
2. Poskrbite, da sta mapi `storage/` in korenska mapa zapisljivi za spletni strežnik (za ustvarjanje `config.php`).
3. Odprite spletno stran – samodejno se odpre čarovnik `/install`:
   - preveri zahteve strežnika (PHP, razširitve, pravice map),
   - nastavi ime, URL, valuto, časovni pas in bazo (SQLite ali MySQL/MariaDB s preizkusom povezave),
   - ustvari administratorski račun,
   - po želji naloži demo podatke.
4. Po namestitvi se čarovnik samodejno onemogoči (dokler obstaja `config.php`).

`/install` je naslov (pot) v aplikaciji, ne ločena mapa za nalaganje. Čarovnik sam preveri, ali delujejo prijazni URL-ji (mod_rewrite) in ali se nalagajo datoteke vmesnika, ter opozori, če document root ni pravilno nastavljen.

### Iz ukazne vrstice

```bash
php bin/install.php --demo          # SQLite + demo podatki (izpusti --demo za čisto namestitev)
ADMIN_EMAIL=jaz@podjetje.si ADMIN_PASSWORD=MočnoGeslo php bin/install.php
DB_HOST=127.0.0.1 DB_NAME=domainhub DB_USER=… DB_PASS=… php bin/install.php --mysql
php -S localhost:8000 -t public     # razvojni strežnik
```

Ponovni zagon `php bin/install.php` na nameščeni aplikaciji samo posodobi shemo baze (nadgradnja).

### Produkcija

- Document root nastavite na mapo `public/` (Apache: `.htaccess` je priložen; Nginx: `root /pot/public; location / { try_files $uri /index.php?$query_string; }`).
- Mapa `storage/` mora biti zapisljiva za spletni strežnik.
- V `config.php` pustite `'debug' => false` in nastavite `app_url`.
- Cron: `0 3 * * * php /pot/bin/cron.php` (sinhronizacija domen, označevanje poteklih, e-poštna opozorila pred potekom).
- Stripe: v *Nastavitve → Plačila* vnesite skrivni ključ in webhook skrivnost; v Stripe Dashboardu dodajte webhook na `https://vasa-domena/webhooks/stripe` (dogodki `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `checkout.session.expired`). `app_url` v `config.php` mora biti pravi javni naslov.
- E-pošta: v *Nastavitve → E-pošta* izberite SMTP in pošljite testno sporočilo.
- Za Namecheap dodajte IP strežnika na belo listo, za Porkbun vklopite API dostop za vsako domeno.
- Tailwind se prevaja v brskalniku (`@tailwindcss/browser`). Za največjo hitrost lahko CSS vnaprej zgradite s Tailwind CLI in zamenjate skripto z `<link>`.

## Struktura

```
public/            vstopna točka (index.php, assets)
src/Core/          usmerjevalnik, baza, seja, CSRF, prijava, šifriranje, HTTP odjemalec
src/Registrars/    enoten vmesnik + gonilniki za registrarje
src/Services/      poslovna logika (registracija, podaljšanje, prenos, sinhronizacija, dobroimetje)
src/Payments/      Stripe Checkout + webhook
src/Mail/          SMTP pošiljanje, opozorila in potrdila
views/emails/      HTML predloge e-pošte
src/Controllers/   Admin/, Client/ in skupno upravljanje domene
views/             predloge (layouts, admin, client, shared, partials)
database/          shema
bin/               install.php, cron.php
```

## Opomba o API-jih

Gonilniki so napisani po javni dokumentaciji ponudnikov. Pred produkcijo vsakega preizkusite v sandbox okolju (gumb *Preizkusi povezavo*), saj ponudniki občasno spreminjajo zahteve (npr. obvezna polja za posamezne končnice, kot so .eu, .de ali .us).
