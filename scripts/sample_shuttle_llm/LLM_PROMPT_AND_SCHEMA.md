# LLM 파싱용 프롬프트 및 JSON 스키마

아래 지시문과 스키마를 LLM(또는 Cursor 채팅)에 복사한 뒤, **추출된 PDF 텍스트**(문래 또는 영등포 `.txt` 내용)를 붙여 넣고  
**"아래 텍스트에서 임시 셔틀버스 정보를 추출해, 지정한 JSON 형식으로만 출력해줘"** 라고 요청하세요.

---

## 지시문 (LLM에 줄 내용)

```
다음은 서울 임시 셔틀버스 노선 안내 PDF에서 추출한 텍스트입니다.
다음 규칙으로 구조화된 JSON만 출력해주세요. 다른 설명은 붙이지 마세요.

1) 자치구(지역)명: district_name (예: 문래, 영등포, 동작구, 서초구)
2) 운행 시간: first_bus_time, last_bus_time (예: "06:00", "22:00")
3) 노선이 여러 개면 각각 routes 배열에 한 개씩
4) 각 노선: route_label(노선명), 정류장 순서대로 stops 배열 (seq 1부터), 배차 headway_min, 운행거리 distance_km 등
5) 정류장: seq(순번), raw_stop_name(정류장명). PDF에 정류소 ID가 괄호 안에 있으면 stop_id에 숫자만
6) 시간표·노선도 문구는 가능한 한 first_bus_time, last_bus_time, headway_min 등으로 반영
```

---

## 출력 JSON 스키마 (필수 형식)

길라임 `parse_temp_shuttle_pdf()` / `save_temp_shuttle_to_db()` 와 동일한 형식입니다.

```json
{
  "success": true,
  "district_name": "문래 또는 영등포 등 자치구/지역명",
  "first_bus_time": "06:00",
  "last_bus_time": "22:00",
  "routes": [
    {
      "route_label": "노선명 예) 문래1(임시), 영등포 임시1번",
      "headway_min": "15",
      "distance_km": 12.5,
      "bus_count": null,
      "run_count": null,
      "stops": [
        { "seq": 1, "raw_stop_name": "정류장명", "stop_id": null },
        { "seq": 2, "raw_stop_name": "다음정류장", "stop_id": 12345 }
      ]
    }
  ]
}
```

- **success**: 항상 `true` (파싱 성공 가정)
- **district_name**: 문자열 또는 null
- **first_bus_time**, **last_bus_time**: "HH:MM" 형식 권장, 없으면 null
- **routes**: 배열, 1개 이상
  - **route_label**: 노선명 (필수)
  - **headway_min**: 배차간격 숫자(분) 또는 "15~20" 같은 문자열, 없으면 null
  - **distance_km**, **bus_count**, **run_count**: 숫자 또는 null
  - **stops**: 정류장 배열, **seq**는 1부터 순서대로
  - **raw_stop_name**: PDF에 나온 정류장명
  - **stop_id**: PDF에 정류소번호가 있으면 숫자, 없으면 null

---

## 예시 (최소)

```json
{
  "success": true,
  "district_name": "영등포",
  "first_bus_time": "06:00",
  "last_bus_time": "22:00",
  "routes": [
    {
      "route_label": "영등포 임시1번",
      "headway_min": "20",
      "distance_km": null,
      "bus_count": null,
      "run_count": null,
      "stops": [
        { "seq": 1, "raw_stop_name": "영등포역", "stop_id": null },
        { "seq": 2, "raw_stop_name": "문래역", "stop_id": null }
      ]
    }
  ]
}
```

---

## 사용 방법

1. `extract_pdf_text.php`로 만든 `문래_임시셔틀.txt`, `영등포_임시셔틀.txt` 내용을 각각 준비한다.
2. 위 **지시문 + 스키마**와 함께 **한 지역 txt 내용**을 LLM에 넣고, JSON만 받아 저장한다.
   - 예: `data/derived/source_docs/shuttle_sample/문래_임시셔틀_parsed.json`
3. 영등포도 동일하게 한 번 더 실행해 `영등포_임시셔틀_parsed.json` 저장.
4. `json_to_sql.php`에 두 JSON 경로를 넘겨 샘플 SQL을 생성한다.
