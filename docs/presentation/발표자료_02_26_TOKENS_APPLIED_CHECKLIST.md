# 발표자료 02_26 — 토큰 적용 체크리스트

**용도:** 실행/검증 시 항목별 점검.

---

## HTML

- [ ] 발표자료_02_26_18장_TOKENS_APPLIED.html 열기 (링크 방식, repo 또는 로컬 서버)
- [ ] 01_tokens.css / 02_typography.css / _deck_player.css 로드 확인 (개발자 도구 Network)
- [ ] 컴포넌트 스타일에 hex 직접 사용 없음 (var()만 사용)
- [ ] Slide 4~8: 좌 .device-frame, 우 .panel 구조
- [ ] **모든 슬라이드 하단 푸터:** 좌측 배지(출처/가설/시드), 우측 "MVP 단계 데모 — 추후 실데이터/실자료로 교체 예정" 표기
- [ ] 슬라이드 넘버링(N/18)과 푸터가 겹치지 않음
- [ ] Slide 6·10: 데모 시드 데이터 요약 박스 표기
- [ ] Slide 13: TAM 수치 미기입, "통계 출처 확정 후 반영" 문장만
- [ ] "출처"는 유형 + (외부 검증 필요) 형태만 사용, 아이콘/이모지 없음

## PPTX

- [ ] cd scripts/pptx && npm install && node export_dx_deck_0226.js 실행
- [ ] 로그에 "Slides: 18" 출력
- [ ] docs/presentation/02_26_DX_DECK_TOKENS.pptx 생성/갱신
- [ ] Slide 4~8: 좌측 사각형 placeholder + 우측 텍스트/표
- [ ] TOK 테이블 값이 01_tokens.css와 일치 (수동 비교 시)

## 도메인/스키마

- [ ] 발표 내용에 issue_context_id 언급 없음
- [ ] issues.id 기준 설명만 사용

---

## 사용자 실행 후 로그 전달

1. **HTML:** `docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED.html` 을 브라우저에서 열고, 개발자 도구 Network에서 01_tokens.css / 02_typography.css 로드 여부 확인.
2. **PPTX:** 터미널에서 `cd scripts/pptx` → `npm install` → `node export_dx_deck_0226.js` 실행. 콘솔에 "Slides: 18" 및 출력 경로 확인.
3. **리포트** `발표자료_02_26_TOKENS_APPLY_REPORT.md` 의 **섹션 9) 사용자 실행 후 Cursor/GPT에 전달할 로그 템플릿**을 복사해, 실행 결과를 채운 뒤 Cursor 또는 GPT 대화에 붙여넣기.
