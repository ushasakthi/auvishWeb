CREATE TABLE user_roles (
    `id` INT NOT NULL AUTO_INCREMENT , 
    `role_name` VARCHAR(50) NOT NULL , 
    PRIMARY KEY (`id`)
);

CREATE TABLE system_users (
    id INT AUTO_INCREMENT PRIMARY KEY,    
    role_id INT,    
    email VARCHAR(255) UNIQUE NOT NULL,    
    password VARCHAR(255) NOT NULL,    
    first_name VARCHAR(100) NOT NULL,    
    last_name VARCHAR(100) NOT NULL,    
    phone VARCHAR(20),    
    is_active INT DEFAULT 1,    
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,    
    FOREIGN KEY (role_id) REFERENCES user_roles(id)
);

ALTER TABLE system_users
  ADD COLUMN reset_token_hash VARCHAR(255) DEFAULT NULL,
  ADD COLUMN reset_token_expires_at DATETIME DEFAULT NULL;

