-- Expense Tracker Database
-- Run this in phpMyAdmin or MySQL

CREATE DATABASE IF NOT EXISTS expense_tracker;
USE expense_tracker;

CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('income', 'expense') NOT NULL,
    category VARCHAR(100) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    description VARCHAR(255),
    transaction_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample data
INSERT INTO transactions (type, category, amount, description, transaction_date) VALUES
('income',  'Salary',       25000.00, 'Monthly salary',        '2025-05-01'),
('income',  'Freelance',     5000.00, 'Web project payment',   '2025-05-03'),
('expense', 'Food',           800.00, 'Groceries',             '2025-05-04'),
('expense', 'Transport',      350.00, 'Metro card recharge',   '2025-05-05'),
('expense', 'Entertainment',  600.00, 'Movie + dinner',        '2025-05-07'),
('expense', 'Bills',         1500.00, 'Electricity bill',      '2025-05-08'),
('expense', 'Food',           450.00, 'Restaurant',            '2025-05-09'),
('income',  'Other',         2000.00, 'Gift money',            '2025-05-10');
