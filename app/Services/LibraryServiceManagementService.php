<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class LibraryServiceManagementService
{
    /**
     * ទាញទិន្នន័យទាំងអស់សម្រាប់ទំព័រ Service (សាធារណៈ និង Staff)
     */
    public function getServicePageData(bool $onlyActive = true): array
    {
        $services = [];
        if (Schema::hasTable('library_services')) {
            $q = DB::table('library_services')->orderBy('sort_order')->orderBy('id');
            if ($onlyActive && Schema::hasColumn('library_services', 'is_active')) {
                $q->where('is_active', true);
            }
            $services = $q->get()->all();
        }

        $faqs = [];
        if (Schema::hasTable('library_faqs')) {
            $q = DB::table('library_faqs')->orderBy('sort_order')->orderBy('id');
            if ($onlyActive && Schema::hasColumn('library_faqs', 'is_active')) {
                $q->where('is_active', true);
            }
            $faqs = $q->get()->all();
        }

        // ប្រើតារាង `settings` (key/value) ដែលមានស្រាប់ក្នុង lms_a2 ជំនួស library_settings
        $map = [];
        if (Schema::hasTable('settings')) {
            $map = DB::table('settings')->pluck('setting_value', 'setting_key')->all();
        }

        $settings = [
            'weekday_hours' => $map['weekday_hours'] ?? '7:30 AM – 8:00 PM',
            'saturday_hours' => $map['saturday_hours'] ?? '8:00 AM – 5:00 PM',
            'sunday_hours' => $map['sunday_hours'] ?? 'Closed',
            'contact_email' => $map['contact_email'] ?? 'library@clu.edu.kh',
            'loan_days' => (int) ($map['loan_days'] ?? 14),
            'renew_max' => (int) ($map['renew_max'] ?? 2),
            'renew_days' => (int) ($map['renew_days'] ?? 7),
            'fine_per_day' => (float) ($map['fine_per_day'] ?? 2000),
            'max_unpaid_fine' => (float) ($map['max_unpaid_fine'] ?? 200000),
            'has_custom_hours' => !empty($map['weekday_hours']),
        ];

        return [
            'services' => $services,
            'faqs' => $faqs,
            'settings' => $settings,
        ];
    }

    /**
     * បង្កើតកាតសេវាកម្មថ្មី
     */
    public function createService(array $data, int $actorUserId): object
    {
        if (!Schema::hasTable('library_services')) {
            throw new RuntimeException('Table library_services does not exist. Run php artisan migrate.');
        }

        return DB::transaction(function () use ($data, $actorUserId) {
            $id = DB::table('library_services')->insertGetId([
                'title_en' => trim($data['title_en']),
                'title_km' => trim($data['title_km']),
                'description_en' => trim($data['description_en']),
                'description_km' => trim($data['description_km']),
                'icon' => $data['icon'] ?? 'book',
                'color' => $data['color'] ?? '#8a1538',
                'link_to' => $data['link_to'] ?? '/physical-books',
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->writeAuditLog($actorUserId, "CREATE_SERVICE: Created library service #{$id} ({$data['title_en']})");

            return DB::table('library_services')->where('id', $id)->first();
        });
    }

    /**
     * កែប្រែកាតសេវាកម្ម
     */
    public function updateService(int $id, array $data, int $actorUserId): object
    {
        return DB::transaction(function () use ($id, $data, $actorUserId) {
            $exists = DB::table('library_services')->where('id', $id)->exists();
            if (!$exists) {
                throw new RuntimeException('Service item not found.');
            }

            DB::table('library_services')->where('id', $id)->update([
                'title_en' => trim($data['title_en']),
                'title_km' => trim($data['title_km']),
                'description_en' => trim($data['description_en']),
                'description_km' => trim($data['description_km']),
                'icon' => $data['icon'] ?? 'book',
                'color' => $data['color'] ?? '#8a1538',
                'link_to' => $data['link_to'] ?? '/physical-books',
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'updated_at' => now(),
            ]);

            $this->writeAuditLog($actorUserId, "UPDATE_SERVICE: Updated library service #{$id} ({$data['title_en']})");

            return DB::table('library_services')->where('id', $id)->first();
        });
    }

    /**
     * លុបកាតសេវាកម្ម
     */
    public function deleteService(int $id, int $actorUserId): void
    {
        DB::transaction(function () use ($id, $actorUserId) {
            $service = DB::table('library_services')->where('id', $id)->first();
            if (!$service) {
                throw new RuntimeException('Service item not found.');
            }

            DB::table('library_services')->where('id', $id)->delete();

            $this->writeAuditLog($actorUserId, "DELETE_SERVICE: Deleted library service #{$id} ({$service->title_en})");
        });
    }

    /**
     * កែប្រែម៉ោងបើកបម្រើសេវាកម្ម និងគោលការណ៍ខ្ចី-សង
     * រក្សាទុកក្នុងតារាង `settings` (setting_key / setting_value) ដែលមានស្រាប់
     */
    public function updateSettings(array $data, int $actorUserId): array
    {
        if (!Schema::hasTable('settings')) {
            throw new RuntimeException('Table settings does not exist. Run php artisan migrate.');
        }

        // [key => [value, value_type, description]]
        $rows = [
            'weekday_hours'   => [trim($data['weekday_hours']), 'string', 'Opening hours Monday - Friday'],
            'saturday_hours'  => [trim($data['saturday_hours']), 'string', 'Opening hours Saturday'],
            'sunday_hours'    => [trim($data['sunday_hours'] ?? '') !== '' ? trim($data['sunday_hours']) : 'Closed', 'string', 'Opening hours Sunday'],
            'contact_email'   => [trim($data['contact_email']), 'string', 'Library contact email'],
            'loan_days'       => [(string) (int) $data['loan_days'], 'int', 'Loan period in days'],
            'renew_max'       => [(string) (int) $data['renew_max'], 'int', 'Maximum number of renewals per loan'],
            'renew_days'      => [(string) (int) $data['renew_days'], 'int', 'Days added by each renewal'],
            'fine_per_day'    => [$this->num($data['fine_per_day']), 'int', 'Overdue fine per day (KHR)'],
            'max_unpaid_fine' => [$this->num($data['max_unpaid_fine']), 'int', 'Borrowing is blocked above this unpaid fine total (KHR)'],
        ];

        return DB::transaction(function () use ($rows, $actorUserId) {
            foreach ($rows as $key => [$value, $type, $description]) {
                $query = DB::table('settings')->where('setting_key', $key);

                if ($query->exists()) {
                    // ជួរមានស្រាប់: ប្តូរតែតម្លៃ (រក្សា value_type ដើម)
                    $query->update([
                        'setting_value' => $value,
                        'updated_by' => $actorUserId,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('settings')->insert([
                        'setting_key' => $key,
                        'setting_value' => $value,
                        'value_type' => $type,
                        'description' => $description,
                        'updated_by' => $actorUserId,
                        'updated_at' => now(),
                    ]);
                }
            }

            $this->writeAuditLog($actorUserId, 'UPDATE_SERVICE_SETTINGS: Updated library hours and borrowing rules');

            return $this->getServicePageData(false)['settings'];
        });
    }

    /** 2000.00 -> "2000", 0.25 -> "0.25" */
    private function num(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }

    /**
     * បង្កើតសំណួរញឹកញាប់ (FAQ) ថ្មី
     */
    public function createFaq(array $data, int $actorUserId): object
    {
        if (!Schema::hasTable('library_faqs')) {
            throw new RuntimeException('Table library_faqs does not exist. Run php artisan migrate.');
        }

        return DB::transaction(function () use ($data, $actorUserId) {
            $id = DB::table('library_faqs')->insertGetId([
                'question_en' => trim($data['question_en']),
                'question_km' => trim($data['question_km']),
                'answer_en' => trim($data['answer_en']),
                'answer_km' => trim($data['answer_km']),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->writeAuditLog($actorUserId, "CREATE_FAQ: Created FAQ #{$id} ({$data['question_en']})");

            return DB::table('library_faqs')->where('id', $id)->first();
        });
    }

    /**
     * កែប្រែ FAQ
     */
    public function updateFaq(int $id, array $data, int $actorUserId): object
    {
        return DB::transaction(function () use ($id, $data, $actorUserId) {
            $exists = DB::table('library_faqs')->where('id', $id)->exists();
            if (!$exists) {
                throw new RuntimeException('FAQ item not found.');
            }

            DB::table('library_faqs')->where('id', $id)->update([
                'question_en' => trim($data['question_en']),
                'question_km' => trim($data['question_km']),
                'answer_en' => trim($data['answer_en']),
                'answer_km' => trim($data['answer_km']),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'updated_at' => now(),
            ]);

            $this->writeAuditLog($actorUserId, "UPDATE_FAQ: Updated FAQ #{$id} ({$data['question_en']})");

            return DB::table('library_faqs')->where('id', $id)->first();
        });
    }

    /**
     * លុប FAQ
     */
    public function deleteFaq(int $id, int $actorUserId): void
    {
        DB::transaction(function () use ($id, $actorUserId) {
            $faq = DB::table('library_faqs')->where('id', $id)->first();
            if (!$faq) {
                throw new RuntimeException('FAQ item not found.');
            }

            DB::table('library_faqs')->where('id', $id)->delete();

            $this->writeAuditLog($actorUserId, "DELETE_FAQ: Deleted FAQ #{$id} ({$faq->question_en})");
        });
    }

    private function writeAuditLog(int $userId, string $action): void
    {
        if (!Schema::hasTable('activity_logs')) {
            return;
        }

        $payload = [
            'user_id' => $userId,
            'action' => $action,
        ];

        if (Schema::hasColumn('activity_logs', 'created_at')) $payload['created_at'] = now();
        if (Schema::hasColumn('activity_logs', 'updated_at')) $payload['updated_at'] = now();

        DB::table('activity_logs')->insert(array_intersect_key($payload, array_flip(Schema::getColumnListing('activity_logs'))));
    }
}