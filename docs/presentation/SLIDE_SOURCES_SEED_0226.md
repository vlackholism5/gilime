# SLIDE_SOURCES_SEED_0226 (예시/가설/시드 전용)

**버전:** 2026-02-26  
**용도:** 발표자료 HTML Sources 블록 및 푸터 문구의 원천 문서.  
- 모든 항목은 MVP 데모용 "예시"이며, 발표본에는 '가설/예시/시드' 라벨을 유지한다.
- 실데이터/실제 출처 링크는 MVP+ 단계에서 교체한다.

**스키마:** v0.8-03 (issue_context_id 언급 금지, issues.id 기준).

---

## Slide 1 — 문제정의

**[Sources — 예시/가설]**
- (예시) "대중교통 파업/사고로 인한 우회 필요" 뉴스 헤드라인 캡처 1건 (외부 검증 필요)
- (예시) 서울시 열린데이터광장 '버스 정류장/노선' 데이터 소개 페이지 (외부 검증 필요)

**[Seed — 데모용]**
- (시드) DX 데모 이슈: issues.title LIKE '%DX%' (sql/demo_seed/v2026_dx_demo_publish_v0803.sql 기반)

**[Note]**
- MVP 단계: 시드데이터/가설 포함, 실데이터 교체 예정

---

## Slide 2 — 범용 지도앱 한계

**[Sources — 예시/가설]**
- (가설) 범용 지도앱은 "당일 이슈 정책"을 경로 후보에 반영하기 어렵다(기술 가설)
- (예시) "이슈 발생 시 사용자 인지 지연" 사용자 후기 캡처(외부 검증 필요)

**[Seed — 데모용]**
- (시드) policy_applied ON/OFF 비교 UI는 데모 시나리오 고정

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 3 — 1회성이 아닌 구조적 문제

**[Sources — 예시/가설]**
- (가설) 파업/공사/사고는 반복 이벤트로 "이슈 데이터화" 필요
- (예시) 이슈 유형 분류(파업/공사/사고) 인포그래픽은 내부 제작(가설)

**[Seed — 데모용]**
- (시드) issues.status='active' 1건만 사용(v0.8-03, issues.id 기준)

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 4 — 이슈 인지 데모

**[Sources — 예시/가설]**
- (예시) 앱 홈 화면 캡처(내부 데모) — "DX 데모 이슈" 표시

**[Seed — 데모용]**
- (시드) issues.id 기반 이슈 선택/활성 (v0.8-03 고정)

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 5 — 길찾기 입력

**[Sources — 예시/가설]**
- (예시) 고정 시나리오: "양천구청역 → 여의도역" (데모 입력값)

**[Seed — 데모용]**
- (시드) demo_routes_seed 3건 반환(데모 고정)

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 6 — 이슈 ON 정책 적용

**[Sources — 예시/가설]**
- (가설) exact match 정책이 운영 안정성에 유리(설계 가설)

**[Seed — 데모용]**
- (시드) issue_targets(target_type/target_id/policy_type) 1건 이상 존재

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 7 — 셔틀 포함 환승

**[Sources — 예시/가설]**
- (예시) "임시 셔틀 노선"은 기관 PDF 파싱 후 관리자 검수로 반영(설계 예시)

**[Seed — 데모용]**
- (시드) shuttle_routes/shuttle_stops + demo_routes_seed 세그먼트 표기

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 8 — ON/OFF 비교

**[Sources — 예시/가설]**
- (예시) 동일 출발/도착에서 OFF/ON 비교는 UX 데모 목적(내부 시연)

**[Seed — 데모용]**
- (시드) meta.policy_applied=false/true 비교(응답 필드 예시)

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 9 — 공공데이터 구조

**[Sources — 예시/가설]**
- (예시) 서울시 공공데이터: 정류장/노선/노선별 정류장 마스터(외부 검증 필요)
- (예시) 기관 셔틀 PDF 업로드/파싱(외부 검증 필요: 실제 문서로 교체 예정)

**[Seed — 데모용]**
- (시드) seoul_bus_stop_master + shuttle_stops.stop_id CAST JOIN 패턴(데모 문서 기반)

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 10 — DB 아키텍처

**[Sources — 예시/가설]**
- (예시) v0.8-03 ER 요약(내부 스키마 기반)

**[Seed — 데모용]**
- (시드) issues, issue_targets, shuttle_routes, shuttle_stops, demo_routes_seed

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 11 — 정책엔진 로직

**[Sources — 예시/가설]**
- (가설) block > penalty 우선순위는 사용자 안전/명확성에 유리(설계 가설)

**[Seed — 데모용]**
- (시드) exact match only(문자열 완전 일치) 룰로 데모 안정화

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 12 — 관리자 운영

**[Sources — 예시/가설]**
- (예시) 관리자 승인 후 노출(운영 정책 예시)

**[Seed — 데모용]**
- (시드) 상태 전이(draft→approved→active) 시나리오(예시)

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 13 — 서울 TAM 계산

**[Sources — 예시/가설]**
- (가설) TAM = 서울 인구 × 대중교통 이용률 × 연간화 계수(수식 예시)
- (예시) 통계청/서울시 통계로 교체 예정(외부 검증 필요)

**[Seed — 데모용]**
- (시드) 수치값은 공란/자리표시자 유지

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 14 — 왜 지금인가

**[Sources — 예시/가설]**
- (가설) 공공데이터 개방 + 반복 이슈로 이슈 기반 경로 수요 증가(가설)

**[Seed — 데모용]**
- (시드) 정성 근거 슬라이드(수치 없음)

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 15 — 차별화 전략

**[Sources — 예시/가설]**
- (가설) 이슈/정책 레이어 + 셔틀 포함 + 공공데이터 기반이 차별점(가설)

**[Seed — 데모용]**
- (시드) ON/OFF 비교로 차별점 직관화

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 16 — 수익모델

**[Sources — 예시/가설]**
- (가설) B2G/구독/광고는 후보 모델(가설, 검토 단계)

**[Seed — 데모용]**
- (시드) 매출/단가 수치 미기재(자리표시자)

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 17 — Q&A 방어

**[Sources — 예시/가설]**
- (예시) 예상 질문은 심사위원 관점 가정(가설)

**[Seed — 데모용]**
- (시드) deterministic 데모 + v0.8-03 고정으로 답변 일관성 확보

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

## Slide 18 — 마무리

**[Sources — 예시/가설]**
- (예시) MVP 데모 범위 요약(내부 문서 기반)

**[Seed — 데모용]**
- (시드) demo_routes_seed 3건 + issue_targets exact match 데모

**[Note]**
- MVP 단계: 실데이터 교체 예정

---

**문서 끝.**
