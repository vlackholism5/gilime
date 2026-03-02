# 05_ADMIN_EDITABLE_BANNERS — 길라임 v1.0

## 목적
- 모든 배너(이슈 스트립, 안내 배너, 공지 배너 등)를 관리자 화면에서 수정 가능하게 한다.
- DESIGN_SYSTEM: Issue is NOT advertisement. Semantic color (error / warning / lime info).

---

## 1. 배너 유형

| 유형 | 위치 | 예시 | 관리자 수정 |
|------|------|------|-------------|
| 이슈 스트립 | 검색바 아래 | "이슈 3 - [제목]" | app_alert_events (기존) |
| 안내 배너 | 바텀시트 상단 | "깜빡 졸다 내릴 곳 지나치지 않게..." | 신규 |
| 공지/이벤트 배너 | 검색 결과 등 | "기후동행카드 사용가능한 경로" | 신규 |
| 토스트 | 하단 | "길안내를 종료합니다" | 신규 |

---

## 2. 데이터 구조 (제안)

```sql
-- app_banners: 관리자 수정 가능 배너
CREATE TABLE app_banners (
  id INT PRIMARY KEY AUTO_INCREMENT,
  banner_type ENUM('issue_strip','info','notice','toast') NOT NULL,
  position ENUM('below_search','sheet_top','sheet_bottom','floating') NOT NULL,
  title VARCHAR(255) NOT NULL,
  body TEXT,
  link_url VARCHAR(512),
  semantic_color ENUM('error','warning','info') DEFAULT 'info',
  is_active TINYINT(1) DEFAULT 1,
  sort_order INT DEFAULT 0,
  starts_at DATETIME,
  ends_at DATETIME,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

## 3. 관리자 UI (구현 항목)

- `/admin/banners.php`: 배너 CRUD
- 필드: 유형, 위치, 제목, 본문, 링크, semantic_color, 활성, 노출 기간
- semantic_color: error(빨강), warning(주황), info(라임/초록) — 디자인 토큰 사용

---

## 4. 프론트 적용

- home.php 등에서 `app_banners` 조회 후 렌더
- 배너 스타일: `g-issue-banner`, `g-issue-banner--error`, `g-issue-banner--warning`, `g-issue-banner--info` (07_components_issue.css)
- 토큰: `--c-error`, `--c-warning`, `--c-primary` (lime info)

---

## 5. 기존 이슈 스트립

- `app_alert_events`는 이미 관리자(alert_ops.php)에서 수정 가능
- 이슈 스트립 = 이슈 count + top title → app_alert_events 활용 유지

---

## 6. 우선순위

1. [ ] app_banners 테이블 마이그레이션
2. [ ] admin/banners.php CRUD
3. [ ] home.php에서 app_banners 렌더 (position=below_search, sheet_top)
4. [ ] 토스트 메시지용 app_banners 활용 (optional)
