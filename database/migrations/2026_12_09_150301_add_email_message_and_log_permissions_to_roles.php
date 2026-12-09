<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Each new permission is given to every role that could already do the same thing under the old, broader permission,
     * so nobody loses access when the permissions are split.
     *
     * @var array<string, list<string>>
     */
    private array $grants = [
        'update_users' => ['send_emails', 'manage_messages', 'manage_instructor_requests', 'manage_job_titles', 'manage_roles'],
        'manage_site_content' => ['view_activity_log', 'view_mail_log'],
        'view_users' => ['view_learners', 'view_applicants', 'impersonate_users'],
        'manage_courses' => ['manage_batches'],
        'view_reports' => ['view_finances'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('roles')->orderBy('id')->each(function (object $role): void {
            $current = json_decode((string) $role->permissions, true);
            $current = is_array($current) ? $current : [];
            $updated = $current;

            foreach ($this->grants as $old => $new) {
                if (in_array($old, $current, true)) {
                    $updated = [...$updated, ...$new];
                }
            }

            // Marking enrolments as paid had no permission before, so every admin role could do it.
            if ($role->base_role === 'admin') {
                $updated[] = 'manage_payments';
            }

            $updated = array_values(array_unique($updated));

            if ($updated !== $current) {
                DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($updated)]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $added = ['send_emails', 'manage_messages', 'manage_instructor_requests', 'manage_job_titles', 'manage_roles', 'view_activity_log', 'view_mail_log', 'view_learners', 'view_applicants', 'impersonate_users', 'manage_batches', 'view_finances', 'manage_payments'];

        DB::table('roles')->orderBy('id')->each(function (object $role) use ($added): void {
            $current = json_decode((string) $role->permissions, true);

            if (is_array($current)) {
                DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values(array_diff($current, $added)))]);
            }
        });
    }
};
