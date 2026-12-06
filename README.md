# Car Trader

An inventory app based on Car Trader 2021. Search and filter sample listings, sort by price or mileage, and add, edit, or remove vehicles.

[Open the browser demo](https://nathanlcleary.github.io/Car-Trader/)

The Pages demo saves edits in browser storage. Its sample data contains fictional listings. The local PHP version uses SQLite with validation and prepared SQL statements.

## Run with the database

Use PHP 8.1 or later with PDO SQLite enabled and SQLite 3.35 or later. Run the server from the repository root.

```sh
php -S 127.0.0.1:8000 -t docs api/router.php
```

Open `http://127.0.0.1:8000/?storage=api`. The app creates and seeds `var/inventory.sqlite` on first use. Edits persist in that file. Keep the local demo server bound to the loopback address.

### API

- `GET /api/cars` lists the inventory.
- `GET /api/cars/{id}` gets a vehicle. `GET /api/cars/search/{year}` lists vehicles for one year.
- `POST /api/cars` creates a vehicle. `PUT /api/cars/{id}` updates it and `DELETE /api/cars/{id}` removes it.

## Project metadata

| Field | Details |
| --- | --- |
| **Languages** | PHP / SQL / JavaScript / HTML / CSS |
| **Technologies** | SQLite / PDO / REST API |
