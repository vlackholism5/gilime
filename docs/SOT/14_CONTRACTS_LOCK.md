# SoT 14 — Contracts Lock (UI · Data Flow · RouteService · Non-Scope · Subscription)

## Purpose

Single source of truth for **locked contracts** that MUST NOT change without explicit SoT 업데이트. UI 구조, 데이터 플로우, RouteService 매칭 키, 비범위 필드, 구독 정책을 고정한다.

**Status:** LOCKED (FACT). 구현 시 반드시 준수.

---

## 1. UI Contract (LOCKED)

### 1.1 고정 레이아웃

- **Map (고정):** 전체 화면 기준 지도 영역. 스크롤되지 않으며 항상 고정 위치.
- **Search Overlay:** 검색 트리거 클릭 시 열리는 오버레이. 열리면 Map·Bottom Sheet는 pointer-events: none (상호작용 비활성).
- **Bottom Sheet:** 3-state 고정. 드래그/스냅으로만 전환.

### 1.2 Bottom Sheet 3-State (MUST NOT CHANGE)

| State | 설명 | 클래스/속성 |
|-------|------|-------------|
| **collapsed** | 최소 높이(핸들만 보이거나 일부만 노출) | `is-collapsed` |
| **half** | 기본 진입 높이(이슈/길찾기 탭·리스트 보임) | `is-half` |
| **full** | 전체 확장(상세 콘텐츠) | `is-full` |

- 상태는 **collapsed | half | full** 만 사용. 추가 state 도입 금지(계약 변경 시 이 문서 수정 후 진행).
- Overlay open 시: Map + Bottom Sheet 모두 비활성(pointer-events: none). SoT: G1_HOME_DOM_CONTRACT_AND_SPEC_MAPPING.md 및 04_shell_overlays.css 계약 유지.

### 1.3 DOM ID (참조)

- Map: `#g-home-map`
- Search trigger: `#g-home-search-trigger`
- Search overlay: `#g-home-search-overlay`
- Overlay close: `#g-home-overlay-close`
- Bottom sheet: `#g-home-bottom-sheet`
- Sheet handle: `#g-home-sheet-handle`
- Tabs: `#g-sheet-tabs`
- Issue list: `#g-home-issue-list`
- Subscriptions: `#g-home-subscriptions`
- Recent: `#g-home-recent`

---

## 2. Data Flow Mapping (LOCKED)

사용자 액션 → 화면/API 흐름. 클라이언트·서버 구현 시 이 순서와 의존성을 유지한다.

| Flow | 액션 | 화면/API |
|------|------|----------|
| **Home** | 진입 | GET /v1/home/bootstrap → 배너·이슈·구독 요약 로드 → Map + Bottom Sheet(half) |
| **Issue** | 이슈 선택 | GET /v1/issues, GET /v1/issues/{id} → 이슈 컨텍스트 설정 → 패널·필터 반영 |
| **Search** | 검색 트리거 클릭 | Search Overlay open → GET /v1/places/autocomplete (입력 시) |
| **Route** | 출발/도착 입력 후 검색 | POST /v1/routes/search → 후보 목록 → Bottom Sheet 경로 탭에 결과 표시 |
| **Subscribe** | 구독 버튼/액션 | POST /v1/subscriptions (target_type: line|route, target_id) → 구독 목록 갱신 |

- Home → Issue → Search → Route → Subscribe 순서로 의존성 허용. 역방향/생략은 구현 선택이지만 위 5단계 계약은 유지.

---

## 3. API MVP Minimal Set

6개 엔드포인트만 MVP 범위. **12_API_V1_MVP_SPEC.md** 에 정의.

- GET /v1/home/bootstrap  
- GET /v1/issues  
- GET /v1/issues/{id}  
- GET /v1/places/autocomplete  
- POST /v1/routes/search  
- POST /v1/subscriptions  

---

## 4. RouteService LOCKED Match Keys (MUST NOT CHANGE)

이슈 타깃 매칭 시 **target_type** 별 **target_id** 비교 규칙. **Exact string equality only.** 다른 비교(숫자 변환, prefix, LIKE 등) 사용 금지.

| target_type | target_id 비교 대상 | 규칙 |
|-------------|---------------------|------|
| **route** | `(string) candidate.route_id` | target_id === candidate.route_id (문자열 동등) |
| **line** | `(string) candidate.line_code` | target_id === candidate.line_code (문자열 동등) |
| **station** | `(string) candidate.station_id` 또는 `(string) segments[].station_id` | target_id === candidate.station_id OR target_id === any segment.station_id (문자열 동등) |

- **candidate:** 경로 후보 객체 (route_id, line_code, station_id, segments).
- **segments:** 배열 내 각 segment는 **station_id** 만 사용.  
- **NON-SCOPE (아래 5절):** segments.from_station_cd, segments.to_station_cd 는 매칭·비즈니스 로직에 **MUST NOT USE**.

---

## 5. NON-SCOPE (MUST NOT USE)

다음 필드는 **구현에서 사용 금지.** 조회·표시용으로만 노출 가능하며, 매칭·라우팅·구독·이슈 타깃 로직에는 절대 사용하지 않는다.

- **segments.from_station_cd**
- **segments.to_station_cd**

- RouteService 및 이슈 타깃 매칭 코드에서 위 필드로 target_id 비교·필터·집계 금지. station 매칭은 **segments.station_id** 및 **candidate.station_id** 만 사용.

---

## 6. Subscription Policy (LOCKED)

### 6.1 식별자 (Phase별)

- **MVP:** device_id 로 구독 식별 (user_id 없이 허용).
- **MVP+:** user_id 도입, device_id fallback 허용.
- **BETA:** user_id 필수 (구독 유지·알림 수신).

### 6.2 target_type

- **subscription target supports BOTH:** `target_type in ('line', 'route')`.
- line 전용 또는 route 전용으로 제한하지 않는다. 두 타입 모두 지원.

### 6.3 저장

- app_subscriptions: user_id (nullable in MVP), target_type, target_id, alert_type, is_active 등.  
- target_id 형식은 라인 코드·노선 ID 등 도메인 정의에 따름 (문자열).

---

## 연계 문서

- **12_API_V1_MVP_SPEC.md** — API 6개 엔드포인트 상세
- **13_ROADMAP_MVP_MVPP_BETA.md** — MVP / MVP+ / BETA 단계
- **G1_HOME_DOM_CONTRACT_AND_SPEC_MAPPING.md** — DOM ID·시트 상태 검증
- **Route_Scoring_Simulation_Model_v1.md**, **Route_Scoring_Model.md** — 스코어링
