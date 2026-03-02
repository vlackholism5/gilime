/**
 * Export DX deck 02_26 (18 slides) to PPTX.
 * Source: docs/presentation/발표자료_02_26_슬라이드_구조화_18장.md
 * Tokens: 01_tokens.css (SoT 03). TOK 값 변경 시 01_tokens.css와 동기화 필수.
 * Output: docs/presentation/02_26_DX_DECK_TOKENS.pptx
 * No icons/emojis. Slide 4-8: left device-frame placeholder, right panel.
 */
const PptxGenJS = require('pptxgenjs');
const path = require('path');
const fs = require('fs');

const OUT_DIR = path.resolve(__dirname, '..', '..', 'docs', 'presentation');
const OUT_FILE = path.join(OUT_DIR, '02_26_DX_DECK_TOKENS.pptx');

/** 토큰 테이블: 01_tokens.css와 일치. hex는 # 제외(PptxGenJS 규칙). 변경 시 01_tokens.css 검증 */
const TOK = {
  brand: '66d400',           /* --c-primary */
  onBrand: 'ffffff',         /* --c-on-primary */
  bg: 'ffffff',              /* --c-bg */
  surface: 'ffffff',         /* --c-surface */
  text: '111827',            /* --c-text */
  muted: '6b7280',          /* --c-text-subtle */
  outline: 'e5e7eb',         /* --c-outline */
  brandSurface: 'E8F5D9',    /* --c-primary-surface-soft rgba(102,212,0,0.11) hex 근사 */
  fontFace: 'Pretendard',    /* 02_typography.css; 미설치 시 시스템 fallback */
  titleSize: 20,
  bodySize: 14,
  captionSize: 11,
  marginInch: 0.5,
  slideW: 10,
  slideH: 5.625,
};

const pptx = new PptxGenJS();
pptx.defineLayout({ name: 'LAYOUT_16_9', width: 10, height: 5.625 });
pptx.layout = 'LAYOUT_16_9';
pptx.author = 'GILIME MVP';
pptx.title = '길라임 MVP 발표자료 02_26';

function addTitleSlide(slide, title, subtitle) {
  slide.addText(title, { x: TOK.marginInch, y: TOK.marginInch, w: 9, h: 0.8, fontSize: TOK.titleSize, fontFace: TOK.fontFace, bold: true, color: TOK.text });
  if (subtitle) slide.addText(subtitle, { x: TOK.marginInch, y: 1.4, w: 9, h: 1.2, fontSize: TOK.bodySize, fontFace: TOK.fontFace, color: TOK.text });
}

function addBody(slide, text, y, h) {
  slide.addText(text, { x: TOK.marginInch, y, w: 9, h: h || 0.4, fontSize: TOK.bodySize, fontFace: TOK.fontFace, color: TOK.text });
}

function addTable(slide, rows, x, y, w) {
  slide.addTable(rows, { x, y, w: w || 4, fontSize: TOK.captionSize, fontFace: TOK.fontFace, color: TOK.text, fill: TOK.surface, border: { pt: 0.5, color: TOK.outline }, align: 'left' });
}

function addDeviceFrame(slide, x, y, w, h, label) {
  slide.addShape('rect', { x, y, w, h, fill: { color: TOK.surface }, line: { color: TOK.outline, pt: 2 } });
  slide.addText(label || '태블릿 시연 캡처 자리', { x: x + 0.1, y: y + h / 2 - 0.15, w: w - 0.2, h: 0.3, fontSize: TOK.captionSize, fontFace: TOK.fontFace, color: TOK.muted, align: 'center' });
}

const s1 = pptx.addSlide();
addTitleSlide(s1, 'Slide 1 — 문제정의', '대중교통 이용자가 노선 변경·파업·사고 등 이슈를 제때 인지하지 못해, 출발 후에야 막힌 구간을 겪는 문제가 있다.');
addBody(s1, '일반 지도앱은 최단 경로만 보여주고, 당일 이슈(파업·사고)를 반영하지 않아 사용자가 막힌 구간에서야 알게 됩니다.', 2.2);
addTable(s1, [['상황', '사용자 경험', '한계'], ['파업·사고', '막힌 구간에서야 인지', '정적 노선만 반영']], TOK.marginInch, 2.8, 9);
s1.addText('출처 필요', { x: TOK.marginInch, y: 3.8, w: 1, h: 0.25, fontSize: TOK.captionSize, fill: TOK.brandSurface, color: TOK.text });

const s2 = pptx.addSlide();
addTitleSlide(s2, 'Slide 2 — 범용 지도앱 한계', '네이버·카카오 등 범용 지도앱은 정적 노선·최단경로에 최적화되어 있어, 당일 이슈를 경로 후보에서 반영하지 않는다.');
addTable(s2, [['구분', '범용 지도앱', '길라임(목표)'], ['이슈 반영', '미반영', '반영'], ['대체 경로', '최단만', '임시 셔틀 포함']], TOK.marginInch, 2.2, 9);

const s3 = pptx.addSlide();
addTitleSlide(s3, 'Slide 3 — 1회성이 아닌 구조적 문제', '이슈를 데이터로 관리하고 경로 정책에 반영하는 체계가 필요하다.');
addTable(s3, [['유형', '빈도', '대응'], ['파업', '—', '시스템 반영'], ['공사', '—', '시스템 반영']], TOK.marginInch, 2.2, 9);
s3.addText('출처 필요', { x: TOK.marginInch, y: 3.6, w: 1, h: 0.25, fontSize: TOK.captionSize, fill: TOK.brandSurface, color: TOK.text });

const s4 = pptx.addSlide();
addTitleSlide(s4, 'Slide 4 — 이슈 인지 데모', '');
addDeviceFrame(s4, TOK.marginInch, 1.5, 2.2, 2, '홈 이슈 스트립 캡처 자리\n2026년 1월 버스 노조 파업 (DX 데모)');
addBody(s4, '홈에서 진행 중인 이슈를 한눈에 보고, 해당 이슈를 선택하면 길찾기에서 정책이 적용됩니다.', 1.5, 0.5);
addBody(s4, 'GET /v1/issues에서 status=active인 이슈만 노출. issues.id 기준.', 2.05, 0.4);
addTable(s4, [['항목', '내용'], ['이슈', 'issues (id, title, status, start_at, end_at)']], 2.9, 2.2, 6);

const s5 = pptx.addSlide();
addTitleSlide(s5, 'Slide 5 — 길찾기 입력', '');
addDeviceFrame(s5, TOK.marginInch, 1.5, 2.2, 2, '길찾기 입력\n출발: 양천구청역 / 도착: 여의도역\n이슈 반영 ON/OFF');
addBody(s5, '출발·도착 입력 후 이슈 적용 여부를 선택하면 정책 반영 여부에 따라 서로 다른 경로 결과가 나옵니다.', 1.5, 0.5);
addTable(s5, [['입력', '값'], ['출발/도착', '양천구청역 → 여의도역'], ['데모 시드', 'demo_routes_seed 3건']], 2.9, 2.0, 6);

const s6 = pptx.addSlide();
addTitleSlide(s6, 'Slide 6 — 이슈 ON 정책 적용', '');
addDeviceFrame(s6, TOK.marginInch, 1.5, 2.2, 2, '경로 결과 화면(이슈 ON)\n경로 카드 3건\n대체수단');
addBody(s6, 'issue_targets에 등록된 타깃(route/line/station)에 대해 exact match로 block·penalty 적용. block된 후보 제외.', 1.5, 0.5);
addTable(s6, [['target_type', 'target_id', 'policy_type', '효과'], ['route', '1001', 'block', '제외']], 2.9, 2.0, 6);

const s7 = pptx.addSlide();
addTitleSlide(s7, 'Slide 7 — 셔틀 포함 환승', '');
addDeviceFrame(s7, TOK.marginInch, 1.5, 2.2, 2, '경로 상세\n도보 → 셔틀 → 지하철');
addBody(s7, '임시 셔틀 포함 환승 경로를 고정 3건으로 보여줍니다. shuttle_routes, shuttle_stops; 좌표는 seoul_bus_stop_master와 stop_id JOIN.', 1.5, 0.5);
addTable(s7, [['segment_types', 'total_min', 'transfers'], ['walk, shuttle, subway', '28', '1']], 2.9, 2.0, 6);

const s8 = pptx.addSlide();
addTitleSlide(s8, 'Slide 8 — ON/OFF 비교', '');
addDeviceFrame(s8, TOK.marginInch, 1.5, 2.2, 2, 'OFF vs ON\nOFF: N건 / ON: 3건(데모 고정)');
addBody(s8, '이슈 OFF일 때와 ON일 때 경로 결과 개수·구성 차이. ON이면 block으로 일부 제외 후 데모용 셔틀 포함 3건 반환.', 1.5, 0.5);
addTable(s8, [['요청', 'policy_applied', 'routes.length'], ['OFF', 'false', '4'], ['ON', 'true', '3']], 2.9, 2.0, 6);

const s9 = pptx.addSlide();
addTitleSlide(s9, 'Slide 9 — 공공데이터 구조', '경로 검색과 셔틀 정류장 좌표는 서울시 공공데이터와 기관 셔틀 PDF 파싱 결과 사용.');
addBody(s9, '서울시 버스 정류장 마스터 → seoul_bus_stop_master / 노선 마스터 → seoul_bus_route_master / 노선 정류장 마스터 → seoul_bus_route_stop_master', 1.5, 0.6);
addTable(s9, [['데이터 유형', '테이블/출처', '용도'], ['정류장', 'seoul_bus_stop_master', '정류장 ID, 위경도'], ['노선', 'seoul_bus_route_master 등', '경로 검색']], TOK.marginInch, 2.2, 9);
s9.addText('출처 필요', { x: TOK.marginInch, y: 3.8, w: 1, h: 0.25, fontSize: TOK.captionSize, fill: TOK.brandSurface, color: TOK.text });

const s10 = pptx.addSlide();
addTitleSlide(s10, 'Slide 10 — DB 아키텍처 (v0.8-03)', 'issues.id 기준. issue_targets, shuttle_routes, shuttle_stops, demo_routes_seed.');
addBody(s10, 'issues 1—N issue_targets | issues 1—N shuttle_routes 1—N shuttle_stops | demo_routes_seed (3건)', 1.5, 0.4);
addTable(s10, [['테이블', '역할'], ['issues', '이슈 식별(issues.id)'], ['issue_targets', '정책 타깃'], ['shuttle_routes / shuttle_stops', '임시 셔틀']], TOK.marginInch, 2.1, 9);

const s11 = pptx.addSlide();
addTitleSlide(s11, 'Slide 11 — 정책엔진 로직', 'exact match: route_id/line_code/station_id와 target_type·target_id 문자열 완전 일치할 때만 적용.');
addBody(s11, 'active issue + 후보 → issue_targets 로드 → block 제외 / penalty 가산 → 정렬·(데모 시 3건)', 1.5, 0.4);
addTable(s11, [['target_type', '후보 키', 'policy_type', '동작'], ['route', 'route_id', 'block', '제외'], ['route', 'route_id', 'penalty', '분 가산']], TOK.marginInch, 2.0, 9);

const s12 = pptx.addSlide();
addTitleSlide(s12, 'Slide 12 — 관리자 운영', 'DB 적재 → 승인 → 배포 후에만 유저 노출. 상태 전이 정의된 상태머신만 허용.');
addTable(s12, [['Step', '내용'], ['1', '이슈 등록: draft → issue_targets 추가'], ['2', '검수: 타깃·severity 설정'], ['3', '승인·활성화: approved → active'], ['4', '셔틀: PDF 업로드 → promote → shuttle_routes/stops'], ['5', '공지: draft → published'], ['6', '배포 후 검증: GET /v1/issues, route search']], TOK.marginInch, 1.8, 9);

const s13 = pptx.addSlide();
addTitleSlide(s13, 'Slide 13 — 서울 TAM 계산', '서울 TAM = 서울 거주 인구 × 대중교통 일일 이용률 × 연간화 계수');
addBody(s13, '수치는 자리표시자. 통계청·서울시 교통 통계 등 출처 확보 후 채우겠습니다.', 1.5, 0.4);
addTable(s13, [['항목', '값', '출처'], ['서울 인구', '—', '출처 필요'], ['이용률', '—', '출처 필요']], TOK.marginInch, 2.0, 9);
s13.addText('출처 필요', { x: TOK.marginInch, y: 3.4, w: 1, h: 0.25, fontSize: TOK.captionSize, fill: TOK.brandSurface, color: TOK.text });

const s14 = pptx.addSlide();
addTitleSlide(s14, 'Slide 14 — 왜 지금인가', '공공데이터 개방·이슈 기반 경로 수요 반복으로 구조를 지금 갖추는 것이 타당.');
addTable(s14, [['동인', '설명'], ['공공데이터 개방', '서울시 버스·노선 마스터'], ['이슈 반복성', '파업·공사 매년']], TOK.marginInch, 2.2, 9);

const s15 = pptx.addSlide();
addTitleSlide(s15, 'Slide 15 — 차별화 전략', '');
addTable(s15, [['구분', '범용 지도앱', '길라임'], ['이슈 반영', '미반영', '반영'], ['임시 셔틀', '없음', '포함'], ['데이터 소스', '외부 API', '공공데이터'], ['정책 엔진', '없음', 'exact match']], TOK.marginInch, 1.8, 9);

const s16 = pptx.addSlide();
addTitleSlide(s16, 'Slide 16 — 수익모델', '개인 프로젝트·MVP 단계로 수익화는 후순위. B2G·구독·광고 등 검토 단계로만 언급.');
addTable(s16, [['방향', '단계', '비고'], ['B2G', '검토', '자치단체·교통공사'], ['구독', '검토', '구독 노선·재탐색']], TOK.marginInch, 2.2, 9);

const s17 = pptx.addSlide();
addTitleSlide(s17, 'Slide 17 — Q&A 방어', '예상 질문 5개 + 답변 요약.');
addBody(s17, 'Q1: 경로 알고리즘? — 데모는 demo_routes_seed 3건 deterministic. 정책(issue_targets) 반영 로직 구현됨.', 1.5, 0.35);
addBody(s17, 'Q2: 공공데이터 출처? — 서울시 버스 정류장·노선·노선별 정류장 마스터. 출처 필요 표기.', 1.9, 0.35);
addBody(s17, 'Q3: 이슈 데이터? — MVP에서는 관리자가 issues·issue_targets 직접 등록·승인.', 2.3, 0.35);
addBody(s17, 'Q4: 스키마 변경? — v0.8-03 기준. 마이그레이션은 OPS_DB_MIGRATIONS 등 문서 따름.', 2.7, 0.35);
addBody(s17, 'Q5: 운영·유지보수? — Runbook·상태 전이·배포 전 검증 SQL·API 체크리스트로 재현 가능 데모 유지.', 3.1, 0.35);

const s18 = pptx.addSlide();
addTitleSlide(s18, 'Slide 18 — 마무리', '');
addBody(s18, '길라임 MVP: 이슈 기반 경로 탐색, 임시 셔틀 포함 대체 경로, 서울 공공데이터·정책 엔진(exact match), 관리자 승인 체계, deterministic 데모.', 1.5, 0.7);
addBody(s18, '스키마 v0.8-03, issues.id 기준, demo_routes_seed 3건. 바이브코딩, GPT 설계, Cursor AI, 길라임 UI/UX·디자인시스템 공통 규칙 적용.', 2.25, 0.5);
addTable(s18, [['항목', '내용'], ['데모', 'deterministic ON/OFF 비교'], ['공공데이터', '명시']], TOK.marginInch, 2.9, 9);

if (!fs.existsSync(OUT_DIR)) fs.mkdirSync(OUT_DIR, { recursive: true });
const SLIDE_COUNT = 18;
pptx.writeFile({ fileName: OUT_FILE }).then(function () {
  console.log('Slides:', SLIDE_COUNT);
  console.log('Written:', OUT_FILE);
}).catch(function (err) {
  console.error(err);
  process.exit(1);
});
