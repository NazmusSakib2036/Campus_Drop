-- ============================================================================
-- CampusDrop — Safe Cleanup for Accidental Test Categories (MySQL / MariaDB)
-- Removes ONLY dummy PHPUnit categories (e.g., "Athletics Test",
-- "Streetwear Test", "Campus Activewear <hex>") that have NO products linked.
-- Safe to run on both local and live databases.
-- ============================================================================

DELETE FROM `categories`
WHERE (
    `slug` LIKE 'test-%'
    OR `slug` LIKE 'campus-activewear-%'
    OR `name` LIKE '% Test'
)
AND `id` NOT IN (
    SELECT DISTINCT `category_id`
    FROM (SELECT `category_id` FROM `products` WHERE `category_id` IS NOT NULL) AS linked_cats
);

-- Also align min_bulk_quantity on all core catalog products with MOQ = 20
UPDATE `products`
SET `min_bulk_quantity` = 20, `updated_at` = NOW()
WHERE `slug` IN (
    'aerodrop-heavyweight-hoodie',
    'quantum-boxy-fit-tee',
    'apex-pro-cyber-jersey',
    'heritage-structured-snapback',
    'campus-canvas-minimalist-tote'
);

-- Confirm remaining clean categories & product MOQs
SELECT `id`, `name`, `slug` FROM `categories` ORDER BY `id`;
SELECT `id`, `name`, `min_bulk_quantity` FROM `products` WHERE `deleted_at` IS NULL ORDER BY `id`;
