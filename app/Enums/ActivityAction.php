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

    public function label(): string
    {
        return __('admin.activity.action.'.$this->value);
    }
}
