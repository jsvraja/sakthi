<?php
declare(strict_types=1);

namespace App;

/**
 * One endpoint does both directions:
 *  1. push: the phone's outbox (offline edits) is applied in order, with role checks
 *  2. pull: every row changed since the phone's last sync, for the projects the user belongs to
 * Server time stamps every write, so phone clocks never matter.
 */
final class Sync
{
    public const ROLES = ['owner', 'scheduler', 'production', 'head', 'crew'];
    private const EDITORS = ['owner', 'scheduler', 'production'];
    private const OVERLAP_MS = 10_000;

    private const TABLES = [
        'projects'    => ['cols' => ['title', 'production', 'director', 'producer', 'start_date', 'end_date', 'total_days'], 'write' => ['owner']],
        'members'     => ['cols' => ['name', 'phone', 'department', 'designation', 'character_name', 'role'], 'write' => ['owner', 'scheduler', 'production']],
        'locations'   => ['cols' => ['name', 'address', 'landmark', 'map_url', 'contact_name', 'contact_phone', 'parking', 'hospital', 'permission'], 'write' => ['owner', 'scheduler', 'production']],
        'scenes'      => ['cols' => ['scene_no', 'int_ext', 'day_night', 'description', 'artist_ids'], 'write' => ['owner', 'scheduler']],
        'shoot_days'  => ['cols' => ['day_no', 'date', 'location_id'], 'write' => ['owner', 'scheduler']],
        'call_sheets' => ['cols' => ['shoot_day_id', 'status', 'data', 'change_note'], 'write' => ['owner', 'scheduler']],
        'responses'   => ['cols' => ['call_sheet_id', 'member_id', 'status', 'reason', 'at'], 'write' => []],
    ];

    private static array $roleCache = [];
    private static int $clock = 0;

    public static function roleIn(string $userId, string $projectId): ?string
    {
        $key = $userId . '|' . $projectId;
        if (!array_key_exists($key, self::$roleCache)) {
            $m = Db::one('SELECT role FROM members WHERE user_id = ? AND project_id = ? AND deleted = 0 ORDER BY updated_at DESC LIMIT 1', [$userId, $projectId]);
            self::$roleCache[$key] = $m['role'] ?? null;
        }
        return self::$roleCache[$key];
    }

    private static function tick(): int
    {
        self::$clock = max(self::$clock + 1, now_ms());
        return self::$clock;
    }

    public static function handle(array $user, array $in): array
    {
        $changes = is_array($in['changes'] ?? null) ? array_slice($in['changes'], 0, 500) : [];
        $applied = [];
        $rejected = [];
        $pdo = Db::pdo();
        foreach ($changes as $ch) {
            $table = (string) ($ch['table'] ?? '');
            $row = is_array($ch['row'] ?? null) ? $ch['row'] : [];
            $id = (string) ($row['id'] ?? '');
            try {
                $pdo->beginTransaction();
                self::apply($user, $table, $row);
                $pdo->commit();
                $applied[] = $id;
            } catch (HttpError $e) {
                $pdo->rollBack();
                $current = isset(self::TABLES[$table]) && $id !== '' ? Db::one("SELECT * FROM $table WHERE id = ?", [$id]) : null;
                $rejected[] = ['table' => $table, 'id' => $id, 'error' => $e->getMessage(), 'row' => $current];
            }
        }
        $pull = self::pull($user, (int) ($in['since'] ?? 0));
        return ['applied' => $applied, 'rejected' => $rejected] + $pull;
    }

    private static function apply(array $user, string $table, array $row): void
    {
        if (!isset(self::TABLES[$table])) {
            throw new HttpError('bad_table');
        }
        $id = (string) ($row['id'] ?? '');
        if (!preg_match('/^[0-9a-f-]{36}$/', $id)) {
            throw new HttpError('bad_id');
        }
        $spec = self::TABLES[$table];
        $existing = Db::one("SELECT * FROM $table WHERE id = ?", [$id]);

        // Only whitelisted columns come from the phone
        $clean = ['id' => $id];
        foreach ($spec['cols'] as $c) {
            if (array_key_exists($c, $row)) {
                $v = $row[$c];
                if (is_array($v)) {
                    $v = json_encode($v, JSON_UNESCAPED_UNICODE);
                }
                $clean[$c] = $v === null ? null : (is_bool($v) ? (int) $v : (string) $v);
            }
        }
        if (array_key_exists('deleted', $row)) {
            $clean['deleted'] = $row['deleted'] ? 1 : 0;
        }

        if ($table === 'projects') {
            self::applyProject($user, $clean, $existing);
            return;
        }

        $projectId = $existing['project_id'] ?? (string) ($row['project_id'] ?? '');
        if ($existing && isset($row['project_id']) && $row['project_id'] !== $existing['project_id']) {
            throw new HttpError('project_mismatch');
        }
        $role = self::roleIn($user['id'], $projectId);
        if ($role === null) {
            throw new HttpError('not_member', 403);
        }
        $clean['project_id'] = $projectId;

        if ($table === 'responses') {
            self::applyResponse($user, $role, $clean, $existing);
            return;
        }
        if (!in_array($role, $spec['write'], true)) {
            throw new HttpError('forbidden', 403);
        }
        if (!$existing) {
            foreach ($spec['cols'] as $c) {
                $clean[$c] ??= null;
            }
            $clean['deleted'] ??= 0;
        }

        if ($table === 'members') {
            self::prepareMember($user, $role, $clean, $existing);
        } elseif ($table === 'call_sheets') {
            self::prepareCallSheet($user, $clean, $existing);
        } elseif ($table === 'shoot_days' && isset($clean['location_id']) && $clean['location_id'] !== '') {
            self::assertInProject('locations', $clean['location_id'], $projectId);
        }
        if (in_array($table, ['locations', 'scenes', 'projects'], true) || isset($clean['name'])) {
            // required text columns cannot be blank
            foreach (['name', 'title', 'scene_no'] as $req) {
                if (array_key_exists($req, $clean) && trim((string) $clean[$req]) === '' && !($clean['deleted'] ?? 0)) {
                    throw new HttpError('missing_' . $req);
                }
            }
        }
        $clean['updated_at'] = self::tick();
        Db::upsert($table, $clean);
    }

    private static function applyProject(array $user, array $clean, ?array $existing): void
    {
        $clean['project_id'] = $clean['id'];
        $clean['updated_at'] = self::tick();
        if ($existing) {
            if (self::roleIn($user['id'], $existing['id']) !== 'owner') {
                throw new HttpError('forbidden', 403);
            }
            Db::upsert('projects', $clean);
            return;
        }
        if (trim((string) ($clean['title'] ?? '')) === '') {
            throw new HttpError('missing_title');
        }
        $clean += ['production' => null, 'director' => null, 'producer' => null, 'start_date' => null,
            'end_date' => null, 'total_days' => null, 'deleted' => 0];
        $clean['created_by'] = $user['id'];
        Db::upsert('projects', $clean);
        // The creator becomes the project's owner
        Db::upsert('members', ['id' => uuid(), 'project_id' => $clean['id'], 'user_id' => $user['id'],
            'name' => $user['name'], 'phone' => $user['phone'], 'department' => 'Production',
            'designation' => 'Owner', 'character_name' => null, 'role' => 'owner',
            'updated_at' => self::tick(), 'deleted' => 0]);
        self::$roleCache[$user['id'] . '|' . $clean['id']] = 'owner';
    }

    private static function prepareMember(array $user, string $role, array &$clean, ?array $existing): void
    {
        if (isset($clean['role']) && !in_array($clean['role'], self::ROLES, true)) {
            throw new HttpError('bad_role');
        }
        $newRole = $clean['role'] ?? ($existing['role'] ?? 'crew');
        $clean['role'] = $newRole;
        $oldRole = $existing['role'] ?? null;
        $privileged = ['owner', 'scheduler', 'production'];
        // Only an owner can give or take a leadership role, or touch another owner
        if ($role !== 'owner' && (in_array($newRole, $privileged, true) || in_array($oldRole, $privileged, true))) {
            throw new HttpError('forbidden', 403);
        }
        // Owners cannot lock themselves out
        if ($existing && $existing['user_id'] === $user['id'] && $oldRole === 'owner'
            && ($newRole !== 'owner' || !empty($clean['deleted']))) {
            throw new HttpError('cannot_remove_self');
        }
        if (array_key_exists('phone', $clean)) {
            $clean['phone'] = $clean['phone'] ? normalize_phone($clean['phone']) : null;
            $u = $clean['phone'] ? Db::one('SELECT id FROM users WHERE phone = ?', [$clean['phone']]) : null;
            if (!$existing || $existing['phone'] !== $clean['phone']) {
                $clean['user_id'] = $u['id'] ?? null;
            }
        }
        if (array_key_exists('name', $clean) && trim((string) $clean['name']) === '') {
            throw new HttpError('missing_name');
        }
    }

    private static function prepareCallSheet(array $user, array &$clean, ?array $existing): void
    {
        if ($existing && $existing['status'] === 'published') {
            // A published version never changes; changes go out as the next version
            throw new HttpError('published_locked');
        }
        if (strlen((string) ($clean['data'] ?? '')) > 1_000_000) {
            throw new HttpError('too_large', 413);
        }
        $dayId = $clean['shoot_day_id'] ?? ($existing['shoot_day_id'] ?? null);
        if (!$dayId) {
            throw new HttpError('missing_shoot_day');
        }
        self::assertInProject('shoot_days', $dayId, $clean['project_id']);
        $status = $clean['status'] ?? ($existing['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'published'], true)) {
            throw new HttpError('bad_status');
        }
        $clean['status'] = $status;
        if ($status === 'published') {
            $max = Db::one("SELECT MAX(version) AS v FROM call_sheets WHERE shoot_day_id = ? AND status = 'published'", [$dayId]);
            $clean['version'] = ((int) ($max['v'] ?? 0)) + 1;
            $clean['published_at'] = now_ms();
            $clean['published_by'] = $user['id'];
        }
    }

    private static function applyResponse(array $user, string $role, array $clean, ?array $existing): void
    {
        if ($existing) {
            return; // responses are add-only; a resend is ignored
        }
        if (!in_array($clean['status'] ?? '', ['seen', 'confirmed', 'cant'], true)) {
            throw new HttpError('bad_status');
        }
        $member = self::assertInProject('members', (string) ($clean['member_id'] ?? ''), $clean['project_id']);
        if ($member['user_id'] !== $user['id'] && !in_array($role, self::EDITORS, true)) {
            throw new HttpError('forbidden', 403);
        }
        $sheet = self::assertInProject('call_sheets', (string) ($clean['call_sheet_id'] ?? ''), $clean['project_id']);
        if ($sheet['status'] !== 'published') {
            throw new HttpError('not_published');
        }
        $now = now_ms();
        $at = (int) ($clean['at'] ?? $now);
        $clean['at'] = $at > $now || $at < $now - 30 * 86400000 ? $now : $at;
        $clean['by_user'] = $user['id'];
        $clean['reason'] = isset($clean['reason']) ? mb_substr((string) $clean['reason'], 0, 500) : null;
        $clean['deleted'] = 0;
        $clean['updated_at'] = self::tick();
        Db::upsert('responses', $clean);
    }

    private static function assertInProject(string $table, string $id, string $projectId): array
    {
        $r = Db::one("SELECT * FROM $table WHERE id = ? AND project_id = ?", [$id, $projectId]);
        if (!$r) {
            throw new HttpError('bad_' . rtrim($table, 's') . '_ref');
        }
        return $r;
    }

    private static function pull(array $user, int $since): array
    {
        $now = now_ms();
        $mine = Db::all('SELECT project_id, role FROM members WHERE user_id = ? AND deleted = 0', [$user['id']]);
        $roles = [];
        foreach ($mine as $m) {
            $roles[$m['project_id']] = $m['role'];
        }
        $out = [];
        $from = $since > 0 ? $since - self::OVERLAP_MS : 0;
        $ids = array_keys($roles);
        foreach (array_keys(self::TABLES) as $table) {
            $out[$table] = [];
            if (!$ids) {
                continue;
            }
            $in = implode(',', array_fill(0, count($ids), '?'));
            $rows = Db::all("SELECT * FROM $table WHERE project_id IN ($in) AND updated_at > ?", [...$ids, $from]);
            foreach ($rows as $r) {
                if ($table === 'call_sheets' && $r['status'] === 'draft' && !in_array($roles[$r['project_id']], self::EDITORS, true)) {
                    continue;
                }
                foreach (['deleted', 'version', 'day_no', 'total_days', 'published_at', 'at', 'updated_at'] as $n) {
                    if (array_key_exists($n, $r) && $r[$n] !== null) {
                        $r[$n] = (int) $r[$n];
                    }
                }
                $out[$table][] = $r;
            }
        }
        return ['now' => $now, 'my_projects' => $roles, 'changes' => $out, 'user' => Auth::publicUser($user)];
    }
}
