<?php

function customer_calculate_promotion_discount_amount(float $basePrice, array $promotion): float
{
    $discountValue = (float) ($promotion['discount_value'] ?? 0);
    $promotionType = (string) ($promotion['promotion_type'] ?? '');

    if ($basePrice <= 0 || $discountValue <= 0) {
        return 0.0;
    }

    if ($promotionType === 'PERCENTAGE') {
        return min($basePrice, ($basePrice * $discountValue) / 100);
    }

    if ($promotionType === 'FIXED_AMOUNT') {
        return min($basePrice, $discountValue);
    }

    return 0.0;
}

function customer_attach_best_promotions(mysqli $conn, array $products): array
{
    if (empty($products)) {
        return $products;
    }

    $productIds = array();
    foreach ($products as $product) {
        $productId = (int) ($product['id'] ?? 0);
        if ($productId > 0) {
            $productIds[] = $productId;
        }
    }

    $productIds = array_values(array_unique($productIds));
    if (empty($productIds)) {
        foreach ($products as &$product) {
            $product['promotion'] = null;
            $product['promotion_discount'] = 0.0;
            $product['final_price'] = (float) ($product['base_price'] ?? 0);
        }
        unset($product);
        return $products;
    }

    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $types = str_repeat('i', count($productIds));
    $sql = "
        SELECT
            pp.product_id,
            pr.id AS promotion_id,
            pr.promo_code,
            pr.title,
            pr.promotion_type,
            pr.discount_value,
            pr.min_order_amount,
            pr.start_at,
            pr.end_at,
            pr.created_at
        FROM promotion_product pp
        INNER JOIN promotion pr ON pr.id = pp.promotion_id
        WHERE pp.product_id IN ($placeholders)
          AND pr.is_active = 1
          AND NOW() BETWEEN pr.start_at AND pr.end_at
        ORDER BY pr.created_at DESC, pr.id DESC
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        foreach ($products as &$product) {
            $product['promotion'] = null;
            $product['promotion_discount'] = 0.0;
            $product['final_price'] = (float) ($product['base_price'] ?? 0);
        }
        unset($product);
        return $products;
    }

    $stmt->bind_param($types, ...$productIds);
    $stmt->execute();
    $result = $stmt->get_result();

    $promotionBuckets = array();
    while ($result && ($row = $result->fetch_assoc())) {
        $productId = (int) ($row['product_id'] ?? 0);
        if ($productId > 0) {
            $promotionBuckets[$productId][] = $row;
        }
    }
    $stmt->close();

    foreach ($products as &$product) {
        $basePrice = (float) ($product['base_price'] ?? 0);
        $productId = (int) ($product['id'] ?? 0);
        $bestPromotion = null;
        $bestDiscount = 0.0;

        foreach ($promotionBuckets[$productId] ?? array() as $promotion) {
            $discountAmount = customer_calculate_promotion_discount_amount($basePrice, $promotion);
            if ($discountAmount > $bestDiscount) {
                $bestDiscount = $discountAmount;
                $bestPromotion = $promotion;
            }
        }

        $product['promotion'] = $bestPromotion;
        $product['promotion_discount'] = $bestDiscount;
        $product['final_price'] = max(0, $basePrice - $bestDiscount);
    }
    unset($product);

    return $products;
}

function customer_refresh_cart_pricing(mysqli $conn, array $cart): array
{
    if (empty($cart)) {
        return array();
    }

    $productIds = array();
    foreach ($cart as $item) {
        $productId = (int) ($item['product_id'] ?? 0);
        if ($productId > 0) {
            $productIds[] = $productId;
        }
    }

    $productIds = array_values(array_unique($productIds));
    if (empty($productIds)) {
        return $cart;
    }

    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $types = str_repeat('i', count($productIds));
    $stmt = $conn->prepare(
        "SELECT id, product_name, gender, base_price
         FROM products
         WHERE id IN ($placeholders)"
    );

    if (!$stmt) {
        return $cart;
    }

    $stmt->bind_param($types, ...$productIds);
    $stmt->execute();
    $result = $stmt->get_result();
    $productRows = array();

    while ($result && ($row = $result->fetch_assoc())) {
        $productRows[(int) $row['id']] = $row;
    }
    $stmt->close();

    $subtotal = 0.0;
    foreach ($cart as &$item) {
        $productId = (int) ($item['product_id'] ?? 0);
        if ($productId > 0 && isset($productRows[$productId])) {
            $product = $productRows[$productId];
            $item['name'] = (string) ($product['product_name'] ?? ($item['name'] ?? ''));
            $item['gender'] = (string) ($product['gender'] ?? ($item['gender'] ?? 'UNISEX'));
            $item['base_price'] = (float) ($product['base_price'] ?? ($item['base_price'] ?? 0));
        }

        $subtotal += ((float) ($item['base_price'] ?? 0)) * max(1, (int) ($item['quantity'] ?? 1));
    }
    unset($item);

    $promotionRows = array_values($productRows);
    $promotionRows = customer_attach_best_promotions($conn, $promotionRows, $subtotal);
    $promotionMap = array();
    foreach ($promotionRows as $row) {
        $promotionMap[(int) $row['id']] = $row;
    }

    foreach ($cart as &$item) {
        $productId = (int) ($item['product_id'] ?? 0);
        $product = $promotionMap[$productId] ?? null;
        if ($product) {
            $item['discount'] = (float) ($product['promotion_discount'] ?? 0);
            $item['price'] = (float) ($product['final_price'] ?? $product['base_price']);
            $item['promotion_id'] = isset($product['promotion']['promotion_id']) ? (int) $product['promotion']['promotion_id'] : null;
            $item['promotion_title'] = isset($product['promotion']['title']) ? (string) $product['promotion']['title'] : '';
            $item['promotion_code'] = isset($product['promotion']['promo_code']) ? (string) $product['promotion']['promo_code'] : '';
        } else {
            $item['discount'] = 0.0;
            $item['price'] = (float) ($item['base_price'] ?? $item['price'] ?? 0);
            $item['promotion_id'] = null;
            $item['promotion_title'] = '';
            $item['promotion_code'] = '';
        }
    }
    unset($item);

    return $cart;
}

function customer_fetch_latest_promotions(mysqli $conn, int $limit = 6): array
{
    $promotions = array();
    $sql = "
        SELECT
            pr.id,
            pr.promo_code,
            pr.title,
            pr.description,
            pr.promotion_type,
            pr.discount_value,
            pr.start_at,
            pr.end_at,
            pr.created_at,
            COUNT(DISTINCT pp.product_id) AS assigned_count,
            MIN(pp.product_id) AS preview_product_id
        FROM promotion pr
        INNER JOIN promotion_product pp ON pp.promotion_id = pr.id
        WHERE pr.is_active = 1
          AND NOW() BETWEEN pr.start_at AND pr.end_at
        GROUP BY pr.id, pr.promo_code, pr.title, pr.description, pr.promotion_type, pr.discount_value, pr.start_at, pr.end_at, pr.created_at
        ORDER BY pr.created_at DESC, pr.id DESC
        LIMIT ?
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return $promotions;
    }

    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($result && ($row = $result->fetch_assoc())) {
        $promotions[] = $row;
    }
    $stmt->close();

    if (empty($promotions)) {
        return $promotions;
    }

    $previewIds = array();
    foreach ($promotions as $promotion) {
        $previewProductId = (int) ($promotion['preview_product_id'] ?? 0);
        if ($previewProductId > 0) {
            $previewIds[] = $previewProductId;
        }
    }

    $previewIds = array_values(array_unique($previewIds));
    if (empty($previewIds)) {
        return $promotions;
    }

    $placeholders = implode(',', array_fill(0, count($previewIds), '?'));
    $types = str_repeat('i', count($previewIds));
    $previewStmt = $conn->prepare(
        "SELECT id, product_name, image_url
         FROM products
         WHERE id IN ($placeholders)"
    );

    if (!$previewStmt) {
        return $promotions;
    }

    $previewStmt->bind_param($types, ...$previewIds);
    $previewStmt->execute();
    $previewResult = $previewStmt->get_result();
    $previewMap = array();

    while ($previewResult && ($row = $previewResult->fetch_assoc())) {
        $previewMap[(int) $row['id']] = $row;
    }
    $previewStmt->close();

    foreach ($promotions as &$promotion) {
        $previewProductId = (int) ($promotion['preview_product_id'] ?? 0);
        $promotion['preview_product'] = $previewMap[$previewProductId] ?? null;
    }
    unset($promotion);

    return $promotions;
}
