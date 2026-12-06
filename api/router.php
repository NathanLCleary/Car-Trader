<?php
declare(strict_types=1);

$route = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (!str_starts_with($route, '/api/')) {
    return false;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, mixed $body = null): void
{
    http_response_code($status);
    if ($status !== 204) {
        echo json_encode($body, JSON_THROW_ON_ERROR);
    }
}

function database(): PDO
{
    $root = dirname(__DIR__);
    $directory = $root . '/var';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create database directory.');
    }
    $db = new PDO('sqlite:' . $directory . '/inventory.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $db->exec('PRAGMA busy_timeout = 5000');
    $db->exec(file_get_contents($root . '/database/schema.sql'));
    $db->beginTransaction();
    try {
        if ($db->exec("INSERT OR IGNORE INTO settings (name) VALUES ('sample-loaded')") === 1) {
            $insert = $db->prepare('INSERT INTO cars (id, make, model, year, color, mileage, litre, cond, seller, price)
                                   VALUES (:id, :make, :model, :year, :color, :mileage, :litre, :cond, :seller, :price)');
            $cars = json_decode(file_get_contents($root . '/docs/vehicles.json'), true, flags: JSON_THROW_ON_ERROR);
            foreach ($cars as $car) {
                $insert->execute($car);
            }
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
    return $db;
}

function vehicleInput(): array
{
    $data = json_decode(file_get_contents('php://input'), true, flags: JSON_THROW_ON_ERROR);
    $result = [];
    foreach (['make', 'model', 'color'] as $name) {
        if (!is_string($data[$name] ?? null)) {
            throw new InvalidArgumentException("Enter a valid $name.");
        }
        $value = trim($data[$name]);
        if ($value === '' || strlen($value) > 60) {
            throw new InvalidArgumentException("Enter a valid $name.");
        }
        $result[$name] = $value;
    }
    foreach (['year' => [1886, 2100], 'mileage' => [0, 9999999], 'litre' => [0, 30], 'price' => [0, 9999999]] as $name => [$min, $max]) {
        $value = $data[$name] ?? null;
        $integer = in_array($name, ['year', 'mileage'], true);
        if ((!is_int($value) && ($integer || !is_float($value))) || $value < $min || $value > $max) {
            throw new InvalidArgumentException("Enter a valid $name.");
        }
        $result[$name] = $value;
    }
    foreach (['cond' => ['Excellent', 'Good', 'Fair'], 'seller' => ['Dealer', 'Private']] as $name => $values) {
        $value = $data[$name] ?? null;
        if (!in_array($value, $values, true)) {
            throw new InvalidArgumentException('Choose a valid condition and seller type.');
        }
        $result[$name] = $value;
    }
    return $result;
}

function findVehicle(PDO $db, int $id): array|false
{
    $query = $db->prepare('SELECT * FROM cars WHERE id = ?');
    $query->execute([$id]);
    return $query->fetch();
}

try {
    if (!preg_match('~^/api/cars(?:/(?:([0-9]+)|search/([0-9]{4})))?$~D', $route, $parts)) {
        respond(404, ['error' => 'Endpoint unavailable.']);
        return;
    }
    $method = $_SERVER['REQUEST_METHOD'];
    $id = ($parts[1] ?? '') !== '' ? (int) $parts[1] : null;
    $year = $parts[2] ?? null;
    $db = database();

    if ($method === 'GET') {
        if ($id !== null) {
            $vehicle = findVehicle($db, $id);
            respond($vehicle ? 200 : 404, $vehicle ?: ['error' => 'Vehicle not found.']);
        } else {
            $query = $year === null
                ? $db->query('SELECT * FROM cars ORDER BY year DESC, id')
                : $db->prepare('SELECT * FROM cars WHERE year = ? ORDER BY id');
            if ($year !== null) {
                $query->execute([(int) $year]);
            }
            respond(200, $query->fetchAll());
        }
        return;
    }

    if ($method === 'POST' && $id === null && $year === null) {
        $query = $db->prepare('INSERT INTO cars (make, model, year, color, mileage, litre, cond, seller, price)
                              VALUES (:make, :model, :year, :color, :mileage, :litre, :cond, :seller, :price)');
        $query->execute(vehicleInput());
        respond(201, findVehicle($db, (int) $db->lastInsertId()));
        return;
    }

    if ($id !== null && in_array($method, ['PUT', 'DELETE'], true)) {
        if ($method === 'PUT') {
            $query = $db->prepare('UPDATE cars SET make = :make, model = :model, year = :year, color = :color,
                                  mileage = :mileage, litre = :litre, cond = :cond, seller = :seller, price = :price
                                  WHERE id = :id RETURNING *');
            $query->execute(vehicleInput() + ['id' => $id]);
            $vehicle = $query->fetch();
            respond($vehicle ? 200 : 404, $vehicle ?: ['error' => 'Vehicle not found.']);
        } else {
            $query = $db->prepare('DELETE FROM cars WHERE id = ?');
            $query->execute([$id]);
            if ($query->rowCount()) {
                respond(204);
            } else {
                respond(404, ['error' => 'Vehicle not found.']);
            }
        }
        return;
    }
    header('Allow: ' . ($id !== null ? 'GET, PUT, DELETE' : ($year !== null ? 'GET' : 'GET, POST')));
    respond(405, ['error' => 'Method not supported.']);
} catch (InvalidArgumentException $error) {
    respond(422, ['error' => $error->getMessage()]);
} catch (JsonException) {
    respond(400, ['error' => 'Request data must be valid JSON.']);
} catch (Throwable $error) {
    error_log($error->getMessage());
    respond(500, ['error' => 'The inventory database is unavailable.']);
}
