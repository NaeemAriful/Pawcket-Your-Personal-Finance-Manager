CREATE DATABASE IF NOT EXISTS pawcketdb;
USE pawcketdb;


-- Create users table
CREATE TABLE users (
    userId INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    profilePicture VARCHAR(255) DEFAULT NULL,
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create categories table
CREATE TABLE categories (
    categoryId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    color VARCHAR(7) DEFAULT '#6200ee',
    FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE,
    UNIQUE KEY (userId, name)
);

-- Create expenses table (superclass)
CREATE TABLE expenses (
    expenseId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    categoryId INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    description TEXT,
    expenseType ENUM('regular', 'recurring') NOT NULL,
    FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE,
    FOREIGN KEY (categoryId) REFERENCES categories(categoryId) ON DELETE RESTRICT
);

-- Create regularExpenses table (subclass)
CREATE TABLE regularExpenses (
    expenseId INT PRIMARY KEY,
    expenseDate DATE NOT NULL,
    FOREIGN KEY (expenseId) REFERENCES expenses(expenseId) ON DELETE CASCADE
);

-- Create recurringExpenses table (subclass)
CREATE TABLE recurringExpenses (
    expenseId INT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    frequency ENUM('daily', 'weekly', 'monthly', 'yearly') NOT NULL,
    startDate DATE NOT NULL,
    endDate DATE DEFAULT NULL,
    FOREIGN KEY (expenseId) REFERENCES expenses(expenseId) ON DELETE CASCADE
);

-- Create budgets table
CREATE TABLE budgets (
    budgetId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    categoryId INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    month INT NOT NULL CHECK (month BETWEEN 1 AND 12),
    year INT NOT NULL CHECK (year > 2000),
    FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE,
    FOREIGN KEY (categoryId) REFERENCES categories(categoryId) ON DELETE RESTRICT,
    UNIQUE KEY (userId, categoryId, month, year)
);

-- Create income table
CREATE TABLE income (
    incomeId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    source VARCHAR(100) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    incomeDate DATE NOT NULL,
    description TEXT,
    FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE
);

-- Create financial goals table
CREATE TABLE financialGoals (
    goalId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    targetAmount DECIMAL(10, 2) NOT NULL,
    currentAmount DECIMAL(10, 2) DEFAULT 0,
    startDate DATE NOT NULL,
    targetDate DATE NOT NULL,
    FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE
);
