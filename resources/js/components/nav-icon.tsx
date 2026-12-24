import {
    BookOpen,
    ClipboardCheck,
    ClipboardList,
    FlaskConical,
    LayoutGrid,
    TestTube,
    Users,
    UsersRound,
} from 'lucide-react';
import type { LucideIcon, LucideProps } from 'lucide-react';
import type { NavIconName } from '@/types';

const navIcons: Record<NavIconName, LucideIcon> = {
    dashboard: LayoutGrid,
    patients: UsersRound,
    orders: ClipboardList,
    samples: TestTube,
    worklist: FlaskConical,
    reviews: ClipboardCheck,
    catalog: BookOpen,
    team: Users,
};

type Props = Omit<LucideProps, 'name'> & {
    name: NavIconName | null | undefined;
};

export function NavIcon({ name, ...props }: Props) {
    if (!name) {
        return null;
    }

    const Icon = navIcons[name] ?? LayoutGrid;

    return <Icon {...props} />;
}
