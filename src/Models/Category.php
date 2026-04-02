<?php
/**
 * CouponHub - Category Model
 */

namespace App\Models;

class Category extends Model
{
    protected string $table = 'categories';
    protected array $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'icon',
        'image',
        'sort_order',
        'is_active',
        'featured',
        'coupon_count',
    ];
    protected array $casts = [
        'id' => 'int',
        'parent_id' => 'int',
        'sort_order' => 'int',
        'is_active' => 'bool',
        'featured' => 'bool',
        'coupon_count' => 'int',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get all active categories with hierarchy
     */
    public function getActiveCategories(?int $parentId = null): array
    {
        $where = 'WHERE is_active = 1';
        $params = [];

        if ($parentId !== null) {
            if ($parentId === -1) {
                $where .= ' AND parent_id IS NULL';
            } else {
                $where .= ' AND parent_id = :parent_id';
                $params['parent_id'] = $parentId;
            }
        }

        $sql = "SELECT * FROM {$this->table} {$where}
                ORDER BY sort_order ASC, name ASC";
        $stmt = $this->db->prepare($sql);
        
        if (!empty($params)) {
            $stmt->execute($params);
        } else {
            $stmt->execute();
        }
        
        return $stmt->fetchAll();
    }

    /**
     * Get featured categories
     */
    public function getFeatured(int $limit = 10): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE is_active = 1 AND featured = 1
                ORDER BY sort_order ASC, coupon_count DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get category by slug with coupon count
     */
    public function findBySlugWithCount(string $slug): ?array
    {
        $sql = "SELECT c.*, 
                       (SELECT COUNT(*) FROM coupons cat 
                        INNER JOIN coupon_category cc ON cat.id = cc.coupon_id 
                        WHERE cc.category_id = c.id AND cat.is_active = 1 AND cat.status = 'approved') as active_coupons
                FROM {$this->table} c
                WHERE c.slug = :slug LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get category tree
     */
    public function getCategoryTree(): array
    {
        $categories = $this->getActiveCategories();
        return $this->buildTree($categories);
    }

    /**
     * Build category tree from flat list
     */
    private function buildTree(array $categories, int $parentId = 0): array
    {
        $tree = [];
        foreach ($categories as $category) {
            if ((int)$category['parent_id'] === $parentId) {
                $children = $this->buildTree($categories, (int)$category['id']);
                if (!empty($children)) {
                    $category['children'] = $children;
                }
                $tree[] = $category;
            }
        }
        return $tree;
    }

    /**
     * Get parent categories chain
     */
    public function getParentChain(int $categoryId): array
    {
        $chain = [];
        $current = $this->find($categoryId);

        while ($current && $current['parent_id'] !== null) {
            array_unshift($chain, $current);
            $current = $this->find((int)$current['parent_id']);
        }

        return $chain;
    }

    /**
     * Get child categories
     */
    public function getChildren(int $parentId): array
    {
        return $this->getActiveCategories($parentId);
    }

    /**
     * Get all descendant IDs
     */
    public function getDescendantIds(int $categoryId): array
    {
        $ids = [];
        $children = $this->getChildren($categoryId);

        foreach ($children as $child) {
            $ids[] = (int)$child['id'];
            $ids = array_merge($ids, $this->getDescendantIds((int)$child['id']));
        }

        return $ids;
    }

    /**
     * Update coupon count for category
     */
    public function updateCouponCount(int $categoryId): bool
    {
        $sql = "UPDATE {$this->table} 
                SET coupon_count = (
                    SELECT COUNT(DISTINCT cc.coupon_id) 
                    FROM coupon_category cc
                    INNER JOIN coupons c ON cc.coupon_id = c.id
                    WHERE cc.category_id = :id AND c.is_active = 1 AND c.status = 'approved'
                )
                WHERE {$this->primaryKey} = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $categoryId]);
    }

    /**
     * Get popular categories
     */
    public function getPopular(int $limit = 10): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE is_active = 1
                ORDER BY coupon_count DESC, name ASC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
