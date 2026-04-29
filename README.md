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