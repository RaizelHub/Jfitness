import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowRight,
    CalendarDays,
    ChevronRight,
    CreditCard,
    Download,
    Dumbbell,
    MapPin,
    Menu,
    QrCode,
    ReceiptText,
    Smartphone,
} from 'lucide-react';
import { useRef, useState } from 'react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { pesos } from '@/lib/membership';
import { dashboard, login, register } from '@/routes';
import { offering as memberOffering } from '@/routes/member/membership';

const navigation = [
    ['Home', 'home'],
    ['About', 'about'],
    ['Gym Rates', 'gym-rates'],
    ['Features', 'features'],
    ['Mobile App', 'mobile-app'],
    ['Contact', 'contact'],
];

const available = [
    {
        icon: CreditCard,
        title: 'Digital memberships',
        description:
            'View your membership, browse offerings and request renewals.',
    },
    {
        icon: QrCode,
        title: 'QR gym check-in',
        description:
            'Open your digital membership card and present it at the front desk.',
    },
    {
        icon: ReceiptText,
        title: 'Payments and receipts',
        description:
            'Check your payment status and view receipts for confirmed payments.',
    },
    {
        icon: CalendarDays,
        title: 'Training session booking',
        description: 'Find an available session and manage your reservations.',
    },
];

const planned = [
    'Gym Visit Planner',
    'Equipment Scan to Learn',
    'Workout routine builder',
    'Workout tracking',
    'Fitness progress',
    'AI fitness assistant',
    'Live posture detection',
];

const gallery = [
    ['strength', 'Athlete training with dumbbells in a dark strength gym.'],
    ['equipment', 'Close-up of black weight plates against an orange rack.'],
    ['functional', 'Athlete pushing a weighted sled along indoor turf.'],
];

type PublicOffering = { id: number; name: string; base_price_cents: number };
type AndroidRelease = {
    url: string;
    version: string | null;
    information: string | null;
};

function PublicNavigation({
    signedIn,
    accountLabel,
}: {
    signedIn: boolean;
    accountLabel: string;
}) {
    const [open, setOpen] = useState(false);
    const selectedSection = useRef<string | null>(null);
    const accountUrl = signedIn ? dashboard() : register();

    return (
        <header className="site-header">
            <div className="site-container flex min-h-18 items-center justify-between gap-5 xl:min-h-20">
                <a href="#home" aria-label="JFitness Gym home">
                    <AppLogo className="h-14" />
                </a>
                <nav aria-label="Main navigation" className="hidden xl:block">
                    <ul className="flex items-center gap-7">
                        {navigation.map(([label, anchor]) => (
                            <li key={anchor}>
                                <a
                                    className="site-nav-link"
                                    href={'#' + anchor}
                                >
                                    {label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>
                <div className="hidden items-center gap-5 xl:flex">
                    {!signedIn && (
                        <Link href={login()} className="site-nav-link">
                            Login
                        </Link>
                    )}
                    <Button asChild className="h-11 font-bold">
                        <Link href={accountUrl}>
                            {signedIn ? accountLabel : 'Join Now'}
                            <ArrowRight aria-hidden />
                        </Link>
                    </Button>
                </div>
                <Sheet open={open} onOpenChange={setOpen}>
                    <SheetTrigger asChild>
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            aria-label="Open navigation"
                            className="size-11 xl:hidden"
                        >
                            <Menu aria-hidden />
                        </Button>
                    </SheetTrigger>
                    <SheetContent
                        data-brand-theme=""
                        className="w-[min(88vw,24rem)] overflow-y-auto p-6"
                        onCloseAutoFocus={(event) => {
                            const anchor = selectedSection.current;
                            selectedSection.current = null;
                            if (anchor === null) {
                                return;
                            }

                            event.preventDefault();
                            window.location.hash = anchor;
                            const section = document.getElementById(anchor);
                            section?.focus({ preventScroll: true });
                            section?.scrollIntoView();
                        }}
                    >
                        <SheetTitle>JFitness Gym</SheetTitle>
                        <SheetDescription className="sr-only">
                            Website sections and account access
                        </SheetDescription>
                        <nav aria-label="Mobile navigation">
                            <ul className="divide-y">
                                {navigation.map(([label, anchor]) => (
                                    <li key={anchor}>
                                        <SheetClose asChild>
                                            <a
                                                href={'#' + anchor}
                                                onClick={(event) => {
                                                    event.preventDefault();
                                                    selectedSection.current =
                                                        anchor;
                                                    setOpen(false);
                                                }}
                                                className="site-nav-link flex min-h-12 items-center justify-between"
                                            >
                                                {label}
                                                <ChevronRight
                                                    size={16}
                                                    aria-hidden
                                                />
                                            </a>
                                        </SheetClose>
                                    </li>
                                ))}
                            </ul>
                        </nav>
                        {!signedIn && (
                            <SheetClose asChild>
                                <Button
                                    asChild
                                    variant="outline"
                                    className="h-11"
                                >
                                    <Link href={login()}>Login</Link>
                                </Button>
                            </SheetClose>
                        )}
                        <SheetClose asChild>
                            <Button asChild className="h-11">
                                <Link href={accountUrl}>
                                    {signedIn ? accountLabel : 'Join Now'}
                                    <ArrowRight aria-hidden />
                                </Link>
                            </Button>
                        </SheetClose>
                    </SheetContent>
                </Sheet>
            </div>
        </header>
    );
}

export default function Welcome({
    posterRates,
    offerings,
    androidRelease,
}: {
    posterRates: { name: string; amount_cents: number }[];
    offerings: PublicOffering[];
    androidRelease: AndroidRelease | null;
}) {
    const { auth } = usePage().props;
    const signedIn = Boolean(auth.user);
    const accountLabel =
        auth.user?.role === 'admin' ? 'Admin dashboard' : 'Member portal';

    return (
        <div
            id="home"
            tabIndex={-1}
            data-brand-theme=""
            className="bg-background text-foreground"
        >
            <Head title="JFitness Gym in Malaybalay City">
                <meta
                    head-key="description"
                    name="description"
                    content="JFitness Gym in Malaybalay City, Bukidnon. Explore gym rates, digital memberships, QR check-in and training bookings."
                />
            </Head>

            <a className="skip-link" href="#main-content">
                Skip to content
            </a>
            <PublicNavigation signedIn={signedIn} accountLabel={accountLabel} />

            <main id="main-content" tabIndex={-1}>
                <section className="site-hero relative isolate overflow-hidden">
                    <img
                        className="site-hero-image"
                        alt=""
                        src="/brand/photos/hero-1536.webp"
                        srcSet="/brand/photos/hero-768.webp 768w, /brand/photos/hero-1536.webp 1536w"
                        sizes="100vw"
                        fetchPriority="high"
                        width={1536}
                        height={1024}
                    />
                    <div className="site-container site-hero-content">
                        <p className="site-kicker">
                            <MapPin size={15} aria-hidden /> Malaybalay City,
                            Bukidnon
                        </p>
                        <h1 className="site-headline mt-5">
                            <span>Train hard.</span>
                            <span>Track progress.</span>
                            <span className="text-brand">Become stronger.</span>
                        </h1>
                        <div className="mt-8 flex flex-wrap gap-3 sm:mt-9">
                            <Button
                                asChild
                                size="lg"
                                className="h-12 font-bold"
                            >
                                <Link
                                    href={signedIn ? dashboard() : register()}
                                >
                                    {signedIn ? accountLabel : 'Join JFitness'}
                                    <ArrowRight aria-hidden />
                                </Link>
                            </Button>
                            <Button
                                asChild
                                size="lg"
                                variant="outline"
                                className="h-12 border-white/45 bg-black/45 font-bold hover:bg-background"
                            >
                                <a href="#gym-rates">
                                    Explore Gym Rates <ArrowDown aria-hidden />
                                </a>
                            </Button>
                        </div>
                    </div>
                    <p className="site-hero-caption">
                        Illustrative gym imagery
                    </p>
                </section>

                <section id="about" tabIndex={-1} className="site-section">
                    <div className="site-container grid items-center gap-8 md:grid-cols-2 lg:gap-18">
                        <figure className="relative">
                            <img
                                className="aspect-[5/3] w-full border object-cover"
                                src="/brand/photos/interior-1000.webp"
                                srcSet="/brand/photos/interior-520.webp 520w, /brand/photos/interior-1000.webp 1000w"
                                sizes="(min-width: 768px) 50vw, 100vw"
                                alt="Illustrative gym interior with dumbbell racks and orange strength equipment."
                                width={1000}
                                height={563}
                                loading="lazy"
                                decoding="async"
                            />
                            <figcaption className="site-preview-caption absolute right-3 bottom-3">
                                Illustrative gym interior
                            </figcaption>
                        </figure>
                        <div>
                            <p className="site-kicker">Est. 2020</p>
                            <h2 className="site-title mt-3">JFitness Gym</h2>
                            <p className="site-description mt-4">
                                JFitness Gym is in Malaybalay City, Bukidnon.
                                See the gym rates before you visit, then use
                                your JFitness account to manage your membership,
                                check in and book training.
                            </p>
                            <a className="site-text-link mt-6" href="#features">
                                Explore the platform{' '}
                                <ArrowRight size={17} aria-hidden />
                            </a>
                        </div>
                    </div>
                </section>

                <section
                    id="gym-rates"
                    tabIndex={-1}
                    className="site-section bg-card"
                >
                    <div className="site-container grid gap-8 md:grid-cols-[2fr_3fr] lg:gap-18">
                        <div>
                            <h2 className="site-title">Gym Rates</h2>
                            <p className="site-description mt-4">
                                Rates listed on the gym’s poster. Ask at the
                                front desk about eligibility and the non-member
                                rate.
                            </p>
                        </div>
                        <div className="min-w-0">
                            <dl className="divide-y border-y">
                                {posterRates.map(({ name, amount_cents }) => (
                                    <div key={name} className="site-rate">
                                        <dt>{name}</dt>
                                        <dd>
                                            {pesos(amount_cents).replace(
                                                /\.00$/,
                                                '',
                                            )}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                            {offerings.length > 0 && (
                                <div className="mt-8">
                                    <h3 className="text-lg font-bold">
                                        Current online offerings
                                    </h3>
                                    <ul className="mt-3 divide-y border-y">
                                        {offerings.map((plan) => (
                                            <li key={plan.id}>
                                                <Link
                                                    className="site-offering"
                                                    href={
                                                        auth.user?.role ===
                                                        'member'
                                                            ? memberOffering(
                                                                  plan.id,
                                                              )
                                                            : auth.user
                                                              ? dashboard()
                                                              : login()
                                                    }
                                                >
                                                    <span className="min-w-0 wrap-break-word">
                                                        {plan.name}
                                                    </span>
                                                    <span className="flex shrink-0 items-center gap-2 text-brand tabular-nums">
                                                        {pesos(
                                                            plan.base_price_cents,
                                                        )}
                                                        <ArrowRight
                                                            size={15}
                                                            aria-hidden
                                                        />
                                                    </span>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </div>
                    </div>
                </section>

                <section id="features" tabIndex={-1} className="site-section">
                    <div className="site-container">
                        <h2 className="site-title">Your gym, online.</h2>
                        <div className="site-gallery mt-7 grid grid-cols-3 gap-2 sm:gap-4">
                            {gallery.map(([name, alt]) => (
                                <img
                                    key={name}
                                    className="aspect-[4/3] w-full border object-cover sm:aspect-[16/10]"
                                    src={'/brand/photos/' + name + '-800.webp'}
                                    alt={alt}
                                    width={800}
                                    height={450}
                                    loading="lazy"
                                    decoding="async"
                                />
                            ))}
                        </div>
                        <div className="mt-8 grid gap-px overflow-hidden border bg-border sm:grid-cols-2 lg:grid-cols-4">
                            {available.map(
                                ({ icon: Icon, title, description }) => (
                                    <article
                                        key={title}
                                        className="bg-card p-5 lg:p-6"
                                    >
                                        <Icon
                                            className="size-6 text-brand"
                                            aria-hidden
                                        />
                                        <h3 className="mt-4 text-lg leading-tight font-bold">
                                            {title}
                                        </h3>
                                        <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                                            {description}
                                        </p>
                                    </article>
                                ),
                            )}
                        </div>
                        <div className="mt-9 border-t pt-6 sm:mt-12">
                            <h3 className="site-kicker">Coming Soon</h3>
                            <ul className="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-4">
                                {planned.map((feature) => (
                                    <li
                                        key={feature}
                                        className="flex items-center gap-2 text-sm text-muted-foreground"
                                    >
                                        <ChevronRight
                                            className="size-4 shrink-0 text-brand"
                                            aria-hidden
                                        />
                                        {feature}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </div>
                </section>

                <section
                    id="mobile-app"
                    tabIndex={-1}
                    className="site-section bg-card"
                >
                    <div className="site-container grid items-center gap-8 md:grid-cols-2 lg:gap-18">
                        <div>
                            <p className="site-kicker">
                                <Smartphone size={16} aria-hidden /> Android
                            </p>
                            <h2 className="site-title mt-3">
                                JFitness on your phone.
                            </h2>
                            <p className="site-description mt-4">
                                The planned JFitness Android app will bring
                                memberships, your QR card and bookings to your
                                phone.
                            </p>
                            {androidRelease ? (
                                <div className="mt-6">
                                    <Button asChild size="lg" className="h-12">
                                        <a href={androidRelease.url}>
                                            <Download aria-hidden /> Download
                                            Android App
                                        </a>
                                    </Button>
                                    {androidRelease.version && (
                                        <p className="mt-3 text-sm text-muted-foreground">
                                            Version {androidRelease.version}
                                        </p>
                                    )}
                                    {androidRelease.information && (
                                        <p className="mt-2 text-sm text-muted-foreground">
                                            {androidRelease.information}
                                        </p>
                                    )}
                                </div>
                            ) : (
                                <p className="mt-6 inline-flex items-center gap-2 border border-brand/60 px-4 py-2.5 text-sm font-bold text-brand">
                                    Coming Soon
                                </p>
                            )}
                        </div>
                        <figure className="site-mobile-preview">
                            <img
                                className="absolute inset-0 size-full object-cover"
                                src="/brand/photos/mobile-1100.webp"
                                srcSet="/brand/photos/mobile-640.webp 640w, /brand/photos/mobile-1100.webp 1100w"
                                sizes="(min-width: 768px) 50vw, 100vw"
                                alt=""
                                width={1100}
                                height={619}
                                loading="lazy"
                                decoding="async"
                            />
                            <div className="site-phone" aria-hidden="true">
                                <div className="site-phone-camera" />
                                <AppLogo className="mx-auto h-16" />
                                <p className="mt-4 text-center font-display text-3xl leading-none font-extrabold uppercase">
                                    Member app
                                </p>
                                <div className="site-phone-panel mt-4">
                                    <QrCode className="size-7 text-brand" /> QR
                                    membership card
                                </div>
                                <div className="site-phone-panel mt-2">
                                    <Dumbbell className="size-5 text-brand" />{' '}
                                    Training bookings
                                </div>
                                <div className="site-phone-panel mt-2">
                                    <ReceiptText className="size-5 text-brand" />{' '}
                                    Digital receipts
                                </div>
                            </div>
                            <figcaption className="site-preview-caption">
                                Android app preview
                            </figcaption>
                        </figure>
                    </div>
                </section>
            </main>

            <footer id="contact" tabIndex={-1} className="border-t">
                <div className="site-container grid gap-7 py-9 sm:grid-cols-[1fr_1fr_auto] sm:py-12">
                    <div>
                        <a href="#home" aria-label="JFitness Gym home">
                            <AppLogo className="h-19" />
                        </a>
                    </div>
                    <div>
                        <h2 className="text-lg font-bold">
                            Visit JFitness Gym
                        </h2>
                        <p className="mt-2 flex items-center gap-2 text-sm text-muted-foreground">
                            <MapPin
                                className="size-4 shrink-0 text-brand"
                                aria-hidden
                            />
                            Malaybalay City, Bukidnon
                        </p>
                    </div>
                    <nav
                        aria-label="Footer navigation"
                        className="flex flex-wrap content-start gap-x-5 gap-y-3 text-sm sm:flex-col"
                    >
                        <a className="site-nav-link" href="#gym-rates">
                            Gym Rates
                        </a>
                        <a className="site-nav-link" href="#features">
                            Features
                        </a>
                        <Link
                            className="site-nav-link"
                            href={signedIn ? dashboard() : login()}
                        >
                            {signedIn ? accountLabel : 'Login'}
                        </Link>
                    </nav>
                </div>
            </footer>
        </div>
    );
}
