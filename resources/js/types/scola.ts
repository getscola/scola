export type TaskStatus = 'To Do' | 'In Progress' | 'For Review' | 'Completed';
export type TaskPriority = 'Low' | 'Medium' | 'High' | 'Urgent';

export type GroupRoleActor = 'group_leader' | 'role_leader' | 'member' | 'read_only_viewer';

export interface ScolaTask {
    id: string;
    title: string;
    projectId: string;
    projectName: string;
    groupId: string;
    groupName: string;
    roleId: string | null;
    roleName: string | null;
    status: TaskStatus;
    priority: TaskPriority;
    dueDate: string;
    assigneeName: string | null;
    reviewerName: string | null;
    canUpdateStatus?: boolean;
    canReview?: boolean;
}

export interface PendingReviewItem {
    id: string;
    taskTitle: string;
    submittedBy: string;
    groupName: string;
    groupId: string;
    submittedAt: string;
    batchVersion: string;
}

export interface GroupSummary {
    id: string;
    name: string;
    isLeader: boolean;
    roleLabel: 'Group Leader' | 'Role Leader' | 'Member';
    status: 'active' | 'archived';
    updatedAt: string;
}

export interface GroupProject {
    id: string;
    title: string;
    targetDeadline: string | null;
    status: 'active' | 'archived';
}

export interface CustomRole {
    id: string;
    name: string;
    roleLeaderId: string | null;
}

export interface GroupMember {
    id: string;
    name: string;
    email: string;
    isGroupLeader: boolean;
    messengerLink: string | null;
    roleIds: string[];
    roleLeaderForIds: string[];
}

export interface GroupInvite {
    id: string;
    code: string;
    url: string;
    expiresLabel: string;
    createdAt: string;
}

export interface WorkspacePermissions {
    actorRole: GroupRoleActor;
    isGroupLeader: boolean;
    isRoleLeader: boolean;
    isReadOnlyViewer: boolean;
    canCreateTask: boolean;
    canManageRoles: boolean;
    canManageInvites: boolean;
}
