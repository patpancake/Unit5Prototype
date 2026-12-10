-- schema.sql; providees the structure of the database. running it twice is safe,
-- because it removes old tables first
DROP TABLE IF EXISTS drinks;

CREATE TABLE drinks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    description TEXT,
    price REAL NOT NULL,
    stock INTEGER NOT NULL DEFAULT 0
);