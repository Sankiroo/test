<?php
/**
 * CouponHub - Admin Routes
 */

use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\CouponController as AdminCouponController;
use App\Controllers\Admin\DealController as AdminDealController;
use App\Controllers\Admin\StoreController as AdminStoreController;
use App\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Controllers\Admin\UserController as AdminUserController;
use App\Controllers\Admin\BlogController as AdminBlogController;
use App\Controllers\Admin\PageController as AdminPageController;
use App\Controllers\Admin\SettingController;
use App\Controllers\Admin\NewsletterController;

if (!defined('APP_ROOT')) {
    exit('Direct access not permitted');
}

// Admin prefix - all routes require admin authentication
$adminPrefix = '/admin';

// Admin Dashboard
$router->get($adminPrefix, [DashboardController::class, 'index']);
$router->get($adminPrefix . '/dashboard', [DashboardController::class, 'index']);
$router->get($adminPrefix . '/analytics', [DashboardController::class, 'analytics']);
$router->get($adminPrefix . '/logs', [DashboardController::class, 'logs']);

// Admin Login
$router->get($adminPrefix . '/login', [DashboardController::class, 'showLogin']);
$router->post($adminPrefix . '/login', [DashboardController::class, 'login']);
$router->get($adminPrefix . '/logout', [DashboardController::class, 'logout']);

// Coupons Management
$router->get($adminPrefix . '/coupons', [AdminCouponController::class, 'index']);
$router->get($adminPrefix . '/coupons/create', [AdminCouponController::class, 'create']);
$router->post($adminPrefix . '/coupons/store', [AdminCouponController::class, 'store']);
$router->get($adminPrefix . '/coupons/{id}/edit', [AdminCouponController::class, 'edit']);
$router->post($adminPrefix . '/coupons/{id}/update', [AdminCouponController::class, 'update']);
$router->post($adminPrefix . '/coupons/{id}/delete', [AdminCouponController::class, 'delete']);
$router->post($adminPrefix . '/coupons/{id}/approve', [AdminCouponController::class, 'approve']);
$router->post($adminPrefix . '/coupons/{id}/reject', [AdminCouponController::class, 'reject']);
$router->post($adminPrefix . '/coupons/{id}/verify', [AdminCouponController::class, 'verify']);
$router->post($adminPrefix . '/coupons/bulk-action', [AdminCouponController::class, 'bulkAction']);
$router->get($adminPrefix . '/coupons/pending', [AdminCouponController::class, 'pending']);

// Deals Management
$router->get($adminPrefix . '/deals', [AdminDealController::class, 'index']);
$router->get($adminPrefix . '/deals/create', [AdminDealController::class, 'create']);
$router->post($adminPrefix . '/deals/store', [AdminDealController::class, 'store']);
$router->get($adminPrefix . '/deals/{id}/edit', [AdminDealController::class, 'edit']);
$router->post($adminPrefix . '/deals/{id}/update', [AdminDealController::class, 'update']);
$router->post($adminPrefix . '/deals/{id}/delete', [AdminDealController::class, 'delete']);
$router->post($adminPrefix . '/deals/{id}/approve', [AdminDealController::class, 'approve']);

// Stores Management
$router->get($adminPrefix . '/stores', [AdminStoreController::class, 'index']);
$router->get($adminPrefix . '/stores/create', [AdminStoreController::class, 'create']);
$router->post($adminPrefix . '/stores/store', [AdminStoreController::class, 'store']);
$router->get($adminPrefix . '/stores/{id}/edit', [AdminStoreController::class, 'edit']);
$router->post($adminPrefix . '/stores/{id}/update', [AdminStoreController::class, 'update']);
$router->post($adminPrefix . '/stores/{id}/delete', [AdminStoreController::class, 'delete']);
$router->post($adminPrefix . '/stores/{id}/feature', [AdminStoreController::class, 'toggleFeatured']);
$router->post($adminPrefix . '/stores/{id}/verify', [AdminStoreController::class, 'toggleVerified']);

// Categories Management
$router->get($adminPrefix . '/categories', [AdminCategoryController::class, 'index']);
$router->get($adminPrefix . '/categories/create', [AdminCategoryController::class, 'create']);
$router->post($adminPrefix . '/categories/store', [AdminCategoryController::class, 'store']);
$router->get($adminPrefix . '/categories/{id}/edit', [AdminCategoryController::class, 'edit']);
$router->post($adminPrefix . '/categories/{id}/update', [AdminCategoryController::class, 'update']);
$router->post($adminPrefix . '/categories/{id}/delete', [AdminCategoryController::class, 'delete']);
$router->post($adminPrefix . '/categories/reorder', [AdminCategoryController::class, 'reorder']);

// Users Management
$router->get($adminPrefix . '/users', [AdminUserController::class, 'index']);
$router->get($adminPrefix . '/users/{id}', [AdminUserController::class, 'show']);
$router->get($adminPrefix . '/users/{id}/edit', [AdminUserController::class, 'edit']);
$router->post($adminPrefix . '/users/{id}/update', [AdminUserController::class, 'update']);
$router->post($adminPrefix . '/users/{id}/delete', [AdminUserController::class, 'delete']);
$router->post($adminPrefix . '/users/{id}/ban', [AdminUserController::class, 'ban']);
$router->post($adminPrefix . '/users/{id}/unban', [AdminUserController::class, 'unban']);
$router->get($adminPrefix . '/subscribers', [AdminUserController::class, 'subscribers']);
$router->post($adminPrefix . '/subscribers/export', [AdminUserController::class, 'exportSubscribers']);

// Blog Management
$router->get($adminPrefix . '/blog', [AdminBlogController::class, 'index']);
$router->get($adminPrefix . '/blog/create', [AdminBlogController::class, 'create']);
$router->post($adminPrefix . '/blog/store', [AdminBlogController::class, 'store']);
$router->get($adminPrefix . '/blog/{id}/edit', [AdminBlogController::class, 'edit']);
$router->post($adminPrefix . '/blog/{id}/update', [AdminBlogController::class, 'update']);
$router->post($adminPrefix . '/blog/{id}/delete', [AdminBlogController::class, 'delete']);
$router->post($adminPrefix . '/blog/{id}/publish', [AdminBlogController::class, 'togglePublish']);
$router->post($adminPrefix . '/blog/{id}/feature', [AdminBlogController::class, 'toggleFeatured']);

// Pages Management
$router->get($adminPrefix . '/pages', [AdminPageController::class, 'index']);
$router->get($adminPrefix . '/pages/create', [AdminPageController::class, 'create']);
$router->post($adminPrefix . '/pages/store', [AdminPageController::class, 'store']);
$router->get($adminPrefix . '/pages/{id}/edit', [AdminPageController::class, 'edit']);
$router->post($adminPrefix . '/pages/{id}/update', [AdminPageController::class, 'update']);
$router->post($adminPrefix . '/pages/{id}/delete', [AdminPageController::class, 'delete']);

// Settings
$router->get($adminPrefix . '/settings', [SettingController::class, 'index']);
$router->post($adminPrefix . '/settings/update', [SettingController::class, 'update']);
$router->get($adminPrefix . '/settings/seo', [SettingController::class, 'seo']);
$router->post($adminPrefix . '/settings/seo/update', [SettingController::class, 'updateSeo']);
$router->get($adminPrefix . '/settings/email', [SettingController::class, 'email']);
$router->post($adminPrefix . '/settings/email/update', [SettingController::class, 'updateEmail']);
$router->get($adminPrefix . '/settings/security', [SettingController::class, 'security']);
$router->post($adminPrefix . '/settings/security/update', [SettingController::class, 'updateSecurity']);

// Newsletter
$router->get($adminPrefix . '/newsletter', [NewsletterController::class, 'index']);
$router->post($adminPrefix . '/newsletter/send', [NewsletterController::class, 'send']);
$router->get($adminPrefix . '/newsletter/templates', [NewsletterController::class, 'templates']);

// Reports & Exports
$router->get($adminPrefix . '/reports/clicks', [DashboardController::class, 'clicksReport']);
$router->get($adminPrefix . '/reports/conversions', [DashboardController::class, 'conversionsReport']);
$router->post($adminPrefix . '/export/coupons', [AdminCouponController::class, 'export']);
$router->post($adminPrefix . '/import/coupons', [AdminCouponController::class, 'import']);
