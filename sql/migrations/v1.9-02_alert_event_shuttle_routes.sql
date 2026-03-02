-- v1.9-02: alert_event_shuttle_routes — 이슈(공지)별 임시셔틀 노선 매핑 테이블
-- 목적: app_alert_events.id (이슈/알림 이벤트 1건) ↔ 임시셔틀/승인 셔틀 노선 N건 연결
-- 참조: docs/ISSUE_SHUTTLE_25_IMPLEMENTATION_DESIGN.md

CREATE TABLE IF NOT EXISTS alert_event_shuttle_routes (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  alert_event_id   BIGINT UNSIGNED NOT NULL COMMENT 'FK app_alert_events.id',
  route_source     VARCHAR(20) NOT NULL DEFAULT 'shuttle_temp' COMMENT 'shuttle_temp | shuttle_approved',
  temp_route_id    BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'shuttle_temp_route.id when route_source=shuttle_temp',
  source_doc_id    BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'shuttle_route_stop when route_source=shuttle_approved',
  route_label      VARCHAR(80) NULL DEFAULT NULL COMMENT '노선명, shuttle_approved 시 필수',
  district_name    VARCHAR(40) NULL DEFAULT NULL COMMENT '자치구명(표시용)',
  sort_order       INT NOT NULL DEFAULT 0 COMMENT '이벤트 내 표시 순서 (오름차순)',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_alert_temp (alert_event_id, route_source, temp_route_id),
  UNIQUE KEY uk_alert_approved (alert_event_id, route_source, source_doc_id, route_label),
  INDEX idx_alert_event (alert_event_id),
  INDEX idx_temp_route (temp_route_id),
  INDEX idx_approved (source_doc_id, route_label),
  CONSTRAINT fk_aesr_alert FOREIGN KEY (alert_event_id) REFERENCES app_alert_events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='이슈(공지)별 연결 임시셔틀 노선 N:N';

