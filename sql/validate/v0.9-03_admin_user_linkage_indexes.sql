/* v0.9-03_admin_user_linkage_indexes.sql
 * Purpose: verify required indexes exist for admin↔user linkage hot paths.
 * NOTE: MySQL/MariaDB compatible.
 */

-- 0) Current DB
SELECT DATABASE() AS current_db;

-- 1) notices: published + period filtering
SHOW INDEX FROM notices;

-- 2) issues: active filtering
SHOW INDEX FROM issues;

-- 3) issue_targets: policy lookups by (target_type, target_id)
SHOW INDEX FROM issue_targets;

-- 4) shuttle_route_stop: shuttle candidate inclusion lookups
SHOW INDEX FROM shuttle_route_stop;

-- 5) Optional: app_banners
-- (table may not exist)
-- If exists, ensure period filtering is indexed
-- SHOW INDEX FROM app_banners;
