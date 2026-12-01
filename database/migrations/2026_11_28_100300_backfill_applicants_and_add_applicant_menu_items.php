<?php

use App\Models\MenuItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Data-only migration:
     *
     *  1. Creates an applicant account for every existing internship application
     *     (one per email address; password = hash of the first application's mobile
     *     number) and links the applications that carry that same mobile number.
     *     Applications for the same email but a different mobile number are left
     *     unlinked, exactly as the live registration form treats them.
     *  2. Adds "Internship Registration" and "Applicant Login" under the Internship
     *     menu (creating a top-level "Internship" item if the menu has none).
     *
     * Safe to re-run: it skips emails that already have an account and menu items
     * that already exist.
     */
    public function up(): void
    {
        $this->backfillApplicants();
        $this->addMenuItems();
    }

    public function down(): void
    {
        DB::table('menu_items')->where('route_name', 'applicant.login')->delete();
        // Linked applications and accounts are removed with the applicants table's
        // own migration; menu parents are left as they are.
    }

    private function backfillApplicants(): void
    {
        $applications = DB::table('internship_applications')
            ->whereNull('applicant_id')
            ->orderBy('id')
            ->get(['id', 'full_name', 'email', 'phone']);

        $accounts = []; // lowercase email => [applicant id, phone digits]

        foreach ($applications as $application) {
            $email = mb_strtolower(trim((string) $application->email));
            $digits = preg_replace('/\D+/', '', (string) $application->phone);

            if ($email === '' || $digits === '') {
                continue;
            }

            if (! isset($accounts[$email])) {
                $existing = DB::table('applicants')->where('email', $email)->first();

                if ($existing) {
                    $accounts[$email] = [$existing->id, preg_replace('/\D+/', '', (string) $existing->phone)];
                } else {
                    $id = DB::table('applicants')->insertGetId([
                        'name' => $application->full_name,
                        'email' => $email,
                        'phone' => $application->phone,
                        'password' => Hash::make($digits),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $accounts[$email] = [$id, $digits];
                }
            }

            [$applicantId, $accountDigits] = $accounts[$email];

            if ($accountDigits === $digits) {
                DB::table('internship_applications')
                    ->where('id', $application->id)
                    ->update(['applicant_id' => $applicantId]);
            }
        }
    }

    private function addMenuItems(): void
    {
        $parent = DB::table('menu_items')
            ->whereNull('parent_id')
            ->where(function ($query) {
                $query->where('label', 'like', 'Internship%')
                    ->orWhere('route_name', 'internships.index');
            })
            ->orderBy('id')
            ->first();

        if (! $parent) {
            $parentId = DB::table('menu_items')->insertGetId([
                'parent_id' => null,
                'label' => 'Internship',
                'link_type' => 'route',
                'route_name' => 'internships.index',
                'url' => null,
                'sort_order' => (int) DB::table('menu_items')->whereNull('parent_id')->max('sort_order') + 1,
                'is_active' => true,
                'open_in_new_tab' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $parentId = $parent->id;
        }

        $nextOrder = (int) DB::table('menu_items')->where('parent_id', $parentId)->max('sort_order');
        $hasChildren = DB::table('menu_items')->where('parent_id', $parentId)->exists();

        $children = [
            ['label' => 'Internship Registration', 'route_name' => 'internships.index'],
            ['label' => 'Applicant Login', 'route_name' => 'applicant.login'],
        ];

        foreach ($children as $child) {
            $exists = DB::table('menu_items')
                ->where('parent_id', $parentId)
                ->where('route_name', $child['route_name'])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('menu_items')->insert([
                'parent_id' => $parentId,
                'label' => $child['label'],
                'link_type' => 'route',
                'route_name' => $child['route_name'],
                'url' => null,
                'sort_order' => $hasChildren ? ++$nextOrder : $nextOrder++,
                'is_active' => true,
                'open_in_new_tab' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $hasChildren = true;
        }

        // The navbar reads a cached tree (see MenuItem::tree()); inserting through the
        // query builder skips the model events that normally clear it.
        try {
            Cache::forget(MenuItem::CACHE_KEY);
        } catch (\Throwable) {
            // Cache store unavailable during deploy -- the cache simply expires on its own.
        }
    }
};
