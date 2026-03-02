# DX 데모 DB 진단 리포트

**생성 시각:** 2026-02-26 00:36:52

| # | 항목 | 결과 | 상세 | 실패 시 조치 |
|---|------|------|------|---------------|
| 1 | active issue 존재 | **PASS** | 1건 | — |
| 2 | issue_targets 존재 | **FAIL** | 0건 | issue_targets에 정책(block/penalty/boost) 타겟이 1건 이상 필요. Admin API 또는 v2026_dx_demo_seed.sql로 추가. |
| 3 | shuttle_routes 존재 | **FAIL** | 0건 | shuttle_routes에 노선이 1건 이상 필요. Admin Shuttle API로 노선 등록 또는 파이프라인(승격) 미구현 시 임시 셔틀(shuttle_temp_route)으로 데모. |
| 4 | shuttle_stops > 1 | **FAIL** | 0건 | shuttle_stops에 정류장이 2건 이상 필요. 셔틀 노선별로 최소 2개 정류장 등록. |
| 5 | shuttle_stops lat/lng 존재 | **FAIL** |  | shuttle_stops에 lat, lng가 채워진 행이 1건 이상 필요. 정류장 등록 시 좌표 입력 또는 seoul_bus_stop_master와 매칭 후 보정. |
| 6 | seoul_bus_stop_master 존재 | **PASS** | 11461건 | — |
| 7 | 버스 노선 데이터 | **PASS** | 1515 routes, 101065 route_stops | — |
| 8 | 지하철 노선 데이터 | **PASS** | 291 stations, 3240 edges | — |

---

**요약:** PASS 4 / FAIL 4 — 데모 전에 FAIL 항목 조치 필요.
