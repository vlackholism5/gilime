# 유저 서비스용 data ↔ DB 갭 정리 (1회 수동 쿼리용)

**목적:** 유저 화면(길찾기·버스·임시셔틀·지하철·도보 안내)에 필요한 데이터 중, **data 폴더에는 있는데 DB에 없는 것**, **아예 DB에 테이블/뷰가 없는 것**을 정리합니다.  
→ 1회 수동으로 쿼리/데이터 준비 후 DB에 넣을 때 참고.

---

## 1. 요약 표

| 구분 | data 있음 | DB 테이블/뷰 | DB 데이터 | 조치 |
|------|-----------|----------------|-----------|------|
| **버스** | ✅ | ✅ | 확인 필요 | 인바운드 CSV → import 스크립트 또는 수동 INSERT |
| **임시 셔틀** | (PDF→LLM 1회) | ✅ | 사용자가 1회 수동 | shuttle_temp_route / shuttle_temp_route_stop INSERT |
| **지하철 1~8호선** | ✅ | 일부 없음/확인 필요 | 쿼리로 넣어둠·확인 필요 | 아래 3절 참고 |
| **도보 역간거리** | ✅ | ❌ 테이블 없음 | - | 원하면 테이블 추가 후 CSV 로드 (현재 코드 미사용) |

---

## 2. 버스

### 2.1 서비스가 쓰는 테이블

- `seoul_bus_stop_master` — 정류장 마스터 (stop_id, stop_name, lat, lng 등). DDL: `sql/archive/v0.6/schema/v0.6-10_seoul_stop_master.sql`
- `seoul_bus_route_master` — 노선 마스터. DDL: `sql/releases/v1.7/schema/schema_18_seoul_route_public_data.sql`
- `seoul_bus_route_stop_master` — 노선별 정류장 순서. 동일 스키마 파일.

경로 검색·자동완성·폴리라인: `app/inc/route/route_finder.php`, `multimodal_route_builder.php`에서 위 3개 테이블 사용.

### 2.2 data 폴더 (있는 것)

| 파일 | 용도 |
|------|------|
| `data/external_big/public/서울시_정류장마스터_정보.csv` | seoul_bus_stop_master |
| `data/external_big/inbound/seoul/bus/stop_master/서울시_정류장마스터_정보.csv` | 동일 (README는 inbound 기준) |
| `data/external_big/public/서울시 노선마스터 정보.csv` (또는 .json) | seoul_bus_route_master |
| `data/external_big/public/서울시 노선 정류장마스터 정보.csv` (또는 .json) | seoul_bus_route_stop_master |
| `data/external_big/inbound/seoul/bus/route_master/서울시 노선마스터 정보.csv` | 동일 |
| `data/external_big/inbound/seoul/bus/route_stop_master/서울시 노선 정류장마스터 정보.csv` | 동일 |

### 2.3 DB에 없는 것 / 확인할 것

- **테이블은 있음.**  
- **데이터가 비어 있으면:**  
  - `data/README_DATA_DIRS.md` 기준 import 스크립트:  
    - `php scripts/php/import_seoul_bus_stop_master_full.php`  
    - `php scripts/php/import_seoul_bus_route_master_full.php`  
    - `php scripts/php/import_seoul_bus_route_stop_master_full.php`  
  - CSV 경로가 위 data 경로와 다르면 스크립트 내 경로를 수정하거나, **수동으로 LOAD DATA / INSERT** 하면 됨.

**정리:** data 있음. DB 테이블 있음. 데이터만 비어 있으면 import 스크립트 또는 수동 쿼리로 채우기.

---

## 3. 임시 셔틀버스 (1회 수동 LLM 파싱)

### 3.1 서비스가 쓰는 테이블

- `shuttle_temp_route` — 임시 노선 마스터. DDL: `sql/releases/v1.7/schema/schema_21_shuttle_temp.sql`
- `shuttle_temp_route_stop` — 임시 노선별 정류장 (stop_id는 seoul_bus_stop_master와 매칭 권장). 동일 스키마.

경로 검색: `route_finder_search(..., includeShuttle: true)` 시 위 테이블 조회.

### 3.2 data / DB

- **data:** PDF만 있고, 사용자가 1회 LLM으로 파싱 후 쿼리로 넣기로 함.
- **DB:** 테이블 있음. **넣을 데이터만** 수동 INSERT:
  - `shuttle_temp_route`: route_label, district_name, first_bus_time, last_bus_time, headway_min 등.
  - `shuttle_temp_route_stop`: temp_route_id, seq_in_route, raw_stop_name, stop_id(매칭 시), stop_name.

**정리:** DB 테이블 있음. 1회 수동으로 LLM 파싱 결과 → INSERT 쿼리 작성 후 넣으면 됨.

---

## 4. 지하철 (1~8호선) — 쿼리로 넣어둠, 확인 필요

### 4.1 서비스가 쓰는 DB 객체

| 객체 | 용도 | DDL 위치 |
|------|------|----------|
| **v_seoul_subway_station_geo** (뷰) | 역 좌표·이름 (line_no, ext_station_code, station_name_kr, lat, lng) | **sql 폴더에 없음** |
| **seoul_subway_station_geo_master** (테이블) | 뷰의 베이스 테이블 | **sql 폴더에 CREATE 없음** (tools에서 INSERT만 참조) |
| seoul_subway_line_station_order | 노선별 역 순서 (폴리라인·인접) | `sql/migrations/v1.9-01_subway_topology.sql` |
| seoul_subway_edges | 라이드/환승 엣지 (경로 탐색) | 동일 |
| seoul_subway_transfer_whitelist | 환승 허용 쌍 | 동일 |

지하철 경로: `app/inc/route/subway_router.php`, `multimodal_route_builder.php`에서 위 뷰·테이블 사용.

### 4.2 data 폴더 (있는 것)

| 파일 | 용도 |
|------|------|
| `data/public/subway_station_geo_master.csv` | 역 좌표 (line_no, ext_station_code, station_name_kr, lat, lng …) |
| `data/public/subway_station_geo_master.db.csv` | DB INSERT용(헤더 없음 등). `tools/make_subway_insert_sql.py`로 생성 |
| `tools/out/subway_station_geo_master.insert.sql` | **이미 생성된 INSERT 쿼리** (seoul_subway_station_geo_master용) |
| `data/public/seoul_subway_line_station_order_line2.csv` | **2호선만** 노선별 역 순서 (line_no, ext_station_code, seq_in_line, station_name_kr) |
| `data/runtime/derived/seoul/subway/subway_edges_g1_v1.csv` | 역간 엣지 (line_code, from_station_cd, to_station_cd, distance_m) — **역이름** 기준, ext_station_code 아님 |
| `data/runtime/derived/seoul/subway/subway_station_match_v1.csv` | 역 매칭 (다른 스키마용) |

### 4.3 DB에 없는 것 / 확인할 것

1. **테이블·뷰 DDL이 sql에 없음**
   - `seoul_subway_station_geo_master` 테이블:  
     - 컬럼: `line_no`, `ext_station_code`, `station_name_kr`, `lat`, `lng`, `station_opened_date`, `as_of_date`, `src_file` (tools/out insert 기준).
     - **수동:** CREATE TABLE 정의 후 `tools/out/subway_station_geo_master.insert.sql` 실행하면 데이터 적재 가능.
   - `v_seoul_subway_station_geo` 뷰:  
     - `SELECT line_no, ext_station_code, station_name_kr, lat, lng FROM seoul_subway_station_geo_master` 로 생성하면 됨.
   - **제안:** `sql/migrations/` 에 `seoul_subway_station_geo_master` CREATE + 뷰 CREATE를 추가해 두면, 이후 환경에서도 동일 적용 가능.

2. **지하철 1~8호선 데이터 확인 (이미 쿼리로 넣어둠)**
   - 아래 검증 쿼리로 **건수·일부 행**만 확인하면 됨.

```sql
-- 1) 역 좌표 뷰 (뷰가 있으면) — 기대: 276행 내외
SELECT COUNT(*) FROM v_seoul_subway_station_geo;

-- 2) 노선별 역 순서 — 2호선만 있어도 43행, 1~8호선 넣었으면 수백 행
SELECT line_no, COUNT(*) AS cnt FROM seoul_subway_line_station_order GROUP BY line_no ORDER BY line_no;

-- 3) 엣지(라이드) — 2호선만 있어도 42행 이상, 전노선이면 수백 행
SELECT COUNT(*) FROM seoul_subway_edges WHERE edge_type = 'ride';
SELECT from_line_no, COUNT(*) FROM seoul_subway_edges WHERE edge_type = 'ride' GROUP BY from_line_no ORDER BY from_line_no;
```

3. **data에 없고 DB에 넣어야 할 것**
   - **seoul_subway_line_station_order:**  
     - data에는 **2호선만** CSV 있음 (`seoul_subway_line_station_order_line2.csv`).  
     - 1·3·4·5·6·7·8호선은 **공공데이터(노선별 지하철역 정보 등)나 문서를 보고** line_no, ext_station_code, seq_in_line, station_name_kr 맞춰서 INSERT 하면 됨.
   - **seoul_subway_edges (ride):**  
     - `seoul_subway_line_station_order`에서 노선별 연속 구간(seq_in_line, seq_in_line+1)으로 from/to 만들고,  
     - `v_seoul_subway_station_geo`와 조인해 (lat,lng)로 haversine으로 weight_m 계산 후 INSERT.  
     - 또는 `data/.../subway_edges_g1_v1.csv`를 쓰려면 **역이름 → ext_station_code 매핑**이 필요함.
   - **seoul_subway_transfer_whitelist:**  
     - data 폴더에 전용 CSV 없음. 환승 허용 (line_no_a, ext_station_code_a, line_no_b, ext_station_code_b) 쌍을 **수동으로** 정의해 INSERT.

**정리:**  
- data 있음: 역 좌표 CSV, 2호선 노선순서 CSV, 역간 엣지 CSV(역이름 기준).  
- DB: 테이블 seoul_subway_* 는 v1.9 마이그레이션에 있음. **seoul_subway_station_geo_master 테이블과 v_seoul_subway_station_geo 뷰는 sql에 DDL 없음 → 수동 생성.**  
- 이미 넣어둔 쿼리 검증은 위 3개 쿼리로 확인.

---

## 5. 도보 역간거리

### 5.1 서비스·코드

- 현재 **도보 구간 거리**는 DB가 아니라 **실시간 haversine 계산**만 사용함 (`subway_haversine_m`, 출발↔지하철역, 지하철역↔도착).
- **지하철역 ↔ 버스정류장** 도보 거리용 테이블은 **코드에서 사용하지 않음**.

### 5.2 data 폴더 (있는 것)

| 파일 | 내용 |
|------|------|
| `data/runtime/derived/seoul/bus/walk_edges_station_to_bus_v1.csv` | 지하철역(station_cd, station_name, line_code) ↔ 버스정류장(bus_stop_id, bus_stop_name), distance_m, time_sec, low_confidence |

### 5.3 DB

- **도보 역간거리 전용 테이블 없음.**  
- 나중에 “지하철–버스 환승 도보 시간/거리”를 DB로 쓰려면:
  - 테이블 설계 후 CREATE TABLE 추가하고,
  - 위 CSV를 로드하는 INSERT/LOAD DATA 또는 스크립트를 1회 수동 실행하면 됨.

**정리:** data 있음. DB 테이블 없고 코드도 미사용. 사용할 계획이 있으면 테이블 추가 후 CSV 로드.

---

## 6. 아예 DB에 없는 것 (테이블/뷰 정의 없음)

다음은 **리포지터리 sql 폴더에 CREATE가 없음**. 필요 시 수동으로 DDL 작성·실행 후 데이터 넣기.

| 대상 | 용도 | 비고 |
|------|------|------|
| **seoul_subway_station_geo_master** (테이블) | 지하철 역 좌표 마스터 | tools/out/subway_station_geo_master.insert.sql 가 이 테이블에 INSERT. 컬럼은 해당 파일·CSV 기준으로 CREATE 작성. |
| **v_seoul_subway_station_geo** (뷰) | 지하철 역 좌표 조회 (line_no, ext_station_code, station_name_kr, lat, lng) | 위 테이블에 대한 VIEW. subway_router.php 필수. |
| **shuttle_route_stop** (테이블) | 승인된 셔틀 노선별 정류장 (경로 검색용) | route_finder_search에서 shuttle_approved 타입으로 조회. validate·md에서만 언급, CREATE는 sql에 없음. 기존 DB에 이미 있으면 SHOW CREATE TABLE로 DDL 확보 권장. |
| 도보 역간거리용 테이블 | (선택) 지하철–버스 도보 거리/시간 | 현재 미사용. 원하면 설계 후 CREATE + walk_edges CSV 로드. |

---

## 7. 1회 수동 작업 체크리스트

- [ ] **버스:** seoul_bus_stop_master / route_master / route_stop_master 비어 있으면 import 스크립트 또는 수동 CSV 로드.
- [ ] **임시 셔틀:** 1회 LLM 파싱 → shuttle_temp_route, shuttle_temp_route_stop INSERT.
- [ ] **지하철:**  
  - [ ] seoul_subway_station_geo_master 테이블 CREATE (없을 경우) + tools/out/subway_station_geo_master.insert.sql 실행.  
  - [ ] v_seoul_subway_station_geo 뷰 CREATE (없을 경우).  
  - [ ] seoul_subway_line_station_order: 2호선은 CSV로, 1·3·4·5·6·7·8호선은 수동 데이터로 INSERT.  
  - [ ] seoul_subway_edges: ride는 노선순서+haversine 또는 CSV 매핑으로, transfer는 seoul_subway_transfer_whitelist 채운 뒤 스크립트/쿼리로 INSERT.  
  - [ ] 위 3개 검증 쿼리로 건수 확인.
- [ ] **도보:** 사용할 경우에만 테이블 설계 + walk_edges_station_to_bus_v1.csv 로드.
- [ ] **shuttle_route_stop:** 이미 테이블 있으면 검증만; 없으면 DDL 확보 후 생성·데이터 적재.

이 문서는 유저 서비스 화면 기준으로만 정리했으며, 관리자(admin) 전용 테이블은 제외했습니다.
