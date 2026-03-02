# 운영형 고도화 — 자동화·데이터 수집·관리자 콘솔 요구사항

**목적:** 서울시 임시셔틀/대체교통 정보를 **어떻게 가져오고**, **가져온 뒤 유저에게 보여주기까지** 어떤 작업이 필요한지, 그리고 **운영자가 Admin 콘솔에서 최대한 자동화**하려면 무엇이 구현되어야 하는지 정리한다.

---

## 1. “가져와야 하는 것” 정리 (데이터 소스)

### 1.1 유저에게 보여줄 수 있기 위해 필요한 데이터

| 구분 | 데이터 | 용도 | 현재 수집 방식 |
|------|--------|------|----------------|
| **공공데이터** | 정류장 마스터(`seoul_bus_stop_master`) | 길찾기 출발/도착 자동완성, 정류장 ID 매칭 기준 | **수동**: CSV 적재 → staging → validate → swap (연 1회 런북) |
| **공공데이터** | 노선 마스터(`seoul_bus_route_master`) | 노선명↔route_id 매칭 | 동일 |
| **공공데이터** | 노선별 정류장 순서(`seoul_bus_route_stop_master`) | 경로 검색, 노선별 정류장 순서 참고 | 동일 |
| **임시셔틀/대체교통** | PDF·이미지(공지/이슈 첨부) | OCR·파싱 → 정류장명·노선명 추출 | **수동**: 관리자 PDF 업로드 → 파싱 배치 → 검수 → 승격(promote) |
| **이슈/공지 메타** | “어떤 이슈로 인해 임시셔틀/대체교통이 운행된다”는 문구 | 공지·이슈로 유저에게 안내 | **수동**: 공지(notice_ops_console)·이슈(issue_ops)에서 작성·발행 |
| **지도/폴리라인** | 정류장 좌표(lat/lng), 노선 경로 | 지도 표시 | 공공데이터 정류장에 lat/lng 포함 시 사용; 셔틀은 동일 정류장 ID 사용 |

### 1.2 지하철 포함 여부

**이 문서(운영형 고도화)에서는** 위 표가 **버스(공공데이터 3종) + 임시셔틀(PDF 파싱)** 중심으로 작성되어 있어, **지하철은 별도로 다룹니다.**

| 구분 | 지하철 관련 데이터 | 현재 문서/구현 |
|------|-------------------|----------------|
| **공공데이터 연 1회 런북** | `v_seoul_subway_station_geo`, `seoul_subway_line_station_order`, `seoul_subway_edges` | **validate만** 포함. 지하철 섹션 FAIL이어도 **버스 swap은 진행 가능**. 지하철 staging/swap은 **추후** 동일 패턴으로 추가 예정. (`docs/OPS/OPS_PUBLICDATA_YEARLY_LOAD.md`) |
| **경로 검색·데모** | 지하철 구간(segment type `subway`), 멀티모달 경로 | API·데모 시드에서 `subway` 세그먼트 사용. 실제 노선 데이터는 별도 스키마. |
| **DB 마이그레이션/임포트** | `subway_stations_master`, `subway_edges_g1` (G1 그래프) | CSV 임포트·검증 절차가 `docs/OPS/OPS_DB_MIGRATIONS.md` STEP5 등에 있음. 버스용 staging/swap 런북과는 **별도 흐름**. |

**요약:** 지하철은 **공공데이터 연 1회 적재 런북에는 validate만** 들어가 있고, **staging/swap·Admin UI**는 현재 **버스만** 대상이다. 지하철도 운영형으로 통일하려면 동일하게 “지하철용 staging → validate → swap” 및 Admin “공공데이터 업데이트”에 지하철 탭/테이블을 추가하는 확장이 필요하다.

### 1.3 “서울시 이슈 → 임시셔틀/대체교통” 정보를 가져오는 경로 (현실)

- **자동 수집(API/크롤링)**  
  - 서울시·교통공사 등에서 “임시셔틀 노선·정류장”을 **공개 API/파일**로 제공하는 경우:  
    → **스케줄 작업**으로 주기적으로 가져와 **staging 테이블** 적재 후, 관리자 승인·swap으로 반영하는 플로우가 필요하다.  
  - **현재 코드베이스:** 이런 **자동 수집 Job**은 구현되어 있지 않다. 공공데이터는 **연 1회 수동 CSV 적재 + swap**만 문서화되어 있음.

- **반자동(운영자 입력)**  
  - 이슈/공지를 **관리자가 등록**하고, **PDF 또는 이미지**를 첨부하면,  
    → **PDF 업로드 → OCR/파싱 → 정류장 후보 생성 → 공공데이터 정류장 ID 매칭 → 검수 → 승격** 플로우로 “가져온다”.  
  - **현재 구현:** 이 플로우가 **upload_pdf → run_parse_match_batch → route_review → promote** 로 존재한다. 다만 **이슈/공지와 PDF가 한 번에 연결**되지는 않으며, **공지/이슈 본문에 링크로만** 연결 가능한 수준이다.

---

## 2. 가져온 뒤 유저에게 보여주기 위한 작업 (전체 플로우)

### 2.1 단계별 플로우 (현재 구현 기준)

```
[1] 이슈 인지
    → 운영자가 “서울시 ○○ 이슈로 임시셔틀/대체교통 운행”을 인지

[2] 공지·이슈 작성 (Admin)
    → 공지(notice_ops_console): 제목·본문·기간 작성, 필요 시 이미지/PDF 링크 첨부
    → 이슈(issue_ops): 이슈 생성·타겟(노선 등) 설정·승인·활성화

[3] PDF/이미지에서 정류장 정보 추출 (Admin)
    → upload_pdf.php 로 PDF 업로드 → shuttle_source_doc 등록
    → “파싱·매칭 실행” → run_parse_match_batch.php (OCR + 정류장명 추출 + seoul_bus_stop_master / shuttle_stop_alias 로 매칭)
    → shuttle_stop_candidate 에 후보 적재 (status=pending, matched_stop_id 등)

[4] 검수 (Admin)
    → review_queue.php / route_review.php 에서 노선별 후보 확인
    → pending → approved 수정, matched_stop_id 비어 있으면 수동 매칭 또는 별칭(shuttle_stop_alias) 등록

[5] 승격(Promote) (Admin)
    → promote.php (POST) 로 approved 후보만 shuttle_route_stop 에 반영 (is_active=1)
    → 기존 동일 (source_doc_id, route_label) 구간은 is_active=0 으로 비활성화 후 새로 삽입

[6] 유저 노출
    → 경로 검색(route_finder_search): shuttle_route_stop (is_active=1) 조회해 임시셔틀 구간 포함
    → 공지: notices (status=published), 이슈: issues (status=active) → 앱/홈에 표시
```

### 2.2 “가져오기”와 “보여주기”를 이어주는 것

| 단계 | 가져오기 | 보여주기 |
|------|----------|----------|
| 공지/이슈 | 관리자 입력 또는(미구현) 크롤링 | GET /v1/notices, GET /v1/issues, 홈·공지·이슈 화면 |
| 정류장 목록(임시셔틀) | PDF 업로드 → OCR/파싱 → 매칭 → 검수 → promote | route_finder_search() → shuttle_route_stop 조회 → 경로 후보에 포함 |
| 정류장 마스터(공공) | CSV 적재 → staging → validate → swap | seoul_bus_stop_master 등 조회 → 자동완성·길찾기 |

---

## 3. 공공데이터·지도 업데이트 — Admin에서 할 수 있어야 하는 것

### 3.1 현재 방식 (문서 기준)

- **파일:** `docs/OPS/OPS_PUBLICDATA_YEARLY_LOAD.md`, `sql/ops/publicdata_swap_runbook.sql`, `sql/validate/v2.0-01_publicdata_staging_validate.sql`
- **절차:**  
  1) 마이그레이션으로 `*__stg` 테이블 생성  
  2) **운영자가 별도 도구**로 CSV를 `*__stg` 에 적재  
  3) validate SQL 실행 후 FAIL 없으면  
  4) swap(SQL) 실행: base ↔ stg 한 번에 전환  
  5) 필요 시 rollback 블록 실행

- **Admin 콘솔에 없음:**  
  - CSV 업로드 UI, 스케줄 Job, “지금 적재/validate/swap 실행” 버튼, swap 이력 조회 화면이 **없음**.  
  - 모두 **수동 SQL + 외부 도구**로 수행하는 구조.
- **지하철:** 위 런북의 **Swap 대상은 버스 3종만** 해당. 지하철(`v_seoul_subway_station_geo` 등)은 **validate(섹션 4)만** 실행하며, 지하철 FAIL이어도 버스 swap은 진행 가능. 지하철용 staging/swap은 추후 확장.

### 3.2 운영형 고도화 시 필요한 관리자 기능 (공공데이터)

| 기능 | 설명 | 구현 수준 제안 |
|------|------|----------------|
| **공공데이터 버전/이력 조회** | 현재 base 테이블 행 수, 마지막 swap 일시, 로그(ops_publicdata_swap_log) | Admin 페이지 1개: “공공데이터 현황” → 테이블별 건수, 최근 swap 로그 표시 |
| **Staging 적재** | CSV 업로드 → `*__stg` 에 INSERT (또는 LOAD DATA 호출) | Admin “공공데이터 업데이트” 페이지: 파일 선택 → 업로드 → 백엔드에서 staging 적재 Job 실행 |
| **Validate 실행** | v2.0-01_publicdata_staging_validate.sql 로직을 PHP/API로 실행 → 결과(OK/FAIL, 항목별) 반환 | 동일 페이지 또는 API: “검증 실행” 버튼 → 결과만 표시 (실제 swap은 별도 버튼) |
| **Swap 실행** | Precheck 후 Swap 블록 실행, 로그 INSERT | “전환(Swap) 실행” 버튼 (권한·확인 모달 권장), 성공 시 이력 갱신 |
| **Rollback** | 직전 1회 swap 롤백 | “롤백” 버튼 (권한·확인 필수) |

이렇게 하면 **공공데이터 갱신**을 Admin 콘솔 안에서 “업로드 → 검증 → 전환” 한 흐름으로 처리할 수 있다.

### 3.3 지도 업데이트

- **정류장 좌표:** `seoul_bus_stop_master` 에 lat/lng 가 있으면 지도에 사용. 공공데이터 CSV에 좌표가 포함되어 있으면 swap 시 함께 반영된다.
- **셔틀 노선:** `shuttle_route_stop` 은 정류장 ID만 저장. 지도 폴리라인은 `seoul_bus_stop_master` 의 좌표를 stop_order 순으로 이어서 그리면 된다.  
  → **별도 “지도 전용” 업데이트**보다는, **공공데이터 swap + 셔틀 promote** 가 끝나면 지도 데이터도 최신이 되도록 연동하는 것이 충분하다.  
  → Admin에서는 “공공데이터 현황” + “문서/검수/promote” 만 정리해도 지도까지 포함한 “업데이트 관리”가 가능하다.

---

## 4. 운영자가 자동화해야 할 프로세스 (체크리스트)

### 4.1 이슈 → 공지 → PDF → 정류장 매칭 → 유저 노출 (일괄 플로우)

| 순서 | 프로세스 | 현재 | 자동화 목표 |
|------|----------|------|-------------|
| 1 | 이슈/공지 문구 등록 | 수동(공지·이슈 화면) | (선택) 서울시 등 RSS/API 수집 → 초안 자동 생성 |
| 2 | PDF/이미지 첨부 | 수동(upload_pdf) | 공지/이슈 편집 시 “첨부 파일” 업로드 → 동일 문서로 source_doc 연결 |
| 3 | OCR·텍스트 추출 | 배치(run_parse_match_batch) | 업로드 직후 또는 “파싱 실행” 1클릭으로 동일 페이지에서 실행·결과 표시 |
| 4 | 정류장명 → 정류장 ID 매칭 | 배치 내부(seoul_bus_stop_master, alias) | 매칭 실패 건만 목록으로 표시 → 별칭 추가 또는 수동 매칭 UI |
| 5 | 검수(승인/거절) | route_review 수동 | 리스크 높은 건 우선 표시, 일괄 승인, GPT 보조(이미 run_gpt_review 등 존재) |
| 6 | 승격(promote) | promote 버튼 | 노선별 1클릭, “전 노선 일괄 승격” 옵션(조건부) |
| 7 | 유저 노출 | DB 반영 즉시 | 별도 배포 없이 반영됨 — “반영 완료” 안내만 명확히 |

### 4.2 공공데이터 갱신

| 순서 | 프로세스 | 현재 | 자동화 목표 |
|------|----------|------|-------------|
| 1 | CSV 확보 | 수동(서울시 등에서 다운로드) | (선택) 스케줄로 API/파일 다운로드 후 staging 적재 |
| 2 | Staging 적재 | 수동(Workbench 등) | Admin “CSV 업로드” → staging 적재 |
| 3 | Validate | 수동(SQL 실행) | Admin “검증 실행” → OK/FAIL 결과 표시 |
| 4 | Swap | 수동(SQL 실행) | Admin “전환 실행” → 로그 기록·현황 갱신 |
| 5 | Rollback | 수동(SQL) | Admin “롤백” 버튼 (권한 제한) |

### 4.3 DX(운영자 경험) 개선

- **단일 진입점:** “이슈/공지 + PDF + 검수 + 승격”을 **한 플로우**로 묶은 “임시셔틀 등록” 위저드 또는 콘솔 탭.
- **상태 가시성:** 문서별 “업로드 → 파싱 → 검수 중 → 승격 완료” 단계 표시.
- **실패·재시도:** 파싱 실패 시 원인 코드(PARSE_*) 표시, “재파싱” 버튼, 실패 건만 필터.
- **감사:** promote·swap·rollback 시 누가·언제·무엇을 했는지 로그( trace_id 포함) 조회 가능.

---

## 5. Admin 콘솔에 구현하면 좋은 것 (요구사항 요약)

### 5.1 이미 있는 것 (유지·연결)

- **공지:** notice_ops_console (State Panel, 한글 UI) — 이슈 문구·공지 작성·발행.
- **이슈:** issue_ops — 이슈·타겟·전이.
- **PDF 업로드:** upload_pdf → shuttle_source_doc.
- **파싱·매칭:** run_parse_match_batch (CLI/배치), doc.php에서 “파싱·매칭 실행” 호출.
- **검수:** review_queue, route_review — 후보 승인/거절.
- **승격:** promote.php (POST) — shuttle_route_stop 반영.
- **공공데이터 절차:** 문서(OPS_PUBLICDATA_YEARLY_LOAD.md) + SQL 런북.

### 5.2 추가하면 운영형으로 도움이 되는 것

| 영역 | 기능 | 우선순위 |
|------|------|----------|
| **문서·공지 연동** | 공지/이슈 편집 시 “첨부 PDF” 업로드 → 기존 또는 신규 source_doc 과 연결, “이 공지에 연결된 노선” 표시 | 높음 |
| **파싱·매칭** | 문서 상세에서 “파싱 실행” 1클릭 후 결과(성공/실패/후보 수) 인라인 표시, 실패 시 PARSE_* 코드·재실행 버튼 | 높음 |
| **검수** | 리스크 높은 후보 우선 필터, 일괄 승인, 매칭 실패 건만 별칭 등록 링크 | 중간 |
| **승격** | 노선별 1클릭 유지, “이 문서 전체 노선 승격” 옵션(전 노선 approved일 때만) | 중간 |
| **공공데이터** | “공공데이터 현황” 페이지: 테이블 건수, 최근 swap 로그, (선택) CSV 업로드 → staging 적재, “검증 실행” / “전환 실행” / “롤백” 버튼 | 높음(갱신 빈도에 따라) |
| **감사·이력** | promote·swap 이력 조회, trace_id 검색 | 중간 |

### 5.3 “임시셔틀 등록” 플로우를 한 화면에서 (장기)

- **목표:** “서울시 ○○ 이슈로 임시셔틀 운행” 정보를 **한 번에** 등록하고 유저에게 보이게 하기.
- **단계:**  
  1) 공지/이슈 제목·본문 입력 (또는 이슈 선택)  
  2) PDF/이미지 업로드 → 자동 파싱 또는 1클릭 파싱  
  3) 노선별 후보·매칭 상태 표시 → 검수·수정  
  4) “승격” → 반영 완료 안내  
  5) (선택) “공지 발행” 또는 “이슈 활성화” 까지 한 플로우로 안내  

이렇게 하면 **가져오기 → 보여주기**까지 운영자가 Admin 콘솔에서 최소 클릭으로 처리할 수 있다.

---

## 6. OSM 지하철 역 CSV(`data/external_big/osm/subway_station_master.csv`) — 부족한 점

### 6.1 CSV 구조 (현재)

| 컬럼 | 설명 |
|------|------|
| osm_type, osm_id, osm_full_id | OSM 노드 식별자 |
| station_name, name_ko, name_en | 역명 |
| lat, lon | 좌표 |
| railway, public_transport, station, subway, operator | OSM 태그 |

**특징:** 역 **노드(위치·이름)** 만 있음. **노선(line_no), 역 코드(ext_station_code), 노선별 순서(seq_in_line)** 가 없고, **엣지(ride/transfer)** 정보도 없음.

### 6.2 코드에서 쓰는 지하철 스키마

| 테이블/뷰 | 용도 | 필요 컬럼 |
|-----------|------|-----------|
| **v_seoul_subway_station_geo** | 역 좌표·노선·코드 (subway_router.php) | line_no, ext_station_code, station_name_kr, lat, lng |
| **seoul_subway_line_station_order** | 노선별 역 순서 (폴리라인·인접) | line_no, ext_station_code, seq_in_line, station_name_kr |
| **seoul_subway_edges** | 경로 탐색 그래프 | from_line_no, from_ext_station_code, to_line_no, to_ext_station_code, edge_type(ride/transfer), weight_m |

→ **OSM CSV만으로는 부족함.** 역 목록+좌표는 채울 수 있지만, **노선·역코드·순서·엣지**를 만들려면 별도 소스(공공데이터 노선별 역 순서, 환승 정보) 또는 **derived CSV**(`data/derived/seoul/subway/`의 subway_station_match_v1.csv, subway_edges_g1_v1.csv)가 필요함.

### 6.3 OSM CSV를 쓰는 방법 (보완 시)
1. **역 목록·좌표 보강용:** OSM CSV → `station_name_kr` = name_ko, lat/lng 매핑 테이블로 적재. 기존 `v_seoul_subway_station_geo` 소스 테이블에 **좌표만** 업데이트할 때 역명으로 매칭해 사용 가능.
2. **노선·순서·엣지:** 서울시 공공데이터(노선별 역 순서, 환승역) 또는 `data/derived/seoul/subway/` 형태의 **derived CSV**로 채우고, OSM은 **역 좌표/이름 보정**에만 사용.

### 6.4 첨부 3종(seoul_station_codes + molit_subway_lines + osm_station_nodes)으로 해결되는지

| 파일 | 구조 | 제공 항목 | 코드 기대와의 관계 |
|------|------|-----------|--------------------|
| **seoul_station_codes.csv** | 전철역코드, 전철역명, 호선, 외부코드 | 역명·**호선(문자)**·**외부코드** | **ext_station_code**(외부코드), **station_name_kr**(전철역명). 호선→line_no 매핑 필요(02호선→2 등). |
| **molit_subway_lines.csv** | 권역, 권역명, 철도운영기관명, 노선명, 순번, 역명 | **노선명·순번·역명** | **seq_in_line**(순번), 역명. 노선명→line_no 매핑 필요. molit 역명 + seoul_station_codes 역명/호선으로 조인 시 **ext_station_code** 확보 가능. |
| **osm_station_nodes.geojson** | GeoJSON FeatureCollection (Point, name/name_ko, coordinates) | 역 **좌표(lat/lng)**·역명 | **lat, lng** — 역명(name_ko) 매칭으로 보강. ⚠️ 현재 첨부 파일은 `"features":[]` 로 **비어 있음**. Overpass 등으로 역 노드 내보낸 뒤 채우면 좌표용으로 사용 가능. |

**결론**

- **seoul_station_codes + molit_subway_lines** 두 파일이 있으면  
  **노선별 역 순서(seq_in_line)**·**역코드(ext_station_code)**·**역명**을 조합해  
  `seoul_subway_line_station_order` 를 채우고, 이어서 **ride/transfer 엣지**(`seoul_subway_edges`)를 생성할 수 있음.  
  단, **노선명/호선 → line_no(TINYINT)** 매핑 테이블이 필요함(예: 02호선→2, 수인분당선→10, 경의선→…).
- **좌표(lat, lng)** 는  
  - **osm_station_nodes.geojson** 에 features가 채워져 있으면 역명 매칭으로 보강 가능하고,  
  - 비어 있으면 기존 `data/external_big/osm/subway_station_master.csv` 또는 `data/raw/seoul_subway_station_geo_master/subway_raw_20250814.csv` 로 보강해야 함.
- 따라서 **세 파일이 모두 있고, OSM GeoJSON에 역이 채워져 있으면** 지하철 역·순서·엣지·좌표까지 **데이터 측 갭은 해결 가능**. 구현 시에는 (1) 노선명→line_no 매핑, (2) molit + seoul_station_codes 조인 및 ride/transfer 엣지 생성 ETL(스크립트)이 추가로 필요함.

### 6.5 첨부 파일 권장 디렉터리 배치

프로젝트 기준 **배치 위치**는 아래와 같이 두는 것을 권장함.

| 파일 | 권장 경로 (프로젝트 루트 기준) |
|------|--------------------------------|
| **seoul_station_codes.csv** | `data/external_big/inbound/seoul/subway/seoul_station_codes.csv` |
| **molit_subway_lines.csv** | `data/external_big/inbound/seoul/subway/molit_subway_lines.csv` |
| **osm_station_nodes.geojson** | `data/external_big/osm/osm_station_nodes.geojson` |

- `data/external_big/inbound/seoul/subway/` 는 서울 지하철 관련 **외부 원시 데이터**용(기존 `station_distance` 와 동일 계열).
- `data/external_big/osm/` 는 기존 `subway_station_master.csv` 와 같은 OSM 계열이므로 GeoJSON도 여기 두면 됨.
- inbound/external_big 는 용량·비공개 이슈에 따라 `.gitignore` 대상일 수 있으므로, 필요 시 `.gitignore` 규칙을 확인할 것.

### 6.6 노선명→line_no 매핑 및 molit/station_codes ETL — 현재 DB·data·스크립트 여부

| 항목 | 현재 상태 | 비고 |
|------|------------|------|
| **노선명/호선 → line_no(TINYINT) 매핑** | **DB·data·설정 파일 모두 없음** | 기존 파이프라인은 `data/raw/.../subway_raw_20250814.csv` 처럼 **호선이 이미 숫자(1,2,…)** 인 공공데이터만 사용. molit(노선명)·seoul_station_codes(호선 문자열)를 쓰려면 **매핑 테이블 또는 CSV/JSON**이 필요함. GPT 등으로 “02호선→2, 수인분당선→10, 경의선→…” 형태 받아서 프로젝트에 추가하면 됨. |
| **molit + seoul_station_codes → line_station_order / ride·transfer 엣지 ETL** | **스크립트 없음** | `docs/SOT/MULTIMODAL_ROUTE_SEED_FORMAT.md` 에 **방법**만 있고, molit_subway_lines.csv·seoul_station_codes.csv를 읽어서 `seoul_subway_line_station_order`·`seoul_subway_edges`를 채우는 **실제 스크립트는 리포지터리에 없음**. 기존에 있는 것은 (1) `tools/make_subway_insert_sql.py` — 역 좌표 CSV→INSERT SQL (숫자 호선 전제), (2) `scripts/php/import_subway_g1_from_csv.php` — derived subway_edges_g1 CSV→DB (G1 스키마). **필요 시** GPT 등으로 “molit + seoul_station_codes 조인 → line_no 매핑 적용 → line_station_order·edges 생성” 스크립트(Python/PHP) 받아서 `scripts/` 에 추가하면 됨. |

**정리:** (1) 노선명→line_no 매핑, (2) molit+seoul_station_codes 기반 ETL 둘 다 **지금 data/DB/스크립트에 없음**. GPT 등에서 매핑표·스크립트 받아서 넣을지, 또는 기존처럼 숫자 호선만 있는 raw CSV만 쓰는지 선택하면 됨.

---

## 7. 지하철+버스+임시셔틀 환승 시나리오 — 빠진 설계·프로세스·데이터

### 7.1 시나리오 목표

유저가 **지하철 + 버스 + 임시셔틀**을 환승해서 가는 경로를 한 번에 검색·표시하려면:

- 출발/도착을 **버스 정류장·지하철역·주소** 중 하나로 입력 가능해야 하고,
- **버스만 / 지하철만 / 셔틀만 / 버스+지하철 / 셔틀+지하철** 등 조합이 경로 후보에 포함되어야 함.

### 7.2 빠진 설계

| 항목 | 현재 | 부족한 점 |
|------|------|------------|
| **멀티모달 정책** | `multimodal_route_builder.php`에 정책(이슈 block/penalty) 로드·적용 없음 | 이슈 ON 시 버스 차단 후 셔틀+지하철 대체 경로를 **의도대로** 넣으려면, 멀티모달 경로에도 `route_load_issue_policy_set`·`route_apply_policy_to_candidate` 또는 이에 상응하는 로직 필요 |
| **셔틀 구간 삽입** | 127–132행: `mode['shuttle']` + `issue_context_id` 있을 때 **stub만** (실제 셔틀 세그먼트 생성 없음) | `shuttle_route_stop`(is_active=1)을 조회해 **walk→셔틀→지하철/버스** 같은 구간을 경로에 넣는 로직 없음 |
| **경로 통합** | 버스 경로(route_finder_search), 지하철 경로(subway_dijkstra), 셔틀 경로가 **각각 따로** 계산됨 | **하나의 출발/도착**에 대해 버스·지하철·셔틀을 **조합한 후보**를 만들고, 정책·시간·환승 횟수로 정렬하는 통합 단계 없음 |
| **환승 거리/시간** | 버스 정류장↔지하철역 거리 테이블 없음 | 같은 역/정류장명이라도 **버스 정류장 ID ↔ 지하철역 ID** 매핑 및 도보 거리(또는 시간)가 있으면 “버스→지하철” 환승 구간을 현실적으로 계산 가능 |

### 7.3 빠진 프로세스

| 단계 | 현재 | 필요한 것 |
|------|------|------------|
| **지하철 데이터 적재** | OPS_PUBLICDATA: 지하철 validate만. staging/swap은 버스만 | 지하철용 **staging → validate → swap** 또는 **derived CSV → subway_stations_master / subway_edges_g1** 임포트를 **운영 절차·문서**에 명시. OSM CSV는 역 좌표/이름 보정용으로만 사용 |
| **OSM CSV 활용** | 사용처 없음 | “지하철 역 좌표 보정” 스크립트 또는 Admin “지하철 데이터 업데이트”에서 **OSM CSV 업로드 → 역명 매칭 → 좌표 갱신** 단계 추가 |
| **멀티모달 경로 반영** | 데모는 **고정 3건 시드**(demo_routes_seed)로만 셔틀+지하철 표시 | 실제 DB의 **shuttle_route_stop + seoul_subway_edges + seoul_bus**를 사용해 **동적**으로 셔틀+지하철+버스 조합 경로를 생성하는 플로우 |

### 7.4 부족한 데이터

| 데이터 | OSM CSV | 현재 DB/코드 기대 | 갭 |
|--------|---------|-------------------|-----|
| **지하철 역** | name_ko, lat, lon (노드만) | line_no, ext_station_code, station_name_kr, lat, lng | **노선·역코드 없음** → 별도 소스 또는 derived CSV 필요 |
| **노선별 역 순서** | 없음 | seoul_subway_line_station_order (line_no, ext_station_code, seq_in_line) | **전부 없음** → 공공데이터 또는 derived CSV |
| **지하철 엣지(ride/transfer)** | 없음 | seoul_subway_edges (from/to line+code, edge_type, weight_m) | **전부 없음** → 공공데이터 또는 derived CSV |
| **버스↔지하철 환승** | 없음 | (코드에 명시된 전용 테이블 없음) | **버스 정류장–지하철역 거리/매핑** 테이블 없음 |
| **셔틀–지하철/버스 연결** | 해당 없음 | shuttle_route_stop.stop_id는 **버스 정류장 ID**와 동일 체계 | 셔틀 하차 정류장이 **지하철역 인근 버스 정류장**이면, “셔틀→지하철” 환승은 **해당 정류장↔역 거리**가 있으면 계산 가능 → 현재 **환승 거리 테이블 없음** |

### 7.5 체크리스트 — 지하철+버스+셔틀 환승 구현 시

- [ ] **지하철 역·엣지:** `v_seoul_subway_station_geo` / `seoul_subway_line_station_order` / `seoul_subway_edges` (또는 subway_stations_master + subway_edges_g1) 가 **ride·transfer** 포함해 채워져 있는지.
- [ ] **OSM CSV:** `data/external_big/osm/subway_station_master.csv` 는 **역 좌표·이름 보정**용으로만 사용하고, **노선·순서·엣지**는 다른 소스(공공/derived)로 채우는지.
- [ ] **멀티모달:** `multimodal_route_builder.php` 에 (1) 정책 로드·적용, (2) `shuttle_route_stop` 기반 셔틀 구간 생성, (3) 버스+지하철+셔틀 조합 후보 생성·정렬 로직이 반영되는지.
- [ ] **환승 거리:** 버스 정류장 ID ↔ 지하철역(line_no+ext_station_code) 거리(또는 도보 분) 테이블/데이터가 있으면 환승 구간 계산에 사용할지.
- [ ] **Admin:** 지하철 데이터(또는 OSM CSV) 갱신 절차가 문서·Runbook에 있고, 필요 시 “지하철 업데이트” UI가 있는지.

---

## 8. 참고 문서·파일

| 용도 | 경로 |
|------|------|
| 관리자 4대 영역·유저 연동 | `docs/SOT/18_ADMIN_4_AREA_USER_LINKAGE.md` |
| 공공데이터 연 1회 적재 (버스+지하철 validate) | `docs/OPS/OPS_PUBLICDATA_YEARLY_LOAD.md` |
| 지하철 G1 임포트·검증 (별도 흐름) | `docs/OPS/OPS_DB_MIGRATIONS.md` (STEP5 등) |
| PDF 구조화 파싱 설계 | `docs/operations/PDF_STRUCTURED_PARSE_DESIGN.md` |
| Swap·Rollback SQL | `sql/ops/publicdata_swap_runbook.sql` |
| Staging Validate | `sql/validate/v2.0-01_publicdata_staging_validate.sql` |
| 파싱 배치 | `scripts/php/run_parse_match_batch.php` |
| 공공데이터 import 스크립트 | `scripts/php/import_seoul_bus_stop_master_full.php` 등 |
| 관리자 페이지 변경 계획 | `docs/admin/ADMIN_PAGE_CHANGE_PLAN.md` |
