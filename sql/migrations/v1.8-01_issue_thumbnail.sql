-- v1.8: 이슈 썸네일 — 수동 업로드/URL 입력, 추후 크롤링·RSS·API 연동용
-- thumbnail_url: 업로드 시 상대 경로(uploads/issue_thumb/...), 외부 소스 시 절대 URL 저장
ALTER TABLE app_alert_events
  ADD COLUMN thumbnail_url VARCHAR(1024) DEFAULT NULL COMMENT '썸네일: 업로드 경로 또는 외부 URL (크롤링/RSS/API 연동용)' AFTER route_label;
