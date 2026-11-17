import {
    Award,
    BadgeCheck,
    BellRing,
    BookOpenCheck,
    BriefcaseBusiness,
    Building,
    CalendarCheck,
    CalendarDays,
    Camera,
    ChartBar,
    ChartColumn,
    ChartColumnIncreasing,
    CircleQuestionMark,
    Clock,
    Compass,
    Droplets,
    Eye,
    FileText,
    FingerprintPattern,
    Globe,
    GraduationCap,
    HandHeart,
    Handshake,
    HeartHandshake,
    Landmark,
    Laptop,
    Lightbulb,
    ListChecks,
    MailCheck,
    MapPin,
    Megaphone,
    MessageCircle,
    MessagesSquare,
    Newspaper,
    Presentation,
    QrCode,
    RadioTower,
    ScrollText,
    Send,
    ShieldCheck,
    Sparkles,
    Sprout,
    Target,
    TreePalm,
    Trophy,
    UserCheck,
    UserPlus,
    Users,
    UsersRound,
    WifiOff,
} from '@lucide/vue';
import type { FunctionalComponent } from 'vue';

/**
 * Lucide icons admins may store in CMS content (contract §10.5): exactly App\Support\PublicSite\IconCatalog::NAMES
 * (a test keeps both lists identical). Explicit imports keep the bundle to these icons only. `circle-help` is the
 * fallback (Lucide 1.x names it circle-question-mark).
 */
export const icons = {
    award: Award,
    'badge-check': BadgeCheck,
    'bell-ring': BellRing,
    'book-open-check': BookOpenCheck,
    'briefcase-business': BriefcaseBusiness,
    building: Building,
    'calendar-check': CalendarCheck,
    'calendar-days': CalendarDays,
    camera: Camera,
    'chart-bar': ChartBar,
    'chart-column': ChartColumn,
    'chart-column-increasing': ChartColumnIncreasing,
    clock: Clock,
    compass: Compass,
    droplets: Droplets,
    eye: Eye,
    'file-text': FileText,
    'fingerprint-pattern': FingerprintPattern,
    globe: Globe,
    'graduation-cap': GraduationCap,
    'hand-heart': HandHeart,
    handshake: Handshake,
    'heart-handshake': HeartHandshake,
    landmark: Landmark,
    laptop: Laptop,
    lightbulb: Lightbulb,
    'list-checks': ListChecks,
    'mail-check': MailCheck,
    'map-pin': MapPin,
    megaphone: Megaphone,
    'message-circle': MessageCircle,
    'messages-square': MessagesSquare,
    newspaper: Newspaper,
    presentation: Presentation,
    'qr-code': QrCode,
    'radio-tower': RadioTower,
    'scroll-text': ScrollText,
    send: Send,
    'shield-check': ShieldCheck,
    sparkles: Sparkles,
    sprout: Sprout,
    target: Target,
    'tree-palm': TreePalm,
    trophy: Trophy,
    'user-check': UserCheck,
    'user-plus': UserPlus,
    users: Users,
    'users-round': UsersRound,
    'wifi-off': WifiOff,
    'circle-help': CircleQuestionMark,
} as const satisfies Record<string, FunctionalComponent>;

export type IconName = keyof typeof icons;

export const FALLBACK_ICON: IconName = 'circle-help';

/**
 * Icons that point in a reading direction and must be mirrored in right-to-left pages (add `mirrorClass`).
 */
export const directionalIcons: readonly IconName[] = ['send', 'megaphone'];

export function isIconName(name: unknown): name is IconName {
    return typeof name === 'string' && Object.prototype.hasOwnProperty.call(icons, name);
}

/**
 * The component of a catalogue icon; unknown names get the fallback icon.
 */
export function resolveIcon(name: string | null | undefined): FunctionalComponent {
    return isIconName(name) ? icons[name] : icons[FALLBACK_ICON];
}
