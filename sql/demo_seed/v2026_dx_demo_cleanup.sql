-- v2026 DX Demo cleanup — remove demo issue and targets by issue_context_id
-- Safe: only deletes rows with issue_context_id = 'iss_demo_bus_strike_2026_01'
-- Order: issue_targets first (FK), then issues

SET NAMES utf8mb4;

DELETE FROM issue_targets WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';
DELETE FROM issues WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';

-- Verification (expect 0 rows):
-- SELECT COUNT(*) FROM issues WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';
-- SELECT COUNT(*) FROM issue_targets WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';
