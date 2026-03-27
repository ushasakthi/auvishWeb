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

INSERT INTO permission (id,perm_name,perm_category) VALUES
(1,'Add User Role','User Roles'),
(2,'Edit User Role','User Roles'),
(3,'Delete User Role','User Roles'),
(4,'View User Role','User Roles'),
(5,'User Role Summary','User Roles'),
(6,'View System Summary','System Users'),
(7,'Create System User','System Users'),
(8,'Edit System User','System Users'),
(9,'View System User','System Users'),
(10,'Disable System User','System Users'),
(11,'Active System User','System Users');


-- Assign ALL User Roles + System Users permissions to a role (change role_id)
INSERT INTO role_permission (role_id, permission_id)
SELECT 1 AS role_id, p.id
FROM permission p
WHERE p.perm_name IN (
  'Add User Role',
  'Edit User Role',
  'Delete User Role',
  'View User Role',
  'User Role Summary',
  'View System Summary',
  'Create System User',
  'Edit System User',
  'View System User',
  'Disable System User',
  'Active System User',
  'View Brand Summary',
  'Add Brand',
  'Edit Brand',
  'Disable Brand',
  'Active Brand',
  'View Customer Summary',
  'View Customer',
  'Disable Customer',
  'Active Customer'
)
AND NOT EXISTS (
  SELECT 1
  FROM role_permission rp
  WHERE rp.role_id = 1
    AND rp.permission_id = p.id
);

CREATE TABLE brand (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE
);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(12,'View Brand Summary','Brand'),
(13,'Add Brand','Brand'),
(14,'Edit Brand','Brand'),
(15,'Disable Brand','Brand'),
(16,'Active Brand','Brand');


CREATE TABLE category (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE
);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(17,'View Category Summary','Category'),
(18,'Add Category','Category'),
(19,'Edit Category','Category'),
(20,'Disable Category','Category'),
(21,'Active Category','Category');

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
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    address_line1 VARCHAR(255),
    address_line2 VARCHAR(255),
    city VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100)
);

ALTER TABLE customer
  ADD COLUMN reset_token_hash VARCHAR(255) DEFAULT NULL,
  ADD COLUMN reset_token_expires_at DATETIME DEFAULT NULL;

INSERT INTO permission (id,perm_name,perm_category) VALUES
(38,'View Customer Summary','Customers'),
(39,'View Customer','Customers'),
(40,'Disable Customer','Customers'),
(41,'Active Customer','Customers');

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    brand_id INT NOT NULL,
    product_code VARCHAR(50) UNIQUE NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    description TEXT,
    base_price DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    is_new BOOLEAN DEFAULT FALSE,
    is_popular BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    image_url VARCHAR(255),

    FOREIGN KEY (category_id) REFERENCES category(id),
    FOREIGN KEY (brand_id) REFERENCES brand(id)
);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(22,'View Product Summary','Products'),
(23,'Add Product','Products'),
(24,'View Product','Products'),
(25,'Edit Product','Products'),
(26,'Disable Product','Products'),
(27,'Active Product','Products');



CREATE TABLE product_variant (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size ENUM('S','M','L','XL'),
    color VARCHAR(50),
    quantity INT DEFAULT 0,
    availability ENUM('IN_STOCK','OUT_OF_STOCK','PREORDER'),

    FOREIGN KEY (product_id) REFERENCES products(id)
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

    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (product_id) REFERENCES products(id)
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

    FOREIGN KEY (order_id) REFERENCES orders(order_id)
    FOREIGN KEY (return_request_id) REFERENCES return_request(id);
);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(28,'View Order Summary','Orders'),
(29,'View Order','Orders'),
(30,'Update Order Status','Orders');



CREATE TABLE review (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id INT NOT NULL,
    rating INT NOT NULL,
    comment TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (customer_id) REFERENCES customer(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

ALTER TABLE review
  ADD CONSTRAINT uq_review_customer_product UNIQUE (customer_id, product_id);

CREATE TABLE return_request (    
    id INT AUTO_INCREMENT PRIMARY KEY,    
    order_item_id INT NOT NULL,    
    customer_id INT NOT NULL,    
    type ENUM('RETURN','EXCHANGE') NOT NULL,    
    reason TEXT,    
    status ENUM('REQUESTED','APPROVED','REJECTED','PICKED_UP','REFUNDED','EXCHANGED') NOT NULL DEFAULT 'REQUESTED',    
    requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,    
    resolved_at DATETIME,        
    
    FOREIGN KEY (order_item_id) REFERENCES order_item(order_item_id),    
    FOREIGN KEY (customer_id) REFERENCES customer(id)
);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(31,'View Return Request Summary','Returns'),
(32,'View Return Request','Returns'),
(33,'Update Return Request Status','Returns');

INSERT INTO permission (id,perm_name,perm_category) VALUES
(34,'View Support Inquiry Summary','Inquiry'),
(35,'View Support Inquiry','Inquiry'),
(36,'Update Support Inquiry','Inquiry'),
(37,'Assign Support Inquiry','Inquiry');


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
    replied_at DATETIME,
    closed_at DATETIME,

    FOREIGN KEY (customer_id) REFERENCES customer(id),
    FOREIGN KEY (assigned_to_user_id) REFERENCES system_users(id)
);
