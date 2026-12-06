CREATE TABLE IF NOT EXISTS cars (
    id INTEGER PRIMARY KEY,
    make TEXT NOT NULL CHECK (length(make) BETWEEN 1 AND 60),
    model TEXT NOT NULL CHECK (length(model) BETWEEN 1 AND 60),
    year INTEGER NOT NULL CHECK (year BETWEEN 1886 AND 2100),
    color TEXT NOT NULL CHECK (length(color) BETWEEN 1 AND 60),
    mileage INTEGER NOT NULL CHECK (mileage BETWEEN 0 AND 9999999),
    litre REAL NOT NULL CHECK (litre BETWEEN 0 AND 30),
    cond TEXT NOT NULL CHECK (cond IN ('Excellent', 'Good', 'Fair')),
    seller TEXT NOT NULL CHECK (seller IN ('Dealer', 'Private')),
    price REAL NOT NULL CHECK (price BETWEEN 0 AND 9999999)
);

CREATE INDEX IF NOT EXISTS cars_year ON cars (year);
CREATE TABLE IF NOT EXISTS settings (name TEXT PRIMARY KEY);
