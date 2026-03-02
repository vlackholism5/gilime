# Multimodal routing — Implementation summary

## A) DB

- **Migration:** `sql/migrations/v1.9-01_subway_topology.sql`
  - `seoul_subway_line_station_order` (line_no, ext_station_code, seq_in_line, station_name_kr)
  - `seoul_subway_edges` (edge_id, from_*, to_*, edge_type, weight_m)
  - `seoul_subway_transfer_whitelist` (line_no_a, ext_station_code_a, line_no_b, ext_station_code_b)
- **Seed format:** `docs/SOT/MULTIMODAL_ROUTE_SEED_FORMAT.md`
- **Sample CSV:** `data/public/seoul_subway_line_station_order_line2.csv` (2호선 43역)
- **Ride edges:** Generate by script (haversine weight_m from geo view). Run after loading line_station_order.

## B) API

- **RouteService.php:** If body has `from`/`to` with `lat`/`lng` and `mode` (subway/bus/walk), call `multimodal_build_routes()` and return `{ ok, routes, meta }`.
- **New files:**
  - `app/inc/route/subway_router.php` — subway_nearest_stations, subway_dijkstra, subway_segment_polyline
  - `app/inc/route/multimodal_route_builder.php` — multimodal_build_routes (walk, subway, bus; shuttle stub when issue_context_id)
- **Input:** `POST v1/routes/search` body: `{ from: { lat, lng, name }, to: { lat, lng, name }, mode: { bus, subway, shuttle, walk }, issue_context_id?, debug? }`
- **Output:** `{ ok: true, routes: [ { route_id, summary: { total_m, total_est_min }, segments: [ { type, points, meta?, line_no?, from?, to?, route_id? } ] } ], meta }`

## C) Front (patches)

### home_map.js

1. **runOverlayRouteSearch(fromVal, toVal, includeShuttle, btn)**  
   - If we have `UI.routeFromCoords` and `UI.routeToCoords` (e.g. set when user selects from autocomplete with lat/lng), optionally call v1 multimodal:
     - URL: `apiBase + '/public/api/index.php?path=v1/routes/search'`
     - Body: `{ from: { lat, lng, name: fromLabel }, to: { lat, lng, name: toLabel }, mode: { bus: true, subway: true, walk: true, shuttle: !!includeShuttle } }`
   - If response has `routes[].segments`, set `UI.routeResults = routes` and treat each item as multimodal (see 2). Else keep existing logic (legacy `/api/route/search.php`).

2. **renderOverlayRouteResult**  
   - If a route has `segments` array: render one card per route with summary (e.g. "도보 5분 · 지하철 2호선 · 도보 3분") and "바로 안내시작" with `data-route-index`. On click: call `drawSegmentsOnMap(route.segments)`, then `setUiState({ overlay_open: false })`, `setSheetView('route_detail', { route })` if needed.

3. **drawSegmentsOnMap(segments)** (new)  
   - Clear existing route layer(s): `if (window.__gHomeRouteLayerGroup) map.removeLayer(window.__gHomeRouteLayerGroup);`
   - Create `window.__gHomeRouteLayerGroup = L.layerGroup()`.
   - For each segment: `points = seg.points`; color/weight by `seg.type`: walk=#888/3, bus=#2563eb/5, subway=#00A84D/5, shuttle=#f97316/5; `L.polyline(points, { color, weight }).addTo(__gHomeRouteLayerGroup)`.
   - Add `__gHomeRouteLayerGroup` to map. Collect all points and `map.fitBounds(L.latLngBounds(points)).pad(0.1)`.

4. **drawRouteOnMap(fromCoords, toCoords, routeOptional)**  
   - If `routeOptional` and `routeOptional.segments`, call `drawSegmentsOnMap(routeOptional.segments)` and return. Else keep current single-polyline logic.

5. **Route item click (overlay)**  
   - When `route.segments` exists, call `drawSegmentsOnMap(route.segments)` instead of `drawRouteOnMap(..., route)` with shape.

### 08_adapter_home.css

- Add `.g-route-segment-walk`, `.g-route-segment-subway`, `.g-route-segment-bus`, `.g-route-segment-shuttle` only if needed for list labels (optional). Segment drawing uses inline color in JS.

### route_search.js

- Not required if all logic stays in home_map.js. If extracting: one function `fetchMultimodalRoutes(apiBase, from, to, mode)` returning fetch().then(r=>r.json()).

## Verification

1. **SQL:** `SELECT COUNT(*) FROM v_seoul_subway_station_geo` → 276; `SELECT COUNT(*) FROM seoul_subway_line_station_order WHERE line_no=2` → > 0 after seed.
2. **API:** `curl -X POST .../api/index.php?path=v1/routes/search -d '{"from":{"lat":37.56,"lng":126.98,"name":"을지로"}, "to":{"lat":37.50,"lng":127.03,"name":"강남"}, "mode":{"subway":true,"walk":true}}'` → `routes[0].segments` includes `type: "subway"` and `points.length >= 2`.
3. **UI:** Select route → polyline drawn, map fits bounds; no page navigation.
