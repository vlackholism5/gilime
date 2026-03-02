# 문래·영등포 임시 셔틀 PDF → LLM 파싱 → 샘플 쿼리

관리자 페이지 파싱은 보류하고, **PDF 2개(문래, 영등포)** 만 LLM으로 파싱해 샘플 데이터/쿼리로 쓰는 흐름입니다.

## 전제

- PDF 2개: 문래 지역 임시 셔틀, 영등포 지역 임시 셔틀 (각 1개 파일)
- 파싱은 **LLM**으로 수행 (Cursor/API 등에서 프롬프트 사용)
- 결과는 `shuttle_temp_route` / `shuttle_temp_route_stop` 형식의 **샘플 SQL** 또는 JSON으로 활용

---

## 1단계: PDF 텍스트 추출

관리자 업로드 없이 로컬 PDF에서 텍스트만 뽑습니다.

### 1-1. PDF 위치

다음 폴더에 PDF 2개를 넣습니다 (파일명은 자유, 아래 스크립트 인자로 지정).

- 권장: `data/inbound/source_docs/shuttle_sample/`
  - 예: `문래_임시셔틀.pdf`, `영등포_임시셔틀.pdf`
  - Windows에서 한글 경로 인코딩 이슈가 있으면 영문 파일명(예: `mullae.pdf`, `yeongdeungpo.pdf`) 사용 권장.

폴더가 없으면 만듭니다.

```powershell
New-Item -ItemType Directory -Force -Path "data\inbound\source_docs\shuttle_sample"
New-Item -ItemType Directory -Force -Path "data\derived\source_docs\shuttle_sample"
```
(프로젝트 루트에서 실행)

### 1-2. 텍스트 추출 실행

프로젝트 루트에서:

```powershell
php scripts/sample_shuttle_llm/extract_pdf_text.php "data/inbound/source_docs/shuttle_sample/문래_임시셔틀.pdf" "data/inbound/source_docs/shuttle_sample/영등포_임시셔틀.pdf"
```

또는 PDF 한 개만:

```powershell
php scripts/sample_shuttle_llm/extract_pdf_text.php "data/inbound/source_docs/shuttle_sample/문래_임시셔틀.pdf"
```

출력 경로: `data/derived/source_docs/shuttle_sample/` 아래에  
`문래_임시셔틀.txt`, `영등포_임시셔틀.txt` (파일명 기반) 로 저장됩니다.

---

## 2단계: LLM으로 구조화 파싱

추출된 `.txt` 내용을 LLM에 넣고, **고정 JSON 스키마**로 답하도록 합니다.

- **프롬프트·스키마**: `scripts/sample_shuttle_llm/LLM_PROMPT_AND_SCHEMA.md` 참고
- Cursor 채팅에서 해당 md 내용 + 각 지역 txt 내용을 붙여 넣고, "위 텍스트를 아래 스키마대로 JSON만 출력해줘" 요청
- 또는 OpenAI/Claude API로 동일 프롬프트 + txt 내용 전달

LLM 출력을 다음 이름으로 저장합니다 (같은 derived 폴더 권장).  
Windows에서 한글 파일명 인코딩 문제가 있으면 영문으로 저장해도 됩니다 (예: `mullae_parsed.json`, `yeongdeungpo_parsed.json`).

- `data/derived/source_docs/shuttle_sample/문래_임시셔틀_parsed.json`
- `data/derived/source_docs/shuttle_sample/영등포_임시셔틀_parsed.json`

---

## 3단계: JSON → 샘플 SQL 생성

LLM이 채운 JSON 2개를 넣으면 `shuttle_temp_route` / `shuttle_temp_route_stop`용 INSERT SQL이 생성됩니다.

```powershell
php scripts/sample_shuttle_llm/json_to_sql.php "data/derived/source_docs/shuttle_sample/문래_임시셔틀_parsed.json" "data/derived/source_docs/shuttle_sample/영등포_임시셔틀_parsed.json"
```

출력: `scripts/sample_shuttle_llm/output/sample_shuttle_temp.sql`  
(한 개만 넘기면 해당 파일만 사용)

생성된 SQL을 DB에 적용하면 길찾기에서 "임시 셔틀 포함" 시 이 노선들이 검색됩니다.  
정류장 `stop_id`는 JSON에 없으면 NULL로 들어가며, 이후 `seoul_bus_stop_master` 매칭으로 보정 가능합니다.

---

## 요약

| 단계 | 작업 | 산출물 |
|------|------|--------|
| 1 | PDF 2개 배치 후 `extract_pdf_text.php` 실행 | `*.txt` (문래, 영등포) |
| 2 | LLM에 `LLM_PROMPT_AND_SCHEMA.md` + txt 붙여 구조화 요청 | `*_parsed.json` |
| 3 | `json_to_sql.php`로 JSON → SQL | `output/sample_shuttle_temp.sql` |

관리자 페이지(업로드·Run Parse/Match)는 사용하지 않습니다.

---

## 시뮬레이션: 유저 임시 셔틀 길찾기 테스트

샘플 데이터를 DB에 넣고 **임시 셔틀 포함 길찾기**가 동작하는지 확인하려면 아래를 실행하세요.

### 전제

- MySQL에 `shuttle_temp_route` / `shuttle_temp_route_stop` 테이블이 있어야 함 (`sql/releases/v1.7/schema/schema_21_shuttle_temp.sql` 적용)
- **seoul_bus_stop_master**에 문래역·영등포역 등 정류장이 있어야 임시 셔틀 경로가 검색됨 (없으면 정류장 ID 매칭이 0건)

### 1) 시뮬레이션 한 번에 실행

프로젝트 루트에서:

```powershell
php scripts/sample_shuttle_llm/run_sample_shuttle_simulation.php
```

- 테이블이 없으면 스키마 적용 후 샘플 SQL 적재
- 이미 노선이 있으면 샘플 적재는 건너뜀

**기존 데이터를 비우고 샘플만 넣고 싶을 때:**

```powershell
php scripts/sample_shuttle_llm/run_sample_shuttle_simulation.php --reset
```

### 2) 테스트 방법

1. **브라우저에서 바로 열기 (문래역 → 영등포역, 임시 셔틀 포함)**  
   (XAMPP 등 로컬 서버 기준)

   ```
   http://localhost/gilime_mvp_01/public/user/route_finder.php?step=result&from=문래역&to=영등포역&include_shuttle=1
   ```

2. **또는 길찾기 페이지에서 직접**
   - 출발: **문래역**, 도착: **영등포역**
   - **"임시 셔틀 포함"** 체크 후 검색
   - 결과에 **문래1(임시)**, **영등포 임시1번** 노선이 보이면 성공

3. **필터 탭**
   - "버스+임시셔틀" 탭을 누르면 임시 셔틀만 볼 수 있음

### 3) 스크립트만 따로 쓰고 싶을 때

- **정류장 ID만 채우기:** `php scripts/sample_shuttle_llm/fill_stop_ids.php`  
  (이미 샘플 SQL은 적용된 상태에서, `stop_id`가 NULL인 정류장만 `seoul_bus_stop_master`와 매칭)

---

## 샘플 파일 (테스트용)

- `sample_mullae_parsed.json`, `sample_yeongdeungpo_parsed.json`: LLM 출력 형식 예시. `json_to_sql.php` 동작 확인용.
- `sample_문래_parsed.json`, `sample_영등포_parsed.json`: 위와 동일 내용(한글 파일명).
