<?php
/**
 * CouponHub - User Model
 */

namespace App\Models;

class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'role_id',
        'email',
        'username',
        'password_hash',
        'first_name',
        'last_name',
        'avatar',
        'email_verified_at',
        'is_active',
        'newsletter_subscribed',
    ];
    protected array $hidden = ['password_hash', 'remember_token'];
    protected array $casts = [
        'id' => 'int',
        'role_id' => 'int',
        'is_active' => 'bool',
        'newsletter_subscribed' => 'bool',
        'email_verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?array
    {
        return $this->findBy('email', $email);
    }

    /**
     * Find user by username
     */
    public function findByUsername(string $username): ?array
    {
        return $this->findBy('username', $username);
    }

    /**
     * Get user with role
     */
    public function findWithRole(int $id): ?array
    {
        $sql = "SELECT u.*, r.name as role_name, r.permissions 
                FROM {$this->table} u 
                LEFT JOIN roles r ON u.role_id = r.id 
                WHERE u.{$this->primaryKey} = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(int $userId): bool
    {
        $user = $this->findWithRole($userId);
        return $user && $user['role_name'] === 'admin';
    }

    /**
     * Get user favorites
     */
    public function getFavorites(int $userId): array
    {
        $sql = "SELECT c.id, c.title, c.slug, c.code, c.image, c.is_verified, 
                       s.name as store_name, s.slug as store_slug,
                       f.created_at as favorited_at
                FROM favorites f
                LEFT JOIN coupons c ON f.coupon_id = c.id
                LEFT JOIN stores s ON c.store_id = s.id
                WHERE f.user_id = :user_id AND c.is_active = 1
                ORDER BY f.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Add to favorites
     */
    public function addToFavorite(int $userId, ?int $couponId = null, ?int $dealId = null): bool
    {
        if (!$couponId && !$dealId) {
            return false;
        }

        $couponField = $couponId ? 'coupon_id' : 'NULL';
        $dealField = $dealId ? 'deal_id' : 'NULL';
        $couponValue = $couponId ?? 0;
        $dealValue = $dealId ?? 0;

        $sql = "INSERT INTO favorites (user_id, coupon_id, deal_id) 
                VALUES (:user_id, " . ($couponId ? ':coupon_id' : 'NULL') . ", " . ($dealId ? ':deal_id' : 'NULL') . ")
                ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP";
        
        $stmt = $this->db->prepare($sql);
        $params = ['user_id' => $userId];
        if ($couponId) $params['coupon_id'] = $couponId;
        if ($dealId) $params['deal_id'] = $dealId;
        
        return $stmt->execute($params);
    }

    /**
     * Remove from favorites
     */
    public function removeFromFavorite(int $userId, ?int $couponId = null, ?int $dealId = null): bool
    {
        $conditions = ['user_id' => $userId];
        if ($couponId) {
            $conditions['coupon_id'] = $couponId;
        }
        if ($dealId) {
            $conditions['deal_id'] = $dealId;
        }

        $where = [];
        foreach ($conditions as $key => $value) {
            $where[] = "{$key} = :{$key}";
        }

        $sql = "DELETE FROM favorites WHERE " . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($conditions);
    }

    /**
     * Check if coupon is in favorites
     */
    public function isFavorite(int $userId, ?int $couponId = null, ?int $dealId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM favorites WHERE user_id = :user_id";
        $params = ['user_id' => $userId];

        if ($couponId) {
            $sql .= " AND coupon_id = :coupon_id";
            $params['coupon_id'] = $couponId;
        }
        if ($dealId) {
            $sql .= " AND deal_id = :deal_id";
            $params['deal_id'] = $dealId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Update last login
     */
    public function updateLastLogin(int $id, string $ip): bool
    {
        $sql = "UPDATE {$this->table} 
                SET last_login_at = CURRENT_TIMESTAMP, 
                    last_login_ip = :ip, 
                    failed_login_attempts = 0,
                    locked_until = NULL
                WHERE {$this->primaryKey} = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['ip' => $ip, 'id' => $id]);
    }

    /**
     * Increment failed login attempts
     */
    public function incrementFailedAttempts(int $id): bool
    {
        $sql = "UPDATE {$this->table} 
                SET failed_login_attempts = failed_login_attempts + 1 
                WHERE {$this->primaryKey} = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Lock user account
     */
    public function lockAccount(int $id, int $seconds): bool
    {
        $sql = "UPDATE {$this->table} 
                SET locked_until = DATE_ADD(NOW(), INTERVAL :seconds SECOND)
                WHERE {$this->primaryKey} = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['seconds' => $seconds, 'id' => $id]);
    }

    /**
     * Check if account is locked
     */
    public function isLocked(int $id): bool
    {
        $user = $this->find($id);
        if (!$user || empty($user['locked_until'])) {
            return false;
        }
        return strtotime($user['locked_until']) > time();
    }
}
