# OPS — Admin↔User Linkage Runbook (v0.9)

## 1. 목적
관리자 4대 영역 변경이 유저 노출/경로검색에 안전하게 반영되는지 점검한다.

## 2. 배포 전 점검
- [ ] `sql/validate/v0.9-02_admin_user_linkage_validate.sql` (공지/이슈/정책/셔틀) 0 errors
- [ ] `sql/validate/v0.9-03_admin_user_linkage_indexes.sql` (SHOW INDEX로 필수 인덱스 존재 확인; v0.9-03_index_check.sql와 동일 목적, 하나만 사용)
- [ ] `sql/validate/v0.9-04_admin_user_linkage_idempotency.sql` (중복 없음, cnt>1 0건)
- [ ] 셔틀 인덱스: `SHOW CREATE TABLE shuttle_route_stop;` / `SHOW INDEX FROM shuttle_route_stop;` 결과로 v0.9-05 확정 DDL 적용 후 점검

## 3. 배포 후 점검(API)
- [ ] GET /v1/notices: published만 노출
- [ ] GET /v1/issues: active만 노출
- [ ] POST /api/route/search.php: 정책 block 제외/penalty 누적 반영
- [ ] 장애 상황 유도: 정책 로드 실패 시 _partial=true로 버스만 반환

## 4. 장애 대응(최소)
- route/search 정책/셔틀 부분만 임시 비활성화:
  - include_shuttle=false 강제 or policy loader gate
- 로그 확인: trace_id 기반 error_log 추적

## 5. 변경 금지(LOCK)
- match keys: route_id/line_code/station_id exact match only
- user UI/UX 변경 금지
