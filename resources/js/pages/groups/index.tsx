import { ResponsiveModal } from '@/components/responsive-modal';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { type GroupSummary } from '@/types/scola';
import { Head, Link } from '@inertiajs/react';
import { AlertCircle, Archive, ArrowRight, FolderKanban, KeyRound, Plus, Settings, Users } from 'lucide-react';
import { type FormEvent, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'My Groups', href: '/groups' }];

interface GroupsIndexProps {
    my_groups?: Array<{ public_id: string; name: string; is_leader: boolean }>;
    initialGroups?: GroupSummary[];
    flashError?: string | null;
}

const DEFAULT_GROUPS: GroupSummary[] = [
    {
        id: 'capstone-4b',
        name: 'Capstone Group 4B',
        isLeader: true,
        roleLabel: 'Group Leader',
        status: 'active',
        updatedAt: 'Updated today',
    },
    {
        id: 'cs-401',
        name: 'CS-401 Software Eng',
        isLeader: false,
        roleLabel: 'Role Leader',
        status: 'active',
        updatedAt: 'Updated 2d ago',
    },
    {
        id: 'hci-lab',
        name: 'HCI Design Lab',
        isLeader: false,
        roleLabel: 'Member',
        status: 'active',
        updatedAt: 'Updated 4d ago',
    },
    {
        id: 'cs-302-db',
        name: 'CS-302 Database Systems',
        isLeader: false,
        roleLabel: 'Member',
        status: 'archived',
        updatedAt: 'Archived Sep 2026',
    },
];

type JoinErrorKind = 'expired_or_revoked' | 'archived_group' | 'duplicate_join' | 'empty' | null;

const JOIN_ERROR_COPY: Record<Exclude<JoinErrorKind, null>, { title: string; detail: string }> = {
    empty: {
        title: 'Invite code required',
        detail: 'Enter the invite code shared by your Group Leader (e.g. SCOLA-8F2K-991A).',
    },
    expired_or_revoked: {
        title: 'Expired or Revoked Invite Code',
        detail: 'This invite code has expired or been revoked. Ask your Group Leader for a new invite link or code.',
    },
    archived_group: {
        title: 'Archived Group',
        detail: 'This group has been archived and is no longer accepting new members.',
    },
    duplicate_join: {
        title: 'Already a Member',
        detail: 'You are already an active member of this group. Open it directly from Active Groups below.',
    },
};

export default function GroupsIndex({ my_groups, initialGroups, flashError = null }: GroupsIndexProps) {
    const resolvedInitialGroups: GroupSummary[] =
        initialGroups ??
        (my_groups
            ? my_groups.map((g) => ({
                  id: g.public_id,
                  name: g.name,
                  isLeader: g.is_leader,
                  roleLabel: g.is_leader ? 'Group Leader' : 'Member',
                  status: 'active',
                  updatedAt: 'Active',
              }))
            : DEFAULT_GROUPS);

    const [groups, setGroups] = useState<GroupSummary[]>(resolvedInitialGroups);
    const [createOpen, setCreateOpen] = useState(false);
    const [joinOpen, setJoinOpen] = useState(false);

    // Create Group state
    const [groupName, setGroupName] = useState('');
    const [createError, setCreateError] = useState<string | null>(null);

    // Join Group state
    const [inviteCode, setInviteCode] = useState('');
    const [joinError, setJoinError] = useState<JoinErrorKind>(null);
    const [bannerMessage, setBannerMessage] = useState<string | null>(null);

    const activeGroups = groups.filter((g) => g.status === 'active');
    const archivedGroups = groups.filter((g) => g.status === 'archived');

    const handleCreateGroup = (e: FormEvent) => {
        e.preventDefault();
        const trimmed = groupName.trim();
        if (!trimmed) {
            setCreateError('Please enter a group name.');
            return;
        }
        const slug =
            trimmed
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/(^-|-$)/g, '') || `group-${Date.now()}`;

        setGroups((prev) => [
            {
                id: slug,
                name: trimmed,
                isLeader: true,
                roleLabel: 'Group Leader',
                status: 'active',
                updatedAt: 'Created just now',
            },
            ...prev,
        ]);
        setGroupName('');
        setCreateError(null);
        setCreateOpen(false);
        setBannerMessage(`Created "${trimmed}" — you have been assigned as Group Leader.`);
    };

    const handleJoinGroup = (e: FormEvent) => {
        e.preventDefault();
        const normalized = inviteCode.trim().toUpperCase();

        if (!normalized) {
            setJoinError('empty');
            return;
        }
        if (normalized.includes('EXPIRED') || normalized.includes('REVOKED')) {
            setJoinError('expired_or_revoked');
            return;
        }
        if (normalized.includes('ARCHIVED')) {
            setJoinError('archived_group');
            return;
        }
        if (normalized === 'SCOLA-8F2K-991A' || normalized.includes('DUPLICATE') || normalized.includes('4B')) {
            setJoinError('duplicate_join');
            return;
        }

        // Valid code fallback — joins a new group (groups have no upper member limit)
        const joinedName = `Project Group (${normalized})`;
        setGroups((prev) => [
            {
                id: normalized.toLowerCase(),
                name: joinedName,
                isLeader: false,
                roleLabel: 'Member',
                status: 'active',
                updatedAt: 'Joined just now',
            },
            ...prev,
        ]);
        setInviteCode('');
        setJoinError(null);
        setJoinOpen(false);
        setBannerMessage(`Joined "${joinedName}" as a Member.`);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="My Groups" />

            <div className="flex flex-col gap-5 p-3 sm:p-4 md:gap-6 md:p-5 lg:gap-7 lg:p-8">
                {/* Header */}
                <header className="flex flex-col gap-4 border-b border-[#E3ECF6] pb-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 className="text-[22px] font-semibold tracking-tight text-[#102A43] md:text-[26px]">My Groups</h1>
                        <p className="mt-1 text-[13px] text-[#486581]">
                            Manage your active academic workspaces and view past archived groups. Groups support any team size.
                        </p>
                    </div>

                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <button
                            type="button"
                            onClick={() => {
                                setJoinError(null);
                                setJoinOpen(true);
                            }}
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 sm:min-h-[40px] sm:w-auto"
                        >
                            <KeyRound className="size-4 text-[#7899B5]" />
                            <span>Join Group</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                setCreateError(null);
                                setCreateOpen(true);
                            }}
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                        >
                            <Plus className="size-4" />
                            <span>Create Group</span>
                        </button>
                    </div>
                </header>

                {flashError && (
                    <div className="flex items-start gap-2.5 rounded-xl border border-[#D9B8B8] bg-[#FDF2F2] px-4 py-3 text-[13px] text-[#7A2020]">
                        <AlertCircle className="mt-0.5 size-4 shrink-0" />
                        <span>{flashError}</span>
                    </div>
                )}

                {bannerMessage && (
                    <div className="flex items-center justify-between gap-3 rounded-xl border border-[#BCCCDC] bg-[#E3ECF6]/60 px-4 py-3 text-[13px] font-medium text-[#102A43]">
                        <span>{bannerMessage}</span>
                        <button
                            type="button"
                            onClick={() => setBannerMessage(null)}
                            className="cursor-pointer text-[12px] text-[#486581] hover:text-[#102A43]"
                        >
                            Dismiss
                        </button>
                    </div>
                )}

                {/* Active Groups Directory */}
                <section className="flex flex-col gap-3.5">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-2">
                            <h2 className="text-[15px] font-semibold text-[#102A43]">Active Groups</h2>
                            <span className="rounded-full bg-[#E3ECF6] px-2 py-0.5 text-[11px] font-semibold text-[#102A43]">
                                {activeGroups.length}
                            </span>
                        </div>
                    </div>

                    {activeGroups.length === 0 ? (
                        <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-4 py-12 text-center">
                            <FolderKanban className="size-6 text-[#7899B5]" />
                            <p className="mt-2 text-[14px] font-medium text-[#102A43]">No active groups</p>
                            <p className="mt-1 max-w-sm text-[12px] text-[#486581]">
                                Create a new academic group as Group Leader or join an existing group using an invite code.
                            </p>
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            {activeGroups.map((group) => (
                                <article
                                    key={group.id}
                                    className="flex flex-col justify-between gap-4 rounded-xl border border-[#BCCCDC] bg-white p-4 transition-colors hover:border-[#7899B5] md:p-5"
                                >
                                    <div className="flex flex-col gap-2">
                                        <div className="flex items-start justify-between gap-2">
                                            <h3 className="text-[15px] leading-snug font-semibold text-[#102A43]">{group.name}</h3>
                                            <span
                                                className={`shrink-0 rounded-md px-2 py-0.5 text-[11px] font-medium ${
                                                    group.isLeader
                                                        ? 'bg-[#102A43] text-white'
                                                        : 'border border-[#BCCCDC] bg-[#E3ECF6]/60 text-[#102A43]'
                                                }`}
                                            >
                                                {group.roleLabel}
                                            </span>
                                        </div>
                                        <p className="text-[12px] text-[#7899B5]">{group.updatedAt}</p>
                                    </div>

                                    <div className="flex items-center gap-2 border-t border-[#E3ECF6] pt-3">
                                        <Link
                                            href={`/groups/${group.id}`}
                                            className="inline-flex min-h-[44px] flex-1 items-center justify-center gap-1.5 rounded-lg bg-[#102A43] px-3 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] md:min-h-[36px]"
                                        >
                                            <span>Open Workspace</span>
                                            <ArrowRight className="size-3.5" />
                                        </Link>
                                        {group.isLeader && (
                                            <Link
                                                href={`/groups/${group.id}/settings`}
                                                aria-label={`Manage ${group.name} settings`}
                                                className="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg border border-[#BCCCDC] bg-white text-[#102A43] transition-colors hover:bg-[#E3ECF6] md:min-h-[36px] md:min-w-[36px]"
                                            >
                                                <Settings className="size-4" />
                                            </Link>
                                        )}
                                    </div>
                                </article>
                            ))}
                        </div>
                    )}
                </section>

                {/* Archived Groups Directory */}
                <section className="flex flex-col gap-3.5 pt-2">
                    <div className="flex items-center gap-2">
                        <Archive className="size-4 text-[#7899B5]" />
                        <h2 className="text-[15px] font-semibold text-[#102A43]">Archived Groups</h2>
                        <span className="rounded-full border border-[#E3ECF6] bg-[#F7FAFC] px-2 py-0.5 text-[11px] font-semibold text-[#486581]">
                            {archivedGroups.length}
                        </span>
                    </div>

                    {archivedGroups.length === 0 ? (
                        <div className="rounded-xl border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-4 py-8 text-center">
                            <p className="text-[13px] font-medium text-[#486581]">No archived groups</p>
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                            {archivedGroups.map((group) => (
                                <article
                                    key={group.id}
                                    className="flex items-center justify-between gap-3 rounded-xl border border-[#E3ECF6] bg-[#F7FAFC] p-4"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-[14px] font-medium text-[#486581]">{group.name}</p>
                                        <p className="mt-0.5 text-[12px] text-[#7899B5]">
                                            {group.roleLabel} · {group.updatedAt}
                                        </p>
                                    </div>
                                    <span className="shrink-0 rounded-md border border-[#BCCCDC] bg-white px-2.5 py-1 text-[11px] font-medium text-[#486581]">
                                        Archived
                                    </span>
                                </article>
                            ))}
                        </div>
                    )}
                </section>
            </div>

            {/* Create Group Modal (Desktop/Tablet) / Bottom Sheet (Mobile) */}
            <ResponsiveModal
                open={createOpen}
                onOpenChange={setCreateOpen}
                title="Create Group"
                description="Start a new academic project workspace. You will be assigned as Group Leader."
            >
                <form onSubmit={handleCreateGroup} className="flex flex-col gap-4">
                    <div className="flex flex-col gap-1.5">
                        <label htmlFor="create-group-name" className="text-[13px] font-medium text-[#102A43]">
                            Group Name
                        </label>
                        <input
                            id="create-group-name"
                            type="text"
                            autoFocus
                            value={groupName}
                            onChange={(e) => {
                                setGroupName(e.target.value);
                                if (createError) setCreateError(null);
                            }}
                            placeholder="e.g. CS-401 Capstone Team"
                            className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[14px] text-[#102A43] placeholder:text-[#7899B5] focus:border-[#102A43] focus:outline-none sm:h-10 sm:text-[13px]"
                        />
                        {createError && <p className="text-[12px] font-medium text-[#9B2C2C]">{createError}</p>}
                    </div>

                    <div className="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onClick={() => setCreateOpen(false)}
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] hover:bg-[#E3ECF6]/60 sm:min-h-[40px] sm:w-auto"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                        >
                            Create Group
                        </button>
                    </div>
                </form>
            </ResponsiveModal>

            {/* Join Group Modal (Desktop/Tablet) / Bottom Sheet (Mobile) */}
            <ResponsiveModal
                open={joinOpen}
                onOpenChange={setJoinOpen}
                title="Join Group"
                description="Enter an active invite code shared by your Group Leader."
            >
                <form onSubmit={handleJoinGroup} className="flex flex-col gap-4">
                    <div className="flex flex-col gap-1.5">
                        <label htmlFor="join-invite-code" className="text-[13px] font-medium text-[#102A43]">
                            Invite Code
                        </label>
                        <input
                            id="join-invite-code"
                            type="text"
                            autoFocus
                            value={inviteCode}
                            onChange={(e) => {
                                setInviteCode(e.target.value);
                                if (joinError) setJoinError(null);
                            }}
                            placeholder="SCOLA-8F2K-991A"
                            className="font-mono-code h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[14px] text-[#102A43] uppercase placeholder:text-[#7899B5] placeholder:normal-case focus:border-[#102A43] focus:outline-none sm:h-10 sm:text-[13px]"
                        />
                    </div>

                    {/* Inline Validation States (Expired/Revoked, Archived Group, Duplicate Join — NO Full Group) */}
                    {joinError && (
                        <div role="alert" className="flex items-start gap-2.5 rounded-lg border border-[#D9B8B8] bg-[#FDF2F2] p-3 text-[#7A2020]">
                            <AlertCircle className="mt-0.5 size-4 shrink-0" />
                            <div className="text-[12px] leading-relaxed">
                                <p className="font-semibold">{JOIN_ERROR_COPY[joinError].title}</p>
                                <p className="mt-0.5">{JOIN_ERROR_COPY[joinError].detail}</p>
                            </div>
                        </div>
                    )}

                    <div className="rounded-lg border border-[#E3ECF6] bg-[#F7FAFC] px-3 py-2.5 text-[11px] text-[#486581]">
                        <div className="flex items-center gap-1.5 font-medium text-[#102A43]">
                            <Users className="size-3.5 text-[#7899B5]" />
                            <span>Validation states supported:</span>
                        </div>
                        <p className="mt-1">Expired/Revoked code, Archived group, and Duplicate join (groups have no member limit).</p>
                    </div>

                    <div className="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onClick={() => setJoinOpen(false)}
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] hover:bg-[#E3ECF6]/60 sm:min-h-[40px] sm:w-auto"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                        >
                            Join Group
                        </button>
                    </div>
                </form>
            </ResponsiveModal>
        </AppLayout>
    );
}
