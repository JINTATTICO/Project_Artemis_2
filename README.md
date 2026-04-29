# Project_Artemis_2

API RESTful in PHP puro per gestire l'equipaggio della missione Artemis II con MongoDB.

## Requisiti

- PHP 8.1+
- Composer
- Estensione PHP MongoDB (`ext-mongodb`)
- Server MongoDB raggiungibile

## Installazione

```bash
composer install
```

### Abilitare MongoDB su Windows

Se vedi l'errore `Class "MongoDB\Driver\Manager" not found`, Composer è installato correttamente ma manca l'estensione nativa PHP MongoDB.

1. Controlla quale file `php.ini` sta usando PHP:

```bash
php --ini
```

2. Controlla versione PHP, architettura e thread safety:

```bash
php -i | findstr "PHP Version Architecture Thread"
```

3. Scarica l'estensione MongoDB compatibile con la tua versione da:

```text
https://pecl.php.net/package/mongodb
```

4. Copia `php_mongodb.dll` nella cartella `ext` della tua installazione PHP.
5. Apri `php.ini` e aggiungi questa riga:

```ini
extension=mongodb
```

6. Verifica che l'estensione sia caricata:

```bash
php -m | findstr mongodb
```

Se il comando stampa `mongodb`, riavvia il server PHP.

Per impostazione predefinita l'API usa `mongodb://localhost:27017`. Per usare un server diverso:

```bash
export MONGODB_URI="mongodb://localhost:27017"
```

## Avvio locale

```bash
php -S localhost:8000
```

## Endpoint

### Crea un membro dell'equipaggio

```bash
curl -X POST http://localhost:8000/artemis.php \
     -H "Content-Type: application/json" \
     -d '{"name": "Reid Wiseman", "role": "Comandante", "agency": "NASA"}'
```

### Legge l'equipaggio

```bash
curl -X GET http://localhost:8000/artemis.php
```

### Carica il ritratto ufficiale

```bash
curl -X POST http://localhost:8000/artemis.php/<ID_ASTRONAUTA>/portrait \
     -F "image=@foto.jpg"
```

### Elimina un membro dell'equipaggio

```bash
curl -X DELETE http://localhost:8000/artemis.php/<ID_ASTRONAUTA>
```