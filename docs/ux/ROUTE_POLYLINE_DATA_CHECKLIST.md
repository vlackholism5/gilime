# 폴리라인 그리기 데이터 요건

곡선·노선별 폴리라인을 그리기 위해 필요한 데이터와, 부족할 수 있는 항목을 정리합니다.

---

## 1. 이미 갖춰진 것 (코드/구조)

| 항목 | 위치 | 비고 |
|------|------|------|
| 노선별 정류장 순서 | `seoul_bus_route_stop_master` (route_id, seq_in_route, stop_id) | 경로 검색 시 from_seq ~ to_seq 구간 사용 |
| 정류장 좌표 조회 | `route_finder_route_shape()` → `seoul_bus_stop_master.lat, lng` JOIN | 좌표 있는 정류장만 shape에 포함 |
| API 응답에 shape 포함 | `public/api/route/search.php`, `route_finder.php` routeMapOptions | 각 route에 `shape: [[lat,lng],...]` |
| 프론트 곡선 보간 | `smoothPolyline()` Catmull-Rom | 정류장 좌표만 있으면 곡선 생성 |
| 프론트 그리기 | `L.polyline(leafletLatLngs)` | shape 길이 ≥ 2이면 그리기 |

---

## 2. 반드시 필요한 데이터

| 데이터 | 테이블·컬럼 | 용도 |
|--------|--------------|------|
| 정류장 ID | `seoul_bus_route_stop_master.stop_id` | 노선별 정류장 식별 |
| 정류장 순서 | `seoul_bus_route_stop_master.seq_in_route` | 구간(from_seq~to_seq) 결정 |
| **위도·경도** | **`seoul_bus_stop_master.lat`, `seoul_bus_stop_master.lng`** | shape 배열 생성 (없으면 해당 정류장 제외) |

- `route_finder_route_shape()`는 `m.lat IS NOT NULL AND m.lng IS NOT NULL` 인 정류장만 넣습니다.
- 한 구간의 **모든** 정류장에 좌표가 없으면 `shape`가 빈 배열이 되고, 그때는 프론트에서 출발·도착 두 점 직선만 그립니다.

---

## 3. 부족할 수 있는 것 (점검 포인트)

### 3.1 `seoul_bus_stop_master`에 lat/lng 미입력

- **원인:** 서울시 정류장마스터 CSV에 좌표 컬럼이 없거나, 적재 스크립트가 lat/lng를 넣지 않는 경우.
- **증상:** 경로 검색은 되지만 `shape`가 `[]` 또는 점 1~2개만 나와서 직선만 그려짐.
- **확인 쿼리:**
  ```sql
  -- 좌표 있는 정류장 수
  SELECT COUNT(*) AS with_coords FROM seoul_bus_stop_master WHERE lat IS NOT NULL AND lng IS NOT NULL;
  -- 좌표 없는 정류장 수
  SELECT COUNT(*) AS without_coords FROM seoul_bus_stop_master WHERE lat IS NULL OR lng IS NULL;
  ```
- **대응:** 서울시 버스 정류장 마스터 CSV에 위도/경도 컬럼이 있다면 적재 시 `lat`, `lng`에 매핑해 넣기.

### 3.2 노선-정류장 테이블에 stop_id NULL 또는 마스터와 불일치

- **원인:** `seoul_bus_route_stop_master.stop_id`가 NULL이거나, `seoul_bus_stop_master`에 없는 값인 경우.
- **증상:** 해당 정류장은 shape에서 빠짐. 구간 전체가 매칭 안 되면 shape가 비거나 짧아짐.
- **확인 쿼리:**
  ```sql
  -- route_stop에 있지만 stop_master에 없는 stop_id (0건이면 정상)
  SELECT DISTINCT r.stop_id FROM seoul_bus_route_stop_master r
  LEFT JOIN seoul_bus_stop_master m ON m.stop_id = r.stop_id
  WHERE m.stop_id IS NULL AND r.stop_id IS NOT NULL LIMIT 20;
  ```

### 3.3 도로/노선 실제 형상(shape) 데이터 없음

- **현재:** 정류장 **점 좌표만** 이어서 곡선으로 보간합니다. 도로가 꺾인 구간도 정류장이 적으면 직선에 가깝게 보일 수 있습니다.
- **한계:** GTFS나 서울시 노선형상(shape) 같은 **구간별 형상 데이터**는 사용하지 않습니다. 있으면 더 정확한 폴리라인을 그릴 수 있습니다.

---

## 4. 요약 체크리스트

| 확인 항목 | 확인 방법 |
|-----------|-----------|
| 경로 검색 결과가 나오는가? | 테스트 칩 또는 경로 찾기에서 출발/도착 검색 → 결과 0건이면 노선·정류장 데이터 부족 |
| shape가 채워지는가? | 경로 결과 JSON에서 `routes[].shape` 배열 길이 ≥ 2 인지 확인 |
| 지도에 곡선이 그려지는가? | shape가 2점 이상이면 곡선 보간 후 폴리라인 그리기 동작 |
| 좌표가 대부분 있는가? | 위 3.1 확인 쿼리로 lat/lng NULL 비율 확인 |

**정리:** 폴리라인을 그리기 위해 **필수적으로 필요한 데이터는 다 있습니다.**  
다만 **`seoul_bus_stop_master`의 lat/lng가 실제로 채워져 있는지**가 가장 중요한 포인트이고, 여기가 비어 있으면 shape가 비거나 짧아져서 직선만 그려집니다.  
위 확인 쿼리와 CSV 적재(좌표 매핑)만 점검하면 됩니다.
