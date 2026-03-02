-- v2026 DX Demo seed — issues + issue_targets for OFF/ON comparison
-- Purpose: Reproducible demo with issue_context_id = iss_demo_bus_strike_2026_01
-- Effects: block 1 candidate (route_id 1001), penalty 1 (route_id 1002), boost 1 (route_id 1003)
-- Prerequisites: v0.8-03 (issues), v0.8-13 (issue_targets), v0.9-01 (issue_context_id, status ENUM)
-- Does NOT modify any master data. Idempotent: delete existing by issue_context_id before insert.

SET NAMES utf8mb4;

-- Remove existing demo issue/targets so seed is idempotent
DELETE FROM issue_targets WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';
DELETE FROM issues WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';

-- 1) issues: one active issue
INSERT INTO issues (issue_context_id, title, severity, status, start_at, end_at)
VALUES (
  'iss_demo_bus_strike_2026_01',
  '2026년 1월 버스 노조 파업 (DX 데모)',
  'high',
  'active',
  '2026-01-15 00:00:00',
  '2026-01-20 23:59:59'
);

-- 2) issue_targets: block one route, penalty one route, boost one route (exact match on target_id)
INSERT INTO issue_targets (issue_id, issue_context_id, target_type, target_id, policy_type, severity)
SELECT id, issue_context_id, 'route', '1001', 'block', 'high'
FROM issues WHERE issue_context_id = 'iss_demo_bus_strike_2026_01' LIMIT 1;

INSERT INTO issue_targets (issue_id, issue_context_id, target_type, target_id, policy_type, severity)
SELECT id, issue_context_id, 'route', '1002', 'penalty', 'medium'
FROM issues WHERE issue_context_id = 'iss_demo_bus_strike_2026_01' LIMIT 1;

INSERT INTO issue_targets (issue_id, issue_context_id, target_type, target_id, policy_type, severity)
SELECT id, issue_context_id, 'route', '1003', 'boost', 'low'
FROM issues WHERE issue_context_id = 'iss_demo_bus_strike_2026_01' LIMIT 1;

-- Verification (run manually after seed):
-- SELECT id, issue_context_id, title, severity, status, start_at, end_at FROM issues WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';
-- SELECT id, issue_context_id, target_type, target_id, policy_type, severity FROM issue_targets WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';
