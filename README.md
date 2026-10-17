# HomeLab · Address Manager

Pannello leggero per raccogliere e cercare tutti i tuoi servizi (interni ed esterni).
Vista pubblica a due colonne + pannello admin protetto da password (hash **bcrypt**).
Stack: **PHP 8.2** (backend) · **MariaDB** · **JS/HTML/CSS vanilla** (nessun framework).

## Avvio rapido

```bash
cp .env.example .env      # cambia le password!
docker compose up -d --build
```

Apri **http://SERVER:8052**

- **Primo avvio**: ti verrà chiesto di creare la password amministratore.
- **Vista** (`/`): pubblica, servizi interni a sinistra, esterni a destra, con ricerca live (tasto `/`).
- **Admin** (`/admin.php`): aggiungi / modifica / elimina servizi. Icona 🔒 in alto a destra.

## Campi di un servizio

| Campo | Note |
|------|------|
| Nome | obbligatorio, diventa il link cliccabile |
| Descrizione | cosa apre il link |
| Cartella | opzionale: mette l'indirizzo dentro una cartella espandibile |
| IP + Porta | per risorse interne (schema http/https selezionabile) |
| URL | alternativa a IP/porta, per risorse esterne |
| Posizione | toggle manuale Interno / Esterno |
| Categoria | scelta dall'elenco delle categorie salvate (o nuova, che resta salvata) |
| Visibilità | Pubblico oppure 🔒 Solo admin |
| Icona | emoji opzionale (o URL icona / favicon automatica) |

Nella vista i servizi sono raggruppati per **categoria** dentro ciascuna colonna;
le voci senza categoria finiscono in fondo sotto "Altri".
Dal pannello admin puoi **trascinare le mattonelle** tra le griglie per riordinarle e
per cambiarne categoria, posizione e cartella: l'ordine viene salvato (`sort_order`)
ed è condiviso con la vista.

Il link viene costruito così: se c'è un **URL** usa quello, altrimenti `schema://IP:porta`.

## Cartelle di indirizzi

Dall'admin, **📁 Cartella** crea un contenitore. Una cartella ha nome, icona, categoria,
posizione e visibilità come un indirizzo normale, ma nessun indirizzo proprio.

- Nella **vista** la cartella è una mattonella: un clic la apre e mostra dentro i suoi
  indirizzi, un altro clic la richiude. Cercando, le cartelle che contengono un
  risultato si aprono da sole.
- Nell'**admin** ogni cartella ha una griglia interna: trascinaci dentro gli indirizzi
  (o scegli la cartella dal form). Gli indirizzi in una cartella **ereditano** categoria
  e posizione della cartella.
- Le cartelle non si annidano (un solo livello).
- Eliminando una cartella **gli indirizzi non vengono cancellati**: tornano nella griglia.

## Categorie salvate

Le categorie vivono nella tabella `categories`: restano disponibili anche quando nessun
servizio le usa, così **non vanno riscritte a mano** ogni volta. Nel form si scelgono da
elenco; "➕ Nuova categoria…" ne crea una che resta salvata.

Il bottone **🏷 Categorie** nell'admin apre il gestore: aggiungi, rinomina (i servizi
seguono il nuovo nome), riordina (l'ordine è quello della vista) ed elimina
(i servizi restano, in "Senza categoria").

## Elementi privati

Visibilità **🔒 Solo admin**: l'elemento non compare nella vista pubblica. Il filtro è
lato server (`api/services.php`), quindi gli elementi privati non vengono nemmeno
inviati al browser di chi non ha fatto login. Una cartella privata nasconde anche tutto
il suo contenuto. Da admin loggato gli elementi privati si vedono, con un badge 🔒.

## Aggiornamento / migrazioni

Lo schema si aggiorna da solo: `ensure_schema()` in `src/lib/config.php` applica le
migrazioni incrementali a ogni avvio, **senza toccare i dati esistenti** (nessun volume
da ricreare). Basta aggiornare i file e ricaricare la pagina.

```bash
git pull
docker compose restart web      # o up -d --build se cambia il Dockerfile
```

Versione schema corrente: **4** (`settings.schema_version`).

| Versione | Cosa aggiunge |
|---|---|
| 2 | tabella `services` + `category` |
| 3 | `icon_url` (favicon personalizzata) |
| 4 | tabella `categories`, cartelle (`kind`, `parent_id`), elementi privati (`is_private`) |

## Sicurezza

- Password admin salvata come hash **bcrypt** (`password_hash`), mai in chiaro.
- Query con **prepared statements** (PDO), protezione **CSRF** sulle scritture.
- Solo l'admin può creare/modificare/eliminare; la vista è in sola lettura.
- Gli elementi 🔒 privati sono filtrati lato server, non nascosti via CSS/JS.
- Cambia le password in `.env` e tieni il pannello dietro il tunnel Cloudflare / rete privata.

## Usarlo come pagina "Nuova scheda"

Esponi `http://SERVER:8052` con il tuo tunnel **Cloudflare** e imposta l'URL risultante
come homepage / new tab nel browser. La vista è pubblica, quindi si apre senza login.

## Struttura

```
docker-compose.yml     stack web (8052) + db
docker/Dockerfile      php:8.2-apache + pdo_mysql
db/init.sql            schema (settings, categories, services)
src/
  index.php            vista pubblica (2 colonne + ricerca + cartelle)
  admin.php            pannello admin
  setup.php login.php logout.php
  api/services.php     API REST servizi/cartelle (GET pubblico, POST admin)
  api/categories.php   API REST categorie (GET pubblico, POST admin)
  lib/                 config PDO, migrazioni, helper, form auth
  assets/              css + js
```
