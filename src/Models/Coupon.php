<?php
/**
 * CouponHub - Coupon Model
 */

namespace App\Models;

class Coupon extends Model
{
    protected string $table = 'coupons';
    protected array $fillable = [
        'store_id',
        'title',
        'slug',
        'description',
        'code',
        'code_type',
        'discount_type',
        'discount_value',
        'minimum_purchase',
        'maximum_discount',
        'terms_conditions',
        'affiliate_url',
        'direct_link',
        'image',
        'is_verified',
        'is_featured',
        'is_exclusive',
        'is_popular',
        'is_active',
        'status',
        'starts_at',
        'expires_at',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'created_by',
        'approved_by',
    ];
    protected array $casts = [
        'id' => 'int',
        'store_id' => 'int',
        'discount_value' => 'float',
        'minimum_purchase' => 'float',
        'maximum_discount' => 'float',
        'is_verified' => 'bool',
        'is_featured' => 'bool',
        'is_exclusive' => 'bool',
        'is_popular' => 'bool',
        'is_active' => 'bool',
        'view_count' => 'int',
        'click_count' => 'int',
        'use_count' => 'int',
        'success_rate' => 'float',
        'schema_markup' => 'json',
        'verified_at' => 'datetime',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get coupon with store info
     */
    public function findWithStore(int $id): ?array
    {
        $sql = "SELECT c.*, s.name as store_name, s.slug as store_slug, s.logo as store_logo,
                       s.website_url, s.affiliate_url as store_affiliate_url
                FROM {$this->table} c
                LEFT JOIN stores s ON c.store_id = s.id
                WHERE c.{$this->primaryKey} = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get coupon with store by slug
     */
    public function findBySlugWithStore(string $slug): ?array
    {
        $sql = "SELECT c.*, s.name as store_name, s.slug as store_slug, s.logo as store_logo,
                       s.website_url, s.affiliate_url as store_affiliate_url,
                       s.is_verified as store_verified
                FROM {$this->table} c
                LEFT JOIN stores s ON c.store_id = s.id
                WHERE c.slug = :slug LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get active coupons with pagination
     */
    public function getActiveCoupons(int $perPage = 20, int $page = 1, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;
        $conditions = ['c.is_active' => 1, 'c.status' => 'approved'];
        
        // Add expiration filter
        $conditions[] = "(c.expires_at IS NULL OR c.expires_at > NOW())";
        
        $where = [];
        $params = [];
        
        foreach ($conditions as $key => $value) {
            if (is_numeric($key)) {
                $where[] = $value;
            } else {
                $where[] = "{$key} = :{$key}";
                $params[$key] = $value;
            }
        }
        
        // Apply filters
        if (!empty($filters['store_id'])) {
            $where[] = "c.store_id = :store_id";
            $params['store_id'] = $filters['store_id'];
        }
        
        if (!empty($filters['category_id'])) {
            $where[] = "cc.category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }
        
        if (!empty($filters['verified'])) {
            $where[] = "c.is_verified = 1";
        }
        
        if (!empty($filters['featured'])) {
            $where[] = "c.is_featured = 1";
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $joinCategory = !empty($filters['category_id']) ? 'LEFT JOIN coupon_category cc ON c.id = cc.coupon_id' : '';
        
        // Get total count
        $countSql = "SELECT COUNT(DISTINCT c.id) as total FROM {$this->table} c {$joinCategory} {$whereClause}";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];
        
        // Get records
        $sql = "SELECT DISTINCT c.*, s.name as store_name, s.slug as store_slug, s.logo as store_logo
                FROM {$this->table} c
                LEFT JOIN stores s ON c.store_id = s.id
                {$joinCategory}
                {$whereClause}
                ORDER BY c.is_featured DESC, c.is_verified DESC, c.popularity_score DESC, c.created_at DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        
        $stmt->execute();
        $records = $stmt->fetchAll();
        
        return [
            'data' => $records,
            'total' => (int) $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Get featured coupons
     */
    public function getFeatured(int $limit = 10): array
    {
        $sql = "SELECT c.*, s.name as store_name, s.slug as store_slug
                FROM {$this->table} c
                LEFT JOIN stores s ON c.store_id = s.id
                WHERE c.is_active = 1 
                  AND c.status = 'approved'
                  AND c.is_featured = 1
                  AND (c.expires_at IS NULL OR c.expires_at > NOW())
                ORDER BY c.popularity_score DESC, c.created_at DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get verified coupons
     */
    public function getVerified(int $limit = 20): array
    {
        $sql = "SELECT c.*, s.name as store_name, s.slug as store_slug
                FROM {$this->table} c
                LEFT JOIN stores s ON c.store_id = s.id
                WHERE c.is_active = 1 
                  AND c.status = 'approved'
                  AND c.is_verified = 1
                  AND (c.expires_at IS NULL OR c.expires_at > NOW())
                ORDER BY c.verified_at DESC, c.created_at DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get expiring soon coupons
     */
    public function getExpiringSoon(int $limit = 10, int $days = 7): array
    {
        $sql = "SELECT c.*, s.name as store_name, s.slug as store_slug
                FROM {$this->table} c
                LEFT JOIN stores s ON c.store_id = s.id
                WHERE c.is_active = 1 
                  AND c.status = 'approved'
                  AND c.expires_at IS NOT NULL
                  AND c.expires_at > NOW()
                  AND c.expires_at <= DATE_ADD(NOW(), INTERVAL :days DAY)
                ORDER BY c.expires_at ASC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':days', $days, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get popular coupons
     */
    public function getPopular(int $limit = 20): array
    {
        $sql = "SELECT c.*, s.name as store_name, s.slug as store_slug
                FROM {$this->table} c
                LEFT JOIN stores s ON c.store_id = s.id
                WHERE c.is_active = 1 
                  AND c.status = 'approved'
                  AND (c.expires_at IS NULL OR c.expires_at > NOW())
                ORDER BY c.popularity_score DESC, c.click_count DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get recently added coupons
     */
    public function getRecentlyAdded(int $limit = 20): array
    {
        $sql = "SELECT c.*, s.name as store_name, s.slug as store_slug
                FROM {$this->table} c
                LEFT JOIN stores s ON c.store_id = s.id
                WHERE c.is_active = 1 
                  AND c.status = 'approved'
                  AND (c.expires_at IS NULL OR c.expires_at > NOW())
                ORDER BY c.created_at DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get related coupons
     */
    public function getRelated(int $couponId, int $storeId, int $limit = 6): array
    {
        $sql = "SELECT c.*, s.name as store_name, s.slug as store_slug
                FROM {$this->table} c
                LEFT JOIN stores s ON c.store_id = s.id
                WHERE c.id != :id
                  AND (c.store_id = :store_id OR EXISTS (
                      SELECT 1 FROM coupon_category cc1 
                      INNER JOIN coupon_category cc2 ON cc1.category_id = cc2.category_id
                      WHERE cc1.coupon_id = c.id AND cc2.coupon_id = :id
                  ))
                  AND c.is_active = 1
                  AND c.status = 'approved'
                  AND (c.expires_at IS NULL OR c.expires_at > NOW())
                ORDER BY c.is_featured DESC, c.popularity_score DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id' => $couponId,
            'store_id' => $storeId,
            'limit' => $limit,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Get coupons by store
     */
    public function getByStore(int $storeId, int $limit = 20): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE store_id = :store_id
                  AND is_active = 1
                  AND status = 'approved'
                  AND (expires_at IS NULL OR expires_at > NOW())
                ORDER BY is_featured DESC, is_verified DESC, popularity_score DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'store_id' => $storeId,
            'limit' => $limit,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Increment view count
     */
    public function incrementViews(int $id): bool
    {
        return $this->increment($id, 'view_count');
    }

    /**
     * Increment click count
     */
    public function incrementClicks(int $id): bool
    {
        return $this->increment($id, 'click_count');
    }

    /**
     * Increment use count
     */
    public function incrementUses(int $id): bool
    {
        return $this->increment($id, 'use_count');
    }

    /**
     * Record usage and update success rate
     */
    public function recordUsage(int $id, bool $success, ?float $savings = null): bool
    {
        $this->db->beginTransaction();
        try {
            $this->incrementUses($id);
            
            if ($success) {
                $sql = "UPDATE {$this->table} 
                        SET success_rate = ((success_rate * use_count) + 100) / (use_count + 1),
                            popularity_score = popularity_score + 5
                        WHERE {$this->primaryKey} = :id";
            } else {
                $sql = "UPDATE {$this->table} 
                        SET success_rate = (success_rate * use_count) / (use_count + 1)
                        WHERE {$this->primaryKey} = :id";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['id' => $id]);
            
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Record usage error: " . $e->getMessage());
            return false;
        }
    }
}
