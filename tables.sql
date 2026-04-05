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
    failed_login_attempts INT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    email_verified_at DATETIME DEFAULT NULL,
    email_verification_token_hash VARCHAR(255) DEFAULT NULL,
    email_verification_expires_at DATETIME DEFAULT NULL,
    reset_token_hash VARCHAR(255) DEFAULT NULL,
    reset_token_expires_at DATETIME DEFAULT NULL,
    FOREIGN KEY (role_id) REFERENCES user_roles(id)
);

CREATE TABLE permission (
    id INT AUTO_INCREMENT PRIMARY KEY,
    perm_name VARCHAR(100) NOT NULL,
    perm_category VARCHAR(100) NOT NULL
);

CREATE TABLE role_permission (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    UNIQUE KEY uq_role_permission (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES user_roles(id),
    FOREIGN KEY (permission_id) REFERENCES permission(id)
);

CREATE TABLE brand (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE
);

CREATE TABLE category (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE
);

CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(20) NOT NULL, -- e.g., 'CREATE', 'READ', 'UPDATE', 'DELETE', 'VIEW'
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES system_users(id)
);

CREATE TABLE customer (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    failed_login_attempts INT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    address_line1 VARCHAR(255),
    address_line2 VARCHAR(255),
    city VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100),
    email_verified_at DATETIME DEFAULT NULL,
    email_verification_token_hash VARCHAR(255) DEFAULT NULL,
    email_verification_expires_at DATETIME DEFAULT NULL,
    reset_token_hash VARCHAR(255) DEFAULT NULL,
    reset_token_expires_at DATETIME DEFAULT NULL
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    brand_id INT NOT NULL,
    product_code VARCHAR(50) UNIQUE NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    gender ENUM('MEN','WOMEN','UNISEX', 'KIDS') NOT NULL DEFAULT 'UNISEX',
    description TEXT,
    base_price DECIMAL(10,2) NOT NULL,
    is_new BOOLEAN DEFAULT FALSE,
    is_popular BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    image_url VARCHAR(255),

    FOREIGN KEY (category_id) REFERENCES category(id),
    FOREIGN KEY (brand_id) REFERENCES brand(id)
);


CREATE TABLE product_variant (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size ENUM('S','M','L','XL'),
    color VARCHAR(50),
    quantity INT DEFAULT 0,
    availability ENUM('IN_STOCK','OUT_OF_STOCK','PREORDER'),

    FOREIGN KEY (product_id) REFERENCES products(id)
);


CREATE TABLE promotion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    promo_code VARCHAR(50) UNIQUE,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    promotion_type ENUM('PERCENTAGE','FIXED_AMOUNT') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    min_order_amount DECIMAL(10,2) DEFAULT 0.00,
    start_at DATETIME NOT NULL,
    end_at DATETIME NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE promotion_product (
    id INT AUTO_INCREMENT PRIMARY KEY,
    promotion_id INT NOT NULL,
    product_id INT NOT NULL,

    CONSTRAINT fk_promotion_product_promotion
        FOREIGN KEY (promotion_id) REFERENCES promotion(id),

    CONSTRAINT fk_promotion_product_product
        FOREIGN KEY (product_id) REFERENCES products(id),

    CONSTRAINT uk_promotion_product
        UNIQUE (promotion_id, product_id)
);

CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    order_status ENUM('PROCESSING','PACKED','SHIPPED','DELIVERED','CANCELLED') NOT NULL DEFAULT 'PROCESSING',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    shipping_address_line1 VARCHAR(255) NOT NULL,
    shipping_address_line2 VARCHAR(255),
    shipping_city VARCHAR(100) NOT NULL,
    shipping_postal_code VARCHAR(20),
    shipping_country VARCHAR(100) NOT NULL,

    FOREIGN KEY (customer_id) REFERENCES customer(id)
);

CREATE TABLE order_item (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    line_total DECIMAL(10,2) NOT NULL,
    size VARCHAR(20),
    color VARCHAR(50),
    promotion_id INT DEFAULT NULL,
    promotion_title VARCHAR(150) DEFAULT NULL,
    promotion_code VARCHAR(50) DEFAULT NULL,

    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (promotion_id) REFERENCES promotion(id)
);

CREATE TABLE return_request (    
    id INT AUTO_INCREMENT PRIMARY KEY,    
    order_item_id INT NOT NULL,    
    customer_id INT NOT NULL,    
    type ENUM('RETURN','EXCHANGE') NOT NULL,    
    is_damaged BOOLEAN NOT NULL DEFAULT FALSE,
    reason TEXT,    
    status ENUM('REQUESTED','APPROVED','REJECTED','PICKED_UP','REFUNDED','EXCHANGED') NOT NULL DEFAULT 'REQUESTED',    
    requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,    
    resolved_at DATETIME,        
    
    FOREIGN KEY (order_item_id) REFERENCES order_item(order_item_id),    
    FOREIGN KEY (customer_id) REFERENCES customer(id)
);

CREATE TABLE payment (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    return_request_id INT NULL,
    txn_code VARCHAR(100) UNIQUE,
    method ENUM('CARD','WALLET','COD','BNPL') NOT NULL,
    gateway_ref VARCHAR(150),
    payment_status ENUM('PENDING','SUCCESS','FAILED','REFUNDED') NOT NULL DEFAULT 'PENDING',
    paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    paid_at DATETIME,

    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (return_request_id) REFERENCES return_request(id)
);

CREATE TABLE review (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id INT NOT NULL,
    rating INT NOT NULL,
    comment TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_customer_product (customer_id, product_id),
    
    FOREIGN KEY (customer_id) REFERENCES customer(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);


CREATE TABLE support_inquiry (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    assigned_to_user_id INT,
    subject VARCHAR(255) NOT NULL,
    category ENUM('INQUIRY','COMPLAINT','ORDER_ISSUE','RETURN') NOT NULL,
    status ENUM('OPEN','IN_PROGRESS','RESOLVED','CLOSED') NOT NULL DEFAULT 'OPEN',
    priority ENUM('LOW','MEDIUM','HIGH') NOT NULL DEFAULT 'MEDIUM',
    message_text TEXT,
    admin_reply_text TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    closed_at DATETIME,
    replied_at DATETIME,

    FOREIGN KEY (customer_id) REFERENCES customer(id),
    FOREIGN KEY (assigned_to_user_id) REFERENCES system_users(id)
);

CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_wishlist_customer
        FOREIGN KEY (customer_id) REFERENCES customer(id),

    CONSTRAINT fk_wishlist_product
        FOREIGN KEY (product_id) REFERENCES products(id),

    CONSTRAINT uk_wishlist_customer_product
        UNIQUE (customer_id, product_id)
);

