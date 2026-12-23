
CREATE DATABASE IF NOT EXISTS floodcare
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE floodcare;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'donor', 'coordinator')
        NOT NULL DEFAULT 'donor',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


CREATE TABLE relief_centres (
    centre_id INT AUTO_INCREMENT PRIMARY KEY,
    coordinator_id INT,
    centre_name VARCHAR(150) NOT NULL,
    state VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    latitude DECIMAL(10, 7),
    longitude DECIMAL(10, 7),
    victim_count INT UNSIGNED DEFAULT 0,
    status ENUM('active', 'inactive')
        DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (coordinator_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


CREATE TABLE food_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    centre_id INT NOT NULL,
    food_name VARCHAR(100) NOT NULL,
    description TEXT,
    quantity_required DECIMAL(10, 2) NOT NULL,
    unit VARCHAR(30) NOT NULL,
    priority ENUM('low', 'medium', 'high')
        DEFAULT 'medium',
    status ENUM(
        'pending',
        'approved',
        'rejected',
        'fulfilled'
    ) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CHECK (quantity_required > 0),

    FOREIGN KEY (centre_id)
        REFERENCES relief_centres(centre_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


CREATE TABLE donations (
    donation_id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    request_id INT NOT NULL,
    quantity DECIMAL(10, 2) NOT NULL,
    donation_date DATE NOT NULL,
    notes TEXT,
    status ENUM(
        'pending',
        'approved',
        'rejected',
        'delivered',
        'cancelled'
    ) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CHECK (quantity > 0),

    FOREIGN KEY (donor_id)
        REFERENCES users(user_id)
        ON DELETE RESTRICT,

    FOREIGN KEY (request_id)
        REFERENCES food_requests(request_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


CREATE TABLE distributions (
    distribution_id INT AUTO_INCREMENT PRIMARY KEY,
    donation_id INT NOT NULL,
    quantity_received DECIMAL(10, 2) NOT NULL,
    received_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    confirmed_by INT NOT NULL,
    remarks TEXT,

    CHECK (quantity_received > 0),

    FOREIGN KEY (donation_id)
        REFERENCES donations(donation_id)
        ON DELETE RESTRICT,

    FOREIGN KEY (confirmed_by)
        REFERENCES users(user_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;
