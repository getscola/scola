import { ResponsiveModal } from '@/components/responsive-modal';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { type CustomRole, type GroupInvite, type GroupMember } from '@/types/scola';
import { Head, Link } from '@inertiajs/react';
import { ArrowRightLeft, Check, Copy, ExternalLink, KanbanSquare, KeyRound, LogOut, Plus, Trash2, UserMinus, Users } from 'lucide-react';
import { type FormEvent, useState } from 'react';

interface GroupSettingsProps {
    groupId?: string;
    groupName?: string;
    isGroupLeader?: boolean;
    initialMembers?: GroupMember[];
    initialRoles?: CustomRole[];
    initialInvites?: GroupInvite[];
}

const DEFAULT_ROLES: CustomRole[] = [
    { id: 'role-backend', name: 'Backend', roleLeaderId: 'mem-1' },
    { id: 'role-research', name: 'Research', roleLeaderId: 'mem-2' },
    { id: 'role-frontend', name: 'Frontend', roleLeaderId: null },
];

const DEFAULT_MEMBERS: GroupMember[] = [
    {
        id: 'mem-1',
        name: 'Alex Rivera',
        email: 'alex.rivera@university.edu',
        isGroupLeader: true,
        messengerLink: 'https://m.me/alex.rivera',
        roleIds: ['role-backend'],
        roleLeaderForIds: ['role-backend'],
    },
    {
        id: 'mem-2',
        name: 'M. Santos',
        email: 'm.santos@university.edu',
        isGroupLeader: false,
        messengerLink: 'https://m.me/m.santos',
        roleIds: ['role-research'],
        roleLeaderForIds: ['role-research'],
    },
    {
        id: 'mem-3',
        name: 'J. Reyes',
        email: 'j.reyes@university.edu',
        isGroupLeader: false,
        messengerLink: 'https://m.me/j.reyes',
        roleIds: ['role-frontend'],
        roleLeaderForIds: [],
    },
    {
        id: 'mem-4',
        name: 'L. Tan',
        email: 'l.tan@university.edu',
        isGroupLeader: false,
        messengerLink: null,
        roleIds: [],
        roleLeaderForIds: [],
    },
];

const DEFAULT_INVITES: GroupInvite[] = [
    {
        id: 'inv-1',
        code: 'SCOLA-8F2K-991A',
        url: 'https://scola.app/invites/SCOLA-8F2K-991A',
        expiresLabel: 'Expires in 47h',
        createdAt: 'Generated today',
    },
];

function formatGroupTitle(groupId?: string, provided?: string): string {
    if (provided) return provided;
    if (!groupId || groupId === 'capstone-4b') return 'Capstone Group 4B';
    if (groupId === 'cs-401') return 'CS-401 Software Eng';
    if (groupId === 'hci-lab') return 'HCI Design Lab';
    return groupId
        .split('-')
        .map((s) => s.charAt(0).toUpperCase() + s.slice(1))
        .join(' ');
}

export default function GroupSettings({
    groupId = 'capstone-4b',
    groupName,
    isGroupLeader = true,
    initialMembers = DEFAULT_MEMBERS,
    initialRoles = DEFAULT_ROLES,
    initialInvites = DEFAULT_INVITES,
}: GroupSettingsProps) {
    const resolvedGroupName = formatGroupTitle(groupId, groupName);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'My Groups', href: '/groups' },
        { title: resolvedGroupName, href: `/groups/${groupId}` },
        { title: 'Members & Roles', href: `/groups/${groupId}/settings` },
    ];

    const [members, setMembers] = useState<GroupMember[]>(initialMembers);
    const [roles, setRoles] = useState<CustomRole[]>(initialRoles);
    const [invites, setInvites] = useState<GroupInvite[]>(initialInvites);

    const [newRoleName, setNewRoleName] = useState('');
    const [roleError, setRoleError] = useState<string | null>(null);
    const [expirationHours, setExpirationHours] = useState('48');
    const [copiedId, setCopiedId] = useState<string | null>(null);
    const [copiedLinkId, setCopiedLinkId] = useState<string | null>(null);
    const [statusBanner, setStatusBanner] = useState<string | null>(null);

    // Issue #6 confirmation modal states
    const [memberToRemove, setMemberToRemove] = useState<GroupMember | null>(null);
    const [memberToPromote, setMemberToPromote] = useState<GroupMember | null>(null);
    const [leaveModalOpen, setLeaveModalOpen] = useState(false);

    const otherMembers = members.filter((m) => !m.isGroupLeader);
    const isLastMember = members.length <= 1;

    const roleNameMap = new Map(roles.map((r) => [r.id, r.name]));

    const toggleMemberRole = (memberId: string, roleId: string) => {
        if (!isGroupLeader) return;
        setMembers((prev) =>
            prev.map((m) => {
                if (m.id !== memberId) return m;
                const hasRole = m.roleIds.includes(roleId);
                return {
                    ...m,
                    roleIds: hasRole ? m.roleIds.filter((id) => id !== roleId) : [...m.roleIds, roleId],
                    roleLeaderForIds: hasRole ? m.roleLeaderForIds.filter((id) => id !== roleId) : m.roleLeaderForIds,
                };
            }),
        );
    };

    const toggleRoleLeader = (memberId: string, roleId: string) => {
        if (!isGroupLeader) return;
        setMembers((prev) =>
            prev.map((m) => {
                const isTarget = m.id === memberId;
                const currentlyLeader = m.roleLeaderForIds.includes(roleId);
                if (isTarget) {
                    // Ensure member belongs to the role before becoming Role Leader
                    const roleIds = m.roleIds.includes(roleId) ? m.roleIds : [...m.roleIds, roleId];
                    return {
                        ...m,
                        roleIds,
                        roleLeaderForIds: currentlyLeader ? m.roleLeaderForIds.filter((id) => id !== roleId) : [...m.roleLeaderForIds, roleId],
                    };
                }
                // Enforce single Role Leader per custom role
                return {
                    ...m,
                    roleLeaderForIds: m.roleLeaderForIds.filter((id) => id !== roleId),
                };
            }),
        );
    };

    const handleCreateRole = (e: FormEvent) => {
        e.preventDefault();
        if (!isGroupLeader) return;
        const trimmed = newRoleName.trim();
        if (!trimmed) {
            setRoleError('Role name is required.');
            return;
        }
        if (roles.some((r) => r.name.toLowerCase() === trimmed.toLowerCase())) {
            setRoleError('A custom role with this name already exists in this group.');
            return;
        }
        const id = `role-${Date.now()}`;
        setRoles((prev) => [...prev, { id, name: trimmed, roleLeaderId: null }]);
        setNewRoleName('');
        setRoleError(null);
        setStatusBanner(`Created custom role "${trimmed}".`);
    };

    const handleDeleteRole = (roleId: string) => {
        if (!isGroupLeader) return;
        const target = roles.find((r) => r.id === roleId);
        setRoles((prev) => prev.filter((r) => r.id !== roleId));
        setMembers((prev) =>
            prev.map((m) => ({
                ...m,
                roleIds: m.roleIds.filter((id) => id !== roleId),
                roleLeaderForIds: m.roleLeaderForIds.filter((id) => id !== roleId),
            })),
        );
        if (target) {
            setStatusBanner(`Deleted role "${target.name}". Matching tasks were converted to general group tasks.`);
        }
    };

    const handleGenerateInvite = (e: FormEvent) => {
        e.preventDefault();
        if (!isGroupLeader) return;
        const segment = Math.random().toString(36).slice(2, 6).toUpperCase();
        const suffix = Math.floor(1000 + Math.random() * 9000);
        const code = `SCOLA-${segment}-${suffix}`;
        const hours = expirationHours.trim();
        const created: GroupInvite = {
            id: `inv-${Date.now()}`,
            code,
            url: `https://scola.app/invites/${code}`,
            expiresLabel: hours ? `Expires in ${hours}h` : 'No expiration',
            createdAt: 'Just now',
        };
        setInvites((prev) => [created, ...prev]);
        setStatusBanner(`Generated invite code ${code}.`);
    };

    const handleRevokeInvite = (inviteId: string) => {
        if (!isGroupLeader) return;
        const target = invites.find((i) => i.id === inviteId);
        setInvites((prev) => prev.filter((i) => i.id !== inviteId));
        if (target) {
            setStatusBanner(`Revoked invite code ${target.code}.`);
        }
    };

    const handleCopyInvite = (invite: GroupInvite) => {
        if (typeof navigator !== 'undefined' && navigator.clipboard) {
            navigator.clipboard.writeText(invite.code).catch(() => undefined);
        }
        setCopiedId(invite.id);
        setTimeout(() => setCopiedId((curr) => (curr === invite.id ? null : curr)), 2000);
    };

    const handleCopyInviteLink = (invite: GroupInvite) => {
        if (typeof navigator !== 'undefined' && navigator.clipboard) {
            navigator.clipboard.writeText(invite.url).catch(() => undefined);
        }
        setCopiedLinkId(invite.id);
        setTimeout(() => setCopiedLinkId((curr) => (curr === invite.id ? null : curr)), 2000);
    };

    const handleConfirmRemoveMember = () => {
        if (!isGroupLeader || !memberToRemove) return;
        const removedName = memberToRemove.name;
        setMembers((prev) => prev.filter((m) => m.id !== memberToRemove.id));
        setMemberToRemove(null);
        setStatusBanner(`${removedName} has been removed from the group.`);
    };

    const handleConfirmTransferLeadership = () => {
        if (!isGroupLeader || !memberToPromote) return;
        const promotedName = memberToPromote.name;
        setMembers((prev) =>
            prev.map((m) => ({
                ...m,
                isGroupLeader: m.id === memberToPromote.id,
            })),
        );
        setMemberToPromote(null);
        setStatusBanner(`Group leadership transferred to ${promotedName}.`);
    };

    const handleConfirmLeaveGroup = () => {
        setLeaveModalOpen(false);
        setStatusBanner(
            isLastMember ? 'You left the group. Since you were the last member, the group has been archived.' : `You left ${resolvedGroupName}.`,
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs} backHref={`/groups/${groupId}`}>
            <Head title={`${resolvedGroupName} — Members & Roles`} />

            <div className="flex flex-col gap-5 p-3 sm:p-4 md:gap-6 md:p-5 lg:gap-7 lg:p-8">
                {/* Header */}
                <header className="flex flex-col gap-4 border-b border-[#E3ECF6] pb-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 className="text-[22px] font-semibold tracking-tight text-[#102A43] md:text-[26px]">Members &amp; Custom Roles</h1>
                        <p className="mt-1 text-[13px] text-[#486581]">
                            Manage active members, peer Messenger links, custom role assignments, Role Leaders, and invite codes.
                        </p>
                    </div>

                    <Link
                        href={`/groups/${groupId}`}
                        className="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 sm:min-h-[40px] sm:w-auto"
                    >
                        <KanbanSquare className="size-4 text-[#7899B5]" />
                        <span>Back to Task Board</span>
                    </Link>
                </header>

                {statusBanner && (
                    <div className="flex items-center justify-between gap-3 rounded-xl border border-[#BCCCDC] bg-[#E3ECF6]/60 px-4 py-3 text-[13px] font-medium text-[#102A43]">
                        <span>{statusBanner}</span>
                        <button
                            type="button"
                            onClick={() => setStatusBanner(null)}
                            className="cursor-pointer text-[12px] text-[#486581] hover:text-[#102A43]"
                        >
                            Dismiss
                        </button>
                    </div>
                )}

                {/* Active Members — Desktop/Tablet Table + Mobile Stacked Cards */}
                <section className="flex flex-col gap-3.5 rounded-xl border border-[#BCCCDC] bg-white p-4 md:p-5">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[#E3ECF6] pb-3">
                        <div className="flex items-center gap-2">
                            <Users className="size-4 text-[#7899B5]" />
                            <h2 className="text-[15px] font-semibold text-[#102A43]">Active Members</h2>
                            <span className="rounded-full bg-[#E3ECF6] px-2 py-0.5 text-[11px] font-semibold text-[#102A43]">{members.length}</span>
                        </div>
                        <span className="text-[12px] text-[#7899B5]">Peer Messenger links are visible only to active group members</span>
                    </div>

                    {members.length === 0 ? (
                        <p className="py-8 text-center text-[13px] text-[#486581]">No active members</p>
                    ) : (
                        <>
                            {/* Desktop (full) & Tablet (compact) Table */}
                            <div className="hidden overflow-x-auto md:block">
                                <table className="w-full border-collapse text-left">
                                    <thead>
                                        <tr className="border-b border-[#E3ECF6] text-[11px] font-semibold tracking-wider text-[#7899B5] uppercase">
                                            <th className="py-2.5 pr-4">Member</th>
                                            <th className="px-3 py-2.5">Messenger</th>
                                            <th className="px-3 py-2.5">Assigned Roles</th>
                                            {isGroupLeader && <th className="py-2.5 pl-3 text-right">Role Leader Toggle</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-[#E3ECF6] text-[13px]">
                                        {members.map((member) => (
                                            <tr key={member.id} className="align-top">
                                                <td className="py-3.5 pr-4">
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-semibold text-[#102A43]">{member.name}</span>
                                                        {member.isGroupLeader && (
                                                            <span className="rounded bg-[#102A43] px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                                                Group Leader
                                                            </span>
                                                        )}
                                                    </div>
                                                    <p className="mt-0.5 text-[12px] text-[#7899B5]">{member.email}</p>
                                                </td>

                                                <td className="px-3 py-3.5">
                                                    {member.messengerLink ? (
                                                        <a
                                                            href={member.messengerLink}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="inline-flex items-center gap-1 rounded-md border border-[#BCCCDC] bg-white px-2.5 py-1 text-[12px] font-medium text-[#102A43] hover:bg-[#E3ECF6]"
                                                        >
                                                            <span>Messenger</span>
                                                            <ExternalLink className="size-3" />
                                                        </a>
                                                    ) : (
                                                        <span className="text-[12px] text-[#7899B5]">No link</span>
                                                    )}
                                                </td>

                                                <td className="px-3 py-3.5">
                                                    <div className="flex flex-wrap gap-1.5">
                                                        {roles.length === 0 ? (
                                                            <span className="text-[12px] text-[#7899B5]">No custom roles</span>
                                                        ) : (
                                                            roles.map((role) => {
                                                                const assigned = member.roleIds.includes(role.id);
                                                                const isRoleLead = member.roleLeaderForIds.includes(role.id);
                                                                if (!isGroupLeader && !assigned) return null;
                                                                return (
                                                                    <button
                                                                        key={role.id}
                                                                        type="button"
                                                                        disabled={!isGroupLeader}
                                                                        onClick={() => toggleMemberRole(member.id, role.id)}
                                                                        className={`inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-[11px] font-medium transition-colors ${
                                                                            isGroupLeader ? 'cursor-pointer' : 'cursor-default'
                                                                        } ${
                                                                            assigned
                                                                                ? 'border border-[#102A43] bg-[#E3ECF6] text-[#102A43]'
                                                                                : 'border border-dashed border-[#BCCCDC] bg-white text-[#7899B5] hover:text-[#102A43]'
                                                                        }`}
                                                                    >
                                                                        <span>{role.name}</span>
                                                                        {isRoleLead && (
                                                                            <span className="rounded bg-[#102A43] px-1 text-[9px] font-semibold text-white">
                                                                                Lead
                                                                            </span>
                                                                        )}
                                                                    </button>
                                                                );
                                                            })
                                                        )}
                                                        {!isGroupLeader && member.roleIds.length === 0 && (
                                                            <span className="text-[12px] text-[#7899B5]">Unassigned</span>
                                                        )}
                                                    </div>
                                                </td>

                                                {isGroupLeader && (
                                                    <td className="py-3.5 pl-3 text-right">
                                                        {member.roleIds.length === 0 ? (
                                                            <span className="text-[12px] text-[#7899B5]">Assign a role first</span>
                                                        ) : (
                                                            <div className="flex flex-wrap justify-end gap-1.5">
                                                                {member.roleIds.map((roleId) => {
                                                                    const isLead = member.roleLeaderForIds.includes(roleId);
                                                                    const rName = roleNameMap.get(roleId) ?? 'Role';
                                                                    return (
                                                                        <button
                                                                            key={roleId}
                                                                            type="button"
                                                                            onClick={() => toggleRoleLeader(member.id, roleId)}
                                                                            aria-pressed={isLead}
                                                                            className={`inline-flex min-h-[30px] cursor-pointer items-center gap-1.5 rounded-md px-2.5 text-[11px] font-semibold transition-colors ${
                                                                                isLead
                                                                                    ? 'bg-[#102A43] text-white'
                                                                                    : 'border border-[#BCCCDC] bg-white text-[#486581] hover:bg-[#E3ECF6] hover:text-[#102A43]'
                                                                            }`}
                                                                        >
                                                                            <span>
                                                                                Role Leader ({rName}): {isLead ? 'ON' : 'OFF'}
                                                                            </span>
                                                                        </button>
                                                                    );
                                                                })}
                                                            </div>
                                                        )}
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {/* Mobile (<md) Stacked Member Cards */}
                            <div className="flex flex-col gap-3 md:hidden">
                                {members.map((member) => (
                                    <article key={member.id} className="flex flex-col gap-3 rounded-xl border border-[#BCCCDC] bg-[#F7FAFC] p-3.5">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <p className="truncate text-[14px] font-semibold text-[#102A43]">{member.name}</p>
                                                <p className="truncate text-[12px] text-[#7899B5]">{member.email}</p>
                                            </div>
                                            {member.isGroupLeader && (
                                                <span className="shrink-0 rounded bg-[#102A43] px-2 py-0.5 text-[10px] font-semibold text-white">
                                                    Group Leader
                                                </span>
                                            )}
                                        </div>

                                        <div className="flex items-center justify-between border-t border-[#E3ECF6] pt-2.5 text-[12px]">
                                            <span className="font-medium text-[#486581]">Peer Contact</span>
                                            {member.messengerLink ? (
                                                <a
                                                    href={member.messengerLink}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-[#BCCCDC] bg-white px-3 font-medium text-[#102A43]"
                                                >
                                                    <span>Messenger</span>
                                                    <ExternalLink className="size-3.5" />
                                                </a>
                                            ) : (
                                                <span className="text-[#7899B5]">No link</span>
                                            )}
                                        </div>

                                        <div className="flex flex-col gap-2 border-t border-[#E3ECF6] pt-2.5">
                                            <span className="text-[11px] font-semibold tracking-wider text-[#7899B5] uppercase">Custom Roles</span>
                                            <div className="flex flex-wrap gap-1.5">
                                                {roles.map((role) => {
                                                    const assigned = member.roleIds.includes(role.id);
                                                    if (!isGroupLeader && !assigned) return null;
                                                    return (
                                                        <button
                                                            key={role.id}
                                                            type="button"
                                                            disabled={!isGroupLeader}
                                                            onClick={() => toggleMemberRole(member.id, role.id)}
                                                            className={`min-h-[36px] rounded-lg px-3 text-[12px] font-medium ${
                                                                assigned
                                                                    ? 'border border-[#102A43] bg-[#E3ECF6] text-[#102A43]'
                                                                    : 'border border-dashed border-[#BCCCDC] bg-white text-[#7899B5]'
                                                            }`}
                                                        >
                                                            {role.name}
                                                        </button>
                                                    );
                                                })}
                                            </div>
                                        </div>

                                        {isGroupLeader && member.roleIds.length > 0 && (
                                            <div className="flex flex-col gap-1.5 border-t border-[#E3ECF6] pt-2.5">
                                                {member.roleIds.map((roleId) => {
                                                    const isLead = member.roleLeaderForIds.includes(roleId);
                                                    const rName = roleNameMap.get(roleId) ?? 'Role';
                                                    return (
                                                        <button
                                                            key={roleId}
                                                            type="button"
                                                            onClick={() => toggleRoleLeader(member.id, roleId)}
                                                            aria-pressed={isLead}
                                                            className={`inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg px-3 text-[12px] font-semibold ${
                                                                isLead ? 'bg-[#102A43] text-white' : 'border border-[#BCCCDC] bg-white text-[#102A43]'
                                                            }`}
                                                        >
                                                            Role Leader ({rName}): {isLead ? 'ON' : 'OFF'}
                                                        </button>
                                                    );
                                                })}
                                            </div>
                                        )}
                                    </article>
                                ))}
                            </div>
                        </>
                    )}
                </section>

                {/* Group Leader-Only Management Row: Custom Role CRUD + Expiring Invite Codes */}
                {isGroupLeader && (
                    <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-12 lg:gap-6">
                        {/* Custom Roles CRUD */}
                        <section className="flex flex-col gap-4 rounded-xl border border-[#BCCCDC] bg-white p-4 md:p-5 lg:col-span-6">
                            <div className="border-b border-[#E3ECF6] pb-3">
                                <h2 className="text-[15px] font-semibold text-[#102A43]">Custom Roles</h2>
                                <p className="text-[12px] text-[#7899B5]">Group Leader only · Unique role names per group</p>
                            </div>

                            <form onSubmit={handleCreateRole} className="flex flex-col gap-2 sm:flex-row">
                                <input
                                    type="text"
                                    value={newRoleName}
                                    onChange={(e) => {
                                        setNewRoleName(e.target.value);
                                        if (roleError) setRoleError(null);
                                    }}
                                    placeholder="e.g. QA Testing"
                                    aria-label="New custom role name"
                                    className="h-11 flex-1 rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] placeholder:text-[#7899B5] focus:border-[#102A43] focus:outline-none sm:h-10"
                                />
                                <button
                                    type="submit"
                                    className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                                >
                                    <Plus className="size-4" />
                                    <span>Create Role</span>
                                </button>
                            </form>

                            {roleError && <p className="text-[12px] font-medium text-[#9B2C2C]">{roleError}</p>}

                            {roles.length === 0 ? (
                                <p className="rounded-lg border border-dashed border-[#BCCCDC] bg-[#F7FAFC] py-6 text-center text-[12px] text-[#7899B5]">
                                    No custom roles defined yet
                                </p>
                            ) : (
                                <ul className="flex flex-col divide-y divide-[#E3ECF6]">
                                    {roles.map((role) => (
                                        <li key={role.id} className="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0">
                                            <span className="text-[13px] font-medium text-[#102A43]">{role.name}</span>
                                            <button
                                                type="button"
                                                onClick={() => handleDeleteRole(role.id)}
                                                className="inline-flex min-h-[36px] cursor-pointer items-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-white px-2.5 text-[12px] font-medium text-[#486581] hover:border-[#D9B8B8] hover:bg-[#FDF2F2] hover:text-[#9B2C2C]"
                                            >
                                                <Trash2 className="size-3.5" />
                                                <span>Delete</span>
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}

                            <p className="rounded-lg border border-[#E3ECF6] bg-[#F7FAFC] px-3 py-2 text-[11px] leading-relaxed text-[#486581]">
                                Note: Deleting a custom role converts matching tasks into general group tasks rather than deleting them.
                            </p>
                        </section>

                        {/* Expiring Invite Codes */}
                        <section className="flex flex-col gap-4 rounded-xl border border-[#BCCCDC] bg-white p-4 md:p-5 lg:col-span-6">
                            <div className="flex items-center gap-2 border-b border-[#E3ECF6] pb-3">
                                <KeyRound className="size-4 text-[#7899B5]" />
                                <div>
                                    <h2 className="text-[15px] font-semibold text-[#102A43]">Invite Codes &amp; Links</h2>
                                    <p className="text-[12px] text-[#7899B5]">Group Leader only · Generate or revoke anytime</p>
                                </div>
                            </div>

                            <form onSubmit={handleGenerateInvite} className="flex flex-col gap-2 sm:flex-row sm:items-end">
                                <div className="flex flex-1 flex-col gap-1">
                                    <label htmlFor="invite-expiration" className="text-[12px] font-medium text-[#486581]">
                                        Expiration (optional hours)
                                    </label>
                                    <input
                                        id="invite-expiration"
                                        type="number"
                                        min="1"
                                        value={expirationHours}
                                        onChange={(e) => setExpirationHours(e.target.value)}
                                        placeholder="48"
                                        className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] focus:border-[#102A43] focus:outline-none sm:h-10"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                                >
                                    <Plus className="size-4" />
                                    <span>Generate Code</span>
                                </button>
                            </form>

                            {invites.length === 0 ? (
                                <p className="rounded-lg border border-dashed border-[#BCCCDC] bg-[#F7FAFC] py-6 text-center text-[12px] text-[#7899B5]">
                                    No active invite codes
                                </p>
                            ) : (
                                <ul className="flex flex-col gap-2.5">
                                    {invites.map((invite) => (
                                        <li
                                            key={invite.id}
                                            className="flex flex-col gap-3 rounded-xl border border-[#E3ECF6] bg-[#F7FAFC] p-3 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <div className="min-w-0">
                                                <p className="font-mono-code text-[13px] font-semibold text-[#102A43]">{invite.code}</p>
                                                <p className="mt-0.5 text-[11px] text-[#7899B5]">
                                                    {invite.expiresLabel} · {invite.createdAt}
                                                </p>
                                            </div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <button
                                                    type="button"
                                                    onClick={() => handleCopyInvite(invite)}
                                                    className="inline-flex min-h-[40px] flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-white px-3 text-[12px] font-medium text-[#102A43] hover:bg-[#E3ECF6] sm:min-h-[34px] sm:flex-none"
                                                >
                                                    {copiedId === invite.id ? <Check className="size-3.5" /> : <Copy className="size-3.5" />}
                                                    <span>{copiedId === invite.id ? 'Copied' : 'Copy Code'}</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => handleCopyInviteLink(invite)}
                                                    className="inline-flex min-h-[40px] flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-white px-3 text-[12px] font-medium text-[#102A43] hover:bg-[#E3ECF6] sm:min-h-[34px] sm:flex-none"
                                                >
                                                    {copiedLinkId === invite.id ? <Check className="size-3.5" /> : <Copy className="size-3.5" />}
                                                    <span>{copiedLinkId === invite.id ? 'Link Copied' : 'Copy Link'}</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => handleRevokeInvite(invite.id)}
                                                    className="inline-flex min-h-[40px] flex-1 cursor-pointer items-center justify-center rounded-lg border border-[#D9B8B8] bg-white px-3 text-[12px] font-medium text-[#9B2C2C] hover:bg-[#FDF2F2] sm:min-h-[34px] sm:flex-none"
                                                >
                                                    Revoke
                                                </button>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                    </div>
                )}

                {/* Issue #6: Member Actions (Leader only) */}
                {isGroupLeader && otherMembers.length > 0 && (
                    <section className="flex flex-col gap-4 rounded-xl border border-[#BCCCDC] bg-white p-4 md:p-5">
                        <div className="border-b border-[#E3ECF6] pb-3">
                            <h2 className="text-[15px] font-semibold text-[#102A43]">Leadership &amp; Member Management</h2>
                            <p className="text-[12px] text-[#7899B5]">Group Leader only · Transfer leadership or remove members</p>
                        </div>

                        <ul className="flex flex-col divide-y divide-[#E3ECF6]">
                            {otherMembers.map((member) => (
                                <li
                                    key={member.id}
                                    className="flex flex-col gap-3 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-[13px] font-semibold text-[#102A43]">{member.name}</p>
                                        <p className="truncate text-[12px] text-[#7899B5]">{member.email}</p>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() => setMemberToPromote(member)}
                                            className="inline-flex min-h-[44px] flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-white px-3 text-[12px] font-medium text-[#102A43] hover:bg-[#E3ECF6] sm:min-h-[36px] sm:flex-none"
                                        >
                                            <ArrowRightLeft className="size-3.5 text-[#7899B5]" />
                                            <span>Transfer Leadership</span>
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setMemberToRemove(member)}
                                            className="inline-flex min-h-[44px] flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-[#D9B8B8] bg-white px-3 text-[12px] font-medium text-[#9B2C2C] hover:bg-[#FDF2F2] sm:min-h-[36px] sm:flex-none"
                                        >
                                            <UserMinus className="size-3.5" />
                                            <span>Remove</span>
                                        </button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {/* Issue #6: Leave / Archive Group */}
                <section className="flex flex-col gap-3 rounded-xl border border-[#D9B8B8] bg-[#FDF2F2]/60 p-4 sm:flex-row sm:items-center sm:justify-between md:p-5">
                    <div>
                        <h2 className="text-[15px] font-semibold text-[#7A2020]">Leave Group</h2>
                        <p className="mt-0.5 text-[12px] text-[#7A2020]/85">
                            {isLastMember
                                ? 'You are the last remaining member. Leaving will archive this group.'
                                : 'You will lose access to this group unless re-invited by the Group Leader.'}
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={() => setLeaveModalOpen(true)}
                        className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-[#D9B8B8] bg-white px-4 text-[13px] font-medium text-[#9B2C2C] hover:bg-[#FDF2F2] sm:min-h-[40px] sm:w-auto"
                    >
                        <LogOut className="size-4" />
                        <span>{isLastMember ? 'Leave & Archive Group' : 'Leave Group'}</span>
                    </button>
                </section>
            </div>

            {/* Confirm Member Removal Modal */}
            <ResponsiveModal
                open={memberToRemove !== null}
                onOpenChange={(open) => !open && setMemberToRemove(null)}
                title="Remove Member?"
                description={
                    memberToRemove
                        ? `Are you sure you want to remove ${memberToRemove.name} from ${resolvedGroupName}? They will lose access immediately.`
                        : undefined
                }
            >
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        onClick={() => setMemberToRemove(null)}
                        className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] hover:bg-[#E3ECF6] sm:min-h-[40px] sm:w-auto"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        onClick={handleConfirmRemoveMember}
                        className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-[#9B2C2C] px-4 text-[13px] font-medium text-white hover:bg-[#7A2020] sm:min-h-[40px] sm:w-auto"
                    >
                        Confirm Remove
                    </button>
                </div>
            </ResponsiveModal>

            {/* Confirm Leadership Transfer Modal */}
            <ResponsiveModal
                open={memberToPromote !== null}
                onOpenChange={(open) => !open && setMemberToPromote(null)}
                title="Transfer Group Leadership?"
                description={
                    memberToPromote
                        ? `${memberToPromote.name} will become the new Group Leader of ${resolvedGroupName}. You will become a regular member.`
                        : undefined
                }
            >
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        onClick={() => setMemberToPromote(null)}
                        className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] hover:bg-[#E3ECF6] sm:min-h-[40px] sm:w-auto"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        onClick={handleConfirmTransferLeadership}
                        className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                    >
                        Confirm Transfer
                    </button>
                </div>
            </ResponsiveModal>

            {/* Confirm Leave / Archive Group Modal */}
            <ResponsiveModal
                open={leaveModalOpen}
                onOpenChange={setLeaveModalOpen}
                title={isLastMember ? 'Leave & Archive Group?' : 'Leave Group?'}
                description={
                    isLastMember
                        ? `Since you are the last remaining member, leaving "${resolvedGroupName}" will archive the group. Archived groups no longer accept new members.`
                        : `Are you sure you want to leave "${resolvedGroupName}"? You will need a new invite from the Group Leader to rejoin.`
                }
            >
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        onClick={() => setLeaveModalOpen(false)}
                        className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] hover:bg-[#E3ECF6] sm:min-h-[40px] sm:w-auto"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        onClick={handleConfirmLeaveGroup}
                        className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-[#9B2C2C] px-4 text-[13px] font-medium text-white hover:bg-[#7A2020] sm:min-h-[40px] sm:w-auto"
                    >
                        {isLastMember ? 'Leave & Archive' : 'Confirm Leave'}
                    </button>
                </div>
            </ResponsiveModal>
        </AppLayout>
    );
}
