<?php

use App\Http\Controllers\CenterUser\BranchController;
use App\Http\Controllers\CenterUser\CategoryServiceController;
use App\Http\Controllers\CenterUser\PaymentMethodController;
use App\Http\Controllers\CenterUser\WalletController;
use App\Http\Controllers\CenterUser\DeleteController;
use App\Http\Controllers\CenterUser\DiscountController;
use App\Http\Controllers\CenterUser\ExpensesController;
use App\Http\Controllers\CenterUser\SuppliersController;
use App\Http\Controllers\CenterUser\WorkerController;
use App\Http\Controllers\CenterUser\HomeController;
use App\Http\Controllers\CenterUser\LanguageController;
use App\Http\Controllers\CenterUser\LoginController;
use App\Http\Controllers\CenterUser\MembershipController;
use App\Http\Controllers\CenterUser\NotificationController;
use App\Http\Controllers\CenterUser\InboxNotificationController;
use App\Http\Controllers\CenterUser\SupportChatController;
use App\Http\Controllers\CenterUser\SupportTicketController;
use App\Http\Controllers\CenterUser\SupportAlertController;
use App\Http\Controllers\CenterUser\PackageController;
use App\Http\Controllers\CenterUser\BookingController;
use App\Http\Controllers\CenterUser\BookingWithTipsController;
use App\Http\Controllers\CenterUser\BuyProductController;
use App\Http\Controllers\CenterUser\SalesController;
use App\Http\Controllers\CenterUser\ProductController;
use App\Http\Controllers\CenterUser\ServiceController;
use App\Http\Controllers\CenterUser\StocktakeController;
use App\Http\Controllers\CenterUser\StockOrderController;
use App\Http\Controllers\CenterUser\StockIssueController;
use App\Http\Controllers\CenterUser\InventoryMovementController;
use App\Http\Controllers\CenterUser\MainStockController;
use App\Http\Controllers\CenterUser\ShiftController;
use App\Http\Controllers\CenterUser\UserController;
use App\Http\Controllers\CenterUser\VacationController;
use App\Http\Controllers\CenterUser\UserWalletController;
use App\Http\Controllers\CenterUser\CenterUserController;
use App\Http\Controllers\CenterUser\CenterUserRoleController;
use App\Http\Controllers\CenterUser\Report\CommissionReportController;
use App\Http\Controllers\CenterUser\Report\DailyReportController;
use App\Http\Controllers\CenterUser\Report\ExpenseReportController;
use App\Http\Controllers\CenterUser\Report\InventoryReportController;
use App\Http\Controllers\CenterUser\Report\SalesReportController;
use App\Http\Controllers\CenterUser\Report\StaffReportController;
use App\Http\Controllers\CenterUser\Report\TipsReportController;
use App\Http\Controllers\CenterUser\Report\BookingCalendarController;
use App\Http\Controllers\CenterUser\InfoController;
use App\Http\Controllers\CenterUser\PageController;
use App\Http\Controllers\CenterUser\SettingController;
use App\Http\Controllers\CenterUser\WeekDayController;
use App\Http\Controllers\CenterUser\UserPackageController;
use App\Http\Controllers\CenterUser\CenterGlobalCategoryController;
use App\Http\Controllers\CenterUser\PaymentController;
use App\Http\Controllers\CenterUser\CenterController;
use App\Http\Controllers\CenterUser\GetBanksController;
use App\Http\Controllers\CenterUser\InvoiceSettingController;
use App\Http\Controllers\CenterUser\MainSettingsController;
use App\Http\Controllers\CenterUser\TrustedDeviceController;
use App\Http\Controllers\CenterUser\ReportSettingController;
use App\Http\Controllers\CenterUser\Cafe\CafeDashboardController;
use App\Http\Controllers\CenterUser\Cafe\CafeMenuController;
use App\Http\Controllers\CenterUser\Cafe\CafeRecipeController;
use App\Http\Controllers\CenterUser\Cafe\CafePosController;
use App\Http\Controllers\CenterUser\Cafe\CafeOrderController;
use App\Http\Controllers\CenterUser\Cafe\CafeKitchenController;
use App\Http\Controllers\CenterUser\Cafe\CafeWasteController;
use App\Http\Controllers\CenterUser\Cafe\CafeReportController;
use App\Http\Controllers\CenterUser\Cafe\CafeSettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Center User Routes
|--------------------------------------------------------------------------
|
| Here is where you can register center routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "center" middleware group. Now create something great!
|
 */

// Broadcast::routes(); // for /broadcasting/auth

Route::get('login', [LoginController::class, 'index'])->name('login');

Route::post('login', [LoginController::class, 'authenticate'])->name('login');

Route::get('signup', [LoginController::class, 'signup'])->name('signup');

// 2FA Verification routes
Route::get('verify', [LoginController::class, 'showVerifyForm'])->name('verify.show');
Route::post('verify', [LoginController::class, 'verifyCode'])->name('verify');
Route::post('verify/resend', [LoginController::class, 'resendCode'])->name('verify.resend');

Route::group(['middleware' => ['auth_center_user:center_user', 'trusted_device']], function () {
    Route::get('logout', [LoginController::class, 'logout'])->name('logout');
    Route::match(['get', 'post'], 'cp', [HomeController::class, 'cp'])->name('cp');

    Route::group(['prefix' => 'cafe', 'as' => 'cafe.'], function () {
        Route::get('dashboard', [CafeDashboardController::class, 'index'])->middleware('module:cafe_dashboard')->name('dashboard');

        Route::middleware('module:cafe_menu')->group(function () {
            Route::get('menu', [CafeMenuController::class, 'index'])->name('menu');
            Route::post('menu/category', [CafeMenuController::class, 'saveCategory'])->name('menu.category');
            Route::post('menu/item', [CafeMenuController::class, 'saveItem'])->name('menu.item');
            Route::post('menu/variant', [CafeMenuController::class, 'saveVariant'])->name('menu.variant');
            Route::post('menu/modifier-group', [CafeMenuController::class, 'saveModifierGroup'])->name('menu.modifier-group');
            Route::post('menu/modifier', [CafeMenuController::class, 'saveModifier'])->name('menu.modifier');
            Route::post('menu/branch-setting', [CafeMenuController::class, 'saveBranchSetting'])->name('menu.branch-setting');
            Route::post('menu/item/{id}/delete', [CafeMenuController::class, 'destroyItem'])->name('menu.item.delete');
        });

        Route::middleware('module:cafe_recipes')->group(function () {
            Route::get('recipes', [CafeRecipeController::class, 'index'])->name('recipes');
            Route::post('recipes', [CafeRecipeController::class, 'save'])->name('recipes.save');
            Route::post('recipes/modifier-effects', [CafeRecipeController::class, 'saveModifierEffects'])->name('recipes.modifier-effects');
        });

        Route::middleware('module:cafe_pos')->group(function () {
            Route::get('pos', [CafePosController::class, 'index'])->name('pos');
            Route::post('pos/start', [CafePosController::class, 'start'])->name('pos.start');
            Route::post('pos/{id}/line', [CafePosController::class, 'addLine'])->name('pos.line');
            Route::post('pos/{id}/line/{lineId}/delete', [CafePosController::class, 'removeLine'])->name('pos.line.delete');
            Route::post('pos/{id}/pay', [CafePosController::class, 'pay'])->name('pos.pay');
        });

        Route::middleware('module:cafe_orders')->group(function () {
            Route::get('orders', [CafeOrderController::class, 'index'])->name('orders');
            Route::get('orders/{id}', [CafeOrderController::class, 'show'])->name('orders.show');
            Route::post('orders/{id}/cancel', [CafeOrderController::class, 'cancel'])->name('orders.cancel');
            Route::post('orders/{id}/refund', [CafeOrderController::class, 'refund'])->name('orders.refund');
            Route::post('orders/{id}/refund/{refundId}/approve', [CafeOrderController::class, 'approveRefund'])->name('orders.refund.approve');
        });

        Route::middleware('module:cafe_kitchen')->group(function () {
            Route::get('kitchen', [CafeKitchenController::class, 'index'])->name('kitchen');
            Route::post('kitchen/tickets/{id}/start', [CafeKitchenController::class, 'start'])->name('kitchen.start');
            Route::post('kitchen/tickets/{id}/ready', [CafeKitchenController::class, 'ready'])->name('kitchen.ready');
            Route::post('kitchen/orders/{orderId}/complete', [CafeKitchenController::class, 'complete'])->name('kitchen.complete');
            Route::post('kitchen/items/{itemId}/remake', [CafeKitchenController::class, 'remake'])->name('kitchen.remake');
        });

        Route::middleware('module:cafe_waste')->group(function () {
            Route::get('waste', [CafeWasteController::class, 'index'])->name('waste');
            Route::post('waste', [CafeWasteController::class, 'store'])->name('waste.store');
            Route::post('waste/{id}/approve', [CafeWasteController::class, 'approve'])->name('waste.approve');
        });

        Route::get('reports', [CafeReportController::class, 'index'])->middleware('module:cafe_reports')->name('reports');

        Route::middleware('module:cafe_settings')->group(function () {
            Route::get('settings', [CafeSettingsController::class, 'index'])->name('settings');
            Route::post('settings', [CafeSettingsController::class, 'save'])->name('settings.save');
            Route::post('settings/outbox/{id}/retry', [CafeSettingsController::class, 'retryOutbox'])->name('settings.outbox.retry');
        });
    });
    Route::get('cp/stats', [HomeController::class, 'dashboardStats'])->name('cp.stats');
    Route::get('dashboard/details/{type}', [HomeController::class, 'getDetails'])->name('dashboard.details');

    Route::get('swap', [LanguageController::class, 'swap'])->name('swap');

    Route::group(['prefix' => 'subscription', 'as' => 'subscription.'], function () {
        Route::controller(PaymentController::class)->group(function () {
            Route::get('plans', 'plans')->name('plans');
            Route::post('create-session', 'createSession')->name('create-session');
            Route::post('callback', 'callback')->name('callback');
            Route::post('sms/create-session', 'createSmsSession')->name('sms.create-session');
            Route::post('sms/callback', 'smsCallback')->name('sms.callback');
        });
    });

    Route::delete('delete', DeleteController::class)->name('delete');

    Route::group(['prefix' => 'users', 'as' => 'users.'], function () {
        Route::controller(UserController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('show', 'show')->name('show');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'centeruserroles', 'as' => 'centeruserroles.'], function () {
        Route::controller(CenterUserRoleController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'centerusers', 'as' => 'centerusers.'], function () {
        Route::controller(CenterUserController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::post('changeStatusWeb', 'changeStatusWeb')->name('changeStatusWeb');
        });
    });

    Route::group(['prefix' => 'notifications', 'as' => 'notifications.'], function () {
        Route::controller(NotificationController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('show', 'show')->name('show');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
        Route::controller(InboxNotificationController::class)->group(function () {
            Route::get('inbox', 'inbox')->name('inbox');
            Route::post('markSeen', 'markSeen')->name('markSeen');
        });
    });

    Route::group(['prefix' => 'support-chat', 'as' => 'support-chat.'], function () {
        Route::controller(SupportChatController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('settings', 'settings')->name('settings');
            Route::get('messages', 'messages')->name('messages');
            Route::post('send', 'send')->name('send');
            Route::post('typing', 'typing')->name('typing');
            Route::get('unread', 'unread')->name('unread');
            Route::post('branches/{branchId}/toggle', 'toggleBranch')->name('branch.toggle')->whereNumber('branchId');
        });
    });

    Route::get('support-alerts/poll', [SupportAlertController::class, 'poll'])->name('support-alerts.poll');

    Route::group(['prefix' => 'support-tickets', 'as' => 'support-tickets.'], function () {
        Route::controller(SupportTicketController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('store', 'store')->name('store');
            Route::get('{id}', 'show')->name('show')->whereNumber('id');
            Route::post('{id}/reply', 'reply')->name('reply')->whereNumber('id');
        });
    });

    Route::group(['prefix' => 'branches', 'as' => 'branches.'], function () {
        Route::controller(BranchController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'categories', 'as' => 'categories.', 'middleware' => 'module:service_categories'], function () {
        Route::controller(CategoryServiceController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'payment_methods', 'as' => 'payment_methods.'], function () {
        Route::controller(PaymentMethodController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::post('change-status', 'changeStatus')->name('changeStatus');
        });
    });

    Route::group(['prefix' => 'weeksdays', 'as' => 'weeksdays.', 'middleware' => 'module:weekdays'], function () {
        Route::controller(WeekDayController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::post('change-status', 'changeStatus')->name('changeStatus');
        });
    });

    Route::group(['prefix' => 'shifts', 'as' => 'shifts.', 'middleware' => 'module:shifts'], function () {
        Route::controller(ShiftController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'services', 'as' => 'services.', 'middleware' => 'module:services'], function () {
        Route::controller(ServiceController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::get('info', 'info')->name('info');
        });
    });

    Route::group(['prefix' => 'workers', 'as' => 'workers.', 'middleware' => 'module:workers'], function () {
        Route::controller(WorkerController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::get('get-workers-by-service', 'getWorkersByService')->name('get-workers-by-service');
            Route::get('get-workers-by-branch', 'getWorkersByBranch')->name('get-workers-by-branch');
            Route::get('info', 'info')->name('info');
        });
    });

    Route::group(['prefix' => 'vacations', 'as' => 'vacations.', 'middleware' => 'module:workers'], function () {
        Route::controller(VacationController::class)->group(function () {
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'memberships', 'as' => 'memberships.', 'middleware' => 'module:memberships'], function () {
        Route::controller(MembershipController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'discounts', 'as' => 'discounts.'], function () {
        Route::controller(DiscountController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'wallets', 'as' => 'wallets.'], function () {
        Route::controller(WalletController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'users_wallets', 'as' => 'users_wallets.'], function () {
        Route::controller(UserWalletController::class)->group(function () {
            Route::get('showUsers', 'showUsers')->name('showUsers');
            Route::get('sales', 'salesHistory')->name('sales');
            Route::get('print', 'print')->name('print');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'packages', 'as' => 'packages.', 'middleware' => 'module:packages'], function () {
        Route::controller(PackageController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'users_packages', 'as' => 'users_packages.', 'middleware' => 'module:packages'], function () {
        Route::controller(UserPackageController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'products', 'as' => 'products.'], function () {
        Route::controller(ProductController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::post('add-brand', 'addBrand')->name('add-brand');
            Route::post('add-category', 'addCategory')->name('add-category');
            Route::post('add-supplier', 'addSupplier')->name('add-supplier');
        });
    });

    Route::group(['prefix' => 'buyproducts', 'as' => 'buyproducts.'], function () {
        Route::controller(BuyProductController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::get('print', 'print')->name('print');
        });
    });

    Route::group(['prefix' => 'stocktakes', 'as' => 'stocktakes.'], function () {
        Route::controller(StocktakeController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::get('start/{id}', 'start')->name('start');
            Route::get('count/{id}', 'count')->name('count');
            Route::post('update-count/{id}', 'updateCount')->name('update-count');
            Route::get('complete/{id}', 'complete')->name('complete');
            Route::get('details/{id}', 'details')->name('details');
            Route::post('review/{id}', 'review')->name('review');
        });
    });

    Route::group(['prefix' => 'stockorders', 'as' => 'stockorders.'], function () {
        Route::controller(StockOrderController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::get('suppliers', 'suppliers')->name('suppliers');
            Route::get('products', 'products')->name('products');
            Route::get('receive/{id}', 'receive')->name('receive');
            Route::post('receive/{id}', 'receiveStore')->name('receive.store');
            Route::post('reception-receive/{id}', 'receptionReceive')->name('receptionReceive');
            Route::get('show/{id}', 'show')->name('show');
        });
    });

    Route::group(['prefix' => 'stockissues', 'as' => 'stockissues.'], function () {
        Route::controller(StockIssueController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::get('edit/{id}', 'edit')->name('edit');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::get('products', 'products')->name('products');
            Route::post('post/{id}', 'post')->name('post');
            Route::post('reverse/{id}', 'reverse')->name('reverse');
            Route::delete('destroy/{id}', 'destroy')->name('destroy');
            Route::get('show/{id}', 'show')->name('show');
        });
    });

    Route::group(['prefix' => 'mainstocks', 'as' => 'mainstocks.'], function () {
        Route::get('index', [MainStockController::class, 'index'])->name('index');
    });

    Route::group(['prefix' => 'inventorymovements', 'as' => 'inventorymovements.'], function () {
        Route::controller(InventoryMovementController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('snapshot', 'snapshot')->name('snapshot');
            Route::get('export/{format}', 'export')->name('export');
            Route::get('show/{productId}', 'show')->name('show');
        });
    });

    Route::group(['prefix' => 'expenses', 'as' => 'expenses.'], function () {
        Route::controller(ExpensesController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::get('providers', 'providers')->name('providers');
            Route::post('update-provider', 'updateProvider')->name('update.provider');
        });
    });

    Route::group(['prefix' => 'suppliers', 'as' => 'suppliers.'], function () {
        Route::controller(SuppliersController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::post('update-supplier', 'updateSupplier')->name('update.supplier');
        });
    });

    Route::group(['prefix' => 'bookings', 'as' => 'bookings.', 'middleware' => 'module:bookings'], function () {
        Route::controller(BookingController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::get('get-services-by-user', 'getServicesByUser')->name('get-services-by-user');
            Route::get('print', 'print')->name('print');
            Route::post('confirm', 'confirm')->name('confirm');
            Route::post('reject', 'reject')->name('reject');
        });
    });

    Route::group(['prefix' => 'booking_with_tips', 'as' => 'booking_with_tips.', 'middleware' => 'module:bookings'], function () {
        Route::controller(BookingWithTipsController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::get('get-workers', 'getWorkers')->name('get-workers');
            Route::get('print', 'print')->name('print');
        });
    });

    Route::group(['prefix' => 'sales', 'as' => 'sales.'], function () {
        Route::controller(SalesController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::match(['get', 'post'], 'cart', 'cart')->name('cart');
            Route::get('cart/wallets', 'cartWallets')->name('cart.wallets');
            Route::get('cart/packages', 'cartPackages')->middleware('module:packages')->name('cart.packages');
            Route::post('cart/notify-out-of-stock', 'notifyMainBranchOutOfStock')->name('cart.notify-out-of-stock');
            Route::get('search-customers', 'searchCustomers')->name('search-customers');
            Route::get('customer/{id}', 'getCustomer')->name('get-customer');
            Route::post('add-service-to-cart', 'addServiceToCart')->middleware('module:bookings')->name('add-service-to-cart');
            Route::post('add-product-to-cart', 'addProductToCart')->name('add-product-to-cart');
            Route::post('remove-from-cart', 'removeFromCart')->name('remove-from-cart');
            Route::get('payment', 'payment')->name('payment');
            Route::post('process-payment', 'processPayment')->name('process-payment');
            Route::get('tip/{id}', 'tip')->name('tip');
            Route::post('tip/{id}', 'storeTip')->name('tip.store');
            Route::get('show/{id}', 'show')->name('show');
            Route::get('print/{id}', 'print')->name('print');
            Route::post('request-otp', 'requestOtp')->name('request-otp');
            Route::post('verify-otp', 'verifyOtp')->name('verify-otp');
        });
    });

    Route::group(['prefix' => 'pages', 'as' => 'pages.'], function () {
        Route::controller(PageController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'infos', 'as' => 'infos.'], function () {
        Route::controller(InfoController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::post('update-sender-email', 'updateSenderEmail')->name('updateSenderEmail');
        });
    });

  
    Route::group(['prefix' => 'report_settings', 'as' => 'report_settings.'], function () {
        Route::controller(ReportSettingController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'InvoiceSettings', 'as' => 'invoice_settings.'], function () {
        Route::controller(InvoiceSettingController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
            Route::get('cashier-chrome', 'downloadCashierChrome')->name('cashierChrome');
        });
    });

    Route::group(['prefix' => 'mainsettings', 'as' => 'mainsettings.'], function () {
        Route::controller(MainSettingsController::class)->group(function () {
            Route::get('index', 'index')->name('index');
        });
    });

    Route::group(['prefix' => 'trusted-devices', 'as' => 'trusted-devices.'], function () {
        Route::controller(TrustedDeviceController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('resolve-location', 'resolveLocation')->name('resolve-location');
            Route::delete('{id}', 'destroy')->name('destroy');
            Route::post('{id}/block', 'block')->name('block');
            Route::post('{id}/unblock', 'unblock')->name('unblock');
        });
    });

    Route::group(['prefix' => 'settings', 'as' => 'settings.'], function () {
        Route::controller(SettingController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'center', 'as' => 'center.'], function () {
        Route::controller(CenterController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::post('update', 'update')->name('update');
        });
    });

    Route::get('get-banks', [GetBanksController::class, 'index'])->name('get-banks.index');

    Route::group(['prefix' => 'global_categories', 'as' => 'global_categories.'], function () {
        Route::controller(CenterGlobalCategoryController::class)->group(function () {
            Route::get('index', 'index')->name('index');
            Route::post('updateOrCreate', 'updateOrCreate')->name('updateOrCreate');
        });
    });

    Route::group(['prefix' => 'withdrawal_requests', 'as' => 'withdrawal_requests.'], function () {
        Route::controller(\App\Http\Controllers\CenterUser\WithdrawalRequestController::class)->group(function () {
            Route::get('index', 'index')->name('index'); // No specific permission for now or we can use a new one, but let's assume if they can see settings/reports they can see this, or just open for all center_users.
            Route::post('store', 'store')->name('store');
        });
    });

    Route::group(['prefix' => 'reports', 'as' => 'reports.'], function () {
        Route::controller(DailyReportController::class)->group(function () {
            Route::get('daily-report', 'daily_report')->name('daily-report');
        });
        Route::controller(SalesReportController::class)->group(function () {
            Route::get('sales-report', 'sales')->name('sales-report');
        });
        Route::controller(StaffReportController::class)->middleware('module:staff_reports')->group(function () {
            Route::get('staff-report', 'staff')->name('staff-report');
        });
        Route::controller(CommissionReportController::class)->middleware('module:commissions')->group(function () {
            Route::get('commission-report', 'commissions')->name('commission-report');
        });
        Route::controller(TipsReportController::class)->middleware('module:tips')->group(function () {
            Route::get('tips-report', 'tips')->name('tips-report');
            Route::get('get-users-by-branch', 'getUsersByBranch')->name('get-users-by-branch');
        });
        Route::controller(ExpenseReportController::class)->group(function () {
            Route::get('expense-report', 'expense_report')->name('expense-report');
        });
        Route::controller(InventoryReportController::class)->group(function () {
            Route::get('inventory-products-report', 'products_report')->name('inventory-products-report');
            Route::get('stock-orders-report', 'stock_orders_report')->name('stock-orders-report');
            Route::get('branch-stock-report', 'branch_stock_report')->name('branch-stock-report');
            Route::get('stock-distribution-report', 'stock_distribution_report')->name('stock-distribution-report');
        });
        Route::controller(BookingCalendarController::class)->middleware('module:booking_calendar')->group(function () {
            Route::get('bookings-calendar', 'index')->name('bookings-calendar');
            Route::get('bookings-calendar/workers', 'resources')->name('bookings-calendar.workers');
            Route::get('bookings-calendar/events', 'events')->name('bookings-calendar.events');
            Route::get('bookings-calendar/detail/{id}', 'showDetail')->name('bookings-calendar.detail');
            Route::get('bookings-calendar/sale-panel/{saleId}', 'salePanel')->name('bookings-calendar.sale-panel');
            Route::post('bookings-calendar/check-slot', 'checkSlot')->name('bookings-calendar.check-slot');
            Route::post('bookings-calendar/start-sale', 'startSale')->name('bookings-calendar.start-sale');
        });
    });

    
});
