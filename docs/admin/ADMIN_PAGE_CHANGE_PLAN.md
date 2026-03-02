# 관리자 페이지 변경 계획 — 유저 시나리오 대비 및 통합

**목적:** 현재 유저 시나리오·기능에 대응하는 관리자 기능이 올바르게 구현되었는지 파악하고, 중복을 정리해 **운영자 입장에서 관리하기 쉬운 구조**로 통합하는 계획을 수립한다.

---

## 1. 유저 시나리오 vs 관리자 기능 매핑

### 1.1 유저가 쓰는 기능(시나리오)

| 유저 시나리오 | 유저 페이지/시트 | 관리자가 관리하는 것 | 관리자 페이지 |
|---------------|------------------|------------------------|--------------|
| **홈·검색·길찾기** | home.php, route_finder.php → 바텀시트 | 노선/정류장 데이터, PDF→파싱→검수→반영 | 문서 허브(index), doc.php, review_queue, route_review, upload_pdf, promote |
| **공지/이벤트 보기** | notices.php → 시트 notices | 공지·이벤트 작성/발행/보관 | **공지** → notice_ops_console.php ✅ |
| **이슈 보기** | issues.php, issue.php → 시트 | 이슈(알림 이벤트) 작성/승인/배포 | **이슈** → issue_ops.php |
| **알림 수신** | alerts.php, 푸시/이메일 등 | 이벤트 발행, 배송(delivery) 모니터/재시도 | **알림** → alert_ops.php, alert_event_audit, ops_control |
| **노선 구독·마이노선·여정** | routes.php, my_routes.php, journey.php | (데이터는 노선/정류장; 콘텐츠는 공지·이슈) | 문서·노선 검수·promote로 반영 |

### 1.2 구현 여부 요약

| 관리 대상 | 구현 여부 | 비고 |
|-----------|-----------|------|
| **공지/이벤트** | ✅ 구현됨 | notice_ops_console(콘솔형 State Panel), API(notices.php). 네비 "공지" 연결됨. |
| **이슈** | ✅ 구현됨 | issue_ops.php. 네비 "이슈" 연결. (콘솔형 전환은 2차) |
| **알림(이벤트·배송)** | ✅ 구현됨 | alert_ops.php, alert_event_audit, ops_summary, ops_control. 네비 "알림"은 alert_ops만 연결. |
| **문서·파싱·검수·노선 반영** | ✅ 구현됨 | index(문서 목록), doc.php(상세), review_queue, route_review, upload_pdf, promote. 네비 "문서"=index, "운영"=ops_dashboard. |
| **감사(추적)** | ✅ 구현됨 | alias_audit(별칭), alert_event_audit(알림). 네비 "감사"=alias_audit만 연결. |

**결론:** 유저 시나리오별 관리 기능은 **필수 항목은 모두 페이지로 존재**한다. 다만 **진입점이 여러 개로 나뉘고, 같은 역할의 페이지가 중복**되어 있어 운영자가 "어디서 뭘 하지?"를 한눈에 보기 어렵다.

---

## 2. 중복·분산 정리

### 2.1 진입점/대시보드 중복 (4개)

| 페이지 | 역할 | 네비 연결 | 문제 |
|--------|------|-----------|------|
| **workflow.php** | 실무 대시(할 일·통계·바로가기) | ✅ 콘솔 | 네비 "콘솔"로 단일 진입이지만, 아래 3개와 역할이 겹침. |
| **index.php** | 문서 허브(파싱된 문서 목록) | ✅ 문서 | 문서 목록+검수/알림/운영 등 **많은 링크**를 한 화면에 나열. |
| **ops_dashboard.php** | 검수가 필요한 문서·위험도·promote 후보 | ✅ 운영 | "운영"의 실제 내용은 **검수 중심**. ops_summary/ops_control과 이름만 비슷. |
| **dashboard.php** | Work Queue / Pipelines / Deployments / Logs 링크 | ❌ 네비 없음 | IA 머지 시 추가된 페이지. **네비에 없어** 발견하기 어려움. |

→ **운영자 관점:** "콘솔(workflow)" 하나로 모아서 할 일·문서·검수·운영 요약을 한 화면에 두고, 나머지는 **기능별 한 페이지**로 정리하는 편이 낫다.

### 2.2 공지 — 2개 페이지

| 페이지 | 용도 | 네비 |
|--------|------|------|
| **notice_ops_console.php** | 콘솔형(좌 목록 우 패널), State Panel | ✅ 공지 |
| **notice_ops.php** | 기존 풀 페이지(목록→상세 페이지 이동) | ❌ | 

→ **정리:** 네비는 이미 콘솔로 연결됨. workflow.php 등 내부 링크를 **notice_ops_console.php**로 통일하고, notice_ops.php는 "기존 페이지" 링크만 두거나 단계적으로 제거/리다이렉트.

### 2.3 운영 — 3개 페이지 역할 혼재

| 페이지 | 실제 역할 | 네비 |
|--------|------------|------|
| **ops_dashboard.php** | 검수 대기 문서·위험도·promote 후보 (파싱/검수 중심) | ✅ 운영 |
| **ops_summary.php** | 알림 승인/이벤트/배송 요약 (알림 중심) | ❌ |
| **ops_control.php** | 배송 재시도·백오프·운영 링크 (알림 제어) | ❌ |

→ **문제:** "운영"이라고 하면 검수·알림·제어가 섞여 있는데, 네비 "운영"은 **ops_dashboard(검수)**만 가리킴. 알림 요약/제어는 **알림** 쪽으로 묶는 편이 자연스럽다.

### 2.4 감사 — 2개, 네비는 1개만

| 페이지 | 역할 | 네비 |
|--------|------|------|
| **alias_audit.php** | 별칭(정류장 매칭) 감사 | ✅ 감사 |
| **alert_event_audit.php** | 알림 이벤트 감사 | ❌ |

→ **문제:** "감사" 클릭 시 alias만 열림. 알림 감사는 알림 메뉴에서 들어가야 찾기 쉬움.

### 2.5 파이프라인·작업대기열·배포·로그 — 네비 없음

- **work_queue.php**, **pipelines/** (ingest, shuttle, notices, policy), **deployments.php**, **logs.php**  
→ 모두 **workflow.php의 "IA 메뉴"** 또는 **dashboard.php**에서만 링크됨. **상단 네비에 없어** 신규 운영자가 찾기 어렵다.

---

## 3. 관리자 페이지 변경 계획 (운영자 중심 통합)

### 3.1 원칙

1. **유저 시나리오 1:1 대응 유지** — 공지/이슈/알림/문서·검수는 그대로 두고, **진입 경로와 이름만 정리**.
2. **중복 진입점 축소** — "콘솔" 하나를 **실무 홈**으로 하고, 문서/운영/알림/이슈/공지/감사는 **네비 1메뉴 = 1페이지**로 정리.
3. **이름 한글화·역할 명확화** — 네비와 제목을 한글로 통일하고, "운영"은 검수 중심으로 한정하거나 하위 메뉴로 구분.

### 3.2 제안 IA 구조 (상단 네비)

| 메뉴(한글) | 이동 대상 | 설명 |
|-------------|-----------|------|
| **콘솔** | workflow.php | 실무 대시(할 일·통계·바로가기). **단일 진입점** 유지. |
| **문서** | index.php | 문서 허브. PDF 파싱 목록 → doc.php / 검수 대기 / 노선 검수. |
| **검수** | review_queue.php | 검수 대기열 (또는 ops_dashboard와 통합 시 해당 페이지). |
| **운영** | ops_dashboard.php | 검수 필요 문서·promote 후보. (이름을 "검수·반영" 등으로 바꿀 수 있음) |
| **알림** | alert_ops.php | 알림 이벤트 운영. 내부에 **알림 감사(alert_event_audit)**·**운영 제어(ops_control)**·**운영 요약(ops_summary)** 링크 제공. |
| **이슈** | issue_ops.php | 이슈 관리. (추후 콘솔형 전환 시 notice_ops_console 패턴 적용) |
| **공지** | notice_ops_console.php | 공지/이벤트 콘솔. 유지. |
| **감사** | alias_audit.php | 별칭 감사. 내부에 **알림 감사(alert_event_audit)** 링크 추가. 또는 "감사" 클릭 시 **감사 허브**(별칭/알림 탭 또는 링크 모음)로 이동. |
| **튜토리얼** | tutorial_test.php | 유지. |

### 3.3 통합·정리 작업 (우선순위)

| 순서 | 작업 | 목표 |
|------|------|------|
| **1** | workflow.php 내부 링크 정리 | "공지/이벤트" → notice_ops_console.php로 통일. "이슈" → issue_ops.php 유지. |
| **2** | 알림 관련 한곳 모으기 | alert_ops.php 상단 또는 사이드에 "알림 감사", "운영 요약", "운영 제어" 링크 추가. 또는 알림 하위 메뉴(드롭다운/허브 페이지)로 세 페이지 진입. |
| **3** | 감사 통합 | (A) alias_audit.php에 "알림 감사" 링크 추가. (B) 또는 `audit.php`(감사 허브) 신설 후 별칭 감사 / 알림 감사 카드로 진입. |
| **4** | 검수·운영 명확화 | "운영"이 검수+반영 중심이면 ops_dashboard 유지. "검수" 메뉴를 네비에 두어 review_queue.php 직접 진입 가능하게 할지 결정. |
| **5** | dashboard.php 처리 | (A) 네비 "개발/도구" 등에 dashboard.php 넣기. (B) 또는 workflow.php에 "작업 대기열·파이프라인·배포·로그" 블록을 넣어 dashboard.php 역할 흡수 후 dashboard.php는 리다이렉트 또는 제거. |
| **6** | index.php 역할 유지 | 문서 허브는 그대로 두고, 상단 링크 수를 줄여 "문서 목록·실패건·검수 대기·PDF 업로드" 위주로 정리. (ops_summary, ops_control 등은 알림 쪽으로만 링크) |

### 3.4 비대상(유지)

- **기존 admin 파일 삭제/이동/이름 변경**은 하지 않음. **링크만 정리**하여 운영자가 한 경로로 찾아가게 함.
- **doc.php, route_review.php, review_queue.php, upload_pdf.php, promote.php** 등 기존 URL은 그대로 두고, 네비나 콘솔/문서/검수에서만 연결.

---

## 4. 체크리스트 — 구현 확인용

- [ ] 유저 공지/이벤트 → 관리자 **공지(notice_ops_console)** 로 관리 가능한지 확인
- [ ] 유저 이슈 → 관리자 **이슈(issue_ops)** 로 관리 가능한지 확인
- [ ] 유저 알림 수신 → 관리자 **알림(alert_ops + 감사/제어/요약)** 으로 관리 가능한지 확인
- [ ] 유저 길찾기/노선 데이터 → **문서·검수·노선 검수·promote** 플로우로 반영되는지 확인
- [ ] workflow.php 내부 "공지/이벤트" 링크가 **notice_ops_console.php** 인지 확인
- [ ] 알림 관련(alert_ops, alert_event_audit, ops_summary, ops_control) 진입이 **알림 한 메뉴**에서 가능한지 확인
- [ ] 감사(별칭+알림) 진입이 **감사 한 메뉴**에서 가능한지 확인
- [ ] 상단 네비 라벨이 한글로 통일되어 있는지 확인

---

## 5. 실제로 변경하는 방법

아래 순서대로 적용하면 됩니다. **파일을 지우거나 옮기지 않고**, 링크·문구만 수정하는 방식입니다.

### 5.1 완료된 작업 ✅

| 작업 | 파일 | 내용 |
|------|------|------|
| 공지 링크 통일 | `public/admin/workflow.php` | "공지 초안", "공지/이벤트", "공지/이벤트 관리" 링크를 모두 `notice_ops_console.php`로 변경 완료. |

### 5.2 할 작업 — 순서대로

#### Step 2: 알림 페이지에서 관련 페이지로 가는 링크 추가

**파일:** `public/admin/alert_ops.php`

**위치:** 상단 헤더·버튼 영역 또는 본문 상단(제목 아래).

**추가할 링크(한글):**

- `알림 감사` → `alert_event_audit.php`
- `운영 요약` → `ops_summary.php`
- `운영 제어` → `ops_control.php`

**예시(HTML):**

```html
<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-secondary btn-sm" href="<?= APP_BASE ?>/admin/alert_event_audit.php">알림 감사</a>
  <a class="btn btn-outline-secondary btn-sm" href="<?= APP_BASE ?>/admin/ops_summary.php">운영 요약</a>
  <a class="btn btn-outline-secondary btn-sm" href="<?= APP_BASE ?>/admin/ops_control.php">운영 제어</a>
</div>
```

(기존 `$base` 또는 `$adminBase` 변수가 있으면 그걸 사용해도 됨.)

---

#### Step 3: 감사 페이지에서 알림 감사 링크 추가

**파일:** `public/admin/alias_audit.php`

**위치:** 상단 제목 옆 또는 본문 상단.

**추가할 링크:**

- `알림 감사` → `alert_event_audit.php`

**예시:**

```html
<a class="btn btn-outline-secondary btn-sm" href="<?= APP_BASE ?>/admin/alert_event_audit.php">알림 감사</a>
```

(이미 비슷한 링크가 있으면 그 옆에 추가.)

---

#### Step 4 (선택): 상단 네비에 "검수" 메뉴 추가

**파일:** `app/inc/admin/admin_header.php`

**위치:** `render_admin_nav()` 함수 안, "문서" 다음 등 원하는 위치.

**추가할 한 줄:**

```php
<a href="<?= htmlspecialchars($adminBase . '/review_queue.php?only_risky=1', ENT_QUOTES, 'UTF-8') ?>">검수</a>
```

그 앞뒤에 `<span class="text-muted-g">|</span>` 가 있으면 동일하게 넣기.

---

#### Step 5 (선택): workflow.php에 "작업 대기열·파이프라인·배포·로그" 블록 추가

**파일:** `public/admin/workflow.php`

**위치:** 기존 "IA 메뉴" 블록 안에 링크가 이미 있으면 유지. 없으면 다음 링크를 한 블록으로 추가.

- `work_queue.php` — 작업 대기열
- `pipelines/ingest.php` — 파이프라인(수집)
- `pipelines/shuttle.php` — 파이프라인(노선)
- `deployments.php` — 배포
- `logs.php` — 로그

이렇게 하면 `dashboard.php`에 가지 않아도 콘솔에서 바로 진입 가능.

---

#### Step 6 (선택): index.php 상단 링크 정리

**파일:** `public/admin/index.php`

**내용:** 상단에 나열된 링크 중 "알림 운영", "알림 감사", "운영 요약", "운영 제어"는 **알림 담당자가 alert_ops에서 들어가도록** 할 경우, index에서는 제거하거나 "알림 운영" 하나만 두고, 나머지는 alert_ops로만 유도해도 됨. (필수 아님.)

---

### 6.3 적용 후 확인

1. 관리자 로그인 → **콘솔** → 공지 할 일/버튼 클릭 시 `notice_ops_console.php`로 이동하는지 확인.
2. **알림** 메뉴 → alert_ops.php 상단에서 "알림 감사", "운영 요약", "운영 제어" 클릭 시 각 페이지로 이동하는지 확인.
3. **감사** 메뉴 → alias_audit.php에서 "알림 감사" 클릭 시 alert_event_audit.php로 이동하는지 확인.
4. (Step 4 적용 시) 상단 네비 **검수** 클릭 시 검수 대기열로 이동하는지 확인.

---

### 6.4 요약: 수정할 파일 목록

| 순서 | 파일 | 작업 |
|------|------|------|
| 1 | `public/admin/workflow.php` | ✅ 완료(공지 → notice_ops_console) |
| 2 | `public/admin/alert_ops.php` | 알림 감사·운영 요약·운영 제어 링크 추가 |
| 3 | `public/admin/alias_audit.php` | 알림 감사 링크 추가 |
| 4 | `app/inc/admin/admin_header.php` | (선택) 네비에 "검수" 메뉴 추가 |
| 5 | `public/admin/workflow.php` | (선택) 작업 대기열·파이프라인·배포·로그 링크 블록 확인/추가 |
| 6 | `public/admin/index.php` | (선택) 상단 링크 정리 |

**에이전트에게 시키는 경우:** "ADMIN_PAGE_CHANGE_PLAN.md의 6.2 Step 2~3을 적용해줘"라고 하면 위 2·3번만 코드로 반영할 수 있음. Step 4~6은 선택이므로 필요할 때 요청하면 됨.

---

## 6. 참고 문서

- [ADMIN_STATE_PANEL_SPEC.md](./ADMIN_STATE_PANEL_SPEC.md) — 콘솔형 State Panel 설계(공지 적용 완료)
- [PAGE_TO_BOTTOM_SHEET_MIGRATION.md](../PAGE_TO_BOTTOM_SHEET_MIGRATION.md) — 유저 페이지→바텀시트 이전(관리자 비대상)
- [ADMIN_IA_MERGE_PLAN.md](../OPS/ADMIN_IA_MERGE_PLAN.md) — IA 머지 계획(Phase 1~3)
- [ADMIN_IA_MERGE_DELIVERABLE.md](../OPS/ADMIN_IA_MERGE_DELIVERABLE.md) — 대시보드/파이프라인 등 파일 목록
