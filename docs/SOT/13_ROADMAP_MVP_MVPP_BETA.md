# SoT 13 — Roadmap MVP → MVP+ → BETA (LOCKED)

## Purpose

Single source of truth for phase boundaries and feature scope across **MVP**, **MVP+**, and **BETA**. Code and product decisions MUST align with this roadmap; phase 전이 시 이 문서 업데이트 후 진행.

**Status:** LOCKED (FACT).

---

## Phase Overview

| Phase | 목표 | 구독 식별 | API 범위 |
|-------|------|-----------|----------|
| **MVP** | 이슈 기반 재경로 탐색, 임시셔틀 포함, 서울시 한정 | device_id | 12_API_V1_MVP_SPEC 6개 엔드포인트 |
| **MVP+** | 구독·즐겨찾기 저장, 관리자 이슈/배너 UI, 뉴스 크롤링 매칭 | user_id 도입, device_id fallback | 동일 + 구독 user_id 지원 |
| **BETA** | 25개 자치구 확장, 이슈-셔틀 고도화, 관리자 워크플로우 강화 | user_id 필수 | 동일 + 정책 강화 |

---

## MVP (현재)

- 이슈 기반 재경로 탐색
- 임시셔틀 포함 계산
- 서울시 한정
- **구독:** device_id 기반 식별 (user_id 없이 디바이스 단위 구독 가능)
- **API:** GET bootstrap, GET issues, GET issues/{id}, GET places/autocomplete, POST routes/search, POST subscriptions (12_API_V1_MVP_SPEC)

---

## MVP+

- 구독 기능 강화: **user_id** 도입 (device_id fallback 유지)
- 즐겨찾기 저장
- 관리자 이슈 업로드 UI
- 뉴스 크롤링 매칭 자동화
- **API:** 동일 6개 + 구독 시 user_id 사용 가능, 목록/삭제 등 확장 가능

---

## BETA

- 서울 25개 자치구 전체 자동 ingest
- 이슈-셔틀 자동 매칭 고도화
- 관리자 승인 워크플로우 강화
- **구독:** **user_id 필수** (로그인 사용자만 구독 유지)
- **API:** 동일 세트, 정책·검증 강화

---

## 확장 금지 (모든 단계)

- AI 자동 의사결정
- 실시간 차량 위치 추적
- 광고 플랫폼화

---

## Subscription Policy (Phase별)

| Phase | 식별자 | 비고 |
|-------|--------|------|
| MVP | device_id | 비로그인/디바이스 단위 구독 허용 |
| MVP+ | user_id 도입, device_id fallback | 로그인 시 user_id로 마이그레이션 |
| BETA | user_id 필수 | 구독 유지·알림 수신에 로그인 필수 |

- **target_type:** 모든 단계에서 `line`, `route` 둘 다 지원 (MUST NOT 제한 to route only).
- 상세 계약: **14_CONTRACTS_LOCK.md** Subscription 정책 절.

---

## 연계 문서

- **12_API_V1_MVP_SPEC.md** — API 6개 엔드포인트
- **14_CONTRACTS_LOCK.md** — UI·데이터플로우·RouteService·구독 LOCK
- **04_MVP_PRD.md**, **10_ROADMAP_SYSTEM_ARCHITECTURE.md** — 기존 PRD·아키텍처
