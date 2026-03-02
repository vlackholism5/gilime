# 길찾기 범위: 버스 정류장·지하철 정류장·도보 계산

## 현재 구현 범위 (MVP)

| 항목 | 포함 여부 | 비고 |
|------|-----------|------|
| **버스 정류장** | ✅ 포함 | `seoul_bus_stop_master` 기준 출발/도착 해석, `seoul_bus_route_stop_master`로 노선 검색 |
| **임시 셔틀 정류장** | ✅ 포함 | `shuttle_temp_route_stop` / `shuttle_route_stop` (정류장은 버스 정류장 마스터와 매칭된 `stop_id` 사용) |
| **지하철 정류장** | ⚠️ 제한적 | 정류장명 검색 시 `seoul_bus_stop_master`에 있는 역명은 사용 가능. **지하철 노선·환승 경로**는 미연동. UI에 "지하철 노선 미연결" 표시 가능 |
| **정류장까지 도보 계산** | ❌ 미포함 | 출발지→첫 정류장, 마지막 정류장→도착지 도보 거리/시간 계산 로직 없음. `est_min`은 **노선 구간만** (정류장 간 약 3분/정류장 가정) |

## 요약

- **버스·임시 셔틀**: 정류장 마스터와 노선-정류장 데이터로 경로 검색까지 **포함**되어 있음.
- **지하철**: 역명이 버스 정류장 마스터와 겹치면 검색 가능하지만, **지하철 전용 노선/환승**은 미구현.
- **도보**: **정류장까지 도보** 구간은 아직 없음. (Phase 2에서 도보 거리/시간·경로 연동 예정)

## 참고

- `app/inc/route/route_finder.php`: `route_finder_resolve_stop`, `route_finder_search`, `route_finder_stop_coords`
- `public/api/route/search.php`: 응답에 `from_coords`, `to_coords` 포함 (지도 폴리라인용)
- 홈 바텀시트: 미리보기/안내시작 시 출발·도착 좌표로 지도에 노선 표시
