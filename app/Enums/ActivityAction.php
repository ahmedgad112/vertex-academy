<?php

namespace App\Enums;

enum ActivityAction: string
{
    case SiteTextsUpdated = 'site_texts_updated';
    case SiteItemCreated = 'site_item_created';
    case SiteItemUpdated = 'site_item_updated';
    case SiteItemDeleted = 'site_item_deleted';
    case SiteItemImageUploaded = 'site_item_image_uploaded';
    case SiteItemImageRemoved = 'site_item_image_removed';

    case CourseCreated = 'course_created';
    case CourseUpdated = 'course_updated';
    case CourseDeleted = 'course_deleted';

    case BatchCreated = 'batch_created';
    case BatchUpdated = 'batch_updated';
    case BatchDeleted = 'batch_deleted';
    case BatchStudentAdded = 'batch_student_added';

    case UserCreated = 'user_created';
    case UserUpdated = 'user_updated';
    case UserDeleted = 'user_deleted';

    case RoleCreated = 'role_created';
    case RolePermissionsUpdated = 'role_permissions_updated';

    case EnrollmentCreated = 'enrollment_created';
    case EnrollmentUpdated = 'enrollment_updated';
    case EnrollmentRemoved = 'enrollment_removed';
    case EnrollmentPaymentMarked = 'enrollment_payment_marked';
    case EnrollmentPaymentRevoked = 'enrollment_payment_revoked';

    case CertificatesGenerated = 'certificates_generated';
    case CertificatesPublished = 'certificates_published';
    case CertificatesUnpublished = 'certificates_unpublished';
    case CertificateSerialUpdated = 'certificate_serial_updated';
    case CertificateGraduatesVisibilityUpdated = 'certificate_graduates_visibility_updated';

    case CertificateDesignCreated = 'certificate_design_created';
    case CertificateDesignUpdated = 'certificate_design_updated';
    case CertificateDesignDeleted = 'certificate_design_deleted';

    case WeekCreated = 'week_created';
    case WeekUpdated = 'week_updated';
    case WeekDeleted = 'week_deleted';

    case LectureCreated = 'lecture_created';
    case LectureUpdated = 'lecture_updated';
    case LectureDeleted = 'lecture_deleted';

    case MaterialCreated = 'material_created';
    case MaterialDeleted = 'material_deleted';

    case AttendanceSaved = 'attendance_saved';
    case ImpersonationStarted = 'impersonation_started';

    case SchoolCreated = 'school_created';
    case SchoolUpdated = 'school_updated';
    case SchoolDeleted = 'school_deleted';

    case ProgramCreated = 'program_created';
    case ProgramUpdated = 'program_updated';
    case ProgramDeleted = 'program_deleted';

    case JobTitleCreated = 'job_title_created';
    case JobTitleUpdated = 'job_title_updated';
    case JobTitleDeleted = 'job_title_deleted';

    case SignedIn = 'signed_in';
    case SignInFailed = 'sign_in_failed';
    case SignedOut = 'signed_out';
    case AccountLocked = 'account_locked';
    case AccountRegistered = 'account_registered';
    case PasswordReset = 'password_reset';
    case PasswordChanged = 'password_changed';
    case ProfileUpdated = 'profile_updated';

    case EmailSent = 'email_sent';
    case SentEmailDeleted = 'sent_email_deleted';
    case SentEmailsCleared = 'sent_emails_cleared';
    case EmailTemplateSaved = 'email_template_saved';
    case EmailTemplateDeleted = 'email_template_deleted';

    case ContactMessageReceived = 'contact_message_received';
    case ContactMessageReplied = 'contact_message_replied';
    case ContactMessageDeleted = 'contact_message_deleted';

    /**
     * The group an action belongs to, for filtering the activity log.
     */
    public function group(): string
    {
        return match (true) {
            in_array($this, [self::SignedIn, self::SignInFailed, self::SignedOut, self::AccountLocked, self::AccountRegistered, self::PasswordReset, self::PasswordChanged, self::ImpersonationStarted], true) => 'security',
            in_array($this, [self::EmailSent, self::SentEmailDeleted, self::SentEmailsCleared, self::EmailTemplateSaved, self::EmailTemplateDeleted, self::ContactMessageReceived, self::ContactMessageReplied, self::ContactMessageDeleted], true) => 'messages',
            in_array($this, [self::UserCreated, self::UserUpdated, self::UserDeleted, self::RoleCreated, self::RolePermissionsUpdated, self::ProfileUpdated], true) => 'users',
            str_starts_with($this->value, 'enrollment') || str_starts_with($this->value, 'batch') || $this === self::AttendanceSaved => 'learning',
            str_starts_with($this->value, 'certificate') => 'certificates',
            default => 'content',
        };
    }

    public function label(): string
    {
        return __('admin.activity.action.'.$this->value);
    }
}
