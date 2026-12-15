<?php

use App\Actions\CreateTask;
use App\Actions\PayBill;
use App\Http\Controllers\Api\AccountController;
use App\Models\RecurringBill;
use App\Models\Task;
use App\Models\Tenant;
use App\Push\Push;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

// M-03: auto-log bills that are due. Catches up missed periods; safe to run more than once a day
// because paying a bill moves its due date past today. Reminders are local notifications on the phone.
Artisan::command('bills:process', function () {
    $changed = false;
    $due = RecurringBill::where('auto_log', true)->whereDate('next_due_on', '<=', today())->get();

    foreach ($due as $bill) {
        try {
            while ($bill->next_due_on->lte(today())) {
                app(PayBill::class)->run(['bill_id' => $bill->id, 'paid_at' => $bill->next_due_on->copy()->setTime(9, 0)->toIso8601String()]);
                $bill->refresh();
                $this->info("Logged {$bill->name}");
                $changed = true;
            }
        } catch (Throwable $e) {
            report($e); // one broken bill must not stop the others
        }
    }

    if ($changed) {
        Push::sync();
    }
})->purpose('Auto-log recurring bills that are due');

Schedule::command('bills:process')->dailyAt('06:00');

// R-03: on each tenant's due day, add a "Collect rent" task (source mum) unless this month is already paid.
Artisan::command('rent:tasks', function () {
    $today = today();

    $tenants = Tenant::with('unit')->where('active', true)->get()
        ->filter(fn (Tenant $t) => min($t->rent_due_day, $today->daysInMonth) === $today->day);

    foreach ($tenants as $tenant) {
        $status = $tenant->rentStatus($today->format('Y-m'));
        $exists = Task::where('related_type', 'tenant')->where('related_id', $tenant->id)->whereDate('due_at', $today)->exists();

        if ($status['status'] !== 'paid' && ! $exists) {
            app(CreateTask::class)->run([
                'title' => "Collect rent from {$tenant->name}",
                'notes' => "{$tenant->unit->label} · UGX ".number_format($status['rent'] - $status['paid']),
                'due_at' => $today->copy()->setTime(9, 0)->toIso8601String(),
                'remind_at' => $today->copy()->setTime(9, 0)->toIso8601String(),
                'source' => 'mum',
                'related_type' => 'tenant',
                'related_id' => $tenant->id,
            ]);
            $this->info("Task for {$tenant->name}");
            Push::sync(); // the phone pulls the task; its own 09:00 reminder does the nudging
        }
    }
})->purpose('Create rent collection tasks for tenants due today');

Schedule::command('rent:tasks')->dailyAt('06:05');

// H-01: nightly database backup to LIFEOS_BACKUP_DISK (point it at S3/R2/etc. so it's off the VPS). Keeps 30.
Artisan::command('backup:run', function () {
    $disk = Storage::disk(config('lifeos.backup_disk'));
    $name = 'backups/lifeos-'.now()->format('Y-m-d-His');

    // VACUUM can't run inside a transaction (as in tests), so those fall back to the JSON export too.
    if (DB::getDriverName() === 'sqlite' && DB::transactionLevel() === 0) {
        $tmp = tempnam(sys_get_temp_dir(), 'lifeos');
        @unlink($tmp);
        DB::statement('VACUUM INTO ?', [$tmp]); // consistent copy while the app runs
        $disk->put("{$name}.sqlite", (string) file_get_contents($tmp));
        @unlink($tmp);
    } else {
        // ponytail: other drivers get a JSON export of every synced table; use mysqldump/pg_dump if you need exact restores.
        $disk->put("{$name}.json", (string) json_encode(app(AccountController::class)->export()));
    }

    collect($disk->files('backups'))->sort()->reverse()->slice(30)->each(fn (string $old) => $disk->delete($old));
    $this->info("Backed up to {$name}");
})->purpose('Back up the database off the server');

Schedule::command('backup:run')->dailyAt('02:00');

// F-06 check: php artisan push:test → a notification on every registered phone.
Artisan::command('push:test {message=Push works}', function (string $message) {
    $sent = Push::notify(app_setting('app_name'), $message);
    $sent > 0
        ? $this->info("Sent to {$sent} device(s).")
        : $this->warn('Nothing sent: no registered devices, or Firebase credentials missing (see config lifeos.firebase_credentials).');
})->purpose('Send a test push notification');
