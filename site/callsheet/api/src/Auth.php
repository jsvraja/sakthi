<?php
declare(strict_types=1);

namespace App;

final class Auth
{
    private const MAX_FAILS = 5;
    private const LOCK_MS = 15 * 60 * 1000;

    /**
     * Phone + 4-6 digit PIN. First login for a phone sets the PIN (needs a name).
     * A PIN cleared by a project owner is set again the same way.
     */
    public static function login(array $in): array
    {
        $phone = normalize_phone($in['phone'] ?? '');
        $pin = (string) ($in['pin'] ?? '');
        $name = trim((string) ($in['name'] ?? ''));
        if (strlen($phone) !== 10) {
            throw new HttpError('invalid_phone');
        }
        if (!preg_match('/^\d{4,6}$/', $pin)) {
            throw new HttpError('invalid_pin');
        }
        $now = now_ms();
        $user = Db::one('SELECT * FROM users WHERE phone = ?', [$phone]);

        if ($user && $user['pin_hash']) {
            if ((int) $user['locked_until'] > $now) {
                throw new HttpError('locked', 429);
            }
            if (!password_verify($pin, $user['pin_hash'])) {
                $fails = (int) $user['failed_count'] + 1;
                $lock = $fails >= self::MAX_FAILS ? $now + self::LOCK_MS : 0;
                Db::exec('UPDATE users SET failed_count = ?, locked_until = ? WHERE id = ?',
                    [$lock ? 0 : $fails, $lock, $user['id']]);
                throw new HttpError('wrong_pin', 401);
            }
            Db::exec('UPDATE users SET failed_count = 0, locked_until = 0 WHERE id = ?', [$user['id']]);
        } elseif ($user) {
            // PIN was reset by an owner: this login sets the new PIN
            Db::exec('UPDATE users SET pin_hash = ?, failed_count = 0, locked_until = 0, updated_at = ? WHERE id = ?',
                [password_hash($pin, PASSWORD_DEFAULT), $now, $user['id']]);
        } else {
            if ($name === '') {
                // Use the name an owner already typed for this phone, if any
                $m = Db::one('SELECT name FROM members WHERE phone = ? AND deleted = 0 LIMIT 1', [$phone]);
                if (!$m) {
                    throw new HttpError('name_required');
                }
                $name = $m['name'];
            }
            $user = ['id' => uuid(), 'phone' => $phone, 'name' => mb_substr($name, 0, 120),
                'pin_hash' => password_hash($pin, PASSWORD_DEFAULT), 'failed_count' => 0,
                'locked_until' => 0, 'created_at' => $now, 'updated_at' => $now];
            Db::upsert('users', $user);
        }
        $user = Db::one('SELECT * FROM users WHERE phone = ?', [$phone]);
        self::linkMembers($user);
        return ['token' => self::issue($user['id']), 'user' => self::publicUser($user)];
    }

    /** Attach crew entries that owners added with this phone number to the account. */
    public static function linkMembers(array $user): void
    {
        Db::exec('UPDATE members SET user_id = ?, updated_at = ? WHERE phone = ? AND user_id IS NULL',
            [$user['id'], now_ms(), $user['phone']]);
    }

    public static function issue(string $userId): string
    {
        $days = (int) (config()['token_days'] ?? 90);
        $payload = self::b64(json_encode(['u' => $userId, 'exp' => time() + $days * 86400]));
        return $payload . '.' . self::b64(hash_hmac('sha256', $payload, config()['secret'], true));
    }

    public static function requireUser(): array
    {
        $h = Http::header('Authorization') ?? '';
        if (!preg_match('/^Bearer\s+(\S+)$/', $h, $m)) {
            throw new HttpError('unauthorized', 401);
        }
        [$payload, $sig] = array_pad(explode('.', $m[1], 2), 2, '');
        $expected = self::b64(hash_hmac('sha256', $payload, config()['secret'], true));
        if (!hash_equals($expected, $sig)) {
            throw new HttpError('unauthorized', 401);
        }
        $data = json_decode(self::unb64($payload), true);
        if (!is_array($data) || ($data['exp'] ?? 0) < time()) {
            throw new HttpError('token_expired', 401);
        }
        $user = Db::one('SELECT * FROM users WHERE id = ?', [$data['u'] ?? '']);
        if (!$user || !$user['pin_hash']) {
            throw new HttpError('unauthorized', 401);
        }
        return $user;
    }

    public static function publicUser(array $u): array
    {
        return ['id' => $u['id'], 'phone' => $u['phone'], 'name' => $u['name']];
    }

    public static function updateMe(array $user, array $in): array
    {
        $name = trim((string) ($in['name'] ?? ''));
        if ($name !== '') {
            Db::exec('UPDATE users SET name = ?, updated_at = ? WHERE id = ?', [mb_substr($name, 0, 120), now_ms(), $user['id']]);
        }
        if (isset($in['new_pin'])) {
            if (!password_verify((string) ($in['pin'] ?? ''), $user['pin_hash'])) {
                throw new HttpError('wrong_pin', 401);
            }
            if (!preg_match('/^\d{4,6}$/', (string) $in['new_pin'])) {
                throw new HttpError('invalid_pin');
            }
            Db::exec('UPDATE users SET pin_hash = ? WHERE id = ?', [password_hash((string) $in['new_pin'], PASSWORD_DEFAULT), $user['id']]);
        }
        return self::publicUser(Db::one('SELECT * FROM users WHERE id = ?', [$user['id']]));
    }

    /** Project owner clears a crew member's PIN so they can set a new one on next login. */
    public static function resetMemberPin(array $user, string $memberId): array
    {
        $m = Db::one('SELECT * FROM members WHERE id = ? AND deleted = 0', [$memberId]);
        if (!$m || !$m['user_id']) {
            throw new HttpError('not_found', 404);
        }
        if (Sync::roleIn($user['id'], $m['project_id']) !== 'owner') {
            throw new HttpError('forbidden', 403);
        }
        Db::exec('UPDATE users SET pin_hash = NULL, failed_count = 0, locked_until = 0 WHERE id = ?', [$m['user_id']]);
        return ['ok' => true];
    }

    private static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    private static function unb64(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/'));
    }
}
