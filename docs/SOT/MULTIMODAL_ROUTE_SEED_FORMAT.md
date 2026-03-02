# Multimodal routing — Seed file format

## 1. `seoul_subway_line_station_order` seed

**File:** `data/public/seoul_subway_line_station_order.csv`

```csv
line_no,ext_station_code,seq_in_line,station_name_kr
1,150,1,서울
1,151,2,시청
1,152,3,종각
...
2,202,1,을지로입구
2,203,2,을지로3가
...
```

- **line_no:** 1..8 (trunk only for MVP).
- **ext_station_code:** Must exist in `v_seoul_subway_station_geo`.
- **seq_in_line:** 1-based order along the line (no branch detail for MVP).
- **station_name_kr:** Copy from geo view for display.

**Load:** `LOAD DATA LOCAL INFILE` or script that reads CSV and `INSERT` (skip duplicates by PK).

---

## 2. `seoul_subway_edges` seed strategy

- **Ride edges:** For each line, from `seoul_subway_line_station_order` consecutive (seq_in_line, seq_in_line+1). Join to `v_seoul_subway_station_geo` to get (lat,lng) for from/to; compute `weight_m = round(haversine_m(from, to))`.
- **Transfer edges:** Only from `seoul_subway_transfer_whitelist`. For each whitelist row, insert one edge A→B and one B→A with `edge_type='transfer'`, `weight_m=200` (fixed penalty).

**Ride seed CSV (optional):** `data/public/seoul_subway_edges_ride.csv`

```csv
from_line_no,from_ext_station_code,to_line_no,to_ext_station_code,edge_type,weight_m
1,150,1,151,ride,1200
1,151,1,152,ride,850
...
```

**Transfer:** Populate `seoul_subway_transfer_whitelist` first (e.g. 동대문역사문화공원 2↔4↔5, 신당 2↔6, …), then generate transfer edges by script from whitelist.

---

## 3. Generation script (MVP)

- Input: `data/public/subway_station_geo_master.csv` (or query `v_seoul_subway_station_geo`).
- Output: `seoul_subway_line_station_order.csv` (manual or script: 1~8호선 본선 순서만 정의).
- Edges: PHP or SQL script that:
  1. Reads line_station_order and geo view.
  2. Inserts ride edges with haversine weight_m.
  3. Inserts transfer edges from whitelist with weight_m=200.

Haversine (meters):

```php
function haversine_m(float $lat1, float $lng1, float $lat2, float $lng2): int {
  $R = 6371000; // meters
  $dLat = deg2rad($lat2 - $lat1);
  $dLng = deg2rad($lng2 - $lng1);
  $a = sin($dLat/2)**2 + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLng/2)**2;
  return (int)round($R * 2 * atan2(sqrt($a), sqrt(1-$a)));
}
```
