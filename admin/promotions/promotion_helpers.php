<?php

function admin_promotion_type_options()
{
    return array(
        "PERCENTAGE" => "Percentage",
        "FIXED_AMOUNT" => "Fixed Amount",
    );
}

function admin_promotion_datetime_local_value($value)
{
    $value = trim((string)$value);
    if ($value === "") {
        return "";
    }

    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return "";
    }

    return date("Y-m-d\\TH:i", $timestamp);
}

function admin_promotion_parse_datetime_input($value)
{
    $value = trim((string)$value);
    if ($value === "") {
        return array(false, "");
    }

    $formats = array("Y-m-d\\TH:i", "Y-m-d\\TH:i:s");
    foreach ($formats as $format) {
        $date = DateTime::createFromFormat($format, $value);
        if ($date instanceof DateTime) {
            return array(true, $date->format("Y-m-d H:i:s"));
        }
    }

    return array(false, "");
}

function admin_promotion_fetch_products(mysqli $conn, $exclude_promotion_id = 0)
{
    $products = array();
    $sql = "
        SELECT
            p.id,
            p.product_code,
            p.product_name,
            p.base_price,
            p.is_active,
            b.name AS brand_name,
            c.name AS category_name
        FROM products p
        INNER JOIN brand b ON b.id = p.brand_id
        INNER JOIN category c ON c.id = p.category_id
        WHERE NOT EXISTS (
            SELECT 1
            FROM promotion_product pp
            INNER JOIN promotion pr ON pr.id = pp.promotion_id
            WHERE pp.product_id = p.id
              AND pr.is_active = 1
              AND NOW() BETWEEN pr.start_at AND pr.end_at
    ";

    if ((int)$exclude_promotion_id > 0) {
        $sql .= " AND pr.id <> ?";
    }

    $sql .= "
        )
        ORDER BY p.product_name ASC, p.id ASC
    ";

    if ((int)$exclude_promotion_id > 0) {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $promotion_id = (int)$exclude_promotion_id;
            $stmt->bind_param("i", $promotion_id);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($result && ($row = $result->fetch_assoc())) {
                $products[] = $row;
            }
            $stmt->close();
        }
    } else {
        $result = $conn->query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $products[] = $row;
            }
            $result->close();
        }
    }

    return $products;
}

function admin_promotion_collect_product_ids(mysqli $conn)
{
    $posted_ids = $_POST["product_ids"] ?? array();
    if (!is_array($posted_ids)) {
        $posted_ids = array();
    }

    $product_ids = array();
    foreach ($posted_ids as $product_id) {
        $product_id = (int)$product_id;
        if ($product_id > 0 && !in_array($product_id, $product_ids, true)) {
            $product_ids[] = $product_id;
        }
    }

    if (count($product_ids) === 0) {
        return array(true, array());
    }

    $placeholders = implode(",", array_fill(0, count($product_ids), "?"));
    $types = str_repeat("i", count($product_ids));
    $stmt = $conn->prepare("SELECT COUNT(*) AS product_count FROM products WHERE id IN ($placeholders)");
    if (!$stmt) {
        return array(false, "Failed to validate assigned products.");
    }

    $stmt->bind_param($types, ...$product_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if ((int)($row["product_count"] ?? 0) !== count($product_ids)) {
        return array(false, "One or more selected products are invalid.");
    }

    sort($product_ids);
    return array(true, $product_ids);
}

function admin_promotion_find_products_below_min_order_amount(mysqli $conn, array $product_ids, $min_order_amount)
{
    $min_order_amount = (float)$min_order_amount;

    if ($min_order_amount <= 0 || count($product_ids) === 0) {
        return array();
    }

    $placeholders = implode(",", array_fill(0, count($product_ids), "?"));
    $types = str_repeat("i", count($product_ids));
    $stmt = $conn->prepare(
        "SELECT id, product_name, product_code, base_price
         FROM products
         WHERE id IN ($placeholders)
           AND base_price < ?
         ORDER BY product_name ASC, id ASC"
    );

    if (!$stmt) {
        return array();
    }

    $types .= "d";
    $params = $product_ids;
    $params[] = $min_order_amount;

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $invalid_products = array();

    while ($result && ($row = $result->fetch_assoc())) {
        $invalid_products[] = $row;
    }

    $stmt->close();
    return $invalid_products;
}

function admin_promotion_is_live_window($startAt, $endAt)
{
    $startTimestamp = strtotime((string)$startAt);
    $endTimestamp = strtotime((string)$endAt);
    $now = time();

    if ($startTimestamp === false || $endTimestamp === false) {
        return false;
    }

    return $startTimestamp <= $now && $endTimestamp >= $now;
}

function admin_promotion_find_live_assignment_conflicts(mysqli $conn, array $product_ids, $exclude_promotion_id = 0)
{
    if (count($product_ids) === 0) {
        return array();
    }

    $placeholders = implode(",", array_fill(0, count($product_ids), "?"));
    $types = str_repeat("i", count($product_ids));
    $params = $product_ids;

    $sql = "
        SELECT
            p.product_name,
            pr.title AS promotion_title
        FROM promotion_product pp
        INNER JOIN promotion pr ON pr.id = pp.promotion_id
        INNER JOIN products p ON p.id = pp.product_id
        WHERE pp.product_id IN ($placeholders)
          AND pr.is_active = 1
          AND NOW() BETWEEN pr.start_at AND pr.end_at
    ";

    if ((int)$exclude_promotion_id > 0) {
        $sql .= " AND pr.id <> ?";
        $types .= "i";
        $params[] = (int)$exclude_promotion_id;
    }

    $sql .= " ORDER BY p.product_name ASC";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return array();
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $conflicts = array();

    while ($result && ($row = $result->fetch_assoc())) {
        $conflicts[] = $row;
    }

    $stmt->close();
    return $conflicts;
}

function admin_promotion_fetch_assigned_product_ids(mysqli $conn, $promotion_id)
{
    $product_ids = array();
    $stmt = $conn->prepare(
        "SELECT product_id
         FROM promotion_product
         WHERE promotion_id = ?
         ORDER BY product_id ASC"
    );

    if ($stmt) {
        $stmt->bind_param("i", $promotion_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($result && ($row = $result->fetch_assoc())) {
            $product_ids[] = (int)$row["product_id"];
        }
        $stmt->close();
    }

    return $product_ids;
}

function admin_promotion_sync_product_assignments(mysqli $conn, $promotion_id, array $product_ids)
{
    $delete_stmt = $conn->prepare("DELETE FROM promotion_product WHERE promotion_id = ?");
    if (!$delete_stmt) {
        return false;
    }

    $delete_stmt->bind_param("i", $promotion_id);
    $deleted = $delete_stmt->execute();
    $delete_stmt->close();

    if (!$deleted) {
        return false;
    }

    if (count($product_ids) === 0) {
        return true;
    }

    $insert_stmt = $conn->prepare(
        "INSERT INTO promotion_product (promotion_id, product_id)
         VALUES (?, ?)"
    );

    if (!$insert_stmt) {
        return false;
    }

    foreach ($product_ids as $product_id) {
        $insert_stmt->bind_param("ii", $promotion_id, $product_id);
        if (!$insert_stmt->execute()) {
            $insert_stmt->close();
            return false;
        }
    }

    $insert_stmt->close();
    return true;
}

function admin_promotion_status_meta(array $promotion)
{
    $is_active = (int)($promotion["is_active"] ?? 0) === 1;
    $start_at = strtotime((string)($promotion["start_at"] ?? ""));
    $end_at = strtotime((string)($promotion["end_at"] ?? ""));
    $now = time();

    if (!$is_active) {
        return array("label" => "Disabled", "class" => "status-off");
    }

    if ($start_at !== false && $start_at > $now) {
        return array("label" => "Scheduled", "class" => "status-pending");
    }

    if ($end_at !== false && $end_at < $now) {
        return array("label" => "Expired", "class" => "status-expired");
    }

    return array("label" => "Live", "class" => "status-on");
}
