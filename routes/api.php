<?php
/**
 * CouponHub - API Routes
 */

use App\Controllers\Api\CouponController as ApiCouponController;
use App\Controllers\Api\StoreController as ApiStoreController;
use App\Controllers\Api\CategoryController as ApiCategoryController;
use App\Controllers\Api\SearchController as ApiSearchController;

if (!defined('APP_ROOT')) {
    exit('Direct access not permitted');
}

$apiPrefix = '/api/v1';

// Public API endpoints
$router->get($apiPrefix . '/coupons', [ApiCouponController::class, 'index']);
$router->get($apiPrefix . '/coupons/{id}', [ApiCouponController::class, 'show']);
$router->get($apiPrefix . '/coupons/featured', [ApiCouponController::class, 'featured']);
$router->get($apiPrefix . '/coupons/verified', [ApiCouponController::class, 'verified']);

$router->get($apiPrefix . '/stores', [ApiStoreController::class, 'index']);
$router->get($apiPrefix . '/stores/{id}', [ApiStoreController::class, 'show']);
$router->get($apiPrefix . '/stores/{id}/coupons', [ApiStoreController::class, 'coupons']);

$router->get($apiPrefix . '/categories', [ApiCategoryController::class, 'index']);
$router->get($apiPrefix . '/categories/{id}', [ApiCategoryController::class, 'show']);

$router->get($apiPrefix . '/search', [ApiSearchController::class, 'search']);
$router->get($apiPrefix . '/suggestions', [ApiSearchController::class, 'suggestions']);

// Click tracking (for affiliate links)
$router->get($apiPrefix . '/track/click/{couponId}', [ApiCouponController::class, 'trackClick']);
$router->post($apiPrefix . '/track/use', [ApiCouponController::class, 'trackUse']);
