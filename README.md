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
| IP + Porta | per risorse interne (schema http/https selezionabile) |
| URL | alternativa a IP/porta, per risorse esterne |
| Posizione | toggle manuale Interno / Esterno |
| Categoria | opzionale, raggruppa i servizi nella vista (es. Media, Rete, Storage) |
| Icona | emoji opzionale |

Nella vista i servizi sono raggruppati per **categoria** dentro ciascuna colonna;
le voci senza categoria finiscono in fondo sotto "Altri".
Dal pannello admin puoi **trascinare le righe** per riordinare i servizi: l'ordine
viene salvato (`sort_order`) ed è condiviso con la vista.

Il link viene costruito così: se c'è un **URL** usa quello, altrimenti `schema://IP:porta`.

## Usarlo come pagina "Nuova scheda"

Esponi `http://SERVER:8052` con il tuo tunnel **Cloudflare** e imposta l'URL risultante
come homepage / new tab nel browser. La vista è pubblica, quindi si apre senza login.

## Sicurezza

- Password admin salvata come hash **bcrypt** (`password_hash`), mai in chiaro.
- Query con **prepared statements** (PDO), protezione **CSRF** sulle scritture.
- Solo l'admin può creare/modificare/eliminare; la vista è in sola lettura.
- Cambia le password in `.env` e tieni il pannello dietro il tunnel Cloudflare / rete privata.

## Struttura

```
docker-compose.yml     stack web (8052) + db
docker/Dockerfile      php:8.2-apache + pdo_mysql
db/init.sql            schema (settings, services)
src/
  index.php            vista pubblica (2 colonne + ricerca)
  admin.php            pannello admin
  setup.php login.php logout.php
  api/services.php     API REST (GET pubblico, POST admin)
  lib/                 config PDO, helper, form auth
  assets/              css + js
```
