<?php
/**
 * CouponHub - Store Model
 */

namespace App\Models;

class Store extends Model
{
    protected string $table = 'stores';
    protected array $fillable = [
        'name',
        'slug',
        'description',
        'logo',
        'banner',
        'website_url',
        'affiliate_url',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'is_verified',
        'is_featured',
        'is_active',
        'popularity_score',
        'social_facebook',
        'social_twitter',
        'social_instagram',
    ];
    protected array $casts = [
        'id' => 'int',
        'is_verified' => 'bool',
        'is_featured' => 'bool',
        'is_active' => 'bool',
        'coupon_count' => 'int',
        'deal_count' => 'int',
        'popularity_score' => 'int',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get store by slug with counts
     */
    public function findBySlugWithCounts(string $slug): ?array
    {
        $sql = "SELECT s.*, 
                       (SELECT COUNT(*) FROM coupons c WHERE c.store_id = s.id AND c.is_active = 1 AND c.status = 'approved') as active_coupons,
                       (SELECT COUNT(*) FROM deals d WHERE d.store_id = s.id AND d.is_active = 1 AND d.status = 'approved') as active_deals
                FROM {$this->table} s
                WHERE s.slug = :slug LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get featured stores
     */
    public function getFeatured(int $limit = 12): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE is_active = 1 AND is_featured = 1
                ORDER BY popularity_score DESC, coupon_count DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get verified stores
     */
    public function getVerified(int $limit = 20): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE is_active = 1 AND is_verified = 1
                ORDER BY name ASC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get all active stores paginated
     */
    public function getActiveStores(int $perPage = 24, int $page = 1, ?string $letter = null): array
    {
        $offset = ($page - 1) * $perPage;
        $where = 'WHERE is_active = 1';
        $params = [];

        if ($letter !== null && strlen($letter) === 1 && ctype_alpha($letter)) {
            $where .= ' AND name LIKE :letter';
            $params['letter'] = $letter . '%';
        }

        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} {$where}";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];

        // Get records
        $sql = "SELECT * FROM {$this->table} {$where}
                ORDER BY name ASC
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
     * Search stores
     */
    public function searchStores(string $query, int $limit = 10): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE is_active = 1
                  AND (name LIKE :query OR description LIKE :query)
                ORDER BY popularity_score DESC, name ASC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':query', "%{$query}%", \PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get stores by category
     */
    public function getByCategory(int $categoryId, int $limit = 20): array
    {
        $sql = "SELECT DISTINCT s.*
                FROM {$this->table} s
                INNER JOIN store_category sc ON s.id = sc.store_id
                WHERE s.is_active = 1 AND sc.category_id = :category_id
                ORDER BY s.popularity_score DESC, s.name ASC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'category_id' => $categoryId,
            'limit' => $limit,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Get store categories
     */
    public function getCategories(int $storeId): array
    {
        $sql = "SELECT c.*
                FROM categories c
                INNER JOIN store_category sc ON c.id = sc.category_id
                WHERE sc.store_id = :store_id AND c.is_active = 1
                ORDER BY c.sort_order, c.name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['store_id' => $storeId]);
        return $stmt->fetchAll();
    }

    /**
     * Increment popularity score
     */
    public function incrementPopularity(int $id, int $amount = 1): bool
    {
        return $this->increment($id, 'popularity_score', $amount);
    }
}
