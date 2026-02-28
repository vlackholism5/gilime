<?php
declare(strict_types=1);
/**
 * 상태 전이 강제 (SoT 18 STATE MACHINE). Admin ops 전용.
 * 사용: assertTransition() 후 DB 업데이트. 금지 전이 시 InvalidTransitionException throw → 409 반환 또는 flash.
 */

/** 허용 전이: from => [to, ...] */
const ALLOWED_TRANSITIONS_NOTICES = [
  'draft' => ['published'],
  'published' => ['draft', 'archived'],
  'archived' => [],
];

const ALLOWED_TRANSITIONS_ISSUES = [
  'draft' => ['approved', 'archived'],
  'approved' => ['active', 'archived'],
  'active' => ['archived'],
  'archived' => [],
];

/** shuttle_stop_candidate.status (review queue) */
const ALLOWED_TRANSITIONS_SHUTTLE_CANDIDATE = [
  'pending' => ['approved'],
  'approved' => [], // promote 후 shuttle_route_stop으로 이동
];

/** app_alert_events: draft(published_at NULL) / published(published_at SET). entity = 'ingest_event' */
const ALLOWED_TRANSITIONS_INGEST_EVENT = [
  'draft' => ['published'],
  'published' => ['draft', 'archived'],
  'archived' => [],
];

class InvalidTransitionException extends Exception {
  public string $entity;
  public string $from;
  public string $to;
  public function __construct(string $entity, string $from, string $to) {
    $this->entity = $entity;
    $this->from = $from;
    $this->to = $to;
    parent::__construct("invalid_transition: {$entity} {$from} -> {$to}");
  }
}

/**
 * @param 'notices'|'issues'|'shuttle_candidate'|'ingest_event' $entity
 * @param string $from current status from DB
 * @param string $to requested target status
 * @throws InvalidTransitionException
 */
function assertTransition(string $entity, string $from, string $to): void {
  $from = trim($from);
  $to = trim($to);
  $map = [
    'notices' => ALLOWED_TRANSITIONS_NOTICES,
    'issues' => ALLOWED_TRANSITIONS_ISSUES,
    'shuttle_candidate' => ALLOWED_TRANSITIONS_SHUTTLE_CANDIDATE,
    'ingest_event' => ALLOWED_TRANSITIONS_INGEST_EVENT,
  ];
  $allowed = $map[$entity] ?? [];
  if (!isset($allowed[$from]) || !in_array($to, $allowed[$from], true)) {
    throw new InvalidTransitionException($entity, $from, $to);
  }
}

/**
 * 상태 변경 감사 로그 (audit 테이블 없으면 error_log에 기록).
 * @param string|null $actorUserId admin user id or null
 */
function auditStatusChange(string $entity, $entityId, string $from, string $to, ?string $actorUserId = null, ?string $traceId = null): void {
  $msg = sprintf(
    "[admin_audit] entity=%s entity_id=%s from=%s to=%s actor=%s trace_id=%s",
    $entity,
    is_scalar($entityId) ? $entityId : json_encode($entityId),
    $from,
    $to,
    $actorUserId ?? 'null',
    $traceId ?? 'null'
  );
  error_log($msg);
}
