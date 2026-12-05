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
            label: t('portal.profile'),
            href: route('student.profile.edit'),
            match: 'student.profile.*',
            group: 'account',
            icon: 'profile',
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
        {
            label: t('portal.profile'),
            href: route('instructor.profile.edit'),
            match: 'instructor.profile.*',
            group: 'account',
            icon: 'profile',
        },
    ]);

    return { links };
}
