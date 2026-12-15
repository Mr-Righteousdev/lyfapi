<?php

use App\Models\Account;
use App\Models\Capture;
use App\Models\Category;
use App\Models\Iou;
use App\Models\ItemList;
use App\Models\ListItem;
use App\Models\Person;
use App\Models\PracticeLog;
use App\Models\PracticeRoutine;
use App\Models\PracticeSession;
use App\Models\Property;
use App\Models\RecurringBill;
use App\Models\RentPayment;
use App\Models\RoutinePart;
use App\Models\Schedule;
use App\Models\ScheduleBlock;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\Unit;
use App\Models\UtilityBill;

return [
    'app_name' => env('LIFEOS_APP_NAME', 'lifeos'),
    'assistant_name' => env('LIFEOS_ASSISTANT_NAME', 'Nia'),
    'currency' => env('LIFEOS_CURRENCY', 'UGX'),
    'timezone' => env('APP_TIMEZONE', 'Africa/Kampala'),
    // F-06: Firebase service-account JSON (Project settings → Service accounts). Empty = push off.
    'firebase_credentials' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase-credentials.json')),
    'backup_disk' => env('LIFEOS_BACKUP_DISK', 'local'), // H-01: set to an off-VPS disk (s3) in production

    // Models the phone caches via GET /api/sync/pull. Each needs a ULID `id`, timestamps and soft deletes.
    'sync_models' => [
        Account::class,
        Category::class,
        Transaction::class,
        RecurringBill::class,
        Person::class,
        Iou::class,
        Task::class,
        Capture::class,
        ItemList::class,
        ListItem::class,
        Property::class,
        Unit::class,
        Tenant::class,
        RentPayment::class,
        UtilityBill::class,
        Schedule::class,
        ScheduleBlock::class,
        PracticeRoutine::class,
        RoutinePart::class,
        PracticeLog::class,
        PracticeSession::class,
    ],

    'owner' => [
        'name' => env('OWNER_NAME'),
        'email' => env('OWNER_EMAIL'),
        'password' => env('OWNER_PASSWORD'),
    ],
];
