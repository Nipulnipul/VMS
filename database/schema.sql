-- Vehicle Transport Management System
-- Import this schema into the vehical_transport database using phpMyAdmin.

CREATE DATABASE IF NOT EXISTS vehical_transport
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE vehical_transport;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('administrator', 'transport_officer', 'requesting_user', 'transport_assistant') NOT NULL,
    assistant_id BIGINT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vehicles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_number VARCHAR(30) NOT NULL UNIQUE,
    vehicle_type VARCHAR(80) NOT NULL,
    model VARCHAR(100) NULL,
    current_mileage DECIMAL(10,1) NOT NULL DEFAULT 0,
    status ENUM('available', 'unavailable', 'maintenance', 'retired') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE transport_assistants (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    service_number VARCHAR(40) NOT NULL UNIQUE,
    contact_number VARCHAR(40) NULL,
    status ENUM('available', 'unavailable', 'inactive') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE users
    ADD CONSTRAINT fk_users_assistant
    FOREIGN KEY (assistant_id) REFERENCES transport_assistants(id)
    ON DELETE SET NULL;

CREATE UNIQUE INDEX uq_users_assistant ON users (assistant_id);

CREATE TABLE bookings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    requester_id BIGINT UNSIGNED NOT NULL,
    travel_start DATETIME NOT NULL,
    expected_return DATETIME NOT NULL,
    pickup_location VARCHAR(180) NOT NULL,
    destination VARCHAR(180) NOT NULL,
    purpose TEXT NOT NULL,
    passenger_count SMALLINT UNSIGNED NOT NULL,
    passenger_information VARCHAR(500) NULL,
    status ENUM('submitted', 'under_review', 'approved', 'rejected', 'assigned', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'submitted',
    decision_reason VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_requester FOREIGN KEY (requester_id) REFERENCES users(id),
    INDEX idx_bookings_schedule (travel_start, expected_return),
    INDEX idx_bookings_status (status)
) ENGINE=InnoDB;

CREATE TABLE assignments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT UNSIGNED NOT NULL UNIQUE,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    assistant_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NOT NULL,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_assignments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
    CONSTRAINT fk_assignments_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    CONSTRAINT fk_assignments_assistant FOREIGN KEY (assistant_id) REFERENCES transport_assistants(id),
    CONSTRAINT fk_assignments_user FOREIGN KEY (assigned_by) REFERENCES users(id),
    INDEX idx_assignments_vehicle (vehicle_id),
    INDEX idx_assignments_assistant (assistant_id)
) ENGINE=InnoDB;

CREATE TABLE trips (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT UNSIGNED NOT NULL UNIQUE,
    departure_time DATETIME NULL,
    arrival_time DATETIME NULL,
    starting_mileage DECIMAL(10,1) NULL,
    ending_mileage DECIMAL(10,1) NULL,
    remarks TEXT NULL,
    completed_at DATETIME NULL,
    CONSTRAINT fk_trips_booking FOREIGN KEY (booking_id) REFERENCES bookings(id)
) ENGINE=InnoDB;

CREATE TABLE maintenance_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    maintenance_date DATE NOT NULL,
    maintenance_type VARCHAR(100) NOT NULL,
    mileage DECIMAL(10,1) NOT NULL,
    description TEXT NULL,
    next_due_date DATE NULL,
    next_due_mileage DECIMAL(10,1) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_maintenance_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    CONSTRAINT fk_maintenance_user FOREIGN KEY (recorded_by) REFERENCES users(id),
    INDEX idx_maintenance_due_date (next_due_date)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    record_type VARCHAR(60) NOT NULL,
    record_id BIGINT UNSIGNED NULL,
    details VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_audit_created (created_at)
) ENGINE=InnoDB;
