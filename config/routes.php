<?php
declare(strict_types=1);

/*
 * Daftar rute sederhana untuk front controller.
 * Format: controller, method, HTTP method, perlu login?, role minimum.
 *
 * Kebijakan akses:
 * - Publik (guest): home, about, how, services (nomor darurat), login, register.
 * - Semua fitur aplikasi (peta, laporan, dashboard user/admin) wajib login.
 */

return [
    // Halaman publik
    'home' => ['controller' => 'App\\Controllers\\GuestController', 'method' => 'home', 'http' => 'GET', 'auth' => false, 'role' => null],
    'services' => ['controller' => 'App\\Controllers\\GuestController', 'method' => 'services', 'http' => 'GET', 'auth' => false, 'role' => null],
    'how' => ['controller' => 'App\\Controllers\\GuestController', 'method' => 'how', 'http' => 'GET', 'auth' => false, 'role' => null],
    'about' => ['controller' => 'App\\Controllers\\GuestController', 'method' => 'about', 'http' => 'GET', 'auth' => false, 'role' => null],

    // Fitur aplikasi: memerlukan autentikasi
    'map' => ['controller' => 'App\\Controllers\\GuestController', 'method' => 'map', 'http' => 'GET', 'auth' => true, 'role' => null],
    'map/route' => ['controller' => 'App\\Controllers\\GuestController', 'method' => 'mapRoute', 'http' => 'POST', 'auth' => true, 'role' => null],
    'report' => ['controller' => 'App\\Controllers\\GuestController', 'method' => 'report', 'http' => 'GET', 'auth' => true, 'role' => null],
    'report/store' => ['controller' => 'App\\Controllers\\ReportController', 'method' => 'store', 'http' => 'POST', 'auth' => true, 'role' => null],
    'report/track' => ['controller' => 'App\\Controllers\\ReportController', 'method' => 'track', 'http' => 'GET', 'auth' => true, 'role' => null],

    // Autentikasi
    'login' => ['controller' => 'App\\Controllers\\AuthController', 'method' => 'loginForm', 'http' => 'GET', 'auth' => false, 'role' => null],
    'login/store' => ['controller' => 'App\\Controllers\\AuthController', 'method' => 'login', 'http' => 'POST', 'auth' => false, 'role' => null],
    'login/admin' => ['controller' => 'App\\Controllers\\AuthController', 'method' => 'adminLoginForm', 'http' => 'GET', 'auth' => false, 'role' => null],
    'login/admin/store' => ['controller' => 'App\\Controllers\\AuthController', 'method' => 'adminLogin', 'http' => 'POST', 'auth' => false, 'role' => null],
    'register' => ['controller' => 'App\\Controllers\\AuthController', 'method' => 'registerForm', 'http' => 'GET', 'auth' => false, 'role' => null],
    'register/store' => ['controller' => 'App\\Controllers\\AuthController', 'method' => 'register', 'http' => 'POST', 'auth' => false, 'role' => null],
    'logout' => ['controller' => 'App\\Controllers\\AuthController', 'method' => 'logout', 'http' => 'POST', 'auth' => true, 'role' => null],

    // User
    'user/dashboard' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'dashboard', 'http' => 'GET', 'auth' => true, 'role' => 'user'],
    'user/reports' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'reports', 'http' => 'GET', 'auth' => true, 'role' => 'user'],
    'user/contacts' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'contacts', 'http' => 'GET', 'auth' => true, 'role' => 'user'],
    'user/contacts/store' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'contactStore', 'http' => 'POST', 'auth' => true, 'role' => 'user'],
    'user/contacts/delete' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'contactDelete', 'http' => 'POST', 'auth' => true, 'role' => 'user'],
    'user/saved' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'saved', 'http' => 'GET', 'auth' => true, 'role' => 'user'],
    'user/saved/add' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'savedAdd', 'http' => 'POST', 'auth' => true, 'role' => 'user'],
    'user/saved/delete' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'savedDelete', 'http' => 'POST', 'auth' => true, 'role' => 'user'],
    'user/favorites' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'favorites', 'http' => 'GET', 'auth' => true, 'role' => 'user'],
    'user/favorite/toggle' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'favoriteToggle', 'http' => 'POST', 'auth' => true, 'role' => 'user'],
    'user/profile' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'profile', 'http' => 'GET', 'auth' => true, 'role' => 'user'],
    'user/profile/store' => ['controller' => 'App\\Controllers\\UserController', 'method' => 'profileStore', 'http' => 'POST', 'auth' => true, 'role' => 'user'],

    // Admin
    'admin/overview' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'overview', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/incoming' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'incoming', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/queue' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'queue', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/queue/dequeue' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'queueDequeue', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/reports' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'reports', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/report/detail' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'reportDetail', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/report/status' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'reportStatus', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/services' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'services', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/service/store' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'serviceStore', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/service/delete' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'serviceDelete', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/category/store' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'categoryStore', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/category/delete' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'categoryDelete', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/locations' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'locations', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/region/store' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'regionStore', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/region/delete' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'regionDelete', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/location/store' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'locationStore', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/location/delete' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'locationDelete', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/edge/store' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'edgeStore', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/route' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'route', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/users' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'users', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/user/role' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'userRole', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/user/active' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'userActive', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/activity' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'activity', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/undo' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'undo', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
    'admin/settings' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'settings', 'http' => 'GET', 'auth' => true, 'role' => 'admin'],
    'admin/settings/store' => ['controller' => 'App\\Controllers\\AdminController', 'method' => 'settingsStore', 'http' => 'POST', 'auth' => true, 'role' => 'admin'],
];
