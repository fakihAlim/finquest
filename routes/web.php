<?php

use App\Domain\Family\Support\FamilyContext;
use App\Http\Controllers\Admin\AiAdminController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EconomyAdminController;
use App\Http\Controllers\Admin\GamificationAdminController;
use App\Http\Controllers\Admin\LearningAdminController;
use App\Http\Controllers\Admin\UserFamilyController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredParentController;
use App\Http\Controllers\Child\DepositController;
use App\Http\Controllers\Child\FinancialReportController;
use App\Http\Controllers\Child\FinBankController;
use App\Http\Controllers\Child\GamificationController;
use App\Http\Controllers\Child\LearningController;
use App\Http\Controllers\Child\NotificationController;
use App\Http\Controllers\Child\PlayerSpaceController;
use App\Http\Controllers\Child\SavingsController;
use App\Http\Controllers\Child\ShopController;
use App\Http\Controllers\Child\TransactionController;
use App\Http\Controllers\Child\WalletController;
use App\Http\Controllers\Child\WorldMapController;
use App\Http\Controllers\Child\XpVoucherController;
use App\Http\Controllers\Parent\AllowanceController;
use App\Http\Controllers\Parent\DashboardController as ParentDashboardController;
use App\Http\Controllers\Parent\FamilyController;
use App\Http\Controllers\Parent\FamilyInsightsController;
use App\Http\Controllers\Parent\FamilyRewardController;
use App\Http\Controllers\Parent\LearningController as ParentLearningController;
use App\Http\Controllers\Parent\NotificationController as ParentNotificationController;
use App\Http\Controllers\Parent\PlayerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request, FamilyContext $familyContext) {
    $user = $request->user();

    if ($user !== null) {
        if ($user->isPlatformAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        if ($familyContext->isChild($user)) {
            return redirect()->route('play.world');
        }
        if ($familyContext->activeFamily($user) === null) {
            return redirect()->route('parent.onboarding.family');
        }

        return redirect()->route('parent.dashboard');
    }

    return Inertia::render('Welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredParentController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredParentController::class, 'store'])->middleware('throttle:login');

    Route::get('/login', [AuthenticatedSessionController::class, 'createParent'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'storeParent'])->middleware('throttle:login');

    Route::get('/child/login', [AuthenticatedSessionController::class, 'createChild'])->name('child.login');
    Route::post('/child/login', [AuthenticatedSessionController::class, 'storeChild'])->middleware('throttle:login');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:login');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'role:parent'])->prefix('parent')->name('parent.')->group(function (): void {
    Route::get('/onboarding/family', [FamilyController::class, 'onboarding'])->name('onboarding.family');
    Route::post('/families', [FamilyController::class, 'store'])->name('families.store');
    Route::post('/families/join', [FamilyController::class, 'join'])->middleware('throttle:login')->name('families.join');

    Route::get('/dashboard', ParentDashboardController::class)->name('dashboard');
    Route::get('/family', [FamilyController::class, 'edit'])->name('family.edit');
    Route::patch('/family', [FamilyController::class, 'update'])->name('family.update');

    Route::get('/players', [PlayerController::class, 'index'])->name('players.index');
    Route::post('/players', [PlayerController::class, 'store'])->name('players.store');
    Route::get('/players/{player}', [PlayerController::class, 'show'])->name('players.show');
    Route::patch('/players/{player}', [PlayerController::class, 'update'])->name('players.update');

    Route::get('/allowances', [AllowanceController::class, 'index'])->name('allowances.index');
    Route::post('/players/{player}/allowance', [AllowanceController::class, 'grantManual'])->name('players.allowance.store');
    Route::post('/allowance-schedules', [AllowanceController::class, 'storeSchedule'])->name('allowance-schedules.store');
    Route::patch('/allowance-schedules/{schedule}', [AllowanceController::class, 'updateSchedule'])->name('allowance-schedules.update');
    Route::post('/transactions/{transaction}/reverse', [AllowanceController::class, 'reverse'])->name('transactions.reverse');

    Route::get('/settings/economy', [FamilyInsightsController::class, 'editEconomy'])->name('economy.edit');
    Route::patch('/settings/economy', [FamilyInsightsController::class, 'updateEconomy'])->name('economy.update');
    Route::post('/settings/economy/products', [FamilyInsightsController::class, 'storeFamilyDepositProduct'])->name('economy.products.store');
    Route::patch('/settings/economy/products/{product}', [FamilyInsightsController::class, 'updateFamilyDepositProduct'])->name('economy.products.update');
    Route::get('/reports', [FamilyInsightsController::class, 'reports'])->name('reports.index');

    Route::get('/notifications', [ParentNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [ParentNotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [ParentNotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/rewards', [FamilyRewardController::class, 'index'])->name('rewards.index');
    Route::post('/rewards', [FamilyRewardController::class, 'store'])->name('rewards.store');
    Route::post('/rewards/{reward}/fulfill', [FamilyRewardController::class, 'fulfill'])->name('rewards.fulfill');

    Route::get('/learning', [ParentLearningController::class, 'index'])->name('learning.index');
    Route::get('/learning/csv-template', [ParentLearningController::class, 'downloadCsvTemplate'])->name('learning.csv-template');
    Route::post('/learning/import-csv', [ParentLearningController::class, 'importCsv'])->name('learning.import-csv');
    Route::post('/learning/modules', [ParentLearningController::class, 'storeModule'])->name('learning.modules.store');
    Route::post('/learning/modules/{module}/share-public', [ParentLearningController::class, 'sharePublic'])->name('learning.modules.share-public');
    Route::delete('/learning/modules/{module}', [ParentLearningController::class, 'destroyModule'])->name('learning.modules.destroy');
    Route::post('/learning/lessons', [ParentLearningController::class, 'storeLesson'])->name('learning.lessons.store');
    Route::patch('/learning/lessons/{lesson}/toggle', [ParentLearningController::class, 'toggleLessonPublish'])->name('learning.lessons.toggle');
    Route::post('/learning/quizzes', [ParentLearningController::class, 'storeQuiz'])->name('learning.quizzes.store');
    Route::post('/learning/questions', [ParentLearningController::class, 'storeQuestion'])->name('learning.questions.store');
});

Route::middleware(['auth', 'role:child'])->prefix('play')->name('play.')->group(function (): void {
    Route::get('/world', WorldMapController::class)->name('world');
    Route::get('/home', [PlayerSpaceController::class, 'home'])->name('home');
    Route::get('/profile', [PlayerSpaceController::class, 'editProfile'])->name('profile.edit');
    Route::patch('/profile', [PlayerSpaceController::class, 'updateProfile'])->name('profile.update');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/finbank', [FinBankController::class, 'overview'])->name('finbank.overview');
    Route::get('/finbank/wallet', [WalletController::class, 'show'])->name('finbank.wallet');
    Route::post('/finbank/wallet/expenses', [WalletController::class, 'storeExpense'])->name('finbank.wallet.expenses.store');
    Route::get('/finbank/savings', [SavingsController::class, 'show'])->name('finbank.savings');
    Route::post('/finbank/savings/deposit', [SavingsController::class, 'deposit'])->name('finbank.savings.deposit');
    Route::post('/finbank/savings/withdraw', [SavingsController::class, 'withdraw'])->name('finbank.savings.withdraw');
    Route::post('/finbank/savings/goals', [SavingsController::class, 'storeGoal'])->name('finbank.savings.goals.store');
    Route::post('/finbank/savings/goals/{goal}/complete', [SavingsController::class, 'completeGoal'])->name('finbank.savings.goals.complete');
    Route::delete('/finbank/savings/goals/{goal}', [SavingsController::class, 'deleteGoal'])->name('finbank.savings.goals.destroy');
    Route::get('/finbank/deposits', [DepositController::class, 'index'])->name('finbank.deposits');
    Route::post('/finbank/deposits', [DepositController::class, 'store'])->name('finbank.deposits.store');
    Route::post('/finbank/deposits/{deposit}/withdraw', [DepositController::class, 'earlyWithdraw'])->name('finbank.deposits.withdraw');
    Route::get('/finbank/transactions', [TransactionController::class, 'index'])->name('finbank.transactions');
    Route::get('/finbank/report', [FinancialReportController::class, 'show'])->name('finbank.report');

    Route::get('/learning', [LearningController::class, 'index'])->name('learning.index');
    Route::get('/learning/modules/{module:slug}', [LearningController::class, 'showModule'])->name('learning.modules.show');
    Route::get('/learning/lessons/{lesson}', [LearningController::class, 'showLesson'])->name('learning.lessons.show');
    Route::post('/learning/lessons/{lesson}/complete', [LearningController::class, 'completeLesson'])->name('learning.lessons.complete');
    Route::get('/learning/quizzes/{quiz}', [LearningController::class, 'showQuiz'])->name('learning.quizzes.show');
    Route::post('/learning/quizzes/{quiz}/submit', [LearningController::class, 'submitQuiz'])->name('learning.quizzes.submit');
    Route::get('/learning/attempts/{attempt}', [LearningController::class, 'showAttempt'])->name('learning.attempts.show');

    Route::get('/quests', [GamificationController::class, 'quests'])->name('quests.index');
    Route::post('/quests/{playerQuest}/claim', [GamificationController::class, 'claimQuest'])->name('quests.claim');
    Route::get('/achievements', [GamificationController::class, 'achievements'])->name('achievements.index');
    Route::get('/leaderboard', [GamificationController::class, 'leaderboard'])->name('leaderboard.index');
    Route::get('/vouchers', [XpVoucherController::class, 'index'])->name('vouchers.index');
    Route::post('/vouchers/redeem', [XpVoucherController::class, 'redeem'])->name('vouchers.redeem');
    Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
    Route::post('/shop/purchase', [ShopController::class, 'purchase'])->name('shop.purchase');
    Route::post('/shop/equip', [ShopController::class, 'equip'])->name('shop.equip');
    Route::post('/daily-challenge', [PlayerSpaceController::class, 'answerDailyChallenge'])->name('daily-challenge.answer');
    Route::post('/rewards/{reward}/request', [PlayerSpaceController::class, 'requestReward'])->name('rewards.request');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

    Route::get('/users', [UserFamilyController::class, 'users'])->name('users.index');
    Route::patch('/users/{user}', [UserFamilyController::class, 'updateUserStatus'])->name('users.update');
    Route::get('/families', [UserFamilyController::class, 'families'])->name('families.index');
    Route::patch('/families/{family}', [UserFamilyController::class, 'updateFamilyStatus'])->name('families.update');
    Route::get('/audit-logs', [UserFamilyController::class, 'auditLogs'])->name('audit-logs.index');

    Route::get('/learning', [LearningAdminController::class, 'index'])->name('learning.index');
    Route::get('/learning/csv-template', [LearningAdminController::class, 'downloadCsvTemplate'])->name('learning.csv-template');
    Route::post('/learning/import-csv', [LearningAdminController::class, 'importCsv'])->name('learning.import-csv');
    Route::post('/learning/modules/{module}/approve-public', [LearningAdminController::class, 'approvePublicModule'])->name('learning.modules.approve-public');
    Route::post('/learning/modules/{module}/reject-public', [LearningAdminController::class, 'rejectPublicModule'])->name('learning.modules.reject-public');
    Route::post('/learning/categories', [LearningAdminController::class, 'storeCategory'])->name('learning.categories.store');
    Route::post('/learning/modules', [LearningAdminController::class, 'storeModule'])->name('learning.modules.store');
    Route::post('/learning/lessons', [LearningAdminController::class, 'storeLesson'])->name('learning.lessons.store');
    Route::patch('/learning/lessons/{lesson}/toggle', [LearningAdminController::class, 'toggleLessonPublish'])->name('learning.lessons.toggle');
    Route::post('/learning/quizzes', [LearningAdminController::class, 'storeQuiz'])->name('learning.quizzes.store');
    Route::post('/learning/questions', [LearningAdminController::class, 'storeQuestion'])->name('learning.questions.store');

    Route::get('/gamification', [GamificationAdminController::class, 'index'])->name('gamification.index');
    Route::post('/gamification/quests', [GamificationAdminController::class, 'storeQuest'])->name('gamification.quests.store');
    Route::patch('/gamification/quests/{quest}', [GamificationAdminController::class, 'updateQuest'])->name('gamification.quests.update');
    Route::patch('/gamification/quests/{quest}/toggle', [GamificationAdminController::class, 'toggleQuest'])->name('gamification.quests.toggle');
    Route::delete('/gamification/quests/{quest}', [GamificationAdminController::class, 'destroyQuest'])->name('gamification.quests.destroy');
    Route::post('/gamification/achievements', [GamificationAdminController::class, 'storeAchievement'])->name('gamification.achievements.store');
    Route::patch('/gamification/achievements/{achievement}', [GamificationAdminController::class, 'updateAchievement'])->name('gamification.achievements.update');
    Route::patch('/gamification/achievements/{achievement}/toggle', [GamificationAdminController::class, 'toggleAchievement'])->name('gamification.achievements.toggle');
    Route::delete('/gamification/achievements/{achievement}', [GamificationAdminController::class, 'destroyAchievement'])->name('gamification.achievements.destroy');
    Route::post('/gamification/players/{player}/adjust-xp', [GamificationAdminController::class, 'adjustXp'])->name('gamification.players.adjust-xp');

    Route::get('/economy', [EconomyAdminController::class, 'index'])->name('economy.index');
    Route::patch('/economy/bulk', [EconomyAdminController::class, 'bulkUpdate'])->name('economy.bulk-update');
    Route::post('/economy/products', [EconomyAdminController::class, 'storeProduct'])->name('economy.products.store');
    Route::patch('/economy/products/{product}', [EconomyAdminController::class, 'updateProduct'])->name('economy.products.update');
    Route::patch('/economy/xp-rules/{rule}', [EconomyAdminController::class, 'updateXpRule'])->name('economy.xp-rules.update');
    Route::patch('/economy/levels/{threshold}', [EconomyAdminController::class, 'updateLevel'])->name('economy.levels.update');

    Route::get('/ai', [AiAdminController::class, 'index'])->name('ai.index');
    Route::patch('/ai/settings', [AiAdminController::class, 'updateSettings'])->name('ai.settings.update');
    Route::post('/ai/test', [AiAdminController::class, 'testConnection'])->name('ai.test');
    Route::post('/ai/generate', [AiAdminController::class, 'generate'])->name('ai.generate');
});
