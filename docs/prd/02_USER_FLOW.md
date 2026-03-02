# GILIME MVP User Flow
Version: v1.0

---

## 1. 기본 흐름

1. 홈 화면 진입
2. 출발/도착 입력
3. 이슈 자동 감지
4. 임시셔틀 포함 경로 계산
5. 경로 3개 추천 표시
6. 경로 선택 시 지도 강조 표시

---

## 2. 이슈 활성 조건

- issue_context_id 존재
- issue_targets 매칭 성공

---

## 3. 셔틀 활성 조건

- 이슈 발생 시
- 해당 route/line/station 매칭 성공 시

---

## 4. Full/Empty 정책

- 이슈 없어도 full 상태 유지
- 강제 UI 전환 금지