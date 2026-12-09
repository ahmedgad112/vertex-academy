<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One person an admin email went to, and whether it reached them.
 */
#[Fillable(['admin_email_id', 'user_id', 'name', 'email', 'status', 'error'])]
class AdminEmailRecipient extends Model
{
    public const SENT = 'sent';

    public const FAILED = 'failed';

    /** Not sent: the email needs {password} and no admin-set password is saved for this person. */
    public const SKIPPED = 'skipped';

    /**
     * @return BelongsTo<AdminEmail, $this>
     */
    public function adminEmail(): BelongsTo
    {
        return $this->belongsTo(AdminEmail::class);
    }
}
