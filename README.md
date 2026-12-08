# My Community di THIEF SIMULATOR

--

## QUERY CREAZIONE TABELLE:




CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(x) NOT NULL
);

CREATE TABLE neighborhoods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(x) NOT NULL,
    security_level VARCHAR(x) NOT NULL,
    description TEXT NULL
);

CREATE TABLE houses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    neighborhood_id INT NOT NULL,
    user_id INT NOT NULL,
    name VARCHAR(x) NOT NULL,
    difficulty VARCHAR(x) NOT NULL,
    notes TEXT NULL,
    FOREIGN KEY (neighborhood_id) REFERENCES neighborhoods(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE items (
    idItem INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(x) NOT NULL,
    category VARCHAR(x) NOT NULL,
    value DECIMAL(10, 2) NOT NULL,
    weight DECIMAL(10, 2) NOT NULL,
    is_on_blackbuy TINYINT(1) NOT NULL DEFAULT 0,
    user_id INT NOT NULL,
    house_id INT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (house_id) REFERENCES houses(id)
);
