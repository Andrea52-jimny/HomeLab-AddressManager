# HomeLab · Address Manager

[English](README.md) · **Italiano**

La pagina con tutti i servizi del tuo homelab: cosa c'è, dove si trova e se risponde.

![Vista dei servizi](docs/screenshots/view.png)

PHP 8.4, MariaDB e JavaScript senza framework. Nessuna dipendenza da installare, due container.
L'interfaccia è in italiano.

## Funzioni

- **Vista**: servizi interni ed esterni divisi per categoria, con ricerca (tasto `/`, Invio apre il primo risultato), filtri, servizi in evidenza e copia dell'indirizzo.
- **Stato**: il server contatta gli indirizzi al massimo una volta al minuto, mentre una pagina è aperta, e mostra un puntino accanto a ognuno: verde se risponde, giallo se dà un errore 5xx, rosso se non risponde.
- **Gestione**: trascina gli indirizzi tra categorie e cartelle, anche da telefono. Il modulo avvisa se un indirizzo è già usato.
- **Host e porte**: quali porte sono occupate su ogni macchina.
- **Elementi privati**: visibili solo dopo l'accesso. Il filtro è sul server: a chi non ha fatto accesso non arrivano nemmeno i nomi.
- **Importa ed esporta**: scegli singoli indirizzi, cartelle, categorie o tutto. In JSON conservi ogni dato; in HTML scambi i preferiti con qualsiasi browser.
- Tema chiaro e scuro.

![Host e porte](docs/screenshots/hosts.png)

## Installazione

Servono Docker e il plugin Compose.

```bash
git clone https://github.com/Andrea52-jimny/HomeLab-AddressManager.git
cd HomeLab-AddressManager
cp .env.example .env      # cambia le due password
docker compose up -d --build
```

Apri `http://SERVER:8052` e scegli **subito** la password: finché non lo fai, può sceglierla chiunque apra la pagina.
La porta si cambia con `WEB_PORT` nel file `.env`.

## Aggiornamento

```bash
docker exec homelab_db sh -c 'exec mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' > backup.sql
git pull
docker compose up -d --build
```

Lo schema del database si aggiorna da solo al primo caricamento, aggiungendo soltanto colonne e tabelle.

## Come funziona

- Se c'è un **URL** il link è quello, altrimenti `schema://IP:porta`.
- Gli indirizzi dentro una **cartella** ereditano categoria e posizione. Eliminando la cartella, gli indirizzi restano. Le cartelle non si annidano.
- Le **categorie** restano salvate anche vuote. Eliminandone una, i suoi indirizzi finiscono in "Senza categoria".
- Il **controllo dello stato** parte dal container: un servizio raggiungibile solo dal tuo PC risulterà fermo. Conta come attivo tutto ciò che risponde, anche con una pagina di accesso o un certificato autofirmato.
- Le **icone** sono, in ordine: emoji, immagine scelta, `/favicon.ico` del servizio. Se un sito esterno non ce l'ha, il browser la chiede al servizio favicon di Google, che riceve quindi quel dominio. Per evitarlo scegli un'emoji.
- L'**importazione** aggiunge ciò che manca e non modifica né elimina nulla. Dai preferiti di un browser, le cartelle di primo livello diventano categorie e quelle dentro diventano cartelle.

## Sicurezza

- **La vista è pubblica di partenza**: chi raggiunge la pagina vede nomi e indirizzi dei servizi non privati. Se la esponi su Internet, attiva "Chiedi la password anche per la vista" in Sistema, oppure proteggila a monte.
- La password è salvata come hash bcrypt. Le scritture richiedono accesso e token CSRF, le query usano prepared statement.
- Dopo 10 password sbagliate in 5 minuti dallo stesso indirizzo gli accessi si fermano. Dietro un proxy tutti i visitatori condividono lo stesso indirizzo.
- L'app parla HTTP: fuori dalla rete di casa mettila dietro un proxy HTTPS o una VPN.
- I file esportati contengono anche gli indirizzi privati.

**Password dimenticata?** Questo comando la cancella e l'app ne chiede una nuova, senza toccare gli indirizzi:

```bash
docker exec homelab_db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE" -e "DELETE FROM settings WHERE name=\"admin_password\""'
```

## Struttura

```
docker-compose.yml     web e database
db/init.sql            schema iniziale
src/*.php              pagine
src/api/               services, categories, status, settings, backup
src/lib/               database e migrazioni, regole sugli indirizzi, controllo stato, layout
src/assets/            css, js, font, immagini
tests/run.php          test senza database: php tests/run.php
```

## Licenza

[MIT](LICENSE). Il font Archivo è distribuito con la [SIL Open Font License](src/assets/fonts/OFL.txt).
