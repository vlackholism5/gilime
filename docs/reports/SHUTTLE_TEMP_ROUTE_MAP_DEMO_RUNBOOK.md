# Shuttle temp route — 지도 폴리라인+마커 데모 (DX)

**목표:** PDF → 정류장 추출 → 정류소ID 매칭 → 노선 시각화가 된다는 것을 데모.  
**범위:** API 1개 + Home 지도 데모 전용 UI (debug=1일 때만). 경로 후보에 셔틀 삽입/승격 로직 없음.

---

## 1. 변경 파일 목록

| 파일 | 변경 내용 |
|------|-----------|
| `app/inc/api/v1/ShuttleTempRouteService.php` | **신규** — GET v1/shuttle/temp_route/{id} 처리, debug=1 게이트, stops + lat/lng (seoul_bus_stop_master JOIN) |
| `app/inc/api/v1/router.php` | v1/shuttle/temp_route/(\d+) GET 라우트 추가 |
| `public/assets/js/home_map.js` | `drawShuttleTempRouteOnMap()`, `initDebugShuttleTempRoute()` 추가, debug=1일 때만 패널·노선 보기 |
| `public/assets/css/03_shell_map.css` | `.g-debug-shuttle-temp-panel`, `.g-shuttle-temp-marker` 스타일 추가 |

---

## 2. API

**엔드포인트:** `GET /public/api/index.php?path=v1/shuttle/temp_route/{temp_route_id}&debug=1`

**게이트:** `debug=1` 없으면 404 (제품 드리프트 방지).

**응답 예시 (200):**

```json
{
  "ok": true,
  "data": {
    "temp_route_id": 10,
    "route_label": "동작1(임시)",
    "stops": [
      {
        "seq_in_route": 1,
        "raw_stop_name": "문래역",
        "stop_id": 232000123,
        "stop_name": "문래역",
        "lat": 37.5172,
        "lng": 126.8954
      }
    ]
  },
  "meta": { "trace_id": "...", "server_time": "..." }
}
```

`lat`/`lng`는 `seoul_bus_stop_master`와 `stop_id`로 JOIN해 채움. 매칭 안 된 정류장은 `lat`/`lng` null.

---

## 3. Curl 예시

`temp_route_id` 10 / 11 / 12 중 하나로 호출 (실제 DB에 있는 id로 교체).

```bash
# temp_route_id=10
curl -s "https://YOUR_HOST/public/api/index.php?path=v1/shuttle/temp_route/10&debug=1"

# temp_route_id=11
curl -s "https://YOUR_HOST/public/api/index.php?path=v1/shuttle/temp_route/11&debug=1"

# temp_route_id=12
curl -s "https://YOUR_HOST/public/api/index.php?path=v1/shuttle/temp_route/12&debug=1"
```

**debug=1 생략 시:** 404 예상.

---

## 4. UI에서 노선 렌더링 트리거 위치

- **페이지:** Home 지도 (예: `/user/home.php` 또는 홈 지도가 로드되는 페이지).
- **조건:** URL에 **`debug=1`** 있을 때만.
- **위치:** 지도 영역 **우측 하단** 플로팅 패널  
  - ID: `g-debug-shuttle-temp-panel`  
  - 내용: "임시 셔틀 노선" 라벨 + **select** (10, 11, 12) + **"노선 보기"** 버튼.
- **동작:**  
  1. temp_route_id 선택 후 "노선 보기" 클릭  
  2. `GET .../v1/shuttle/temp_route/{id}&debug=1` 호출  
  3. 응답 `data.stops`로 **폴리라인**(주황) + **정류장 마커**(호버 시 정류장명 툴팁) 그리기, bounds 맞춤.

---

## 5. 실패 시 점검 SQL

**1) temp_route_stop 존재·매칭 여부**

```sql
-- temp_route 10/11/12 정류장 수
SELECT temp_route_id, COUNT(*) AS stop_count,
       SUM(CASE WHEN stop_id IS NOT NULL THEN 1 ELSE 0 END) AS matched_count
FROM shuttle_temp_route_stop
WHERE temp_route_id IN (10, 11, 12)
GROUP BY temp_route_id;
```

**2) stop_id 기준 마스터 좌표 (join 결과 0건이면 지도에 선 안 나옴)**

```sql
-- temp_route_id=10 정류장 중 마스터에 좌표 있는지
SELECT r.temp_route_id, r.seq_in_route, r.raw_stop_name, r.stop_id,
       m.stop_name AS master_name, m.lat, m.lng
FROM shuttle_temp_route_stop r
LEFT JOIN seoul_bus_stop_master m ON m.stop_id = r.stop_id AND m.lat IS NOT NULL AND m.lng IS NOT NULL
WHERE r.temp_route_id = 10
ORDER BY r.seq_in_route;
```

- `lat`/`lng`가 전부 NULL이면: `seoul_bus_stop_master`에 해당 `stop_id`가 없거나 좌표 미입력.  
- **0건:** `shuttle_temp_route_stop`에 해당 `temp_route_id` 없음 또는 `temp_route` 없음.

**3) temp_route 존재**

```sql
SELECT id, route_label FROM shuttle_temp_route WHERE id IN (10, 11, 12);
```

---

## 6. Unified diff 요약

- **ShuttleTempRouteService.php:** 신규 파일. `api_v1_shuttle_temp_route_dispatch($temp_route_id, $trace_id)` — `$_GET['debug']==='1'` 체크, `shuttle_temp_route` + `shuttle_temp_route_stop` LEFT JOIN `seoul_bus_stop_master` 로 stops 반환.
- **router.php:** `preg_match('#^v1/shuttle/temp_route/(\d+)$#', $path)` && GET 시 ShuttleTempRouteService 로드 및 `api_v1_shuttle_temp_route_dispatch((int)$m[1], $trace_id)` 호출.
- **home_map.js:** `drawShuttleTempRouteOnMap(stops, routeLabel)` 추가 (폴리라인 + 마커, `__gHomeShuttleTempLayerGroup`로 관리). `initDebugShuttleTempRoute()` 추가 (debug 시 패널 생성, select 10/11/12 + "노선 보기" → fetch 후 draw). `init()`에서 `if (isDebug) initDebugShuttleTempRoute();` 호출.
- **03_shell_map.css:** `.g-debug-shuttle-temp-panel` (우하단 플로팅), `.g-shuttle-temp-marker .g-route-marker-dot` (주황 마커).
