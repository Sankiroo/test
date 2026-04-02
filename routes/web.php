<?php
/**
 * CouponHub - Web Routes
 */

use App\Controllers\HomeController;
use App\Controllers\CouponController;
use App\Controllers\StoreController;
use App\Controllers\CategoryController;
use App\Controllers\DealController;
use App\Controllers\AuthController;
use App\Controllers\UserController;
use App\Controllers\BlogController;
use App\Controllers\PageController;
use App\Controllers\SearchController;

if (!defined('APP_ROOT')) {
    exit('Direct access not permitted');
}

// Home
$router->get('/', [HomeController::class, 'index']);

// Authentication
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'forgotPassword']);
$router->get('/reset-password/{token}', [AuthController::class, 'showResetPassword']);
$router->post('/reset-password', [AuthController::class, 'resetPassword']);
$router->get('/verify-email/{token}', [AuthController::class, 'verifyEmail']);

// User Profile
$router->get('/profile', [UserController::class, 'profile']);
$router->get('/profile/edit', [UserController::class, 'editProfile']);
$router->post('/profile/update', [UserController::class, 'updateProfile']);
$router->get('/profile/favorites', [UserController::class, 'favorites']);
$router->post('/profile/password', [UserController::class, 'changePassword']);
$router->post('/favorite/toggle', [UserController::class, 'toggleFavorite']);

// Coupons
$router->get('/coupons', [CouponController::class, 'index']);
$router->get('/coupon/{slug}', [CouponController::class, 'show']);
$router->get('/coupon/{slug}/reveal', [CouponController::class, 'revealCode']);
$router->post('/coupon/{id}/use', [CouponController::class, 'recordUse']);
$router->get('/coupons/store/{storeSlug}', [CouponController::class, 'byStore']);
$router->get('/coupons/category/{categorySlug}', [CouponController::class, 'byCategory']);
$router->get('/coupons/verified', [CouponController::class, 'verified']);
$router->get('/coupons/featured', [CouponController::class, 'featured']);
$router->get('/coupons/expiring-soon', [CouponController::class, 'expiringSoon']);
$router->get('/coupons/popular', [CouponController::class, 'popular']);

// Deals
$router->get('/deals', [DealController::class, 'index']);
$router->get('/deal/{slug}', [DealController::class, 'show']);
$router->get('/deals/store/{storeSlug}', [DealController::class, 'byStore']);
$router->get('/deals/category/{categorySlug}', [DealController::class, 'byCategory']);
$router->get('/deals/featured', [DealController::class, 'featured']);
$router->get('/deals/hot', [DealController::class, 'hot']);

// Stores
$router->get('/stores', [StoreController::class, 'index']);
$router->get('/store/{slug}', [StoreController::class, 'show']);
$router->get('/stores/featured', [StoreController::class, 'featured']);
$router->get('/stores/verified', [StoreController::class, 'verified']);
$router->get('/stores/a-z/{letter?}', [StoreController::class, 'alphabetical']);

// Categories
$router->get('/categories', [CategoryController::class, 'index']);
$router->get('/category/{slug}', [CategoryController::class, 'show']);

// Blog
$router->get('/blog', [BlogController::class, 'index']);
$router->get('/blog/{slug}', [BlogController::class, 'show']);
$router->get('/blog/category/{categorySlug}', [BlogController::class, 'byCategory']);

// Search
$router->get('/search', [SearchController::class, 'index']);
$router->get('/search/suggestions', [SearchController::class, 'suggestions']);

// Static Pages
$router->get('/page/{slug}', [PageController::class, 'show']);
$router->get('/about', [PageController::class, 'about']);
$router->get('/contact', [PageController::class, 'contact']);
$router->post('/contact', [PageController::class, 'submitContact']);
$router->get('/privacy-policy', [PageController::class, 'privacy']);
$router->get('/terms-of-service', [PageController::class, 'terms']);
$router->get('/cookie-policy', [PageController::class, 'cookies']);
$router->get('/faq', [PageController::class, 'faq']);

// Newsletter
$router->post('/newsletter/subscribe', [HomeController::class, 'subscribeNewsletter']);

// Sitemap
$router->get('/sitemap.xml', [HomeController::class, 'sitemap']);
$router->get('/sitemap-coupons.xml', [HomeController::class, 'sitemapCoupons']);
$router->get('/sitemap-stores.xml', [HomeController::class, 'sitemapStores']);
$router->get('/sitemap-blog.xml', [HomeController::class, 'sitemapBlog']);

// Robots.txt
$router->get('/robots.txt', [HomeController::class, 'robots']);
