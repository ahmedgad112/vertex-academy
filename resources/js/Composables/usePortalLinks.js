import { computed } from 'vue';
import { useLang } from '@/Composables/useLang';

export function useStudentLinks() {
    const { t } = useLang();

    const links = computed(() => [
        {
            label: t('portal.my_desk'),
            href: route('student.dashboard'),
            match: 'student.dashboard',
            group: 'learning',
            icon: 'overview',
        },
        {
            label: t('portal.my_library'),
            href: route('student.library'),
            match: 'student.library',
            group: 'learning',
            icon: 'library',
        },
        {
            label: t('portal.attendance'),
            href: route('student.attendance'),
            match: 'student.attendance',
            group: 'learning',
            icon: 'attendance',
        },
        {
            label: t('portal.certificates'),
            href: route('student.certificates.index'),
            match: ['student.certificates.*', 'student.courses.certificate', 'student.courses.certificate.pdf'],
            group: 'learning',
            icon: 'certificates',
        },
    ]);

    return { links };
}

export function useInstructorLinks() {
    const { t } = useLang();

    const links = computed(() => [
        {
            label: t('portal.instructor_desk'),
            href: route('instructor.dashboard'),
            match: 'instructor.dashboard',
            group: 'academy',
            icon: 'overview',
        },
        {
            label: t('portal.my_courses'),
            href: route('instructor.courses.index'),
            match: ['instructor.courses.*', 'instructor.attendance.*'],
            group: 'academy',
            icon: 'courses',
        },
    ]);

    return { links };
}
