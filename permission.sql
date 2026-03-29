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
(11,'Active System User','System Users')
ON DUPLICATE KEY UPDATE
perm_name = VALUES(perm_name),
perm_category = VALUES(perm_category);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(12,'View Brand Summary','Brand'),
(13,'Add Brand','Brand'),
(14,'Edit Brand','Brand'),
(15,'Disable Brand','Brand'),
(16,'Active Brand','Brand')
ON DUPLICATE KEY UPDATE
perm_name = VALUES(perm_name),
perm_category = VALUES(perm_category);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(17,'View Category Summary','Category'),
(18,'Add Category','Category'),
(19,'Edit Category','Category'),
(20,'Disable Category','Category'),
(21,'Active Category','Category')
ON DUPLICATE KEY UPDATE
perm_name = VALUES(perm_name),
perm_category = VALUES(perm_category);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(22,'View Product Summary','Products'),
(23,'Add Product','Products'),
(24,'View Product','Products'),
(25,'Edit Product','Products'),
(26,'Disable Product','Products'),
(27,'Active Product','Products')
ON DUPLICATE KEY UPDATE
perm_name = VALUES(perm_name),
perm_category = VALUES(perm_category);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(28,'View Order Summary','Orders'),
(29,'View Order','Orders'),
(30,'Update Order Status','Orders')
ON DUPLICATE KEY UPDATE
perm_name = VALUES(perm_name),
perm_category = VALUES(perm_category);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(31,'View Return Request Summary','Returns'),
(32,'View Return Request','Returns'),
(33,'Update Return Request Status','Returns')
ON DUPLICATE KEY UPDATE
perm_name = VALUES(perm_name),
perm_category = VALUES(perm_category);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(34,'View Support Inquiry Summary','Inquiry'),
(35,'View Support Inquiry','Inquiry'),
(36,'Update Support Inquiry','Inquiry'),
(37,'Assign Support Inquiry','Inquiry')
ON DUPLICATE KEY UPDATE
perm_name = VALUES(perm_name),
perm_category = VALUES(perm_category);

INSERT INTO permission (id,perm_name,perm_category) VALUES
(38,'View Customer Summary','Customers'),
(39,'View Customer','Customers'),
(40,'Disable Customer','Customers'),
(41,'Active Customer','Customers')
ON DUPLICATE KEY UPDATE
perm_name = VALUES(perm_name),
perm_category = VALUES(perm_category);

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

-- Assign ALL permissions to the role currently used by system user 1
-- Note: permissions are role-based, so this grants them to every user with the same role.
INSERT INTO role_permission (role_id, permission_id)
SELECT su.role_id, p.id
FROM system_users su
CROSS JOIN permission p
WHERE su.id = 1
  AND su.role_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1
    FROM role_permission rp
    WHERE rp.role_id = su.role_id
      AND rp.permission_id = p.id
  );
