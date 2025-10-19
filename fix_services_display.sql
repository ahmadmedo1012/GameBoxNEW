-- Fix services display issues
-- This ensures all cached services are active and visible

-- 1. Check if services exist in cache
SELECT 
    COUNT(*) as total_services,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_services,
    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_services
FROM services_cache;

-- 2. Activate all services that have valid data
UPDATE services_cache 
SET is_active = 1 
WHERE name IS NOT NULL 
  AND name != '' 
  AND external_id IS NOT NULL;

-- 3. Check categories distribution
SELECT 
    category,
    category_ar,
    COUNT(*) as service_count
FROM services_cache
WHERE is_active = 1
GROUP BY category, category_ar
ORDER BY service_count DESC;

-- 4. Check if there are any NULL categories that need fixing
SELECT COUNT(*) as null_category_count
FROM services_cache
WHERE (category IS NULL OR category = '' OR category_ar IS NULL OR category_ar = '')
  AND is_active = 1;

-- 5. Fix any NULL categories
UPDATE services_cache
SET 
    category = 'Other',
    category_ar = 'أخرى'
WHERE (category IS NULL OR category = '')
  AND is_active = 1;

UPDATE services_cache
SET category_ar = category
WHERE (category_ar IS NULL OR category_ar = '')
  AND category IS NOT NULL
  AND is_active = 1;

-- 6. Final check - show active services count
SELECT 
    'Services are now active and should display' as status,
    COUNT(*) as active_services
FROM services_cache
WHERE is_active = 1;





