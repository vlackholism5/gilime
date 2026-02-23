/* v0.9-04_admin_user_linkage_idempotency.sql
 * Purpose: detect duplicate rows produced by rerunning workflow simulation.
 */

-- A) notices duplicates: same title in short window
SELECT title, COUNT(*) cnt
FROM notices
GROUP BY title
HAVING COUNT(*) > 1
ORDER BY cnt DESC;

-- B) issues duplicates: same title/context in short window (adjust cols)
SELECT title, COUNT(*) cnt
FROM issues
GROUP BY title
HAVING COUNT(*) > 1
ORDER BY cnt DESC;

-- C) issue_targets duplicates: same (issue_id, target_type, target_id, policy_type)
SELECT issue_id, target_type, target_id, policy_type, COUNT(*) cnt
FROM issue_targets
GROUP BY issue_id, target_type, target_id, policy_type
HAVING COUNT(*) > 1
ORDER BY cnt DESC;

-- D) shuttle_route_stop duplicates: same (source_doc_id, route_label, stop_order) per snapshot
SELECT source_doc_id, route_label, stop_order, COUNT(*) cnt
FROM shuttle_route_stop
GROUP BY source_doc_id, route_label, stop_order
HAVING COUNT(*) > 1
ORDER BY cnt DESC;
