<?php
/**
 * CouponHub - Home Controller
 */

namespace App\Controllers;

use App\Models\Coupon;
use App\Models\Store;
use App\Models\Category;
use App\Models\Deal;
use App\Models\BlogPost;

class HomeController extends Controller
{
    /**
     * Home page
     */
    public function index(): void
    {
        $couponModel = new Coupon();
        $storeModel = new Store();
        $categoryModel = new Category();
        $dealModel = new Deal();

        $data = [
            'title' => setting('site_name', 'CouponHub') . ' - ' . setting('site_tagline', 'Save Money with Verified Coupons'),
            'meta_description' => setting('meta_description', 'Find verified coupon codes, promo codes, and deals to save money on your favorite stores.'),
            'featured_coupons' => $couponModel->getFeatured(8),
            'verified_coupons' => $couponModel->getVerified(12),
            'expiring_soon' => $couponModel->getExpiringSoon(6),
            'popular_coupons' => $couponModel->getPopular(10),
            'recently_added' => $couponModel->getRecentlyAdded(10),
            'featured_stores' => $storeModel->getFeatured(8),
            'categories' => $categoryModel->getFeatured(10),
            'hot_deals' => $dealModel->getHot(6),
        ];

        $this->view('pages.home', $data);
    }

    /**
     * Subscribe to newsletter
     */
    public function subscribeNewsletter(): void
    {
        if (!$this->validateCsrf()) {
            $this->jsonError('Invalid request', 403);
        }

        $email = filter_var($this->postInput('email'), FILTER_SANITIZE_EMAIL);

        if (!$this->validateEmail($email)) {
            $this->jsonError('Please enter a valid email address');
        }

        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            
            // Check if already subscribed
            $stmt = $db->prepare("SELECT id FROM newsletter_subscribers WHERE email = :email");
            $stmt->execute(['email' => $email]);
            
            if ($stmt->fetch()) {
                $this->jsonError('This email is already subscribed');
            }

            // Insert subscription
            $token = bin2hex(random_bytes(32));
            $stmt = $db->prepare(
                "INSERT INTO newsletter_subscribers (email, confirmation_token, is_confirmed, created_at) 
                 VALUES (:email, :token, 1, NOW())"
            );
            $stmt->execute([
                'email' => $email,
                'token' => $token,
            ]);

            log_activity('newsletter_subscribe', 'newsletter', null, 'info');

            $this->jsonSuccess(null, 'Thank you for subscribing!');
        } catch (\Exception $e) {
            error_log("Newsletter subscription error: " . $e->getMessage());
            $this->jsonError('Subscription failed. Please try again.');
        }
    }

    /**
     * XML Sitemap
     */
    public function sitemap(): void
    {
        header('Content-Type: application/xml');
        
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        
        $baseUrl = rtrim(getenv('APP_URL') ?: '', '/');
        
        // Home
        echo '<url>';
        echo '<loc>' . e($baseUrl) . '</loc>';
        echo '<priority>1.0</priority>';
        echo '<changefreq>daily</changefreq>';
        echo '</url>';
        
        // Static pages
        $pages = ['about', 'contact', 'privacy-policy', 'terms-of-service', 'faq'];
        foreach ($pages as $page) {
            echo '<url>';
            echo '<loc>' . e($baseUrl) . '/' . $page . '</loc>';
            echo '<priority>0.5</priority>';
            echo '<changefreq>monthly</changefreq>';
            echo '</url>';
        }
        
        echo '</urlset>';
    }

    /**
     * Coupons Sitemap
     */
    public function sitemapCoupons(): void
    {
        header('Content-Type: application/xml');
        
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        
        $baseUrl = rtrim(getenv('APP_URL') ?: '', '/');
        
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->query(
                "SELECT slug, updated_at FROM coupons 
                 WHERE is_active = 1 AND status = 'approved'
                 ORDER BY created_at DESC"
            );
            
            while ($row = $stmt->fetch()) {
                echo '<url>';
                echo '<loc>' . e($baseUrl) . '/coupon/' . e($row['slug']) . '</loc>';
                echo '<priority>0.7</priority>';
                echo '<changefreq>weekly</changefreq>';
                echo '<lastmod>' . date('Y-m-d', strtotime($row['updated_at'])) . '</lastmod>';
                echo '</url>';
            }
        } catch (\Exception $e) {
            error_log("Sitemap coupons error: " . $e->getMessage());
        }
        
        echo '</urlset>';
    }

    /**
     * Stores Sitemap
     */
    public function sitemapStores(): void
    {
        header('Content-Type: application/xml');
        
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        
        $baseUrl = rtrim(getenv('APP_URL') ?: '', '/');
        
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->query(
                "SELECT slug, updated_at FROM stores 
                 WHERE is_active = 1 
                 ORDER BY name ASC"
            );
            
            while ($row = $stmt->fetch()) {
                echo '<url>';
                echo '<loc>' . e($baseUrl) . '/store/' . e($row['slug']) . '</loc>';
                echo '<priority>0.6</priority>';
                echo '<changefreq>weekly</changefreq>';
                echo '<lastmod>' . date('Y-m-d', strtotime($row['updated_at'])) . '</lastmod>';
                echo '</url>';
            }
        } catch (\Exception $e) {
            error_log("Sitemap stores error: " . $e->getMessage());
        }
        
        echo '</urlset>';
    }

    /**
     * Blog Sitemap
     */
    public function sitemapBlog(): void
    {
        header('Content-Type: application/xml');
        
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        
        $baseUrl = rtrim(getenv('APP_URL') ?: '', '/');
        
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->query(
                "SELECT slug, updated_at FROM blog_posts 
                 WHERE is_published = 1 
                 ORDER BY published_at DESC"
            );
            
            while ($row = $stmt->fetch()) {
                echo '<url>';
                echo '<loc>' . e($baseUrl) . '/blog/' . e($row['slug']) . '</loc>';
                echo '<priority>0.6</priority>';
                echo '<changefreq>monthly</changefreq>';
                echo '<lastmod>' . date('Y-m-d', strtotime($row['updated_at'])) . '</lastmod>';
                echo '</url>';
            }
        } catch (\Exception $e) {
            error_log("Sitemap blog error: " . $e->getMessage());
        }
        
        echo '</urlset>';
    }

    /**
     * Robots.txt
     */
    public function robots(): void
    {
        header('Content-Type: text/plain');
        
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /profile/\n";
        echo "Disallow: /*?*\n";
        echo "\n";
        echo "Sitemap: " . rtrim(getenv('APP_URL') ?: '', '/') . "/sitemap.xml\n";
    }
}
