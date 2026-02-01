-- Database Seed Data for Web GPT
-- Creates a default admin user for testing
-- Username: admin
-- Email: admin@example.com
-- Password: Admin123!
-- IMPORTANT: Change password after first login in production!
-- 
-- IMPORTANT: Change the password after first login in production!
-- To generate a new password hash, run: php database/create_seed.php

USE chatgpt_webapp;

-- Insert default admin user
-- Password: Admin123!
-- 
-- To generate a new password hash, run this PHP command:
-- php -r "echo password_hash('Admin123!', PASSWORD_BCRYPT, ['cost' => 12]);"
--
-- Or use the create_seed.php script: php database/create_seed.php

-- Generate password hash with: php -r "echo password_hash('Admin123!', PASSWORD_BCRYPT, ['cost' => 12]);"
-- Note: Password hash is generated dynamically. Run fix-admin-password.php to update.
INSERT INTO users (username, email, password_hash, first_name, last_name, is_active, is_verified)
SELECT 
    'admin',
    'admin@example.com',
    '$2y$12$wBqR5lqs7vRDz7GvT4f0Ye.1bAlPsUYj7FWsEQL7uypdO3swEJ.Si', -- Admin123! (generated)
    'Admin',
    'User',
    1,
    1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin' OR email = 'admin@example.com');
