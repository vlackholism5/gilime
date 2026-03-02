# Admin UI — Console State Panel 설계

**Mission:** Admin 페이지 기반 플로우를 콘솔형 State Panel 플로우로 전환한다.

**Context:** 유저 UI는 이미 BottomSheet State Engine 사용. Admin은 목록/상세/수정/승인 시 빈번한 페이지 이동이 있음.

---

## 1. 목표 (MUST)

| # | 요구사항 | 설명 |
|---|----------|------|
| 1 | **레이아웃** | 좌측 = 목록(검색/필터/정렬), 우측 = State Panel(드로어) |
| 2 | **선택 시 동작** | 항목 클릭 시 **페이지 이동 없이** State Panel만 연다 |
| 3 | **패널 탭** | [상세] [수정] [상태 변경] [변경 이력] 4개 탭 (UI 텍스트 한글만) |
| 4 | **전이 방식** | 전용 버튼만 사용 (draft→approved→active→archived 등). 상태 직접 수정 금지 |
| 5 | **다중 선택 + 일괄** | 목록에서 다중 선택 후 일괄 승인 / 일괄 보관 |
| 6 | **뮤테이션 응답** | 모든 뮤테이션 응답: `{ success, reason?, trace_id }` |

---

## 2. 비목표 (NON-GOAL)

- Admin 전체를 한 번에 재설계하지 않는다.
- Audit Log용 테이블 등 **필수 아닌 DB 스키마 변경은 하지 않는다.** (기존 `auditStatusChange` 로그 유지)

---

## 3. 인수 조건 (Acceptance Test)

- 운영자가 **목록 화면을 벗어나지 않고 20건 처리** 가능.
- 전이 실패 시 **결정적 사유** 표시 (invalid_transition: entity from → to 등).
- **새로고침** 시 현재 목록 필터와 선택된 항목 컨텍스트가 유지된다 (URL 쿼리/해시 반영).
- **한글 UI:** Admin 화면 노출 텍스트는 한글만 사용 (상태/구분: 초안·발행·보관, 공지·이벤트; 탭·버튼·메시지 한글). trace_id는 "추적 ID"로 표기.

---

## 4. 적용 대상 엔티티

| 엔티티 | 테이블 | 상태 값 | 허용 전이 (기존 SoT) |
|--------|--------|---------|----------------------|
| **notices** | notices | draft, published, archived | draft→published; published→draft, archived; archived— |
| **issues** | issues (또는 app_alert_events) | draft, approved, active, archived | draft→approved, archived; approved→active, archived; active→archived |

**1차 적용:** `notices` (notice_ops) — 이미 `assertTransition` + `auditStatusChange` 사용 중.

---

## 5. 레이아웃 상세

```
+------------------------------------------+---------------------------+
| Admin Nav (기존)                          |                           |
+------------------------------------------+---------------------------+
| [필터] 전체 | 공지 | 이벤트 | 초안 | 발행 | 보관   |  [State Panel]        |
| [검색] _________________________ [정렬]   |  탭: 상세|수정|상태 변경|변경 이력 |
+------------------------------------------+---------------------------+
| ☐ 번호 | 구분 | 제목        | 상태   | ... |  [선택한 항목 상세/편집/전이/감사] |
| ☐  1 | 공지 | 제목1…      | 초안   |     |                           |
| ☑  2 | 이벤트| 제목2…     | 발행   |     |  전이 버튼: [초안으로 변경] [보관] |
| ☐  3 | ...  |             |        |     |  (전이 실패 시 reason 표시)   |
+------------------------------------------+---------------------------+
| [일괄 발행] [일괄 보관]  (선택 N건)       |                           |
+------------------------------------------+---------------------------+
```

- **좌측:** 기존 목록 + 행 단위 체크박스. 행 클릭 시 해당 항목이 우측 패널에 로드되고, **같은 페이지 유지** (URL만 `?id=2` 등으로 갱신).
- **우측:** State Panel(드로어). 선택된 항목이 없으면 빈 상태 또는 “항목을 선택하세요” 메시지.
- **URL:** `notice_ops_console.php?status=draft&category=notice&id=2` — 새로고침 시 status, category, q, id 복원.

---

## 6. API 응답 형식

### 6.1 목록 (GET)

- 기존 PHP 목록 로직 유지 또는 JSON API 제공.
- 쿼리: `status`, `category`, `page`, `per_page`, `sort`, `q`(검색).

### 6.2 단건 조회 (GET)

- `GET /admin/api/notices.php?id=2` → `{ ok: true, item: { id, category, title, status, ... } }`.

### 6.3 뮤테이션 (POST) — 공통 응답

모든 POST(수정, 단일 전이, 일괄 전이) 응답:

```json
{
  "success": true,
  "reason": null,
  "trace_id": "adm_abc123def456"
}
```

실패 시:

```json
{
  "success": false,
  "reason": "invalid_transition: notices draft -> active",
  "trace_id": "adm_xyz789"
}
```

- **trace_id:** 요청 단위 고유 값. `auditStatusChange(..., trace_id)` 에 전달하고, 로그/디버깅용으로 응답에 포함.
- **reason:** 실패 시 결정적 메시지 (InvalidTransitionException 메시지, validation 오류 등).

---

## 7. State Panel 탭

| 탭 | 내용 |
|----|------|
| **상세** | 읽기 전용: 제목, 구분, 상태, 고정 여부, 기간, 발행일시, 본문 미리보기. 구분/상태 한글 라벨. |
| **수정** | 수정 폼. 저장 시 API 호출 후 성공/실패·추적 ID 표시. |
| **상태 변경** | 허용 전이 버튼만 표시. 결과 인라인 표시. |
| **변경 이력** | 서버 로그 기록 안내. 추적 ID로 검색 가능. |

---

## 8. 일괄 작업

- 목록에서 체크된 id 배열을 `ids: [1,2,3]` 로 전달.
- **일괄 발행:** `action=bulk_transition`, `to=published`, `ids=[...]`. 각 건별로 assertTransition 호출; 실패 건은 reason 수집해 응답에 포함 가능 (예: `results: [{ id, success, reason?, trace_id }]`).
- **일괄 보관:** `action=bulk_transition`, `to=archived`, `ids=[...]`.
- 응답: `{ success: boolean, results?: Array<{ id, success, reason?, trace_id }>, trace_id: string }`.

---

## 9. 구현 순서 (1차)

1. **설계 문서** — 본 문서.
2. **공지(notices) API** — 목록/단건/수정/전이/일괄 전이, 응답 형식 통일 (success, reason, trace_id). ✅
3. **notice_ops 콘솔 페이지** — 좌 목록 + 우 State Panel(드로어), 탭 [상세][수정][상태 변경][변경 이력], 행 클릭 시 패널 로드, URL 동기화, 다중 선택 + 일괄 버튼. ✅ `public/admin/notice_ops_console.php`
4. **기존 notice_ops.php** — 콘솔 버전으로 대체하거나, “콘솔 보기” 링크로 새 페이지 진입. 최종적으로 페이지 이동 없이 처리 가능하면 기존 페이지 제거 또는 리다이렉트.

---

## 10. 참고

- 상태 전이 로직: `app/inc/admin/state_transition.php` (assertTransition, auditStatusChange).
- 기존 notice_ops: `public/admin/notice_ops.php`.
- 콘솔: `public/admin/notice_ops_console.php` (네비 "공지" 진입).
