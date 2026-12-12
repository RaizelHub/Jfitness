import { Link } from '@inertiajs/react';
import {
    BadgePercent,
    CalendarDays,
    ClipboardCheck,
    CreditCard,
    DoorOpen,
    Landmark,
    LayoutDashboard,
    ReceiptText,
    ScanLine,
    Tags,
    UserRound,
    UsersRound,
    Wallet,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import AppLogoIcon from '@/components/app-logo-icon';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
} from '@/components/ui/sidebar';
import { dashboard, profile } from '@/routes/admin';
import { index as checkIn } from '@/routes/admin/check-in';
import { index as eligibility } from '@/routes/admin/eligibility';
import { index as members } from '@/routes/admin/members';
import { index as offerings } from '@/routes/admin/offerings';
import { index as methods } from '@/routes/admin/payment-methods';
import { index as payments } from '@/routes/admin/payments';
import { index as promotions } from '@/routes/admin/promotions';
import { index as rates } from '@/routes/admin/rates';
import { index as receipts } from '@/routes/admin/receipts';
import { calendar as training } from '@/routes/admin/training';
import { index as visits } from '@/routes/admin/visits';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutDashboard,
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon">
            <SidebarHeader className="border-b border-sidebar-border bg-black p-2">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            tooltip="Admin dashboard"
                            className="h-15 hover:bg-black"
                            asChild
                        >
                            <Link
                                href={dashboard()}
                                aria-label="Admin dashboard"
                            >
                                <AppLogo className="h-13 group-data-[collapsible=icon]:hidden" />
                                <span className="font-display text-lg leading-none font-extrabold tracking-widest uppercase group-data-[collapsible=icon]:hidden">
                                    Admin
                                </span>
                                <AppLogoIcon className="hidden size-8 group-data-[collapsible=icon]:block" />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="py-5">
                <NavMain label="Overview" items={mainNavItems} />
                <NavMain
                    label="Front desk"
                    items={[
                        { title: 'Check-in', href: checkIn(), icon: ScanLine },
                        {
                            title: 'Visit history',
                            href: visits(),
                            icon: DoorOpen,
                        },
                    ]}
                />
                <NavMain
                    label="Membership"
                    items={[
                        { title: 'Members', href: members(), icon: UsersRound },
                        {
                            title: 'Plans and day passes',
                            href: offerings(),
                            icon: CreditCard,
                        },
                        { title: 'Rate categories', href: rates(), icon: Tags },
                        {
                            title: 'Eligibility reviews',
                            href: eligibility(),
                            icon: ClipboardCheck,
                        },
                        {
                            title: 'Promotions',
                            href: promotions(),
                            icon: BadgePercent,
                        },
                    ]}
                />
                <NavMain
                    label="Training"
                    items={[
                        {
                            title: 'Training calendar',
                            href: training(),
                            icon: CalendarDays,
                        },
                    ]}
                />
                <NavMain
                    label="Finance"
                    items={[
                        { title: 'Payments', href: payments(), icon: Wallet },
                        {
                            title: 'Receipts',
                            href: receipts(),
                            icon: ReceiptText,
                        },
                        {
                            title: 'Payment methods',
                            href: methods(),
                            icon: Landmark,
                        },
                    ]}
                />
                <NavMain
                    label="Account"
                    items={[
                        { title: 'Profile', href: profile(), icon: UserRound },
                    ]}
                />
            </SidebarContent>

            <SidebarFooter className="border-t border-sidebar-border">
                <NavUser />
            </SidebarFooter>
            <SidebarRail />
        </Sidebar>
    );
}
