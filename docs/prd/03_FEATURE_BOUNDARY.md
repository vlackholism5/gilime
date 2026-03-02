# GILIME Feature Boundary
Version: v1.0
Status: HARD LOCK

---

## 1. LOCKED MATCH KEYS (절대 변경 금지)

- route   : candidate.route_id
- line    : candidate.line_code
- station : candidate.station_id OR segments.station_id

비교 방식:
- exact string equality only
- no LIKE
- no normalize
- no partial match

---

## 2. NON-SCOPE (절대 사용 금지)

- segments.from_station_cd
- segments.to_station_cd
- fuzzy matching
- 임의 join 확장

---

## 3. 구현 정책

- Minimal diff only
- 기존 구조 유지
- debug=1 게이트 유지
- validate SQL은 read-only

---

## 4. 문서 정책

- SOT 변경 시 append only
- OPS 변경 시 3~5줄 요약